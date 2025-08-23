<?php

namespace App\Bundles\PluginStoreBundle\Console;

use App\Bundles\PluginStoreBundle\Entity\Plugin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'urbyn:plugin:add',
    description: 'Adiciona um novo plugin à tabela de plugins.',
    aliases: ['plugin:add']
)]
class AddPluginCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setHelp('Este comando interativo irá guiá-lo para adicionar um novo plugin ao sistema.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Adicionar Novo Plugin');

        // Pede o nome do plugin
        $name = $io->ask('Qual é o nome do plugin?');

        // Pede a descrição do plugin
        $description = $io->ask('Escreva uma breve descrição para o plugin:');

        // Pede o preço do plugin e o converte para centavos
        $unitAmount = (int) $io->ask('Qual é o preço do plugin em centavos? (Ex: 1000 para R$ 10,00)');

        $io->writeln('');
        $io->writeln('Sumário do novo plugin:');
        $io->writeln(sprintf('  - Nome: %s', $name));
        $io->writeln(sprintf('  - Descrição: %s', $description));
        $io->writeln(sprintf('  - Preço (em centavos): %d', $unitAmount));

        // Confirma se as informações estão corretas
        if (!$io->confirm('As informações acima estão corretas?')) {
            $io->warning('Operação cancelada.');
            return Command::SUCCESS;
        }

        // Cria a nova entidade
        $plugin = new Plugin();
        $plugin->setName($name);
        $plugin->setDescription($description);
        $plugin->setUnitAmount($unitAmount);

        try {
            // Persiste e salva a entidade no banco de dados
            $this->entityManager->persist($plugin);
            $this->entityManager->flush();

            $io->success('Plugin "' . $name . '" adicionado com sucesso!');
        } catch (\Exception $e) {
            $io->error('Ocorreu um erro ao salvar o plugin: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
