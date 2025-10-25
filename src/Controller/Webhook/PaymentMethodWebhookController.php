<?php

namespace App\Controller\Webhook;

use App\Service\Webhook\WebhookRegistry;
use App\Traits\StripeWebhookEventTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

#[Route('/stripe-webhook/payment-method', name: 'stripe_payment_method_webhook', methods: ['POST'])]
class PaymentMethodWebhookController extends AbstractController
{
    use StripeWebhookEventTrait;

    public function __invoke(
        Request $request, 
        ParameterBagInterface $parameterBag, 
        WebhookRegistry $webhookRegistry
        ): Response
    {
        $webhookSecret = $parameterBag->get('stripe.webhook_secret_payment_method');
        $event = $this->getStripeEvent($request, $webhookSecret);

        // Processa o evento
        return $webhookRegistry->processEvent($event);
    }
}