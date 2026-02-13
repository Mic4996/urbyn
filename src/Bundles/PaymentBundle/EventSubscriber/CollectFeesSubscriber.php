<?php

namespace App\Bundles\PaymentBundle\EventSubscriber;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Event\PaymentFeeCollectionRequiredEvent;
use App\Bundles\PaymentBundle\Message\CollectStripeFeesMessage;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

class CollectFeesSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly MessageBusInterface $bus
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PaymentFeeCollectionRequiredEvent::class => 'onFeeCollectionRequired',
        ];
    }

    public function onFeeCollectionRequired(PaymentFeeCollectionRequiredEvent $event): void
    {
        if ($event->getGateway() === Gateway::STRIPE) {
            $this->bus->dispatch(
                new CollectStripeFeesMessage($event->getGatewayId()),
                [new DelayStamp(10000)]
            );
        }
    }
}