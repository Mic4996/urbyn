<?php
/**
 * @deprecated file equivalent in Bundles/PaymentBundle/Traits;
 */
namespace App\Traits;

use Symfony\Component\HttpFoundation\Request;
use Stripe\Event;
use Stripe\Webhook;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;

trait StripeWebhookEventTrait
{
    /**
     * Obtém o evento do Stripe a partir da solicitação.
     *
     * @param Request $request A solicitação HTTP.
     * @param string $webhookSecret O segredo do webhook.
     * @return Event O evento do Stripe.
     *
     * @throws RuntimeException Se o payload ou a assinatura forem inválidos.
     */
    protected function getStripeEvent(Request $request, string $webhookSecret): Event
    {
        $payload = $request->getContent();
        $sigHeader = $request->headers->get('stripe-signature');

        try {
            return Webhook::constructEvent($payload, $sigHeader, $webhookSecret);
        } catch (\UnexpectedValueException | SignatureVerificationException $e) {
            throw new RuntimeException('Invalid Stripe payload or signature', 400, $e);
        }
    }
}
