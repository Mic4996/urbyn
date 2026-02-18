<?php

namespace App\Bundles\PaymentBundle\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Event\PaymentFeeCollectionRequiredEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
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
        private readonly EntityManagerInterface $em,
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
            return new Response('Ignorado: local_payment_id ausente.', Response::HTTP_OK);
        }

        $payment = $this->paymentRepository->find($localPaymentId);

        if (!$payment || !$payment->requiresFeeCollection()) {
            return new Response('Ignorado: Coleta não necessária.', Response::HTTP_OK);
        }

        // Idempotência reforçada
        $status = $payment->getFeeCollectionStatus();
        if ($status === PaymentFeeCollectionStatus::COLLECTED || $status === PaymentFeeCollectionStatus::PENDING) {
             $this->logger->debug('[Stripe Webhook] Coleta já em andamento ou concluída, ignorando evento.', [
                'payment_id' => $payment->getId(),
                'current_fee_collection_status' => $status->value
             ]);
            return new Response('Ignorado: Já em processamento ou concluído.', Response::HTTP_OK);
        }

        if (!$payment->getGatewayTransactionId()) {
            $payment->setGatewayTransactionId($paymentIntent->id);
            $this->em->flush();
        }

        $this->dispatcher->dispatch(new PaymentFeeCollectionRequiredEvent(
            Gateway::STRIPE,
            $paymentIntent->id,
            $payment->getId()
        ));

        return new Response('Evento de coleta disparado.', Response::HTTP_OK);
    }
}