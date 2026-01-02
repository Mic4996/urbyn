<?php

namespace App\Bundles\Core\MessageHandler\Order;

use App\Bundles\Core\Message\Order\CleanupDraftsMessage;
use App\Bundles\Core\Service\Order\OrderCleanupService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class GlobalCleanupHandler
{
    public function __construct(
        private readonly OrderCleanupService $cleanupService,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(CleanupDraftsMessage $message): void
    {
        $this->logger->info('[Urbyn-Core] A iniciar limpeza global de rascunhos expirados...');
        
        $total = $this->cleanupService->cleanupAllExpiredDrafts(30);

        if ($total > 0) {
            $this->logger->notice("[Urbyn-Core] Limpeza concluída: $total pedidos removidos.");
        }
    }
}