<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Factory\MercadoPagoConfigFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[AutoconfigureTag('webhooks.handler')]
class MercadoPagoPaymentHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly MercadoPagoGatewayConfig $mercadoPagoGatewayConfig,
        private readonly MercadoPagoConfigFactory $mpConfigFactory
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'mercadopago.payment';
    }

    public function handle(mixed $event): Response
    {
        $resourceId = $event['data']['id'] ?? $event['id'] ?? null;

        if (!$resourceId) {
            return new Response('ID não encontrado', Response::HTTP_BAD_REQUEST);
        }

        $this->mpConfigFactory->configurePlatform();
        $paymentClient = new PaymentClient();

        // Consulta o status real na API do Mercado Pago
        $mpPayment = $paymentClient->get($resourceId, new RequestOptions(
            $this->mercadoPagoGatewayConfig->getAccessToken()
        ));
        
        // Buscamos nosso pagamento local via external_reference
        $payment = $this->paymentRepository->findOneBy([
            'gatewayPaymentId' => $mpPayment->external_reference,
            'gatewayName' => 'mercadopago'
        ]);

        if ($payment) {
            $newStatus = $this->mapStatus($mpPayment->status);
            
            // Disparamos o evento atômico que o OrderPaymentProcessor já entende
            $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
                $payment->getId(),
                $payment->getContextType(),
                $payment->getStatus(),
                $newStatus,
                'mercadopago'
            ));
        }

        return new Response('OK', Response::HTTP_OK);
    }

    private function mapStatus(string $mpStatus): PaymentStatus
    {
        return match($mpStatus) {
            'approved' => PaymentStatus::PAID,
            'rejected' => PaymentStatus::FAILED,
            'cancelled', 'expired' => PaymentStatus::EXPIRED,
            default => PaymentStatus::PENDING
        };
    }
}