<?php

namespace App\Bundles\Workspace\Commercial\Service;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Bundles\Core\Event\Workspace\WorkspaceProfilePreDeleteEvent;
use App\Bundles\Core\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class ProfileService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly NotificationRepository $notificationRepository
    ) {}

    public function delete(CommercialAccount $account): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($account) {

            $this->dispatcher->dispatch(
                new WorkspaceProfilePreDeleteEvent($account),
                WorkspaceProfilePreDeleteEvent::NAME
            );

            // Limpa as notificações vinculadas a este Workspace
            $this->notificationRepository->deleteByOwner(
                Notification::OWNER_WORKSPACE, 
                $account->getId()
            );
            
            // As relações com 'orphanRemoval: true' (Contact, Address) serão limpas aqui
            $em->remove($account);
            $em->flush();
        });
    }
}