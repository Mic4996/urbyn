<?php

namespace App\Bundles\Core\MessageHandler\Workspace;

use App\Bundles\Core\Message\Workspace\DeactivateWorkspaceMessage;
use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Bundles\Core\Validator\Workspace\Guard\WorkspaceStateGuard;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

#[AsMessageHandler]
class DeactivateWorkspaceHandler
{
    public function __construct(
        private WorkspaceProfileRepository $repository,
        private WorkspaceStateGuard $guard,
        private MessageBusInterface $bus,
        private LoggerInterface $logger
    ) {}

    public function __invoke(DeactivateWorkspaceMessage $message)
    {
        $workspace = $this->repository->find($message->getWorkspaceId());
        if (!$workspace || !$workspace->isActive()) return;

        try {
            // Tenta desativar forçadamente via Manager
            $this->guard->toggleState($workspace, false);
            
            $this->logger->info("Workspace {$workspace->getId()} desativado com sucesso pela assinatura.");
            
        } catch (\DomainException $e) {
            // Se caiu aqui, é porque existem pedidos pendentes ou validações de plugin
            if ($message->getRetryCount() < 5) {
                $this->logger->warning("Falha ao desativar Workspace {$workspace->getId()}. Tentando novamente em 1 hora.");
                
                // Reagenda com um atraso (Ex: 1 hora = 3600000ms)
                $this->bus->dispatch(
                    new DeactivateWorkspaceMessage($workspace->getId(), $message->getRetryCount() + 1),
                    [new DelayStamp(3600000)]
                );
            }
        }
    }
}