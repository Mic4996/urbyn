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
    public function syncWithGateway(Payment $payment): PaymentStatus
    {
        if ($payment->getStatus()->isFinal()) {
            return $payment->getStatus();
        }

        $gatewayName = $payment->getGatewayName();
        $newStatus = null;

        if ($gatewayName === Gateway::STRIPE->value) {
            $id = $payment->getGatewaySessionId() ?? $payment->getGatewayTransactionId();
            $rawStatus = $this->fetchStripePaymentStatus($id);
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
            return $newStatus;
        }

        return $payment->getStatus();
    }

    public function handleSuccessfulPayment(int $paymentId, string $gatewayId, string $gatewayName): void
    {
        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->find($paymentId);

        // Validação cruzada de segurança
        if (!$payment || ($payment->getGatewaySessionId() !== $gatewayId && $payment->getGatewayTransactionId() !== $gatewayId)) {
            $this->logger->error('Tentativa de validar pagamento com ID de gateway divergente', ['id' => $paymentId, 'gatewayId' => $gatewayId]);
            return;
        }

        if ($payment->isPaid()) {
            return;
        }

        // Capturar o status anterior
        $previousStatus = $payment->getStatus();

        // Centraliza o uso do helper que já dispara o evento e faz o flush
        $payment->setPaidAt(new \DateTimeImmutable());
        
        // Se o gatewayId for um TransactionId (pi_...), atualizamos o campo
        if (str_starts_with($gatewayId, 'pi_')) {
            $payment->setGatewayTransactionId($gatewayId);
        }

        $this->markAsPaid($payment, $payment->getContextType());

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
     * Consulta o Stripe e retorna um status padronizado
     * @param string $id Session id ou Pi
     */
    public function fetchStripePaymentStatus(string $id): ?string
    {
        try {
            if (str_starts_with($id, 'cs_')) {
                // Ao recuperar a sessão, já expandimos o payment_intent para ter o status real
                $session = $this->stripeClient->checkout->sessions->retrieve($id, ['expand' => ['payment_intent']]);
                
                // Se o pagamento já foi processado, o status do PaymentIntent é mais preciso
                if ($session->payment_intent instanceof \Stripe\PaymentIntent) {
                    return $this->mapStripeStatus($session->payment_intent->status);
                }
                
                return $this->mapStripeStatus($session->payment_status);
            } 
            
            if (str_starts_with($id, 'pi_')) {
                $paymentIntent = $this->stripeClient->paymentIntents->retrieve($id);
                return $this->mapStripeStatus($paymentIntent->status);
            }

            $this->logger->warning('ID do Stripe não reconhecido', ['id' => $id]);
            return null;
            
        } catch (ApiErrorException $e) {
            $this->logger->error('Erro ao consultar Stripe', ['id' => $id, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Traduz os diversos status do Stripe para um padrão único do Urbyn
     */
    private function mapStripeStatus(string $stripeStatus): string
    {
        return match ($stripeStatus) {
            'succeeded', 'paid' => 'paid',
            'processing' => 'processing',
            'requires_payment_method', 'requires_confirmation', 'unpaid' => 'pending',
            'canceled' => 'canceled',
            default => 'failed',
        };
    }

    /**
     * Verifica se um pagamento foi efetivamente pago no Stripe e atualiza o registro local.
     *
     * @return bool true se sincronizado com sucesso
     */
    public function syncStripePaymentStatus(Payment $payment): bool
    {
        if ($payment->getGatewayName() !== Gateway::STRIPE->value || (!$payment->getGatewaySessionId() && !$payment->getGatewayTransactionId())) {
            return false;
        }

        $id = $payment->getGatewayTransactionId() ?? $payment->getGatewaySessionId();
        $status = $this->fetchStripePaymentStatus($id);

        if (!$status) {
            return false;
        }

        if ($payment->getStatus()->value !== $status) {
            $status = PaymentStatus::tryFrom($status);
            if (!$status) {
                $this->logger->error('Status de pagamento do Stripe não mapeado para o enum local.', [
                    'payment_id' => $payment->getId(),
                    'gateway_session_id' => $payment->getGatewaySessionId(),
                    'gateway_transaction_id' => $payment->getGatewayTransactionId(),
                ]);
                return false;
            }
            $payment->setStatus($status);
            $this->em->flush();

            $this->logger->info('Status de pagamento sincronizado com Stripe', [
                'payment_id' => $payment->getId(),
                'gateway_session_id' => $payment->getGatewaySessionId(),
                'gateway_transaction_id' => $payment->getGatewayTransactionId(),
                'status' => $status->value,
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
        if (($payment->getGatewaySessionId() || $payment->getGatewayTransactionId()) && $payment->getGatewayName() === Gateway::STRIPE->value) {
            $id = $payment->getGatewaySessionId() ?? $payment->getGatewayTransactionId();
            $status = $this->fetchStripePaymentStatus($id);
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
        $gatewayPaymentId = $payment->getGatewaySessionId() ?? $payment->getGatewayTransactionId();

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
