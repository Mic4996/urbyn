<?php

namespace App\Command;

use App\Bundles\Core\Repository\Platform\PluginKernelSyncRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'urbyn:plugins:status',
    description: 'Gerencia a ativação/desativação de um plugin.',
)]
class PluginStatusCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PluginKernelSyncRepository $repository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('identifier', InputArgument::REQUIRED, 'O identificador do plugin')
            ->addOption('activate', 'a', InputOption::VALUE_NONE, 'Ativar o plugin')
            ->addOption('deactivate', 'd', InputOption::VALUE_NONE, 'Desativar o plugin');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $identifier = $input->getArgument('identifier');
        $activate = $input->getOption('activate');
        $deactivate = $input->getOption('deactivate');

        // Validação de intenção mútua
        if ($activate && $deactivate) {
            $io->error('Você não pode ativar e desativar ao mesmo tempo. Escolha apenas uma opção.');
            return Command::INVALID;
        }

        if (!$activate && !$deactivate) {
            $io->error('Você deve especificar --activate (-a) ou --deactivate (-d).');
            return Command::INVALID;
        }

        $plugin = $this->repository->findOneBy(['identifier' => $identifier]);

        if (!$plugin) {
            $io->error("Plugin '{$identifier}' não encontrado.");
            return Command::FAILURE;
        }

        $newStatus = $activate; // se for activate é true, se for deactivate é false
        $statusText = $newStatus ? 'ATIVADO' : 'DESATIVADO';
        
        $plugin->setActive($newStatus);
        $this->em->flush();

        $io->success("Sucesso: O plugin '{$plugin->getName()}' agora está {$statusText}.");

        return Command::SUCCESS;
    }
}