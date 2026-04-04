<?php

namespace App\Bundles\PaymentBundle\Webhook\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Message\SyncMercadoPagoPaymentMessage;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

#[AutoconfigureTag('webhooks.handler')]
class MercadoPagoPaymentHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly MercadoPagoPaymentService $mpPaymentService,
        private readonly MercadoPagoGatewayConfig $mpConfig,
        private readonly LoggerInterface $checkoutLogger,
    ) {}

    public function supports(string $eventType): bool
    {
        // O Mercado Pago envia notificações de vários tipos, filtramos pelo tópico de pagamento
        return $eventType === 'mercadopago.payment';
    }

    public function handle(mixed $event): Response
    {
        $this->checkoutLogger->info('[MP Webhook] Notificação recebida', ['payload' => $event]);
        $resourceId = $event['data']['id'] ?? $event['id'] ?? null;

        if (!$resourceId) {
            $this->checkoutLogger->debug('[MP Webhook] Notificação ignorada: ID ausente.', ['payload' => $event]);
            return new Response('ID não encontrado', Response::HTTP_OK);
        }

        // Obter pagamento na api
       $payment = $this->mpPaymentService->fetchPaymentById($resourceId, $this->mpConfig->getAccessToken());
       if (!$payment) {
           $this->checkoutLogger->info('[MP Webhook] Pagamento não encontrado no Mercado Pago.', ['id' => $resourceId]);
           return new Response('OK', Response::HTTP_OK);
       }

       if (!$payment->external_reference) {
           $this->checkoutLogger->info('[MP Webhook] Pagamento não possui referência externa .', ['id' => $resourceId]);
           return new Response('OK', Response::HTTP_OK);
       }
       
        // Despacha para o Worker
        $this->bus->dispatch(new SyncMercadoPagoPaymentMessage(
            $payment->external_reference,
            (string) $resourceId
        ));

        return new Response('OK', Response::HTTP_OK);
    }
}