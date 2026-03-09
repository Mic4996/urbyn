<?php

namespace App\Command;

use App\Bundles\Core\Entity\Platform\PluginKernelSync;
use App\Bundles\Core\Repository\Platform\PluginKernelSyncRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'urbyn:plugins:sync',
    description: 'Sincroniza os plugins registrados no código com a tabela plugin__kernel_sync',
)]
class PluginSyncCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PluginKernelSyncRepository $repository,
        private readonly PluginRegistry $pluginRegistry,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('🔎 Sincronização de Kernels de Plugins');

        $activePlugins = $this->pluginRegistry->all();
        $foundIdentifiers = [];
        $syncedCount = 0;

        foreach ($activePlugins as $identifier => $pluginInstance) {
            $foundIdentifiers[] = $identifier;
            
            $pluginEntity = $this->repository->findOneBy(['identifier' => $identifier]);

            if (!$pluginEntity) {
                $pluginEntity = new PluginKernelSync();
                $pluginEntity->setIdentifier($identifier);
                $io->text(sprintf(' ✨ <info>[NEW]</info> Cadastrando: %s', $pluginInstance->getLabel()));
            } else {
                $io->text(sprintf(' 🔄 <comment>[UPDATE]</comment> Atualizando: %s', $pluginInstance->getLabel()));
            }

            // Sincronização dos metadados
            $pluginEntity->setName($pluginInstance->getLabel()); 
            $pluginEntity->setDescription($pluginInstance->getDescription()); 
            $pluginEntity->setUnitAmount($pluginInstance->getUnitAmount()); 
            $pluginEntity->setFeatures($pluginInstance->getFeatures()); 
            $pluginEntity->setType($pluginInstance->getType());

            $this->em->persist($pluginEntity);
            $syncedCount++;
        }

        $this->em->flush();

        $io->success(sprintf('Sincronização concluída! %d plugins ativos no banco de dados.', $syncedCount));

        return Command::SUCCESS;
    }
}