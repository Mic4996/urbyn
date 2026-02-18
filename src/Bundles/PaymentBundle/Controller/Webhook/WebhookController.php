<?php

namespace App\Bundles\PaymentBundle\Controller\Webhook;

use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Webhook\Registry\WebhookRegistry;
use App\Bundles\PaymentBundle\Traits\StripeWebhookEventTrait;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class WebhookController extends AbstractController
{
    use StripeWebhookEventTrait;

    public function __construct(
        private readonly StripeGatewayConfig $stripeConfig,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/{gateway}', name: 'receive', methods: ['POST'])]
    public function __invoke(string $gateway, Request $request, WebhookRegistry $webhookRegistry): Response
    {
        try {
            return match ($gateway) {
                Gateway::STRIPE->value => $this->handleStripeWebhook($request, $webhookRegistry),
                Gateway::MERCADOPAGO->value => $this->handleMercadoPagoWebhook($request, $webhookRegistry),
                default => $this->unknownGatewayResponse($gateway),
            };
        } catch (\Throwable $e) {
            $this->logger->error('[PaymentWebhookController] Erro ao processar webhook de pagamento', [
                'gateway' => $gateway,
                'error' => $e->getMessage(),
            ]);

            return new Response('Erro interno ao processar webhook', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function handleMercadoPagoWebhook(Request $request, WebhookRegistry $webhookRegistry): Response
    {
        // O Mercado Pago envia notificações de diferentes tipos (payment, plan, etc)
        // Pegamos os dados do body ou query params conforme o SDK
        $data = json_decode($request->getContent(), true) ?? $request->query->all();

        $this->logger->info('[PaymentWebhookController] Webhook do Mercado Pago recebido', [
            'data' => $data,
        ]);

        return $webhookRegistry->processMercadoPagoEvent($data);
    }

    private function handleStripeWebhook(Request $request, WebhookRegistry $webhookRegistry): Response
    {
        $event = $this->getStripeEvent($request, $this->stripeConfig->getWebhookSecret());

        $this->logger->info('[PaymentWebhookController] Webhook de pagamento do Stripe recebido', [
            'event_type' => $event->type,
            'event_id'   => $event->id,
        ]);

        return $webhookRegistry->processStripeEvent($event);
    }

    private function unknownGatewayResponse(string $gateway): Response
    {
        $this->logger->warning('[PaymentWebhookController] Tentativa de webhook de gateway desconhecido', [
            'gateway' => $gateway,
        ]);

        return new Response(sprintf('Gateway "%s" não suportado', $gateway), Response::HTTP_BAD_REQUEST);
    }
}
