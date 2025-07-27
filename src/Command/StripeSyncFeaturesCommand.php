<?php

namespace App\Command;

use App\Service\Stripe\StripeFeatureSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Psr\Log\LoggerInterface;

#[AsCommand(
    name: 'stripe:sync-features',
    description: 'Sincroniza as features (recursos) do Stripe com o banco de dados local.',
)]
class StripeSyncFeaturesCommand extends Command
{
    public function __construct(
        private readonly StripeFeatureSynchronizer $stripeFeatureSynchronizer,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->info('Iniciando sincronização de features com Stripe...');

        try {
            $this->stripeFeatureSynchronizer->synchronizeFeatures();
            $io->success('Sincronização de features concluída com sucesso!');
            return Command::SUCCESS;
        } catch (\Stripe\Exception\ApiErrorException $e) {
            $io->error(sprintf('Erro na API Stripe: %s', $e->getMessage()));
            $this->logger->error(sprintf('Erro crítico na sincronização de features Stripe: %s', $e->getMessage()), ['exception' => $e]);
            return Command::FAILURE;
        } catch (\Exception $e) {
            $io->error(sprintf('Erro inesperado durante a sincronização de features: %s', $e->getMessage()));
            $this->logger->error(sprintf('Erro crítico na sincronização de features: %s', $e->getMessage()), ['exception' => $e]);
            return Command::FAILURE;
        }
    }
}