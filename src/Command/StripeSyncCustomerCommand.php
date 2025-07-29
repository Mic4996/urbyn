<?php

namespace App\Command;

use App\Service\Stripe\StripeCustomerSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'stripe:sync-customer',
    description: 'Sincroniza um cliente Stripe com base no e-mail do usuário local.',
)]
class StripeSyncCustomerCommand extends Command
{
    public function __construct(
        private readonly StripeCustomerSynchronizer $stripeCustomerSynchronizer
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'O e-mail do usuário a ser sincronizado.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        $io->info(sprintf('Iniciando sincronização do cliente Stripe para o e-mail: %s', $email));

        try {
            $user = $this->stripeCustomerSynchronizer->synchronizeCustomerByEmail($email);
            $io->success(sprintf('Cliente Stripe sincronizado com sucesso para o usuário: %s (ID: %d)', $user->getEmail(), $user->getId()));
            return Command::SUCCESS;
        } catch (\RuntimeException $e) {
            $io->error(sprintf('Falha na sincronização do cliente Stripe para o e-mail %s: %s', $email, $e->getMessage()));
            return Command::FAILURE;
        } catch (\Exception $e) {
            $io->error(sprintf('Erro inesperado durante a sincronização do cliente Stripe para o e-mail %s: %s', $email, $e->getMessage()));
            return Command::FAILURE;
        }
    }
}