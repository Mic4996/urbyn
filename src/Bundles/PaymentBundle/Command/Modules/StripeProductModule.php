<?php

namespace App\Bundles\PaymentBundle\Command\Modules;

use App\Bundles\PaymentBundle\Command\Modules\Task\CreateProductTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\ListProductsTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\SearchProductTask;
use App\Bundles\PaymentBundle\Command\StripeSetupModuleInterface;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeEntitySyncService;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Console\Navigation\ConsoleBackSignal;
use App\Helper\Console\ChoiceStringHelper;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('stripe.setup.module')]
class StripeProductModule implements StripeSetupModuleInterface
{
    public function __construct(
        private readonly StripeEntitySyncService $stripeEntitySyncService,
        private readonly ListProductsTask $listTask,
        private readonly CreateProductTask $createTask,
        private readonly SearchProductTask $searchTask,
    ) {}

    public function getModuleName(): string
    {
        return 'stripe_product';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Produtos';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output): void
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
                ),
                '2' => $this->createTask->run(
                    $io, $input, $output, $helper
                ),
                '3' => $this->searchTask->run(
                    $io, $input, $output, $helper
                ),
                '4' => $this->pullAll($io),
                '5' => $this->pushAll($io),
                '6' => throw new ConsoleBackSignal(),
                default => $io->info('Opção inválida.'),
            };
        }
    }

    /**
     * Importa todos os produtos do Stripe para o banco de dados local
     */
    private function pullAll(SymfonyStyle $io): void
    {
        $io->section('⬇️  Importando todos os produtos do Stripe...');
        try {
            // Obtendo o array de resultados detalhado
            $results = $this->stripeEntitySyncService->pullAll(LocalProduct::class);
            
            $successful = $results['total_successful'];
            $processed = $results['total_processed'];
            $failedCount = count($results['failed_ids']);

            if ($failedCount > 0) {
                // Feedback detalhado em caso de falhas
                $io->warning(sprintf(
                    '⚠️ Importação concluída. %d produto(s) processado(s). %d sucesso(s), mas %d falha(s) detectada(s).',
                    $processed,
                    $successful,
                    $failedCount
                ));
            } else {
                // Feedback simples de sucesso
                $io->success(sprintf('✅ Importação concluída! %d produto(s) importado(s) com sucesso.', $successful));
            }
            
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao importar produtos: ' . $e->getMessage());
        }
    }

    /**
     * Envia todos os produtos locais para o Stripe
     */
    private function pushAll(SymfonyStyle $io): void
    {
        $io->section('⬆️  Enviando todos os produtos locais para o Stripe...');
        try {
            $synced = $this->stripeEntitySyncService->pushAll(LocalProduct::class);
            $io->success(sprintf('%d produtos enviados com sucesso!', count($synced)));
        } catch (\Throwable $e) {
            $io->error('Erro ao enviar produtos: ' . $e->getMessage());
            return;
        }
    } 
}