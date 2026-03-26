<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\DTO\PaymentItem;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentMethodsResolver;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Order\AdjustmentType;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment\MercadoPagoPixService;
use App\Entity\Abstracts\AbstractOrder;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @deprecated
 */
class PaymentStarterService
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeGatewayConfig $stripeGatewayConfig,
        private readonly MercadoPagoGatewayConfig $mercadoPagoGatewayConfig,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly MercadoPagoPaymentMethodsResolver $mpPaymentMethodsResolver,
        private readonly MercadoPagoPixService $mpPixService,
        private readonly PaymentService $paymentService,
        private readonly AbstractOrderService $orderService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $checkoutLogger
    ) {
    }

    /**
     * Centraliza a lógica de preparação e obtenção da URL de checkout com suporte a múltiplas tentativas.
     */
    public function getCheckoutUrlForOrder(AbstractOrder $order): string
    {
        $seller = $order->getSeller();
        /* $settings = $seller->getPaymentMethodSetting();

        // Validações de Configuração do Vendedor
        if (!$settings || !$settings->getEnableOnlinePayment()) {
            throw new UserFacingException('O vendedor não aceita pagamentos online no momento.');
        } */

        // Gestão de Pagamentos Existentes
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

            // Se após o sync o status for PAID, redirecionamos para os detalhes (sem gerar nova URL)
            if ($statusAposSync->isPaid()) {
                throw new UserFacingException('Identificamos que seu pagamento já foi aprovado. Atualizando página...');
            }

            // Se ainda estiver ativo (Pending/Processing) e tiver URL, reutiliza
            if ($currentPayment->isActive() && $currentPayment->getCheckoutUrl()) {
                return $currentPayment->getCheckoutUrl();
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

        // Preparação de URLs de Retorno
        $successUrl = $this->urlGenerator->generate('user.purchases.details', ['id' => $order->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
        $cancelUrl = $successUrl;

        $gateway = null;
        $paymentMethod = $order->getPaymentMethod();
        switch (true) {
            case $paymentMethod->isPix():
                $gateway = $seller->getPaymentMethods()->getPixOnlineGateway();
                break;
            default:
                throw new UserFacingException('Método de pagamento online não suportado.');
        }

        if (!$gateway) {
            throw new UserFacingException('Este estabelecimento não configurou um Gateway para ' . $paymentMethod->getLabel());
        }

        $this->checkoutLogger->info('[Checkout] Gerando nova tentativa de pagamento', [
            'order_id' => $order->getId(),
            'attempt' => $paymentsCount + 1,
            'gateway' => $gateway->value
        ]);

        return $this->em->wrapInTransaction(function() use ($order, $seller, $successUrl, $cancelUrl, $gateway) {

            $paymentCreated = match ($gateway) {
                Gateway::STRIPE => $this->initStripePayment($order, $seller, $successUrl, $cancelUrl),
                Gateway::MERCADOPAGO => $this->initMercadoPagoPayment($order, $seller, $successUrl, $cancelUrl),
                default => throw new \Exception("Gateway [{$gateway->value}] não suportado."),
            };

            if (!$paymentCreated || !$paymentCreated->getCheckoutUrl()) {
                throw new \Exception('Falha interna ao gerar sessão de checkout no provedor.');
            }

            return $paymentCreated->getCheckoutUrl();
        });
    }

    /**
     * Calcula a taxa da plataforma.
     * @return int taxa em centavos
     */
    private function resolvePlatformFee(int $amount): int
    {
        $percent = $this->stripeGatewayConfig->getPlatformFeePercent(); // 1.80
        $fixed = $this->stripeGatewayConfig->getPlatformFeeFixed();     // 95

        $variablePart = $amount * ($percent / 100);

        return (int) round($variablePart + $fixed);
    }

/*     private function normalizeItems(AbstractOrder $order): array
    {
        $normalized = [];
        
        //@var PayableItemInterface $item
         
        foreach ($order->getItems() as $item) {
            $name = $item->getItemName();
            $unitAmount = $item->getUnitPriceCents();
            $quantity = $item->getQuantity();

            // Lógica para itens pesáveis no checkout
            if ($item->getUnitType()->isKilogram()) {
                $name .= ' (' . ($quantity / 1000) . 'kg)';
                $unitAmount = $item->getSubtotalCents(); // O preço vira o valor total do peso
                $quantity = 1; // Para o gateway, é "1 bloco" de peso
            }

            $normalized[] = new PaymentItem(
                $name,
                $item->getItemDescription(),
                $unitAmount,
                $quantity
            );
        }

        // Adiciona o frete como um item normalizado
        if ($order->getShippingFeeCents() > 0) {

            $isDelivery = $order->getDeliveryType()->isDelivery();
            $label = $isDelivery ? 'Entrega' : 'Retirada';

            $normalized[] = new PaymentItem(
                $label,
                "Custo de movimentação do pedido",
                $order->getShippingFeeCents(),
                1
            );
        }

        return $this->limitItems($normalized, 24);
    } */

    private function limitItems(array $items, int $limit = 24): array
    {
        if (count($items) <= $limit) {
            return $items;
        }

        // Itens que serão exibidos individualmente
        $displayed = array_slice($items, 0, $limit - 1);
        
        // Itens que serão agrupados
        $remainingItems = array_slice($items, $limit - 1);
        
        $remainingAmount = 0;
        $remainingCount = 0;

        foreach ($remainingItems as $item) {
            if ($item instanceof PaymentItem) {
                $remainingAmount += $item->getTotalAmount();
                $remainingCount += $item->getQuantity();
            }
        }

        $displayed[] = new PaymentItem(
            'Outros itens',
            sprintf(
                'Agrupamento de %d produto%s excedente%s deste pedido.',
                $remainingCount,
                $remainingCount > 1 ? 's' : '',
                $remainingCount > 1 ? 's' : ''
            ),
            $remainingAmount, // Valor total dos itens agrupados
            1                 // Quantidade 1 para representar o grupo
        );

        return $displayed;
    }

    private function normalizeItems(AbstractOrder $order): array
    {
        $normalized = [];
        
        // Consolidamos todos os PRODUTOS em um único item para evitar erros de soma
        $productsTotal = 0;
        foreach ($order->getItems() as $item) {
            $productsTotal += $item->getSubtotalCents();
        }

        $normalized[] = new PaymentItem(
            "Produtos do Pedido #{$order->getId()}",
            "Resumo de itens adquiridos",
            $productsTotal,
            1
        );

        // Adiciona o frete como um item normalizado
        if ($order->getShippingFeeCents() > 0) {
            $isDelivery = $order->getDeliveryType()->isDelivery();
            $label = $isDelivery ? 'Entrega' : 'Retirada';

            $normalized[] = new PaymentItem(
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
            $normalized[] = new PaymentItem(
                "Ajustes e Acréscimos",
                "Taxas ou serviços adicionais aplicados ao pedido",
                $totalAdditions,
                1
            );
        }

        return $normalized;
    }

    /**
     * Soma todos os ajustes do tipo SUBTRACT (descontos) em centavos.
     */
    private function getTotalDiscountCents(AbstractOrder $order): int
    {
        $totalDiscount = 0;

        foreach ($order->getAdjustments() as $adjustment) {
            if ($adjustment->getType() === AdjustmentType::SUBTRACT) {
                $totalDiscount += $adjustment->getAmount();
            }
        }

        return $totalDiscount;
    }

    private function initStripePayment(
        AbstractOrder $order, 
        WorkspaceProfile $seller, 
        string $successUrl, 
        string $cancelUrl): Payment
    {
        // Obter conta conectada do vendedor
        $connectAccount = $seller->getConnectedAccountByGateway(Gateway::STRIPE);
        if (!$connectAccount || !$connectAccount->isFullyEnabled()) {
            throw new UserFacingException('O vendedor ainda não configurou os pagamentos online. Por favor, entre em contato com ele.');
        }

        $user = $order->getUser();
        $currency = 'brl';
        $description = sprintf('Pagamento do pedido #%d', $order->getId());

        // Pegamos o valor REAL final, já com frete, acréscimos e descontos.
        $finalAmount = $order->getTotalWithAdjustments();
        // Comição da plataforma
        $platformFee = $this->resolvePlatformFee($finalAmount);

        $stripeClient = $this->stripeClientFactory->create();
        $totalDiscount = $this->getTotalDiscountCents($order);
        $stripeCouponId = null;

        // --- Criação do Cupom Ad-hoc no Stripe ---
        if ($totalDiscount > 0) {
            try {
                $coupon = $stripeClient->coupons->create([
                    'id' => 'desconto_' . $order->getId() . '_' . uniqid(),
                    'amount_off' => $totalDiscount, // Valor em centavos
                    'currency' => 'brl',
                    'duration' => 'once',
                    'name' => mb_strimwidth("Desc. Pedido #{$order->getId()}", 0, 40, '...'),
                ]);
                $stripeCouponId = $coupon->id;
            } catch (\Exception $e) {
                $this->checkoutLogger->error('[Stripe] Falha ao criar cupom', ['error' => $e->getMessage()]);
                throw new \Exception("Erro ao processar desconto no gateway.");
            }
        }
       
        // --- Criação inicial do registro de pagamento local ---
        $payment = (new Payment())
            ->setGateway(Gateway::STRIPE)
            ->setDescription($description)
            ->setAmount($finalAmount)
            ->setGatewayCouponId($stripeCouponId)
            ->setCurrency($currency)
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setContextId($order->getId())
            ->setPlatformFee($platformFee)
            ->setRequiresFeeCollection(true)
            ->setFeeCollectionStatus(PaymentFeeCollectionStatus::PENDING)
            ->setConnectedAccount($connectAccount)
            ->setUser($user);

        $this->em->persist($payment);
        $this->em->flush();

        // --- Normalização e limitação dos itens ---
        $items = $order->getItems();
        $items = $this->normalizeItems($order);

        // --- Conversão para o formato do Stripe ---
        $lineItems = array_map(fn(PaymentItem $item) => [
            'price_data' => [
                'currency' => $currency,
                'unit_amount' => $item->getUnitAmount(),
                'product_data' => array_filter([
                    'name' => $item->getName(),
                    'description' => $item->getDescription(),
                ]),
            ],
            'quantity' => $item->getQuantity(),
        ], $items);

        $minutes = $this->globalConfig->getSessionExpirationMinutes();
        $expiresAt = (new \DateTimeImmutable())->modify("+{$minutes} minutes");
        $sendReceipts = $this->stripeGatewayConfig->isSendReceiptsEnabled();
        $session = null;
        try {

            $sessionParams = [
                'mode' => 'payment',
                'client_reference_id' => $payment->getId(),
                'line_items' => $lineItems,
                'payment_intent_data' => array_filter([
                    'application_fee_amount' => $platformFee,
                    'description' => $description,
                    'metadata' => [
                        'local_payment_id' => $payment->getId(), // Vinculamos o ID do banco
                    ],
                    'transfer_data' => [
                        'destination' => $connectAccount->getAccountId(),
                    ],
                    'receipt_email' => $sendReceipts ? $user->getEmail() : null,
                ]),
                'payment_method_types' => array_filter([
                    $order->getPaymentMethod()?->toStripeIdentifier() ?? 'card'
                ]),
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'expires_at' => $expiresAt->getTimestamp(),
            ];

            if ($stripeCouponId) {
                $sessionParams['discounts'] = [['coupon' => $stripeCouponId]];
            }

            // --- Criação da sessão de checkout ---
            $session = $stripeClient->checkout->sessions->create($sessionParams, [
                'idempotency_key' => sprintf('stripe_order_%d_pay_%d', $order->getId(), $payment->getId()),
            ]);
        } catch (\Exception $e) {

            // Erro: Remove o registro local para não deixar pagamentos "fantasmas"
            $this->checkoutLogger->error('[Stripe] Falha ao criar sessão. Removendo pagamento local.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);

            // Remover pagamento criado.
            $this->em->remove($payment);
            $this->em->flush();

            throw new \Exception("Não foi possível gerar a sessão de pagamento.");
        }

        if ($session === null) {
            throw new \Exception('Não foi possível gerar a sessão de pagamento.');
        }

        // --- Atualiza com os dados da sessão no gateway ---
        $payment
            ->setGatewaySessionId($session->id)
            ->setCheckoutUrl($session->url)
            ->setExpiresAt($expiresAt)
            ->setStatus(PaymentStatus::PENDING);

        $this->em->flush();

        return $payment;
    }

    private function initMercadoPagoPayment(AbstractOrder $order, WorkspaceProfile $seller, string $successUrl, string $cancelUrl): Payment
    {
        // Obter conta  do vendedor
        $mpAccount = $seller->getConnectedAccountByGateway(Gateway::MERCADOPAGO);
        if (!$mpAccount || !$mpAccount->isFullyEnabled()) {
            throw new UserFacingException(
                'O vendedor ainda não configurou os pagamentos online. Por favor, entre em contato com ele.'
            );
        }

        // Pegamos o valor REAL final (já com descontos aplicados)
        $finalAmount = $order->getTotalWithAdjustments();

        // Comissão da plataforma (convertida para float em Reais)
        $platformFee = (float) ($this->resolvePlatformFee($finalAmount) / 100);

        // Descrição para o extrato
        $description = sprintf('Pedido #%d no %s', $order->getId(), $this->globalConfig->getMarketplaceName());

        return $this->mpPixService->createPixPayment($order, '00996480404', $platformFee);

        
        
        // Obter total de descontos (SUBTRACT) para exibição
        $totalDiscountCents = $this->getTotalDiscountCents($order);

   /*      $description = sprintf('Pagamento do pedido #%d no %s', $order->getId(), $this->globalConfig->getMarketplaceName());
        // Calcula a taxa da plataforma em centavos e converte para float (MP usa float)
        $platformFee = (float) ($this->resolvePlatformFee($order->getTotalCents()) / 100);
        // Obter discontos
        $totalDiscount = $this->getTotalDiscountCents($order); */
            
        // Criar o registro de pagamento local
        $payment = (new Payment())
            ->setGateway(Gateway::MERCADOPAGO)
            ->setDescription($description)
            ->setAmount($finalAmount)
            ->setCurrency('brl')
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setContextId($order->getId())
            ->setPlatformFee($platformFee)
            ->setRequiresFeeCollection(false)
            ->setConnectedAccount($mpAccount)
            ->setUser($order->getUser());

        $this->em->persist($payment);
        $this->em->flush();

        try {
            $client = new PreferenceClient();

            // Preparar os itens para o MP (Mercado Pago usa valor float direto)
/*             $items = [];
            foreach ($this->normalizeItems($order) as $item) {
                $items[] = [
                    "id" => (string) $order->getId(),
                    "title" => mb_substr($item->getName(), 0, 255),
                    "description" => mb_substr($item->getDescription(), 0, 255),
                    "quantity" => $item->getQuantity(),
                    "unit_price" => (float) ($item->getUnitAmount() / 100),
                    "category_id" => "Nenhuma",
                    "currency_id" => "BRL"
                ];
            } */
            // 1. Preparar os itens normais (Produtos, Frete, Acréscimos)
            $items = [];
            foreach ($this->normalizeItems($order) as $item) {
                $items[] = [
                    "id" => "item_" . $order->getId(),
                    "title" => mb_substr($item->getName(), 0, 255),
                    "description" => mb_substr($item->getDescription(), 0, 255),
                    "quantity" => $item->getQuantity(),
                    "unit_price" => (float) ($item->getUnitAmount() / 100),
                    "currency_id" => "BRL"
                ];
            }

            // 2. Injetar o Desconto como um Item Negativo (Equivalente ao Cupom do Stripe)
            if ($totalDiscountCents > 0) {
                $items[] = [
                    "id" => "discount_" . $order->getId(),
                    "title" => "Desconto Aplicado",
                    "description" => "Redução de valor promocional ou ajuste",
                    "quantity" => 1,
                    "unit_price" => (float) (($totalDiscountCents * -1) / 100), // Valor Negativo
                    "currency_id" => "BRL"
                ];
            }

            $requestOptions = new RequestOptions(
                $mpAccount->getAccessToken()
            );
            $idempotencyKey = sprintf(
                'mp_pref_%d_%d',
                $order->getId(),
                $payment->getId()
            );
            $requestOptions->setCustomHeaders(["X-Idempotency-Key: $idempotencyKey"]);

            // Dados do payer
            $user = $order->getUser();
            $payer = [
                "name" => $user->getFirstName(),
                "surname" => $user->getLastName(),
                "email" => $user->getEmail()
            ];

            $descriptor = substr(
                    preg_replace('/[^A-Z0-9 ]/', '', strtoupper($this->globalConfig->getMarketplaceName())),
                    0,
                    22
                );

            $minutes = $this->globalConfig->getSessionExpirationMinutes();
            $expiresAt = (new \DateTimeImmutable())->modify("+{$minutes} minutes");

            // Criar a preferência
            $preference = $client->create([
                "external_reference" => (string) $payment->getId(), // ID do pagamento local para o Webhook
                "payer" => $payer,
                "items" => $items,
                "marketplace" => strtoupper($this->globalConfig->getMarketplaceName()),
                "marketplace_fee" => $platformFee,
                "payment_methods" => $this->mpPaymentMethodsResolver->resolve(
                    $order->getPaymentMethod()?->toMercadoPagoIdentifier()
                ),
                "back_urls" => [
                    "success" => $successUrl,
                    "failure" => $cancelUrl,
                    "pending" => $successUrl,
                ],
                "binary_mode" => true,
                /* "auto_return" => "approved", */
                "notification_url" => $this->mercadoPagoGatewayConfig->getWebhookUrl(),
                "statement_descriptor" => $descriptor,
                "expires" => true,
                "expiration_date_to" => $expiresAt->format('Y-m-d\TH:i:s.vP'),
            ], $requestOptions);
            
            // Atualizar o pagamento local com os dados do MP
            $checkoutUrl = $this->mercadoPagoGatewayConfig->isTestMode()
                ? $preference->sandbox_init_point
                : $preference->init_point;

            if (!$checkoutUrl) {
                throw new \Exception("URL de checkout não gerada pelo Mercado Pago.");
            }
            $payment
                ->setGatewaySessionId($preference->id)
                ->setCheckoutUrl($checkoutUrl) // URL de redirecionamento
                ->setExpiresAt($expiresAt)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->flush();

            return $payment;

        } catch (MPApiException $e) {
            $this->logger->error('[MercadoPago] Falha ao criar preferência .', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage(),
                'mp_error_details' => $e->getApiResponse() ? $e->getApiResponse()->getContent() : 'No API response',
            ]);

            $this->em->remove($payment);
            $this->em->flush();

            throw new UserFacingException("Não foi possível gerar a sessão com Mercado Pago. Por favor, tente novamente mais tarde.");
            
        } catch (\Exception $e) {
            $this->logger->error('[MercadoPago] Falha ao criar preferência.', [
                'order_id' => $order->getId(),
                'error' => $e->getMessage()
            ]);

            $this->em->remove($payment);
            $this->em->flush();

            throw new \Exception("Não foi possível gerar a sessão com Mercado Pago.");
        }
    }
}
