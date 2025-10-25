<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Contract\PayableItemInterface;
use App\Bundles\PaymentBundle\DTO\PaymentItem;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\PaymentBundleConfig;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Stripe\StripeClient;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class PaymentStarterService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly PaymentBundleConfig $paymentBundleConfig,
        private readonly EntityManagerInterface $em,
        private readonly PaymentRepository $paymentRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    public function startStripeCheckout(
        string $connectAccountId,
        string $successUrl,
        string $cancelUrl,
        string $description,
        int $amount,
        iterable $items,
        PaymentContextType $contextType,
        string $currency = 'brl',
        ?string $receiptEmail = null,
    ): Payment {
        try {

            // --- Criação inicial do registro de pagamento local ---
            $payment = (new Payment())
                ->setGatewayName('stripe')
                ->setDescription($description)
                ->setAmount($amount)
                ->setCurrency($currency)
                ->setStatus(PaymentStatus::CREATED)
                ->setContextType($contextType);

            $this->em->persist($payment);
            $this->em->flush();

            // --- Normalização e limitação dos itens ---
            $items = $this->normalizeItems($items);
            $items = $this->limitItems($items, 25);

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

            $expiresAt = (new \DateTimeImmutable())->modify('+1 hour');
            $paymentMethodTypes = $this->paymentBundleConfig->getStripePaymentMethodTypes();
            $sendReceipts = $this->paymentBundleConfig->isStripeSendReceiptsEnabled();
            $totalFees = $this->calculateTotalFees($amount);

            // --- Criação da sessão de checkout ---
            $session = $this->stripeClient->checkout->sessions->create([
                'mode' => 'payment',
                'client_reference_id' => $payment->getId(),
                'line_items' => $lineItems,
                'payment_intent_data' => array_filter([
                    'application_fee_amount' => $totalFees,
                    'description' => $description,
                    'transfer_data' => [
                        'destination' => $connectAccountId,
                    ],
                    'receipt_email' => $sendReceipts ? $receiptEmail : null
                ]),
                'payment_method_types' => $paymentMethodTypes,
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'expires_at' => $expiresAt->getTimestamp(),
            ]);

            // --- Atualiza com os dados da sessão no gateway ---
            $payment
                ->setGatewayPaymentId($session->id)
                ->setCheckoutUrl($session->url)
                ->setExpiresAt($expiresAt)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->flush();

            return $payment;

        } catch (\Throwable $e) {
            $this->logger->error('Erro ao iniciar pagamento: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            throw new \RuntimeException('Falha ao iniciar o pagamento. Tente novamente mais tarde.');
        }
    }

    /**
     * Calcula todas as taxas aplicáveis (plataforma + Stripe) para um pagamento.
     *
     * @param int $totalAmount Valor total da compra em centavos (ex: 1000 = R$10,00)
     * @param bool $isInternational Indica se o cartão é internacional (default: false)
     * @return int Valor total das taxas (application_fee_amount) em centavos
     */
    private function calculateTotalFees(int $totalAmount, bool $isInternational = false): int
    {
        // --- Taxa da plataforma ---
        $platformFee = $this->calculatePlatformFee($totalAmount);

        // --- Taxas do Stripe ---
        $stripePercentage = $this->paymentBundleConfig->getStripeFeePercentage();
        $stripeFixedFee = $this->paymentBundleConfig->getStripeFixedFee();

        // Acréscimo para cartões internacionais
        if ($isInternational) {
            $stripePercentage += $this->paymentBundleConfig->getStripeFeePercentageInternational();
        }

        // Cálculo da taxa Stripe total (em centavos)
        $stripeFee = round(($totalAmount * ($stripePercentage / 100)) + ($stripeFixedFee * 100));

        // --- Soma total das taxas (Stripe + Plataforma) ---
        $totalFees = $stripeFee + $platformFee;

        return (int) $totalFees;
    }

    private function calculatePlatformFee(int $amountCents): int
    {
        $percent = $this->paymentBundleConfig->getPlatformFeePercent();
        $fixed = $this->paymentBundleConfig->getPlatformFeeFixed();

        // Ex: 1% + 0.30 = (10000 * 0.01) + (0.30 * 100)
        return (int) round(($amountCents * ($percent / 100)) + ($fixed * 100));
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
