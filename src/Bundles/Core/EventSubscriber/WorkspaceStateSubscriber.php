<?php

namespace App\Bundles\Core\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Event\Workspace\WorkspaceStateChangedEvent;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Psr\Log\LoggerInterface;

class WorkspaceStateSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly LoggerInterface $logger,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkspaceStateChangedEvent::NAME => 'onWorkspaceStateChanged',
        ];
    }

    public function onWorkspaceStateChanged(WorkspaceStateChangedEvent $event): void
    {
        $workspaceId = $event->getWorkspaceId();
        $isActive = $event->isActive();
        $reason = $event->getReason();
        $workspaceName = $event->getWorkspaceName();
        
        // Log da alteração
        $this->logger->info("Estado do Workspace #{$workspaceId} alterado para: " . ($isActive ? 'Ativo' : 'Inativo'), [
            'reason' => $reason
        ]);

        // Se foi desativado e existe uma razão, notifica o usuário proprietário
        if (!$isActive && !empty($reason) && !empty($workspaceName)) {
            $url = $this->urlResolver->resolveRoute('address.index');
            $this->notificationService->notifyWorkspace(
                $workspaceId,
                sprintf('%s Desativado', $workspaceName),
                $reason,
                Notification::TYPE_WARNING,
                $url
            );
        }
    }
}