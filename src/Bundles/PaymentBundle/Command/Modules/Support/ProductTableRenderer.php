<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Support;

use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;

class ProductTableRenderer
{
    public function renderLocal(OutputInterface $output, iterable $products): void
    {
        $table = new Table($output);
        $table->setHeaders([
            'ID Local / Stripe ID',
            'Nome',
            'Ativo',
            'Tipo',
            'Descrição',
            'Sync Status',
            'Sync Direção',
            'Última Sync',
            'Sync Hash'
        ]);

        foreach ($products as $p) {
            $statusEmoji = match ($p->getSyncStatus()->value) {
                'synced' => '✅',
                'failed' => '❌',
                'local_only' => '🟡',
                default => '⚪',
            };
            $ids = sprintf(
                "Local: %d\nStripe: %s",
                $p->getId(),
                $p->getStripeId() ?? '—'
            );
            $table->addRow([
                $ids,
                $p->getName(),
                $p->isActive() ? '✅' : '❌',
                strtoupper($p->getMetadata()['profile_type'] ?? '—'),
                $p->getDescription() ?? '—',
                $statusEmoji . ' ' . strtoupper($p->getSyncStatus()->value),
                $p->getLastSyncDirection()?->value ?? '—',
                $p->getSyncedAt()?->format('d/m/Y H:i') ?? '—',
                substr($p->getLastSyncHash() ?? '—', 0, 8),
            ]);
        }

        $table->render();
    }
}
