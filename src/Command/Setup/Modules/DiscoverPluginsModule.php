<?php

namespace App\Command\Setup\Modules;

use App\Command\Setup\AbstractSetupModule;
use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Entity\Plugin;
use App\Bundles\PluginsBundle\Repository\PluginRepository;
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
use Symfony\Component\Finder\Finder;

#[AutoconfigureTag('setup.module')]
class DiscoverPluginsModule extends AbstractSetupModule
{
    private const PLUGIN_DIRECTORY = __DIR__ . '/../../../Bundles/PluginsBundle/Plugin';
    private const PLUGIN_NAMESPACE = 'App\\Bundles\\PluginsBundle\\Plugin\\';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger,
        private readonly PluginRepository $repository,
        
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
        return 'Descobrir e Sincronizar Plugins - [Funcional Incompleto:[?Remover Plugin, ?Atualizar Informações]]';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('🔎 Descobrindo e Sincronizando Plugins');

        $finder = new Finder();
        // Garante que o diretório Plugin existe e é legível
        if (!is_dir(self::PLUGIN_DIRECTORY)) {
            $io->error('Diretório de plugins não encontrado: ' . self::PLUGIN_DIRECTORY);
            return;
        }

        $finder->in(self::PLUGIN_DIRECTORY)->files()->name('*.php');

        $pluginsDiscovered = 0;
        $foundIdentifiers = []; // Lista para rastrear plugins encontrados no código
        
        // --- Sincronizar Plugins Encontrados no Código ---
        foreach ($finder as $file) {
            $className = self::PLUGIN_NAMESPACE . $file->getFilenameWithoutExtension();
            // Verifica se a classe existe e implementa a interface PluginInterface
            if (!class_exists($className)) {
                continue;
            }

            try {
                $reflection = new \ReflectionClass($className);
                
                if (!$reflection->implementsInterface(PluginInterface::class)) {
                    continue;
                }
                
                /** @var PluginInterface $pluginInstance */
                $pluginInstance = $reflection->newInstance();
                $identifier = $pluginInstance->getIdentifier();
                $foundIdentifiers[] = $identifier; // Registrar identificador
                
                /** @var Plugin $plugin */
                $plugin = $this->repository->findOneBy(['identifier' => $identifier]);

                if (!$plugin) {
                    $plugin = new Plugin();
                    $io->comment(sprintf(' - Novo plugin encontrado: %s', $pluginInstance->getName()));
                } else {
                    $io->comment(sprintf(' - Atualizando plugin existente: %s', $pluginInstance->getName()));
                }

                // Sincronizar dados
                $plugin->setIdentifier($identifier);
                $plugin->setName($pluginInstance->getName());
                $plugin->setDescription($pluginInstance->getDescription());
                $plugin->setUnitAmount($pluginInstance->getUnitAmount());
                $plugin->setFeatures($pluginInstance->getFeatures());
                $plugin->setType($pluginInstance->getType());
                $plugin->setArchived(false); // Garantir que está ativo se for encontrado no código

                $this->em->persist($plugin);
                $pluginsDiscovered++;

            } catch (\ReflectionException $e) {
                $io->warning(sprintf('Pulando arquivo %s: %s', $file->getFilename(), $e->getMessage()));
            }
        }
        
        // --- Arquivar Plugins Obsoletos ---
        $this->archiveObsoletePlugins($io, $foundIdentifiers, $userConsole);

        $this->em->flush();

        if ($pluginsDiscovered > 0) {
            $io->success(sprintf('Descoberta de plugins concluída. %d plugins foram atualizados ou adicionados.', $pluginsDiscovered));
        } else {
            $io->warning('Nenhum plugin ativo foi encontrado no código.');
        }
        
        $this->logger->log(
            $userConsole, 
            'PLUGIN_DISCOVERY_COMPLETED', 
            sprintf('Descoberta de plugins concluída. %d plugins foram sincronizados/adicionados.', $pluginsDiscovered)
        );
    }

    /**
     * Arquiva plugins no banco de dados que não foram encontrados na lista de identificadores.
     */
    private function archiveObsoletePlugins(SymfonyStyle $io, array $foundIdentifiers, UserConsole $userConsole): void
    {
        $io->section('Arquivando Plugins Obsoletos');
        $obsoletePlugins = 0;

        // Buscar todos os plugins que não estão na lista de identificadores encontrados E não estão arquivados.
        $pluginsToArchive = $this->repository->createQueryBuilder('p')
            ->where('p.identifier NOT IN (:foundIdentifiers)')
            ->andWhere('p.archived = :archivedStatus')
            ->setParameter('foundIdentifiers', $foundIdentifiers)
            ->setParameter('archivedStatus', false)
            ->getQuery()
            ->getResult();

        /** @var Plugin $plugin */
        foreach ($pluginsToArchive as $plugin) {
            $plugin->setArchived(true);
            $this->em->persist($plugin);
            $io->comment(sprintf(' - Plugin arquivado (não encontrado): %s (%s)', $plugin->getName(), $plugin->getIdentifier()));
            $obsoletePlugins++;
            
            // Log de auditoria
            $this->logger->log(
                $userConsole,
                'PLUGIN_ARCHIVED',
                sprintf('Plugin "%s" (%s) arquivado, pois não foi mais encontrado no código.', $plugin->getName(), $plugin->getIdentifier())
            );
        }
        
        if ($obsoletePlugins > 0) {
             $io->note(sprintf('%d plugins foram marcados como arquivados.', $obsoletePlugins));
        } else {
             $io->text('Nenhum plugin obsoleto encontrado para arquivar.');
        }
    }
}