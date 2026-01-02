<?php
namespace App\Command\Setup\Modules;

use App\Bundles\Core\Entity\Platform\Plugin;
use App\Bundles\Core\Repository\Platform\PluginRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Command\Setup\AbstractSetupModule;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class DiscoverPluginsModule extends AbstractSetupModule
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger,
        private readonly PluginRepository $repository,
        private readonly PluginRegistry $pluginRegistry,
        
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'discover_plugins';
    }

    public function getLabel(): string
    {
        return 'Sincronizar Plugins (Auto-Discovery via Tag)';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('🔎 Sincronizando Plugins via Platform Registry');

        $activePlugins = $this->pluginRegistry->all(); // Pega todos os plugins tagueados
        $foundIdentifiers = [];
        $pluginsSincronizados = 0;

        foreach ($activePlugins as $identifier => $pluginInstance) {
            $foundIdentifiers[] = $identifier;
            
            /** @var Plugin $pluginEntity */
            $pluginEntity = $this->repository->findOneBy(['identifier' => $identifier]);

            if (!$pluginEntity) {
                $pluginEntity = new Plugin();
                $pluginEntity->setIdentifier($identifier);
                $io->comment(sprintf(' - [NEW] Cadastrando novo plugin: <info>%s</info>', $pluginInstance->getLabel()));
            } else {
                $io->comment(sprintf(' - [UPDATE] Atualizando: <info>%s</info>', $pluginInstance->getLabel()));
            }

            // Sincroniza os dados do código (PluginInterface) para o Banco (Plugin Entity)
            $pluginEntity->setName($pluginInstance->getLabel()); 
            $pluginEntity->setDescription($pluginInstance->getDescription()); 
            $pluginEntity->setUnitAmount($pluginInstance->getUnitAmount()); 
            $pluginEntity->setFeatures($pluginInstance->getFeatures()); 
            $pluginEntity->setType($pluginInstance->getType()); 
            $pluginEntity->setArchived(false); 

            $this->em->persist($pluginEntity);
            $pluginsSincronizados++;
        }

        // Arquivar o que está no banco mas não está mais no código
        $this->archiveObsoletePlugins($io, $foundIdentifiers, $userConsole);

        $this->em->flush();

        $io->success(sprintf('Sincronização concluída! %d plugins ativos no sistema.', $pluginsSincronizados));
        
        $this->logger->log($userConsole, 'PLUGIN_SYNC_SUCCESS', "Plugins sincronizados: $pluginsSincronizados");
    }

    private function archiveObsoletePlugins(SymfonyStyle $io, array $foundIdentifiers, UserConsole $userConsole): void
    {
        $io->section('Verificando Plugins Removidos');
        
        $pluginsToArchive = $this->repository->createQueryBuilder('p')
            ->where('p.identifier NOT IN (:foundIdentifiers)')
            ->andWhere('p.archived = :archivedStatus')
            ->setParameter('foundIdentifiers', $foundIdentifiers)
            ->setParameter('archivedStatus', false)
            ->getQuery()
            ->getResult();

        foreach ($pluginsToArchive as $plugin) {
            $plugin->setArchived(true); //
            $io->warning(sprintf(' - Plugin "%s" não encontrado no código. Marcado como ARQUIVADO.', $plugin->getName()));
            
            $this->logger->log($userConsole, 'PLUGIN_AUTO_ARCHIVE', "Plugin {$plugin->getIdentifier()} arquivado.");
        }
    }
}