<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Factory\MercadoPagoConfigFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Entity\Abstracts\AbstractOrder;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\Net\MPSearchRequest;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class PaymentService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly MercadoPagoConfigFactory $mpConfigFactory,
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Consulta o pagamento no Mercado Pago.
     */
    public function fetchMercadoPagoPaymentStatus(string $reference, string $accessToken): ?string
    {
        try {

            $this->mpConfigFactory->configurePlatform();
            $payment = $this->getPaymentByExternalReference($reference, $accessToken);
            if (!$payment) {
                return null;
            }

            return $payment->status;
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao consultar pagamento no Mercado Pago', [
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function getPaymentByExternalReference(string $reference, $accessToken): ?object
    {
        try {
            // Cria uma instância do PaymentClient para realizar a busca
            $client = new PaymentClient();

            // Cria a requisição de busca com os parâmetros desejados
            $searchRequest = new MPSearchRequest(
                1, 0,
                [
                    "sort" => "date_created",                // Ordena os resultados pela data de criação
                    "criteria" => "desc",                    // Ordem decrescente
                    "external_reference" => $reference,      // Filtro pelo external_reference
                    "range" => "date_created",               // Intervalo de data para filtragem
                    "begin_date" => "NOW-30DAYS",            // Data inicial (30 dias atrás)
                    "end_date" => "NOW"                      // Data final (agora)
                ]
            );

            // Realiza a busca utilizando o PaymentClient
            $payments = $client->search($searchRequest, new RequestOptions(
                access_token: $accessToken
            ));
            // Verifica se a resposta contém resultados e retorna primeiro resultado
            if (!empty($payments) && isset($payments->results[0])) {
                return $payments->results[0];
            }
            
            return null; 

        } catch (MPApiException $e) {
            $this->logger->error('[MercadoPago] Erro ao buscar pagamento', [
                'external_reference' => $reference,
                'mp_error' => $e->getApiResponse()?->getContent(),
            ]);

            return null;
        }
    }

    /**
     * Método unificado para sincronizar qualquer gateway.
     * Ideal para ser chamado no "Back to Site" ou via SSH.
     */
    public function syncWithGateway(Payment $payment): bool
    {
        if ($payment->getStatus()->isFinal()) {
            return true;
        }

        $gatewayName = $payment->getGatewayName();
        $newStatus = null;

        if ($gatewayName === Gateway::STRIPE->value) {
            $rawStatus = $this->fetchStripePaymentStatus($payment->getGatewayPaymentId());
            $newStatus = match ($rawStatus) {
                'paid' => PaymentStatus::PAID,
                'unpaid', 'expired', 'canceled' => PaymentStatus::FAILED,
                default => null
            };
        } elseif ($gatewayName === Gateway::MERCADOPAGO->value) {

            $accessToken = $payment->getOrder()?->getSeller()?->getMercadoPagoConnectAccount()?->getAccessToken();
            if (!$accessToken) {
                throw new \LogicException('Token de acesso do Mercado Pago não encontrado na conta do vendedor.'
                );
            }
            $rawStatus = $this->fetchMercadoPagoPaymentStatus((string)$payment->getId(), $accessToken);
            $newStatus = match ($rawStatus) {
                'approved' => PaymentStatus::PAID,
                'rejected' => PaymentStatus::FAILED,
                'cancelled', 'expired' => PaymentStatus::EXPIRED,
                default => null
            };
        }

        if ($newStatus && $newStatus !== $payment->getStatus()) {
            $this->updateStatus($payment, $newStatus, $payment->getContextType());
            return true;
        }

        return false;
    }

    public function handleSuccessfulPayment(int $paymentId, string $gatewaySessionId, string $gatewayName): void
    {
        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->findOneBy([
            'id' => $paymentId, 
            'gatewayPaymentId' => $gatewaySessionId, 
            'gatewayName' => $gatewayName
        ]);

        if (!$payment || $payment->isPaid()) {
            return;
        }

        // Capturar o status anterior
        $previousStatus = $payment->getStatus();

        // Atualiza o status do pagamento local
        $payment->setStatus(PaymentStatus::PAID);
        $payment->setPaidAt(new \DateTimeImmutable());

        // Isso garante que se o Listener (Processador) buscar o pagamento no banco,
        // ele já encontrará o status como PAID.
        $this->em->flush();

        // o Listener/Processor é quem deve decidir o que fazer com base no contextType.
        $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
            paymentId: $payment->getId(),
            contextType: $payment->getContextType(),
            previousStatus: $previousStatus,
            newStatus: PaymentStatus::PAID,
            gatewayName: $gatewayName
        ));
    }
    
    /**
     * Adiciona um pagamento a um pedido.
     *
     * @param AbstractOrder $order O pedido ao qual o pagamento será adicionado.
     * @param Payment $payment O pagamento a ser adicionado.
     */
    public function addPaymentToOrder(AbstractOrder $order, Payment $payment): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $payment) {
            $order->addPayment($payment);
            $em->flush();
        });
    }

    /**
     * Obtém um pagamento pelo ID do gateway (ex: session_id do Stripe)
     */
    public function findByGatewayPaymentId(string $gatewayPaymentId): ?Payment
    {
        return $this->paymentRepository->findOneBy(['gatewayPaymentId' => $gatewayPaymentId]);
    }

    /**
     * Consulta o Stripe e retorna o status real do pagamento
     */
    public function fetchStripePaymentStatus(string $sessionId): ?string
    {
        try {
            $session = $this->stripeClient->checkout->sessions->retrieve($sessionId, []);
            return $session->payment_status ?? null;
        } catch (ApiErrorException $e) {
            $this->logger->error('Erro ao consultar pagamento no Stripe', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Verifica se um pagamento foi efetivamente pago no Stripe e atualiza o registro local.
     *
     * @return bool true se sincronizado com sucesso
     */
    public function syncStripePaymentStatus(Payment $payment): bool
    {
        if ($payment->getGatewayName() !== Gateway::STRIPE->value || !$payment->getGatewayPaymentId()) {
            return false;
        }

        $status = $this->fetchStripePaymentStatus($payment->getGatewayPaymentId());

        if (!$status) {
            return false;
        }

        $mapped = match ($status) {
            'paid' => 'paid',
            'unpaid', 'expired', 'canceled' => 'failed',
            default => 'pending',
        };

        if ($payment->getStatus()->value !== $mapped) {
            $status = PaymentStatus::tryFrom($mapped);
            if (!$status) {
                $this->logger->error('Status de pagamento do Stripe não mapeado para o enum local.', [
                    'payment_id' => $payment->getId(),
                    'gateway_id' => $payment->getGatewayPaymentId(),
                    'stripe_status' => $status,
                ]);
                return false;
            }
            $payment->setStatus($status);
            $this->em->flush();

            $this->logger->info('Status de pagamento sincronizado com Stripe', [
                'payment_id' => $payment->getId(),
                'gateway_id' => $payment->getGatewayPaymentId(),
                'status' => $mapped,
            ]);
        }

        return true;
    }

    /**
     * Antes de remover um pagamento, verifica se foi realmente pago no gateway.
     */
    public function safeDelete(Payment $payment): bool
    {
        if ($payment->isPaid()) {
            $this->logger->warning('[PaymentService::safeDelete] Tentativa de exclusão de pagamento já pago bloqueada.', [
                'payment_id' => $payment->getId(),
            ]);
            return false;
        }

        // Confere no gateway
        if ($payment->getGatewayPaymentId() && $payment->getGatewayName() === Gateway::STRIPE->value) {
            $status = $this->fetchStripePaymentStatus($payment->getGatewayPaymentId());
            if ($status === 'paid') {
                $this->logger->warning('[PaymentService::safeDelete] Pagamento não pode ser removido: foi pago no Stripe.', [
                    'payment_id' => $payment->getId(),
                ]);
                return false;
            }
        }

        $this->em->remove($payment);
        $this->em->flush();
        return true;
    }

    /**
     * Atualiza o status do pagamento e persiste.
     */
    private function updateStatus(Payment $payment, PaymentStatus $status, PaymentContextType $paymentContextType, ?array $context = []): Payment
    {
        $previous = $payment->getStatus();

        if ($previous === $status) {
            return $payment; // evita escrita redundante
        }

        $payment->setStatus($status);
        $payment->setUpdatedAt(new \DateTime());

        $this->em->persist($payment);
        $this->em->flush();

        // Despacha evento assíncrono
        $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
            $payment->getId(),
            $paymentContextType,
            previousStatus: $payment->getStatus(),
            newStatus: $status,
            gatewayName: $payment->getGatewayName()
        ));

        $this->logger->info('[PaymentService::updateStatus] Status do pagamento atualizado e evento disparado', [
            'payment_id' => $payment->getId(),
            'from' => $previous?->value,
            'to' => $status->value,
            'context' => $context,
            'event' => 'PaymentStatusChangedEvent'
        ]);

        return $payment;
    }

    public function canChangePaymentMethod(?Payment $payment = null): bool
    {
        if (!$payment) {
            // Nenhum pagamento ainda associado
            return true;
        }

        // Se já está em estado final, permitir nova escolha
        if ($payment->getStatus()->isFinal()) {
            return true;
        }

        // Se está em estado inicial, verificar no gateway se realmente não foi pago
        $gatewayName = $payment->getGatewayName();
        $gatewayPaymentId = $payment->getGatewayPaymentId();

        if (!$gatewayName || !$gatewayPaymentId) {
            // Não há referência externa ainda — pode trocar
            return true;
        }

        // Verificar status real no gateway (exemplo: Stripe)
        $realStatus = null;

        if ($gatewayName === Gateway::STRIPE->value) {
            $realStatus = $this->fetchStripePaymentStatus($gatewayPaymentId);
        } elseif ($gatewayName === Gateway::MERCADOPAGO->value) {
            //$realStatus = $this->fetchMercadoPagoPaymentStatus($gatewayPaymentId);
            // log
            $this->logger->warning('Mercado Pago não implementado para verificação de status real.', [
                'gateway' => $gatewayName,
            ]);
            
            return false;
        }

        if ($realStatus === null) {
            // Erro ao consultar, por segurança, bloquear alteração
            $this->logger->warning('Não foi possível verificar o status real do pagamento.', [
                'gateway' => $gatewayName,
            ]);
            return false;
        }

        // Status de pagamento do gateway
        $realStatus = strtolower($realStatus);

        // Bloquear se o gateway indicar pagamento efetivado ou em andamento
        $blockedStatuses = ['paid', 'succeeded', 'processing', 'pending', 'requires_action'];

        return !in_array($realStatus, $blockedStatuses, true);
    }


    // ------------------------
    // Métodos helpers de estado
    // ------------------------

    public function markAsCreated(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::CREATED, $paymentContextType, $context);
    }

    public function markAsPending(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::PENDING, $paymentContextType, $context);
    }

    public function markAsProcessing(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::PROCESSING, $paymentContextType, $context);
    }

    public function markAsRequiresAction(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::REQUIRES_ACTION, $paymentContextType, $context);
    }

    public function markAsPaid(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::PAID, $paymentContextType, $context);
    }

    public function markAsFailed(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::FAILED, $paymentContextType, $context);
    }

    public function markAsCanceled(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::CANCELED, $paymentContextType, $context);
    }

    public function markAsRefunded(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::REFUNDED, $paymentContextType, $context);
    }

    public function markAsNoPaymentRequired(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::NO_PAYMENT_REQUIRED, $paymentContextType, $context);
    }
}
