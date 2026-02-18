<?php

namespace App\Command\Setup\Modules;

use App\Command\Cron\CronCommandInterface;
use App\Command\Setup\AbstractSetupModule;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AutoconfigureTag('setup.module')]
class CronListModule extends AbstractSetupModule
{
    public function __construct(
        #[AutowireIterator('app.cron_command')]
        private readonly iterable $cronCommands,
        
        AppProvider $appProvider,
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string { return 'cron_list'; }
    public function getLabel(): string { return 'Listar Configurações de Cron (Auto-Discovery)'; }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('⏰ Agendador de Tarefas (Crontab)');
        
        $projectPath = '.../../../bin/console';
        $found = false;

        /** @var Command|CronCommandInterface $cronCmd */
        foreach ($this->cronCommands as $cronCmd) {
            $found = true;
            $importance = $cronCmd->getCronImportance();
            $color = $importance === 'CRÍTICA' ? 'red' : 'yellow';

            $io->section(sprintf(
                '[%s] <fg=%s>%s</>', 
                $cronCmd->getName(), 
                $color, 
                $importance
            ));
            
            $io->text("<info>Descrição:</info> " . $cronCmd->getCronDescription());

            $cronLine = sprintf('%s php %s %s >> /dev/null 2>&1', 
                $cronCmd->getCronExpression(), 
                $projectPath, 
                $cronCmd->getName()
            );

            $io->writeln("<bg=black;fg=white> $cronLine </>");
            $io->newLine();
        }

        if (!$found) {
            $io->warning('Nenhum comando com agendamento Cron foi encontrado no sistema.');
        }
    }
}