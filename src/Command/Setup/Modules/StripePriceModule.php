<?php

namespace App\Command\Setup\Modules;

use App\Bundles\PaymentBundle\Entity\Price as LocalPrice;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeEntitySyncService;
use App\Command\Setup\AbstractSetupModule;
use App\Command\Setup\Modules\Task\CreatePriceTask;
use App\Command\Setup\Modules\Task\ListPricesTask;
use App\Command\Setup\Modules\Task\SearchPriceTask;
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
class StripePriceModule extends AbstractSetupModule
{
    public function __construct(
        private readonly StripeEntitySyncService $stripeEntitySyncService,
        private readonly ListPricesTask $listTask,
        private readonly CreatePriceTask $createTask,
        private readonly SearchPriceTask $searchTask,
        private readonly UserConsoleLogger $userConsoleLogger,
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'stripe_price';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Preços';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $helper = $command->getHelper('question');
        $io->newLine();
        $io->section('💰 Gerenciamento de Preços Stripe');

        while (true) {
            $options = [
                '1' => '📋 Listar preços (Local)',
                '2' => '🆕 Criar preço',
                '3' => '🔍 Buscar/Gerenciar preço',
                '4' => '⬇️  Importar (pull) todos os preços do Stripe',
                '5' => '⬆️  Enviar (push) todos os preços locais para o Stripe',
                '6' => '⬅️  Voltar ao menu principal',
            ];

            $actionKey = ChoiceStringHelper::ask(
                $helper,
                $input,
                $output,
                'Escolha uma ação:',
                $options,
                '6' // padrão: voltar
            );

            match ($actionKey) {
                '1' => $this->listTask->run($io, $input, $output, $helper),
                '2' => $this->createTask->run($io, $input, $output, $helper, $userConsole),
                '3' => $this->searchTask->run($io, $input, $output, $helper),
                '4' => $this->pullAll($io, $userConsole),
                '5' => $this->pushAll($io, $userConsole),
                '6' => throw new ConsoleBackSignal(),
                default => $io->info('Opção inválida.'),
            };

            match ($actionKey) {
                '1' => $this->listTask->run($io, $input, $output, $helper), // Consulta - Não precisa de senha/log
                
                '2' => (
                    $this->confirmPassword($command, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->createTask->run($io, $input, $output, $helper, $userConsole) // OBRIGATÓRIO: Passar $userConsole para a Task
                    : $io->warning('Criação de Preço cancelada.')
                ),
                
                '3' => $this->searchTask->run($io, $input, $output, $helper), // Consulta/Gerenciamento (a gestão dentro da Task pode exigir senha)
                
                '4' => (
                    $this->confirmPassword($command, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->pullAll($io, $userConsole) // OBRIGATÓRIO: Passar $userConsole
                    : $io->warning('Importação de Preços cancelada.')
                ),
                
                '5' => (
                    $this->confirmPassword($command, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->pushAll($io, $userConsole) // OBRIGATÓRIO: Passar $userConsole
                    : $io->warning('Envio de Preços cancelado.')
                ),
                
                '6' => throw new ConsoleBackSignal(),
                default => $io->info('Opção inválida.'),
            };
        }
    }

    /**
     * Importa todos os preços do Stripe para o banco local.
     */
    private function pullAll(SymfonyStyle $io, UserConsole $userConsole): void
    {
        $io->section('⬇️ Importando todos os preços do Stripe...');
        try {
            // Obtendo o array de resultados detalhado
            $results = $this->stripeEntitySyncService->pullAll(LocalPrice::class);
            
            $successful = $results['total_successful'];
            $processed = $results['total_processed'];
            $failedCount = count($results['failed_ids']);

            if ($failedCount > 0) {
                // Feedback detalhado em caso de falhas
                $io->warning(sprintf(
                    '⚠️ Importação concluída. %d preço(s) processado(s). %d sucesso(s), mas %d falha(s) detectada(s).',
                    $processed,
                    $successful,
                    $failedCount
                ));
            } else {
                // Feedback simples de sucesso
                $io->success(sprintf('✅ Importação concluída! %d preço(s) importado(s) com sucesso.', $successful));
            }

            // LOG DE AUDITORIA (SUCESSO/PARCIAL)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PULL_PRICE', 
                sprintf('Importação de preços concluída. Processados: %d, Sucesso: %d, Falhas: %d.', $processed, $successful, $failedCount)
            ); 
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao importar preços: ' . $e->getMessage());

            // LOG DE AUDITORIA (FALHA FATAL)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PULL_PRICE_FAILURE', 
                sprintf('Erro fatal durante a importação de preços. Erro: %s', $e->getMessage())
            );
        }
    }

    /**
     * Envia todos os preços locais para o Stripe.
     */
    private function pushAll(SymfonyStyle $io, UserConsole $userConsole): void
    {
        $io->section('⬆️ Enviando todos os preços locais para o Stripe...');
        try {
            $synced = $this->stripeEntitySyncService->pushAll(LocalPrice::class);
            $io->success(sprintf('✅ PUSH concluído! %d preço(s) enviado(s) com sucesso!', count($synced)));
            // LOG DE AUDITORIA (SUCESSO)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PUSH_PRICE',
                sprintf('Envio de %d preços locais para o Stripe concluído.', count($synced))
            );
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao enviar preços: ' . $e->getMessage());
            // LOG DE AUDITORIA (FALHA FATAL)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PUSH_PRICE_FAILURE',
                sprintf('Erro fatal durante o envio de preços para o Stripe. Erro: %s', $e->getMessage())
            );
        }
    }
}
