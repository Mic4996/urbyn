<?php

namespace App\Command\Setup\Modules;

use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeEntitySyncService;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Command\Setup\AbstractSetupModule;
use App\Command\Setup\Modules\Task\CreateProductTask;
use App\Command\Setup\Modules\Task\ListProductsTask;
use App\Command\Setup\Modules\Task\SearchProductTask;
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
class StripeProductModule extends AbstractSetupModule
{
    public function __construct(
        private readonly StripeEntitySyncService $stripeEntitySyncService,
        private readonly ListProductsTask $listTask,
        private readonly CreateProductTask $createTask,
        private readonly SearchProductTask $searchTask,
        private readonly UserConsoleLogger $userConsoleLogger,
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'stripe_product';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Produtos';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $helper = $command->getHelper('question');
        $io->newLine();
        $io->section('📦 Gerenciamento de Produtos Stripe');

        while (true) {
            $options = [
                '1' => '📋 Listar produtos (Local)',
                '2' => '🆕 Criar produto',
                '3' => '🔍 Buscar/Gerenciar produto',
                '4' => '⬇️  Importar (pull) todos os produtos do Stripe',
                '5' => '⬆️  Enviar (push) todos os produtos para o Stripe',
                '6' => '⬅️  Voltar ao menu principal',
            ];
            
            $actionKey = ChoiceStringHelper::ask(
                $helper,
                $input,
                $output,
                'Escolha uma ação:',
                $options,
                '6' // Padrão: Voltar
            );

            match ($actionKey) {
                '1' => $this->listTask->run(
                    $io, $input, $output, $helper
                ), // Consulta - Não precisa de senha/log
                
                '2' => (
                    $this->confirmPassword($command, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->createTask->run($io, $input, $output, $helper, $userConsole)
                    : $io->warning('Criação de Produto cancelada.')
                ),
                
                '3' => $this->searchTask->run(
                    $io, $input, $output, $helper
                ), // Consulta/Gerenciamento
                
                '4' => (
                    $this->confirmPassword($command, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->pullAll($io, $userConsole)
                    : $io->warning('Importação de Produtos cancelada.')
                ),
                
                '5' => (
                    $this->confirmPassword($command, $io, $input, $output, $userConsole, $this->userConsoleLogger)
                    ? $this->pushAll($io, $userConsole)
                    : $io->warning('Envio de Produtos cancelado.')
                ),
                
                '6' => throw new ConsoleBackSignal(),
                default => $io->info('Opção inválida.'),
            };
        }
    }

    /**
     * Importa todos os produtos do Stripe para o banco de dados local
     */
    private function pullAll(SymfonyStyle $io, UserConsole $userConsole): void 
    {
        $io->section('⬇️  Importando todos os produtos do Stripe...');
        try {
            $results = $this->stripeEntitySyncService->pullAll(LocalProduct::class);
            
            $successful = $results['total_successful'];
            $processed = $results['total_processed'];
            $failedCount = count($results['failed_ids']);

            if ($failedCount > 0) {
                $io->warning(sprintf(
                    '⚠️ Importação concluída. %d produto(s) processado(s). %d sucesso(s), mas %d falha(s) detectada(s).',
                    $processed,
                    $successful,
                    $failedCount
                ));
            } else {
                $io->success(sprintf('✅ Importação concluída! %d produto(s) importado(s) com sucesso.', $successful));
            }
            
            // LOG DE AUDITORIA (SUCESSO/PARCIAL)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PULL_PRODUCT', 
                sprintf('Importação de produtos concluída. Processados: %d, Sucesso: %d, Falhas: %d.', $processed, $successful, $failedCount)
            );
            
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao importar produtos: ' . $e->getMessage());
            
            // LOG DE AUDITORIA (FALHA FATAL)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PULL_PRODUCT_FAILURE', 
                sprintf('Erro fatal durante a importação de produtos. Erro: %s', $e->getMessage())
            );
        }
    }

    /**
     * Envia todos os produtos locais para o Stripe
     */
    private function pushAll(SymfonyStyle $io, UserConsole $userConsole): void 
    {
        $io->section('⬆️  Enviando todos os produtos locais para o Stripe...');
        try {
            $synced = $this->stripeEntitySyncService->pushAll(LocalProduct::class);
            $io->success(sprintf('✅ PUSH concluído! %d produtos enviados com sucesso!', count($synced)));
            
            // LOG DE AUDITORIA (SUCESSO)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PUSH_PRODUCT',
                sprintf('Envio de %d produtos locais para o Stripe concluído.', count($synced))
            );
            
        } catch (\Throwable $e) {
            $io->error('Erro ao enviar produtos: ' . $e->getMessage());
            
            // LOG DE AUDITORIA (FALHA FATAL)
            $this->userConsoleLogger->log(
                $userConsole,
                'STRIPE_SYNC_PUSH_PRODUCT_FAILURE',
                sprintf('Erro fatal durante o envio de produtos para o Stripe. Erro: %s', $e->getMessage())
            );
        }
    }
}