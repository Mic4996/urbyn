<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Support;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;

class EntitlementTableRenderer
{
    /**
     * Renderiza uma tabela de entitlements no console.
     * * @param OutputInterface $output Interface de saída do console.
     * @param array<Entitlement> $entitlements Lista de entitlements para renderizar.
     */
    public function render(OutputInterface $output, array $entitlements): void
    {
        $table = new Table($output);

        // Headers reduzidos e combinados
        $table->setHeaders([
            'IDs (Local / Stripe / Lookup Key)',
            'Nome',
            'Tipo',
            'Valor',
            'Ativo',
            'Sincronização', // Combina Status e Direção
        ]);

        foreach ($entitlements as $e) {
            
            // Combina ID Local, Stripe ID e Lookup Key
            $ids = sprintf(
                "Local: %d\nStripe: %s\nLookup Key: %s",
                $e->getId(),
                $e->getStripeId() ?? '—',
                $e->getLookupKey() ?? '—'
            );

            // Combina Status e Direção de Sincronização
            $syncStatus = $e->getSyncStatus() ? $e->getSyncStatus()->value : '—';
            $syncDirection = $e->getLastSyncDirection() ? $e->getLastSyncDirection()->value : '—';
            
            $syncInfo = sprintf(
                "Status: %s\nDireção: %s",
                $syncStatus,
                $syncDirection
            );

            $table->addRow([
                $ids,
                $e->getName(),
                $e->getType()->value,
                // Usando JSON_UNESCAPED_UNICODE para melhor visualização de caracteres especiais
                json_encode($e->getValue(), JSON_UNESCAPED_UNICODE) ?? '—', 
                $e->isActive() ? '✅' : '❌',
                $syncInfo,
            ]);
        }

        $table->render();
    }
}