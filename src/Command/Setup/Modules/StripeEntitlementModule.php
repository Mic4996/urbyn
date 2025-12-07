<?php

namespace App\Command\Setup\Modules;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeEntitySyncService;
use App\Command\Setup\AbstractSetupModule;
use App\Command\Setup\Modules\Task\EntitlementCreateTask;
use App\Command\Setup\Modules\Task\EntitlementHealthCheckTask;
use App\Command\Setup\Modules\Task\EntitlementListTask;
use App\Command\Setup\Modules\Task\EntitlementSearchTask;
use App\Console\Navigation\ConsoleBackSignal;
use App\Entity\UserConsole;
use App\Helper\Console\ChoiceStringHelper;
use App\Provider\AppProvider;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class StripeEntitlementModule extends AbstractSetupModule
{
    public function __construct(
        private readonly EntitlementListTask $listTask,
        private readonly EntitlementCreateTask $createTask,
        private readonly EntitlementSearchTask $searchTask,
        private readonly EntitlementHealthCheckTask $healthCheckTask,
        private readonly StripeEntitySyncService $stripeEntitySyncService,
        private readonly UserConsoleLogger $userConsoleLogger,
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'stripe_entitlement';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Entitlements';
    }
    
    public function execute(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $helper = $parentCommand->getHelper('question');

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
                '0' => $this->listTask->run($io, $input, $output, $helper), // Listar não precisa de senha
                '1' => (
                    $this->confirmPassword($parentCommand, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->createTask->run($io, $input, $output, $helper, $userConsole)
                    : $io->warning('Criação cancelada.')
                ),
                '2' => $this->searchTask->run($io, $input, $output, $helper), // Buscar/Gerenciar não precisa de senha
                '3' => (
                    $this->confirmPassword($parentCommand, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->pullAll($io, $userConsole)
                    : $io->warning('Importação cancelada.')
                ),
                '4' => (
                    $this->confirmPassword($parentCommand, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->pushAll($io, $userConsole)
                    : $io->warning('Envio cancelado.')
                ),
                '5' => (
                    $this->confirmPassword($parentCommand, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->healthCheckTask->run($io, $input, $output, $helper)
                    : $io->warning('Verificação cancelada.')
                ),
                '6' => throw new ConsoleBackSignal(),
                default => $io->warning('Opção inválida.')
            };
        }
    }

    /**
     * Importa todos os entitlements do Stripe para o banco de dados local.
     */
    private function pullAll(SymfonyStyle $io, UserConsole $userConsole): void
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

            // LOG DE AUDITORIA
            $this->userConsoleLogger->log(
                $userConsole, 
                'STRIPE_SYNC_PULL_ENTITLEMENT', 
                sprintf('Importados %d entitlements do Stripe (Sucesso: %d, Falha: %d).', $processed, $successful, $failedCount)
            );
            
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao importar entitlements: ' . $e->getMessage());
            // LOG DE FALHA: Registra o erro fatal na importação
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PULL_FAILURE',
                sprintf('Erro fatal na importação de entitlements. Erro: %s', $e->getMessage())
            );
        }
    }

    /**
     * Envia todos os entitlements locais para o Stripe.
     */
    private function pushAll(SymfonyStyle $io, UserConsole $userConsole): void
    {
        $io->section('⬆️  Enviando todos os entitlements locais para o Stripe...');
        try {
            $synced = $this->stripeEntitySyncService->pushAll(Entitlement::class);
            $io->success(sprintf('%d entitlements enviados com sucesso!', count($synced)));

            // LOG DE AUDITORIA
            $this->userConsoleLogger->log(
                $userConsole, 
                'STRIPE_SYNC_PUSH_ENTITLEMENT', 
                sprintf('Enviados %d entitlements locais para o Stripe.', count($synced))
            );
        } catch (\Throwable $e) {
            $io->error('Erro ao enviar entitlements: ' . $e->getMessage());

            // LOG DE AUDITORIA (FALHA)
            $this->userConsoleLogger->log(
                $userConsole, 
                'STRIPE_SYNC_PUSH_FAILURE',
                sprintf('Erro fatal ao enviar entitlements para o Stripe. Erro: %s', $e->getMessage())
            );
        }
    }
    
}
