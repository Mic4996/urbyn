<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Event\PaymentFailedEvent;
use App\Bundles\PaymentBundle\Factory\MercadoPagoConfigFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[AutoconfigureTag('webhooks.handler')]
class MercadoPagoPaymentHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly MercadoPagoGatewayConfig $mercadoPagoGatewayConfig,
        private readonly MercadoPagoConfigFactory $mpConfigFactory,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        // O Mercado Pago envia notificações de vários tipos, filtramos pelo tópico de pagamento
        return $eventType === 'mercadopago.payment';
    }

    public function handle(mixed $event): Response
    {
        $resourceId = $event['data']['id'] ?? $event['id'] ?? null;

        if (!$resourceId) {
            // Log debug caso o ID do recurso não esteja presente
            $this->logger->debug('[MercadoPago Webhook] Notificação recebida sem ID de recurso.', [
                'event' => $event
            ]);
            return new Response('ID não encontrado', Response::HTTP_BAD_REQUEST);
        }

        try {
            $this->mpConfigFactory->configurePlatform();
            $paymentClient = new PaymentClient();

            // Busca o status em tempo real no MP
            $mpPayment = $paymentClient->get($resourceId, new RequestOptions(
                $this->mercadoPagoGatewayConfig->getAccessToken()
            ));

            // Localiza o pagamento local (External Reference costuma ser o nosso ID de pagamento)
            $payment = $this->paymentRepository->findOneBy([
                'id' => $mpPayment->external_reference,
                'gatewayName' => Gateway::MERCADOPAGO->value
            ]);

            if (!$payment) {
                // Log debug caso o pagamento não seja encontrado
                $this->logger->debug('[MercadoPago Webhook] Pagamento local não encontrado.', [
                    'resource_id' => $resourceId,
                    'external_reference' => $mpPayment->external_reference
                ]);
                return new Response('Pagamento local não encontrado', Response::HTTP_OK);
            }

            // Se já for final, não processamos novamente
            if ($payment->getStatus()->isFinal()) {
                $this->logger->debug('[MercadoPago Webhook] Status já finalizado.', [
                    'resource_id' => $resourceId,
                    'status' => $payment->getStatus()->value
                ]);
                return new Response('Status já finalizado', Response::HTTP_OK);
            }

            $newStatus = $this->mapStatus($mpPayment->status);
            $this->em->wrapInTransaction(function() use ($payment, $newStatus, $resourceId) {
                $oldStatus = $payment->getStatus();
                
                $payment->setStatus($newStatus);
                $eventClass = match ($newStatus) {
                    PaymentStatus::PAID     => PaymentApprovedEvent::class,
                    PaymentStatus::FAILED   => PaymentFailedEvent::class,
                    PaymentStatus::CANCELED => PaymentCanceledEvent::class,
                    PaymentStatus::EXPIRED  => PaymentExpiredEvent::class,
                    default => null,
                };

                if ($eventClass) {
                    $this->eventDispatcher->dispatch(new $eventClass(
                        Gateway::MERCADOPAGO,
                        (string) $resourceId,
                        $payment->getContextType(),
                        $oldStatus,
                        $newStatus,
                        $payment->getId()
                    ));
                }
            });

            return new Response('OK', Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('[MercadoPago Webhook] Erro ao processar pagamento.', [
                'resource_id' => $resourceId,
                'error' => $e->getMessage()
            ]);
            return new Response('Erro interno', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function mapStatus(string $mpStatus): PaymentStatus
    {
        return match($mpStatus) {
            'approved' => PaymentStatus::PAID,
            'rejected' => PaymentStatus::FAILED,
            'cancelled' => PaymentStatus::CANCELED,
            'expired' => PaymentStatus::EXPIRED,
            'in_process', 'pending' => PaymentStatus::PENDING,
            'refunded' => PaymentStatus::REFUNDED,
            default => PaymentStatus::PENDING
        };
    }
}