<?php

namespace App\Bundles\OrderBundle\Service;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Order\AdjustmentType;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\DTO\PaymentViewDto;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment\MercadoPagoPixService;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment\MercadoPagoPreferenceService;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment\MercadoPagoTicketService;
use App\Bundles\PaymentBundle\DTO\Payer;
use App\Bundles\PaymentBundle\DTO\PaymentItem;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeCheckoutService;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Entity\Abstracts\AbstractOrder;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

use function Symfony\Component\String\u;

class OrderPaymentManager {

    public function __construct(
        private readonly AbstractOrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly StripeGatewayConfig $stripeConfig,
        private readonly MercadoPagoGatewayConfig $mpConfig,
        private readonly MercadoPagoPixService $mpPixService,
        private readonly MercadoPagoTicketService $mpTicketService,
        private readonly MercadoPagoPreferenceService $mpPreferenceService,
        private readonly StripeCheckoutService $stripeCheckoutService,
        private EntityManagerInterface $em,
        private LoggerInterface $checkoutLogger
    ) {}

    /**
     * Retorna o estado atual do pagamento formatado para a UI
     */
    public function getViewData(AbstractOrder $order): PaymentViewDto 
    {
        $dto = new PaymentViewDto();
        
        // Busca histórico (opcional para a UI)
        $dto->history = $this->orderService->getAllPayments($order);
        
        // Se o pedido já está pago no banco
        if ($order->getStatus()->isPaid()) {
            $dto->isPaid = true;
            return $dto;
        }

        // Se for pagamento offline (Dinheiro/Maquininha na entrega)
        if ($order->getPaymentMethod()->isPhysical()) {
            $dto->paymentMethod = null;
            return $dto;        
        }

        // Busca o pagamento mais recente no banco
        /** @var Payment|null $activePayment */
        $activePayment = $this->orderService->getLatestPayment($order);
        $dto->activePayment = $activePayment;
        
        if ($activePayment && !$activePayment->getStatus()->isFinal() && !$activePayment->getStatus()->isRefundPending()) {

            $dto->needsAction = true;
            $gateway = $order->getSeller()?->getPaymentMethods()?->getPixOnlineGateway();

            if ($gateway?->isMercadoPago()) {

                switch ($order->getPaymentMethod()) {

                    case PaymentMethod::PIX:
                        $dto->paymentMethod = PaymentMethod::PIX;
                        $dto->pixCopyPaste = $activePayment->getPixQrCode(); // Código Copia e Cola
                        $dto->pixQrCodeBase64 = $activePayment->getPixQrCodeBase64();
                        $dto->expiresAt = $activePayment->getExpiresAt();
                        return $dto;

                    case PaymentMethod::TICKET:
                        $dto->paymentMethod = PaymentMethod::TICKET;
                        $dto->ticketBarcode = $activePayment->getTicketBarcode();
                        $dto->ticketPdfUrl = $activePayment->getTicketPdfUrl();
                        $dto->expiresAt = $activePayment->getExpiresAt();
                        return $dto;

                    case PaymentMethod::CREDIT_CARD:
                        $dto->paymentMethod = PaymentMethod::CREDIT_CARD;
                        $dto->checkoutUrl = $activePayment->getCheckoutUrl();
                        $dto->expiresAt = $activePayment->getExpiresAt();
                        return $dto;
                        
                    default:
                        return $dto;
                }

            } else if ($gateway?->isStripe()) {
                // Stripe Checkout é sempre via URL de redirecionamento
                $dto->paymentMethod = $order->getPaymentMethod();
                $dto->checkoutUrl = $activePayment->getCheckoutUrl();
                $dto->expiresAt = $activePayment->getExpiresAt();
                return $dto;
            }
        }

        return $dto;
    }


    /**
     * Inicia ou Reinicia um pagamento
     */
    public function initPayment(AbstractOrder $order, Payer $payer, string $successUrl, string $cancelUrl): Payment {

        // Gestão de Pagamentos Existentes
        /** @var array<Payment>|null $payments */
        $payments = $this->orderService->getAllPayments($order);
        
        // Contar pagamentos
        $paymentsCount = count($payments);
        $currentPayment = !empty($payments) ? $payments[0] : null;

        if ($currentPayment) {

            // Se localmente já está pago, nem tenta sincronizar, apenas barra.
            if ($currentPayment->isPaid()) {
                throw new UserFacingException('Este pedido já consta como pago.');
            }

            // Sincronização Ativa com o Gateway antes de decidir o próximo passo
            // O método syncWithGateway já atualiza o banco se houver mudança.
            $statusAposSync = $this->paymentService->syncWithGateway($currentPayment);

            // Se após o sync o status for PAID, redirecionamos para os detalhes
            if ($statusAposSync->isPaid()) {
                throw new UserFacingException('Identificamos que seu pagamento já foi aprovado. Atualizando página...');
            }

            // Se ainda estiver ativo (Pending/Processing) e tiver URL, reutiliza
            if ($currentPayment->isActive() && $currentPayment->getCheckoutUrl()) {
                return $currentPayment;
            }
            
            // Se o status virou FAILED ou EXPIRED após o sync, a execução continuará 
            // e cairá na lógica de criar uma nova tentativa.
        }

        // Validação de Limites usando a Config Global do Bundle
        $maxAttempts = $this->globalConfig->getMaxAttemptsPerOrder();

        if ($paymentsCount >= $maxAttempts) {
            $this->checkoutLogger->warning('[Checkout] Limite de tentativas atingido', ['order_id' => $order->getId()]);
            throw new UserFacingException(
                "Você atingiu o limite de {$maxAttempts} tentativas de pagamento. " .
                "Para sua segurança, este pedido foi cancelado automaticamente."
            );
        }

        $seller = $order->getSeller();
        $sellerPaymentMethods = $seller->getPaymentMethods();

        // Validações de Configuração do Vendedor
        $gateway = null;
        $paymentMethod = $order->getPaymentMethod();

        switch (true) {
            case $paymentMethod->isPix():
                $gateway = $sellerPaymentMethods->getPixOnlineGateway();
                break;
            case $paymentMethod->isTicket():
                $gateway = $sellerPaymentMethods->getTicketOnlineGateway();
                break;
            case $paymentMethod->isCreditCard():
                $gateway = $sellerPaymentMethods->getCardOnlineGateway();
                break;
            default:
                throw new UserFacingException('Método de pagamento online não suportado.');
        }

        if (!$gateway) {
            throw new UserFacingException('Este estabelecimento não configurou um Gateway para ' . $paymentMethod->getLabel());
        }

        // --- VALIDAÇÃO DE SEGURANÇA (PLATAFORMA) ---
        $this->validateGatewayAvailability($gateway, $paymentMethod);

        $this->checkoutLogger->info('[Checkout] Gerando nova tentativa de pagamento', [
            'order_id' => $order->getId(),
            'attempt' => $paymentsCount + 1,
            'gateway' => $gateway->value
        ]);

        return $this->em->wrapInTransaction(function() use ($order, $seller, $payer, $paymentMethod, $successUrl, $cancelUrl, $gateway) {

            return match ($gateway) {
                Gateway::STRIPE => $this->initStripePayment($order, $seller, $payer, $paymentMethod, $successUrl, $cancelUrl),
                Gateway::MERCADOPAGO => $this->initMercadoPagoPayment($order, $seller, $payer, $paymentMethod, $successUrl, $cancelUrl),
                default => throw new \Exception("Gateway [{$gateway->value}] não suportado."),
            };
        });
    }

    private function validateGatewayAvailability(Gateway $gateway, PaymentMethod $method): void
    {
        $config = match ($gateway) {
            Gateway::STRIPE => $this->stripeConfig,
            Gateway::MERCADOPAGO => $this->mpConfig,
            default => throw new \Exception("Configuração não encontrada para o gateway {$gateway->value}"),
        };

        // Verifica se o Gateway está ativo globalmente na plataforma
        if (!$config->isEnabled()) {
            throw new UserFacingException(
                sprintf("O pagamento via %s está temporariamente indisponível. Por favor, escolha outro método.", $config->getDisplayName())
            );
        }

        // Verifica se o método específico está ativo na plataforma
        $isMethodEnabled = match (true) {
            $method->isPix() => $config->isPixEnabled(),
            $method->isTicket() => $config->isTicketEnabled(),
            $method->isCreditCard() => $config->isCreditCardEnabled(),
            default => false,
        };

        if (!$isMethodEnabled) {
            throw new UserFacingException(
                sprintf("Pagamentos via %s não estão disponíveis no momento. Por favor, selecione outra opção.", $method->getLabel())
            );
        }
    }

    private function initStripePayment(
        AbstractOrder $order,
        WorkspaceProfile $seller,
        Payer $payer,
        PaymentMethod $paymentMethod,
        string $successUrl,
        string $cancelUrl
    ): Payment {
        $user = $order->getUser();
        
        // Obter conta conectada do vendedor (Stripe Connect)
        $stripeAccount = $seller->getConnectedAccountByGateway(Gateway::STRIPE);
        if (!$stripeAccount || !$stripeAccount->isFullyEnabled()) {
            throw new UserFacingException('Este vendedor ainda não concluiu a configuração do Stripe.');
        }

        $finalAmount = $order->getTotalWithAdjustments();
        $platformFee = $this->resolvePlatformFee($finalAmount);

        // Registro local do pagamento
        $payment = (new Payment())
            ->setGateway(Gateway::STRIPE)
            ->setAmount($finalAmount)
            ->setCurrency('brl')
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setContextId($order->getId())
            ->setPlatformFee($platformFee)
            ->setConnectedAccount($stripeAccount)
            ->setUser($user)
            ->setDescription(sprintf('Pedido #%d | %s', $order->getId(), $seller->getName()));

        $this->em->persist($payment);
        $this->em->flush();

        $expires = $this->resolveExpirationDateTime($order);
        $items = $this->mapOrderItemsToStripe($order);
        $discount = $this->getTotalDiscount($order);

        // Chamada ao Gateway
        return $this->stripeCheckoutService->createCheckoutSession(
            $stripeAccount,
            $payment,
            $payer,
            $paymentMethod,
            $items,
            $discount,
            $expires,
            $successUrl,
            $cancelUrl,
            "order_{$order->getId()}"
        );
    }

    private function initMercadoPagoPayment(
        AbstractOrder $order, 
        WorkspaceProfile $seller,
        Payer $payer,
        PaymentMethod $paymentMethod,
        string $successUrl, 
        string $cancelUrl
    ) : Payment {

        $user = $order->getUser();
        if (!$user){
            throw new UserFacingException('Seu usuário não foi encontrado para iniciar o pagamento.');
        }

        if (!$user->getIdentification()?->canTransact()) {
            throw new UserFacingException("Encontramos um problema com sua identificação. Por favor, verifique o status da mesma em seu perfil.");
        }

        // Obter conta  do vendedor
        $mpAccount = $seller->getConnectedAccountByGateway(Gateway::MERCADOPAGO);
        if (!$mpAccount || !$mpAccount->isFullyEnabled()) {
            throw new UserFacingException(
                'O vendedor ainda não configurou os pagamentos online. Por favor, entre em contato com ele.'
            );
        }

        // Pegamos o valor REAL final (já com descontos aplicados)
        $finalAmount = $order->getTotalWithAdjustments();

        // Comissão da plataforma
        $platformFee = $this->resolvePlatformFee($finalAmount);

        // Descrição para o extrato
        $description = sprintf('Pedido #%d %s | %s', 
            $order->getId(), 
            u($seller->getName())->truncate(30, '...'),
            $this->globalConfig->getMarketplaceName()
        );

        // Registro do pagamento local
        $payment = (new Payment())
            ->setGateway(Gateway::MERCADOPAGO)
            ->setAmount($finalAmount)
            ->setCurrency('brl')
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setContextId($order->getId())
            ->setPlatformFee($platformFee)
            ->setRequiresFeeCollection(false)
            ->setConnectedAccount($mpAccount)
            ->setUser($user)
            ->setDescription($description);

        $this->em->persist($payment);
        $this->em->flush();

        $expires = $this->resolveExpirationDateTime($order);

        switch ($paymentMethod) {
            case PaymentMethod::PIX:

                return $this->mpPixService->createPixPayment(
                    $mpAccount,
                    $payment,
                    $payer,
                    $expires,
                    "pix_order_id_{$order->getId()}"
                );

            case PaymentMethod::TICKET:

                return $this->mpTicketService->createTicketPayment(
                    $mpAccount,
                    $payment,
                    $payer,
                    $expires,
                    "ticket_order_id_{$order->getId()}"
                );

            case PaymentMethod::CREDIT_CARD:

                // Preparamos os itens para a tela do Mercado Pago
                $items = $this->mapOrderItemsToMp($order);

                // Remover Endereço do pagador para nao gerar erro de cidade
                $payer->setAddress(null);

                return $this->mpPreferenceService->createCardPreference(
                    $mpAccount,
                    $payment,
                    $payer,
                    $expires,
                    $items,
                    $successUrl,
                    $cancelUrl,
                    $successUrl, // Pending URL redireciona para sucesso no Urbyn
                    "card_order_{$order->getId()}"
                );

            default:
                throw new UserFacingException('Método de pagamento não suportado.');
        }
    }

    /**
     * Calcula a taxa da plataforma.
     * @return int taxa em centavos
     */
    private function resolvePlatformFee(int $amount): int
    {
        $percent = $this->globalConfig->getPlatformFeePercent(); // 1.80
        $fixed = $this->globalConfig->getPlatformFeeFixed();     // 95

        $variablePart = $amount * ($percent / 100);

        return (int) round($variablePart + $fixed);
    }

    private function resolveExpirationDateTime(AbstractOrder $order): \DateTime
    {
        $now = new \DateTime();
        $configMinutes = $this->globalConfig->getSessionExpirationMinutes();
        
        // Definição da expiração teórica baseada no YAML
        $expiration = (clone $now)->modify("+{$configMinutes} minutes");

        // Verificação do agendamento (scheduledAt)
        $scheduledAt = $order->getScheduledAt();
        
        if ($scheduledAt instanceof \DateTimeInterface) {
            // Limite de segurança: 10 minutos antes do agendamento
            $limitToPay = (clone $scheduledAt)->modify('-10 minutes');

            // Se o horário atual já passou do limite de segurança do agendamento
            if ($now > $limitToPay) {
                throw new UserFacingException(
                    "Não é mais possível realizar o pagamento online pois o horário do agendamento está muito próximo ou já passou."
                );
            }

            // Se a expiração padrão for além do limite do agendamento, encurtamos ela.
            if ($expiration > $limitToPay) {
                $expiration = $limitToPay;
            }
        }

        // --- GARANTIA DE MÍNIMO DE 30 MINUTOS ---
        // Calculamos a diferença em minutos entre agora e a expiração definida
        $diffInMinutes = ($expiration->getTimestamp() - $now->getTimestamp()) / 60;

        if ($diffInMinutes < 30) {
            // Forçamos o mínimo de 30 minutos a partir de agora
            $expiration = (clone $now)->modify('+30 minutes');
        }

        // Garantia final: Se por algum erro de cálculo a expiração for menor ou igual a agora
        if ($expiration <= $now) {
            throw new UserFacingException("O tempo para pagamento deste pedido expirou.");
        }

        return $expiration;
    }

    private function mapOrderItemsToStripe(AbstractOrder $order): array {

        $items = [];
        
        // Consolidamos todos os PRODUTOS em um único item para evitar erros de soma
        $productsTotal = 0;
        foreach ($order->getItems() as $item) {
            $productsTotal += $item->getSubtotalCents();
        }

        $items[] = new PaymentItem(
            "Produtos do Pedido #{$order->getId()}",
            "Resumo de itens adquiridos",
            $productsTotal,
            1
        );

        // Adiciona o frete como um item normalizado
        if ($order->getShippingFeeCents() > 0) {
            $isDelivery = $order->getDeliveryType()->isDelivery();
            $label = $isDelivery ? 'Entrega' : 'Retirada';

            $items[] = new PaymentItem(
                $label,
                "Custo de movimentação do pedido",
                $order->getShippingFeeCents(),
                1
            );
        }

        // Agrupar TODOS os acréscimos em um único item
        $totalAdditions = 0;
        foreach ($order->getAdjustments() as $adjustment) {
            if ($adjustment->getType() === AdjustmentType::ADD) {
                $totalAdditions += $adjustment->getAmount();
            }
        }

        if ($totalAdditions > 0) {
            $items[] = new PaymentItem(
                "Ajustes e Acréscimos",
                "Taxas ou serviços adicionais aplicados ao pedido",
                $totalAdditions,
                1
            );
        }
        // --- Conversão para o formato do Stripe ---
        $lineItems = array_map(fn(PaymentItem $item) => [
            'price_data' => [
                'currency' => 'brl',
                'unit_amount' => $item->getUnitAmount(),
                'product_data' => array_filter([
                    'name' => $item->getName(),
                    'description' => $item->getDescription(),
                ]),
            ],
            'quantity' => $item->getQuantity(),
        ], $items);

        return $lineItems;
    }

    /**
     * Converte os itens do pedido para o formato que o Mercado Pago espera na tela de Checkout.
     * Importante: O MP espera valores em FLOAT (reais), então dividimos por 100.
     */
    private function mapOrderItemsToMp(AbstractOrder $order): array
    {
        $items = [];
        foreach ($order->getItems() as $item) {
            $items[] = [
                "title" => u($item->getItemName())->truncate(255)->toString(),
                "quantity" => $item->getQuantity(),
                "unit_price" => (float) ($item->getUnitPriceCents() / 100), // Converte centavos para reais
                "currency_id" => "BRL"
            ];
        }

        $adjustments = $this->getTotalDiscount($order);
        if ($adjustments < 0) {
            $items[] = [
                "title" => "Descontos e Promoções",
                "quantity" => 1,
                "unit_price" => (float) (($adjustments * -1) / 100), // Valor Negativo
                "currency_id" => "BRL"
            ];
        }

        // Acrecimos
        $totalAdditions = 0;
        foreach ($order->getAdjustments() as $adjustment) {
            if ($adjustment->getType() === AdjustmentType::ADD) {
                $totalAdditions += $adjustment->getAmount();
            }
        }

        if ($totalAdditions > 0) {
            $items[] = [
                "title" => "Taxas e Acréscimos",
                "quantity" => 1,
                "unit_price" => (float) ($totalAdditions / 100),
                "currency_id" => "BRL"
            ];
        }

        if ($order->getShippingFeeCents() > 0) {
            $items[] = [
                "title" => $order->getDeliveryType()->isDelivery() ? 'Taxa de Entrega' : 'Taxa de Retirada',
                "quantity" => 1,
                "unit_price" => (float) ($order->getShippingFeeCents() / 100),
                "currency_id" => "BRL"
            ];
        }
        
        return $items;
    }

    /**
     * Soma todos os ajustes do tipo SUBTRACT (descontos) em centavos.
     */
    private function getTotalDiscount(AbstractOrder $order): int
    {
        $totalDiscount = 0;

        foreach ($order->getAdjustments() as $adjustment) {
            if ($adjustment->getType() === AdjustmentType::SUBTRACT) {
                $totalDiscount += $adjustment->getAmount();
            }
        }

        return $totalDiscount;
    }

}