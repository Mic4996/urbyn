<?php

namespace App\Command;

use App\Service\Stripe\StripePlanSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Psr\Log\LoggerInterface;

#[AsCommand(
    name: 'stripe:sync-plans',
    description: 'Sincroniza os produtos e preços do Stripe com o banco de dados local.',
)]
class StripeSyncPlansCommand extends Command
{
    public function __construct(
        private readonly StripePlanSynchronizer $stripePlanSynchronizer,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->info('Iniciando sincronização de planos com Stripe...');

        try {
            $this->stripePlanSynchronizer->synchronizePlans();
            $io->success('Sincronização de planos concluída com sucesso!');
            return Command::SUCCESS;
        } catch (\Stripe\Exception\ApiErrorException $e) {
            $io->error(sprintf('Erro na API Stripe: %s', $e->getMessage()));
            $this->logger->error(sprintf('Erro crítico na sincronização Stripe: %s', $e->getMessage()), ['exception' => $e]);
            return Command::FAILURE;
        } catch (\Exception $e) {
            $io->error(sprintf('Erro inesperado durante a sincronização: %s', $e->getMessage()));
            $this->logger->error(sprintf('Erro crítico na sincronização: %s', $e->getMessage()), ['exception' => $e]);
            return Command::FAILURE;
        }
    }
}
