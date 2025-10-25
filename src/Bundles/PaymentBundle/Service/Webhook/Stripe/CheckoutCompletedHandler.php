<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\PaymentService;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutCompletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly PaymentService $paymentService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'checkout.session.completed';
    }

    public function handle(object $event): Response
    {
        /** @var Event $event */
        $session = $event->data->object;

        $this->logger->info('[CheckoutCompletedHandler] Evento Stripe checkout.session.completed recebido', [
            'session_id' => $session->id,
            'payment_status' => $session->payment_status ?? 'unknown',
            'customer_email' => $session->customer_email ?? null,
            'amount_total' => $session->amount_total ?? null,
        ]);

        try {
            // Localiza o pagamento criado via checkout
            $payment = $this->paymentService->findByGatewayPaymentId('cs_test_b1BRTALC6JUzaLWLuSnrYHDJhRPuGVMNblWQCgdbsLIzjpCP7P46gilVzf'/* $session->id */);

            if (!$payment) {
                $this->logger->warning('[CheckoutCompletedHandler] Pagamento não encontrado para sessão Stripe', [
                    'session_id' => $session->id,
                ]);
                return new Response('Pagamento não encontrado', Response::HTTP_NOT_FOUND);
            }
            $contextType = $payment->getContextType();

            switch ($session->payment_status) {
                case 'paid':
                    $this->paymentService->markAsPaid($payment, $contextType, ['session_id' => $session->id]);
                    break;

                case 'unpaid':
                case 'pending':
                    $this->paymentService->markAsPending($payment, $contextType, ['session_id' => $session->id]);
                    break;

                case 'no_payment_required':
                    $this->paymentService->markAsNoPaymentRequired($payment, $contextType, ['session_id' => $session->id]);
                    break;

                default:
                    $this->paymentService->markAsProcessing($payment, $contextType, ['session_id' => $session->id]);
            }

            return new Response('OK', Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('[CheckoutCompletedHandler] Erro ao processar checkout.session.completed', [
                'error' => $e->getMessage(),
                'session_id' => $session->id,
            ]);

            return new Response('Erro interno', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
