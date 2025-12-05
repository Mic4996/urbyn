<?php

namespace App\Bundles\PaymentBundle\Command\Modules;

use App\Bundles\PaymentBundle\Command\Modules\Task\EntitlementCreateTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\EntitlementHealthCheckTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\EntitlementListTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\EntitlementSearchTask;
use App\Bundles\PaymentBundle\Command\StripeSetupModuleInterface;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeEntitySyncService;
use App\Console\Navigation\ConsoleBackSignal;
use App\Helper\Console\ChoiceStringHelper;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('stripe.setup.module')]
class StripeEntitlementModule implements StripeSetupModuleInterface
{
    public function __construct(
        private readonly EntitlementListTask $listTask,
        private readonly EntitlementCreateTask $createTask,
        private readonly EntitlementSearchTask $searchTask,
        private readonly EntitlementHealthCheckTask $healthCheckTask,
        private readonly StripeEntitySyncService $stripeEntitySyncService,
    ) {}

    public function getModuleName(): string
    {
        return 'stripe_entitlement';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Entitlements';
    }
    
    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output): void
    {
        $helper = $command->getHelper('question');

        $io->newLine();
        $io->section('⚙️ Gerenciamento de Entitlements');

        while (true) {
            $choices = [
                '0' => '📋 Listar entitlements (Local)',
                '1' => '🆕 Criar entitlement',
                '2' => '🔍 Buscar/Gerenciar entitlement',
                '3' => '⬇️  Importar (pull) todos do Stripe',
                '4' => '⬆️  Enviar (push) todos para o Stripe',
                '5' => '❤️  Verificar saúde dos entitlements',
                '6' => '⬅️  Voltar',
            ];

            $action = ChoiceStringHelper::ask(
                $helper,
                $input,
                $output,
                'Selecione uma ação:',
                $choices,
                '6'
            );

            match ($action) {
                '0' => $this->listTask->run($io, $input, $output, $helper),
                '1' => $this->createTask->run($io, $input, $output, $helper),
                '2' => $this->searchTask->run($io, $input, $output, $helper),
                '3' => $this->pullAll($io),
                '4' => $this->pushAll($io),
                '5' => $this->healthCheckTask->run($io, $input, $output, $helper),
                '6' => throw new ConsoleBackSignal(),
                default => $io->warning('Opção inválida.')
            };
        }
    }

    /**
     * Importa todos os entitlements do Stripe para o banco de dados local.
     */
    private function pullAll(SymfonyStyle $io): void
    {
        $io->section('⬇️  Importando todos os entitlements ativos do Stripe...');
        try {
            $results = $this->stripeEntitySyncService->pullAll(Entitlement::class);
            
            $successful = $results['total_successful'];
            $processed = $results['total_processed'];
            $failedCount = count($results['failed_ids']);
            
            // Mensagem de sucesso principal
            $io->success(sprintf('✅ Sincronização concluída! %d Entitlements processados.', $processed));
            
            // Adiciona detalhes de falha, se houver
            if ($failedCount > 0) {
                $io->warning(sprintf(
                    '⚠️ Atenção: %d Entitlements falharam na persistência (Sucesso: %d / Processados: %d). Verifique o log para detalhes.', 
                    $failedCount,
                    $successful,
                    $processed
                ));
            } else {
                // Se tudo correu bem, exibe a contagem de sucesso (que será igual a processado)
                $io->text(sprintf('Todos os %d Entitlements foram importados com sucesso.', $successful));
            }
            
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao importar entitlements: ' . $e->getMessage());
        }
    }

    /**
     * Envia todos os entitlements locais para o Stripe.
     */
    private function pushAll(SymfonyStyle $io): void
    {
        $io->section('⬆️  Enviando todos os entitlements locais para o Stripe...');
        try {
            $synced = $this->stripeEntitySyncService->pushAll(Entitlement::class);
            $io->success(sprintf('%d entitlements enviados com sucesso!', count($synced)));
        } catch (\Throwable $e) {
            $io->error('Erro ao enviar entitlements: ' . $e->getMessage());
        }
    }
    
}
