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
class PaymentIntentCanceledHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.canceled';
    }

    public function handle(mixed $event): Response
    {
        $intent = $event->data->object;
        $paymentId = $intent->metadata->local_payment_id ?? null;

        $payment = $paymentId ? $this->paymentRepository->find($paymentId) : null;

        if ($payment && !$payment->getStatus()->isFinal()) {
            $oldStatus = $payment->getStatus();
            $payment->setStatus(PaymentStatus::CANCELED);
            
            $this->em->flush();

            $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
                $payment->getId(),
                $payment->getContextType(),
                $oldStatus,
                PaymentStatus::CANCELED,
                Gateway::STRIPE->value
            ));
        }

        return new Response('Cancelamento processado.', Response::HTTP_OK);
    }
}