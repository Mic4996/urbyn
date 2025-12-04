<?php

namespace App\Bundles\PaymentBundle\Command\Modules;

use App\Bundles\PaymentBundle\Command\Modules\Task\ListPricesTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\CreatePriceTask;
use App\Bundles\PaymentBundle\Command\Modules\Task\SearchPriceTask;
use App\Bundles\PaymentBundle\Command\StripeSetupModuleInterface;
use App\Bundles\PaymentBundle\Entity\Price as LocalPrice;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeEntitySyncService;
use App\Console\Navigation\ConsoleBackSignal;
use App\Helper\Console\ChoiceStringHelper;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('stripe.setup.module')]
class StripePriceModule implements StripeSetupModuleInterface
{
    public function __construct(
        private readonly StripeEntitySyncService $stripeEntitySyncService,
        private readonly ListPricesTask $listTask,
        private readonly CreatePriceTask $createTask,
        private readonly SearchPriceTask $searchTask,
    ) {}

    public function getModuleName(): string
    {
        return 'stripe_price';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Preços';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output): void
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
                '2' => $this->createTask->run($io, $input, $output, $helper),
                '3' => $this->searchTask->run($io, $input, $output, $helper),
                '4' => $this->pullAll($io),
                '5' => $this->pushAll($io),
                '6' => throw new ConsoleBackSignal(),
                default => $io->info('Opção inválida.'),
            };
        }
    }

    /**
     * Importa todos os preços do Stripe para o banco local.
     */
    private function pullAll(SymfonyStyle $io): void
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
            
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao importar preços: ' . $e->getMessage());
        }
    }

    /**
     * Envia todos os preços locais para o Stripe.
     */
    private function pushAll(SymfonyStyle $io): void
    {
        $io->section('⬆️ Enviando todos os preços locais para o Stripe...');
        try {
            $synced = $this->stripeEntitySyncService->pushAll(LocalPrice::class);
            $io->success(sprintf('✅ PUSH concluído! %d preço(s) enviado(s) com sucesso!', count($synced)));
        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao enviar preços: ' . $e->getMessage());
        }
    }
}
