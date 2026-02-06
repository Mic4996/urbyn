<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Event\PaymentFeeCollectionRequiredEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Psr\Log\LoggerInterface;
use Stripe\PaymentIntent;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentSucceededHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.succeeded';
    }

    public function handle(mixed $event): Response
    {
        /** @var PaymentIntent $paymentIntent */
        $paymentIntent = $event->data->object;
        $localPaymentId = $paymentIntent->metadata->local_payment_id ?? null;

        if (!$localPaymentId) {
            return new Response('Ignorado: local_payment_id não encontrado.', Response::HTTP_OK);
        }

        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);

        if (!$payment || !$payment->requiresFeeCollection()) {
            return new Response('Ignorado: Coleta não necessária.', Response::HTTP_OK);
        }

        // Verificação de status para evitar duplicidade
        if (in_array($payment->getFeeCollectionStatus(), [PaymentFeeCollectionStatus::COLLECTED, PaymentFeeCollectionStatus::NOT_APPLICABLE])) {
            return new Response('Ignorado: Já coletado.', Response::HTTP_OK);
        }

        // Logging e despacho do evento
        $this->logger->debug('[Stripe Webhook] Disparando evento de coleta de taxas.', [
            'payment_intent_id' => $paymentIntent->id,
            'local_payment_id' => $localPaymentId
        ]);

        $this->dispatcher->dispatch(new PaymentFeeCollectionRequiredEvent(
            Gateway::STRIPE,
            $paymentIntent->id,
            $payment->getContextType(),
            $payment->getStatus(),
            $payment->getStatus(), // O status financeiro mudou, o de negócio permanece
            $payment->getId()
        ));

        return new Response('Evento de coleta de taxas disparado.', Response::HTTP_OK);
    }
}