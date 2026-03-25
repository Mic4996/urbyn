<?php

namespace App\Bundles\OrderBundle\Service;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\DTO\PaymentViewDto;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment\MercadoPagoPixService;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment\Payer;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Entity\Abstracts\AbstractOrder;
use App\Exception\UserFacingException;
use App\Repository\AbstractOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class OrderPaymentManager {

    public function __construct(
        private readonly AbstractOrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly StripeGatewayConfig $stripeGatewayConfig,
        private readonly MercadoPagoPixService $mpPixService,
        private AbstractOrderRepository $orderRepo,
        private PaymentRepository $paymentRepo,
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

            }
            
        }

        return $dto;
    }


    /**
     * Inicia ou Reinicia um pagamento
     */
    public function initPayment(AbstractOrder $order, string $successUrl, string $cancelUrl): Payment {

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

        return $this->em->wrapInTransaction(function() use ($order, $seller, $paymentMethod, $successUrl, $cancelUrl, $gateway) {

            return match ($gateway) {
                //Gateway::STRIPE => $this->initStripePayment($order, $seller, $successUrl, $cancelUrl),
                Gateway::MERCADOPAGO => $this->initMercadoPagoPayment($order, $seller, $paymentMethod, $successUrl, $cancelUrl),
                default => throw new \Exception("Gateway [{$gateway->value}] não suportado."),
            };
        });
    }

    /* private function initStripePayment() : Payment {
    } */

    private function initMercadoPagoPayment(
        AbstractOrder $order, 
        WorkspaceProfile $seller, 
        PaymentMethod $paymentMethod,
        string $successUrl, 
        string $cancelUrl
    ) : Payment {

        $user = $order->getUser();
        if (!$user){
            throw new UserFacingException('Seu usuário não foi encontrado para iniciar o pagamento.');
        }

        $userIden = $user->getIdentification();
        if ($userIden == null || !$userIden->canTransact()) {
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
        $description = sprintf('Pedido #%d no %s', $order->getId(), $this->globalConfig->getMarketplaceName());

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

        $payer = new Payer(
            $userIden->getFullName(),
            $user->getEmail(),
            $userIden->getDocumentCpf(),
            'CPF'
        );

        switch ($paymentMethod) {
            case PaymentMethod::PIX:

                return $this->mpPixService->createPixPayment(
                    $mpAccount,
                    $payment,
                    $payer,
                    "pix_order_id_{$order->getId()}"
                );
                break;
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
        $percent = $this->stripeGatewayConfig->getPlatformFeePercent(); // 1.80
        $fixed = $this->stripeGatewayConfig->getPlatformFeeFixed();     // 95

        $variablePart = $amount * ($percent / 100);

        return (int) round($variablePart + $fixed);
    }

}