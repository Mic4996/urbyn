<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentFailedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.payment_failed';
    }

    public function handle(mixed $event): Response
    {
        $intent = $event->data->object;
        // No PaymentIntent, o ID local costuma estar nos metadados que enviamos no checkout
        $paymentId = $intent->metadata->local_payment_id ?? null;

        $payment = $paymentId ? $this->paymentRepository->find($paymentId) : null;

        if ($payment && !$payment->getStatus()->isFinal()) {
            $oldStatus = $payment->getStatus();
            $payment->setStatus(PaymentStatus::FAILED);
            
            $this->em->flush();

            $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
                $payment->getId(),
                $payment->getContextType(),
                $oldStatus,
                PaymentStatus::FAILED,
                Gateway::STRIPE->value
            ));
        }

        return new Response('Falha processada.', Response::HTTP_OK);
    }
}