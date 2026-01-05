<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Event;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutSessionExpiredHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'checkout.session.expired';
    }

    public function handle(mixed $event): Response
    {
        $session = $event->data->object;
        $paymentId = $session->client_reference_id;

        $payment = $this->paymentRepository->find($paymentId);

        if ($payment && !$payment->isPaid()) {
            $oldStatus = $payment->getStatus();
            $payment->setStatus(PaymentStatus::EXPIRED);
            
            $this->em->flush();

            $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
                $payment->getId(),
                $payment->getContextType(),
                $oldStatus,
                PaymentStatus::EXPIRED,
                Gateway::STRIPE->getLabel()
            ));
        }

        return new Response('Expiração processada.', Response::HTTP_OK);
    }
}