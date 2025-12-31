<?php

namespace App\Bundles\CoreBundle\Service\Order;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use App\Event\Order\OrderCanceledEvent;
use App\Repository\AbstractOrderRepository;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class OrderCleanupService
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LoggerInterface $logger
    ) {}

    public function cleanupAllExpiredDrafts(int $minutes = 30): int
    {
        $expirationDate = new \DateTimeImmutable("-{$minutes} minutes");
        // Busca rascunhos de QUALQUER tipo (Booking, Shop, etc)
        $expiredOrders = $this->orderRepository->findExpiredDrafts($expirationDate);
        $count = 0;

        foreach ($expiredOrders as $order) {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order) {
                // Identificamos o contexto pelo tipo da entidade ou discriminator
                $context = $order->getPluginType(); // Assumindo que AbstractOrder tem esse método

                // Disparamos o cancelamento genérico
                // O Subscriber de cada plugin (ex: BookingOrderLifecycleSubscriber) 
                // ouvirá esse evento e decidirá se precisa devolver estoque.
                $this->eventDispatcher->dispatch(
                    new OrderCanceledEvent($order, $order->getStatus(), 'System Cleanup', $context),
                    OrderCanceledEvent::NAME
                );

                // Remoção física após os plugins processarem a devolução de estoque
                $em->remove($order);
            });
            $count++;
        }

        return $count;
    }
}