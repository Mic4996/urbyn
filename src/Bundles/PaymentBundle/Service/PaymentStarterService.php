<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Contract\PayableItemInterface;
use App\Bundles\PaymentBundle\DTO\PaymentItem;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentMethodsResolver;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Entity\Abstracts\AbstractOrder;
use App\Exception\UserFacingException;
use Stripe\StripeClient;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PaymentStarterService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeGatewayConfig $stripeGatewayConfig,
        private readonly MercadoPagoGatewayConfig $mercadoPagoGatewayConfig,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly MercadoPagoPaymentMethodsResolver $mpPaymentMethodsResolver,
        private readonly PaymentService $paymentService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
        // Stripe
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Centraliza a lógica de preparação e obtenção da URL de checkout com suporte a múltiplas tentativas.
     */
    public function getCheckoutUrlForOrder(AbstractOrder $order): string
    {
        $seller = $order->getSeller();
        $settings = $seller->getPaymentMethodSetting();

        // Validações de Configuração do Vendedor
        if (!$settings || !$settings->getEnableOnlinePayment()) {
            throw new UserFacingException('O vendedor não aceita pagamentos online no momento.');
        }

        // Gestão de Pagamentos Existentes
        $payments = $order->getPayments();
        $currentPayment = $order->getPayment(); // Pega o mais recente pelo OrderBy DESC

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
        $payments = $order->getPayments();

        if ($payments->count() >= $maxAttempts) {
            $this->logger->warning('[Checkout] Limite de tentativas atingido', ['order_id' => $order->getId()]);

            /* // Pegamos o último pagamento para disparar o evento de mudança de status
            $lastPayment = $order->getPayment();

            if ($lastPayment) {
                // Disparamos o evento informando que falhou (por excesso de tentativas)
                // Isso fará com que o OrderPaymentProcessor entre em ação, cancele o pedido e notifique o user.
                $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
                    $lastPayment->getId(),
                    $lastPayment->getContextType(),
                    $lastPayment->getStatus(),
                    PaymentStatus::FAILED, 
                    $lastPayment->getGatewayName()
                ));
            } */

            throw new UserFacingException(
                "Você atingiu o limite de {$maxAttempts} tentativas de pagamento. " .
                "Para sua segurança, este pedido foi cancelado automaticamente."
            );
        }

        // Preparação de URLs de Retorno
        $successUrl = $this->urlGenerator->generate('user.purchases.details', ['id' => $order->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
        $cancelUrl = $successUrl;

        // Execução da Estratégia do Gateway (Criará um NOVO registro)
        $gateway = $seller->getPreferredGateway();
        if (!$gateway) {
            throw new UserFacingException('Gateway não configurado pelo vendedor.');
        }

        $this->logger->info('[Checkout] Gerando nova tentativa de pagamento', [
            'order_id' => $order->getId(),
            'attempt' => $payments->count() + 1,
            'gateway' => $gateway->value
        ]);

        $paymentCreated = match ($gateway) {
            Gateway::STRIPE => $this->initStripePayment($order, $seller, $successUrl, $cancelUrl),
            Gateway::MERCADOPAGO => $this->initMercadoPagoPayment($order, $seller, $successUrl, $cancelUrl),
            default => throw new \Exception("Gateway [{$gateway->value}] não suportado."),
        };

        if (!$paymentCreated || !$paymentCreated->getCheckoutUrl()) {
            throw new \Exception('Falha interna ao gerar sessão de checkout no provedor.');
        }

        // Vinculação Final
        $this->paymentService->addPaymentToOrder($order, $paymentCreated);

        return $paymentCreated->getCheckoutUrl();
    }

    /**
     * CALCULA A TAXA EM CENTAVOS (Sempre Inteiro)
     * Esta é a "Fonte da Verdade" para evitar dízimas.
     */
    private function calculatePlatformFeeInCents(int $amountCents): int
    {
        $percent = $this->stripeGatewayConfig->getPlatformFeePercent(); // 1.80
        $fixed = $this->stripeGatewayConfig->getPlatformFeeFixed();     // 0.95

        $variablePart = $amountCents * ($percent / 100);
        $fixedPart = $fixed * 100;

        return (int) round($variablePart + $fixedPart);
    }

    /**
     * FORMATA PARA O BANCO (Float / Reais)
     * Ex: Retorna 0.97
     */
    public function getPlatformFeeForStorage(int $amountCents): float
    {
        return round($this->calculatePlatformFeeInCents($amountCents) / 100, 2);
    }

    /**
     * FORMATA PARA O GATEWAY (Int / Centavos)
     * Ex: Retorna 97
     */
    public function getPlatformFeeForGateway(int $amountCents): int
    {
        return $this->calculatePlatformFeeInCents($amountCents);
    }

    private function initStripePayment(AbstractOrder $order, WorkspaceProfile $seller, string $successUrl, string $cancelUrl): Payment
    {
        // Obter conta conectada do vendedor
        $connectAccount = $seller->getConnectedAccountByGateway(Gateway::STRIPE);
        if (!$connectAccount || !$connectAccount->isFullyEnabled()) {
            throw new UserFacingException('O vendedor ainda não configurou os pagamentos online. Por favor, entre em contato com ele.');
        }

        $user = $order->getUser();
        $currency = 'brl';
        $description = sprintf('Pagamento do pedido #%d', $order->getId());

        // 1. CÁLCULO DE VALORES EM CENTAVOS (A base de tudo)
        $deliveryFeeCents = (int) round($order->getDeliveryTypeFee() * 100);
        $totalAmountCents = (int) round($order->getTotal() * 100);
        
        // 2. CÁLCULO DA TAXA DA PLATAFORMA (Usando sua nova lógica de centavos)
        // Importante: Decida se a comissão incide sobre o total (com frete) ou apenas produtos.
        // Aqui estamos usando o total como base.
        //$platformFeeCents = $this->getPlatformFeeInCents($totalAmountCents);

        //$user = $order->getUser();
        $session = null;

        //$description = sprintf('Pagamento do pedido #%d', $order->getId());
        //$amount = (int) round($order->getTotal() * 100);
        //$platformFee = $this->calculatePlatformFee($amount);

        $items = $order->getItems();
        //$currency = 'brl';

        // --- Criação inicial do registro de pagamento local ---
        $payment = (new Payment())
            ->setGatewayName(Gateway::STRIPE->value)
            ->setDescription($description)
            ->setAmount($order->getTotal())
            ->setCurrency($currency)
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setPlatformFee($this->getPlatformFeeForStorage($totalAmountCents))
            ->setRequiresFeeCollection(true)
            ->setFeeCollectionStatus(PaymentFeeCollectionStatus::PENDING)
            ->setConnectedAccount($connectAccount)
            ->setOrder($order);

        $this->em->persist($payment);
        $this->em->flush();

        // --- Normalização e limitação dos itens ---
        $items = $this->normalizeItems($items);
        $items = $this->limitItems($items, 24);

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

        // ADIÇÃO DA TAXA DE ENTREGA NOS LINE ITEMS
        if ($deliveryFeeCents > 0) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $deliveryFeeCents,
                    'product_data' => [
                        'name' => 'Taxa de Entrega',
                        'description' => 'Custo de envio do pedido',
                    ],
                ],
                'quantity' => 1,
            ];
        }

        $minutes = $this->globalConfig->getSessionExpirationMinutes();
        $expiresAt = (new \DateTimeImmutable())->modify("+{$minutes} minutes");
        $sendReceipts = $this->stripeGatewayConfig->isSendReceiptsEnabled();

        try {
            // --- Criação da sessão de checkout ---
            $session = $this->stripeClient->checkout->sessions->create([
                'mode' => 'payment',
                'client_reference_id' => $payment->getId(),
                'line_items' => $lineItems,
                'payment_intent_data' => array_filter([
                    'application_fee_amount' => $this->getPlatformFeeForGateway($totalAmountCents),
                    'description' => $description,
                    'metadata' => [
                        'local_payment_id' => $payment->getId(), // Vinculamos o ID do banco aqui também
                    ],
                    'transfer_data' => [
                        'destination' => $connectAccount->getAccountId(),
                    ],
                    'receipt_email' => $sendReceipts ? $user->getEmail() : null,
                ]),
                'payment_method_types' => array_filter([
                    $this->stripeGatewayConfig->isCreditCardEnabled() ? 'card' : null,
                    $this->stripeGatewayConfig->isPixEnabled() ? 'pix' : null
                ]),
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'expires_at' => $expiresAt->getTimestamp(),
            ]);
        } catch (\Exception $e) {

            // Erro: Remove o registro local para não deixar pagamentos "fantasmas"
            $this->logger->error('[Stripe] Falha ao criar sessão. Removendo pagamento local.', [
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

        $description = sprintf('Pagamento do pedido #%d no %s', $order->getId(), $this->globalConfig->getMarketplaceName());
        $totalAmount = (int) round($order->getTotal() * 100);
        // Calcula a taxa da plataforma em centavos e converte para float (MP usa float)
        $platformFee = (float) ($this->calculatePlatformFee($totalAmount) / 100);
            
        // Criar o registro de pagamento local
        $payment = (new Payment())
            ->setGatewayName(Gateway::MERCADOPAGO->value)
            ->setDescription($description)
            ->setAmount($order->getTotal())
            ->setCurrency('brl')
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setPlatformFee($this->getPlatformFeeInCents($totalAmount))
            ->setRequiresFeeCollection(false)
            ->setConnectedAccount($mpAccount)
            ->setOrder($order);

        $this->em->persist($payment);
        $this->em->flush();

        try {
            $client = new PreferenceClient();

            // Preparar os itens para o MP (Mercado Pago usa valor float direto)
            $items = [];
            foreach ($this->normalizeItems($order->getItems()) as $item) {
                $items[] = [
                    "id" => (string) $order->getId(),
                    "title" => mb_substr($item->getName(), 0, 255),
                    "description" => mb_substr($item->getDescription(), 0, 255),
                    "quantity" => $item->getQuantity(),
                    "unit_price" => (float) ($item->getUnitAmount() / 100),
                    "category_id" => "Nenhuma",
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
                "payment_methods" => $this->mpPaymentMethodsResolver->resolve(),
                "back_urls" => [
                    "success" => $successUrl,
                    "failure" => $cancelUrl,
                    "pending" => $successUrl,
                ],
                "binary_mode" => true,
                "auto_return" => "all",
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

    /**
     * Calcula todas as taxas aplicáveis (plataforma + Stripe) para um pagamento.
     *
     * @param int $totalAmount Valor total da compra em centavos (ex: 1000 = R$10,00)
     * @param bool $isInternational Indica se o cartão é internacional (default: false)
     * @return int Valor total das taxas (application_fee_amount) em centavos
     */
    private function calculateTotalFeesForStripeCard(int $totalAmount, bool $isInternational = false): int
    {
        // --- Taxa da plataforma ---
        $platformFee = $this->calculatePlatformFee($totalAmount);

        // --- Taxas do Stripe ---
        $stripePercentage = $this->stripeGatewayConfig->getCreditCardPercentageFee();
        $stripeFixedFee = $this->stripeGatewayConfig->getCreditCardFixedFee();

        // Acréscimo para cartões internacionais
        if ($isInternational) {
            $stripePercentage += $this->stripeGatewayConfig->getCreditCardInternationalExtra();
        }

        // Cálculo da taxa Stripe total (em centavos)
        $stripeFee = round(($totalAmount * ($stripePercentage / 100)) + ($stripeFixedFee * 100));

        // --- Soma total das taxas (Stripe + Plataforma) ---
        $totalFees = $stripeFee + $platformFee;

        return (int) $totalFees;
    }

    private function calculatePlatformFee(int $amountCents): int
    {
        $percent = $this->stripeGatewayConfig->getPlatformFeePercent();
        $fixed = $this->stripeGatewayConfig->getPlatformFeeFixed();

        // Ex: 1% + 0.30 = (10000 * 0.01) + (0.30 * 100)
        return (int) round(($amountCents * ($percent / 100)) + ($fixed * 100));
    }

    private function getPlatformFeeInCents(int $amountCents): float
    {
        $percent = $this->stripeGatewayConfig->getPlatformFeePercent(); // 1.80
        $fixed = $this->stripeGatewayConfig->getPlatformFeeFixed();     // 0.95

        // Calcula a parte variável (resultado em centavos)
        // Ex: 1000 centavos * (1.8 / 100) = 18 centavos
        $variablePartCents = $amountCents * ($percent / 100);

        // Transforma o fixo em centavos
        // Ex: 0.95 * 100 = 95 centavos
        $fixedPartCents = $fixed * 100;

        // Soma tudo e transforma de volta para REAIS (float)
        // (18 + 95) / 100 = 1.13
        return round(($variablePartCents + $fixedPartCents) / 100, 2);
    }

    private function normalizeItems(iterable $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if ($item instanceof PaymentItem) {
                $normalized[] = $item;
            } elseif ($item instanceof PayableItemInterface) {
                $normalized[] = new PaymentItem(
                    $item->getItemName(),
                    $item->getItemDescription(),
                    (int) round($item->getUnitPrice() * 100), // Stripe usa centavos
                    (int) $item->getQuantity()
                );
            }
        }

        return $normalized;
    }

    private function limitItems(array $items, int $limit = 25): array
    {
        if (count($items) <= $limit) {
            return $items;
        }

        $displayed = array_slice($items, 0, $limit);
        $remainingCount = count($items) - $limit;

        $displayed[] = new PaymentItem(
            'Outros itens',
            sprintf(
                'Mais %d produto%s incluído%s neste pagamento.',
                $remainingCount,
                $remainingCount > 1 ? 's' : '',
                $remainingCount > 1 ? 's' : ''
            ),
            0,
            1
        );

        return $displayed;
    }
}
