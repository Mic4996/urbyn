<?php

namespace App\Bundles\CoreBundle\MessageHandler\Order;

use App\Bundles\CoreBundle\Message\Order\CleanupDraftsMessage;
use App\Bundles\CoreBundle\Service\Order\OrderCleanupService;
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