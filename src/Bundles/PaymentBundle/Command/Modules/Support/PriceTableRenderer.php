<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Support;

use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;

class PriceTableRenderer
{
    public function render(OutputInterface $output, array $prices): void
    {
        $table = new Table($output);
        $table->setHeaders([
            'IDs (Local / Stripe / Nickname)',
            'Valor / Intervalo',
            'Ativo',
            'Status Sincronização',
            'Hash',
        ]);

        foreach ($prices as $p) {
            
            // CONSOLIDAÇÃO DE IDs
            $ids = sprintf(
                "Local: %d\nStripe: %s\nNickname: %s",
                $p->getId(),
                $p->getStripeId() ?? '—',
                $p->getNickname() ?? '—'
            );

            $amountFormatted = number_format($p->getUnitAmount() / 100, 2, ',', '.');
            $interval = $p->getRecurring() ? " / {$p->getRecurring()->getIntervalType()->value}" : '';
            
            // CONSOLIDAÇÃO DE VALOR E INTERVALO
            $valueDesc = sprintf(
                '%s %s%s',
                strtoupper($p->getCurrency()),
                $amountFormatted,
                $interval
            );
            
            // CONSOLIDAÇÃO DE STATUS
            $statusEmoji = match ($p->getSyncStatus()->value ?? null) {
                'synced' => '✅',
                'failed' => '❌',
                'local_only' => '🟡',
                default => '⚪',
            };
            $syncStatus = $statusEmoji . ' ' . strtoupper($p->getSyncStatus()->value);

            $syncInfo = sprintf(
                "Status: %s\nDireção: %s - %s",
                $syncStatus,
                $p->getLastSyncDirection()?->value ?? '—',
                $p->getSyncedAt()?->format('d/m/Y H:i') ?? '—'
            );

            $table->addRow([
                $ids,
                $valueDesc,
                $p->isActive() ? '✅' : '❌',
                $syncInfo,
                substr($p->getLastSyncHash() ?? '—', 0, 8),
            ]);
        }

        $table->render();
    }
}