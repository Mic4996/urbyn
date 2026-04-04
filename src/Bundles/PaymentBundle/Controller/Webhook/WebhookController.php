<?php

namespace App\Bundles\PaymentBundle\Controller\Webhook;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Traits\MercadoPagoWebhookTrait;
use App\Bundles\PaymentBundle\Webhook\Registry\WebhookRegistry;
use App\Bundles\PaymentBundle\Traits\StripeWebhookEventTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class WebhookController extends AbstractController
{
    use StripeWebhookEventTrait;
    use MercadoPagoWebhookTrait;

    public function __construct(
        private readonly StripeGatewayConfig $stripeConfig,
        private readonly MercadoPagoGatewayConfig $mercadoPagoConfig,
        private readonly LoggerInterface $checkoutLogger,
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
            $this->checkoutLogger->error('[PaymentWebhookController] Erro ao processar webhook de pagamento', [
                'gateway' => $gateway,
                'error' => $e->getMessage(),
            ]);

            return new Response('Erro interno ao processar webhook', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function handleMercadoPagoWebhook(Request $request, WebhookRegistry $webhookRegistry): Response
    {
        try {
            // Validar a assinatura ANTES de qualquer log ou processamento
            $this->validateMercadoPagoSignature($request, $this->mercadoPagoConfig->getWebhookSecret());

            $data = json_decode($request->getContent(), true) ?? $request->query->all();

            $this->checkoutLogger->info('[PaymentWebhookController] Webhook do Mercado Pago validado e recebido', [
                'data' => $data,
            ]);

            return $webhookRegistry->processMercadoPagoEvent($data);
            
        } catch (RuntimeException $e) {
            $this->checkoutLogger->warning('[PaymentWebhookController] Assinatura do Mercado Pago inválida', [
                'error' => $e->getMessage()
            ]);
            return new Response('Unauthorized', Response::HTTP_UNAUTHORIZED);
        }
    }

    private function handleStripeWebhook(Request $request, WebhookRegistry $webhookRegistry): Response
    {
        $event = $this->getStripeEvent($request, $this->stripeConfig->getWebhookSecret());

        $this->checkoutLogger->info('[PaymentWebhookController] Webhook de pagamento do Stripe recebido', [
            'event_type' => $event->type,
            'event_id'   => $event->id,
        ]);

        return $webhookRegistry->processStripeEvent($event);
    }

    private function unknownGatewayResponse(string $gateway): Response
    {
        $this->checkoutLogger->warning('[PaymentWebhookController] Tentativa de webhook de gateway desconhecido', [
            'gateway' => $gateway,
        ]);

        return new Response(sprintf('Gateway "%s" não suportado', $gateway), Response::HTTP_BAD_REQUEST);
    }
}
