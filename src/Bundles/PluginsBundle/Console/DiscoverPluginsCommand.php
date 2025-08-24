<?php

namespace App\Bundles\PluginsBundle\Console;

use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Entity\Plugin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Finder\Finder;

#[AsCommand(
    name: 'urbyn:plugin:discover',
    description: 'Descobre e atualiza os plugins do sistema.',
)]
class DiscoverPluginsCommand extends Command
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Descobrindo e Atualizando Plugins');

        // Usa o Finder para localizar as classes que implementam a interface
        $finder = new Finder();
        $finder->in(__DIR__ . '/../Plugin')->files()->name('*.php');

        $pluginsDiscovered = 0;
        foreach ($finder as $file) {
            $className = 'App\\Bundles\\PluginsBundle\\Plugin\\' . $file->getFilenameWithoutExtension();
            
            // Verifica se a classe existe e implementa a interface PluginInterface
            if (!class_exists($className) || !(new \ReflectionClass($className))->implementsInterface(PluginInterface::class)) {
                continue;
            }

            $pluginInstance = new $className();
            $identifier = $pluginInstance->getIdentifier();

            // Busca se o plugin já existe no banco usando o novo identificador
            /** @var Plugin $plugin */
            $plugin = $this->entityManager->getRepository(Plugin::class)->findOneBy(['identifier' => $identifier]);

            if (!$plugin) {
                // Se não existir, cria um novo
                $plugin = new Plugin();
                $io->comment(sprintf(' - Novo plugin encontrado: %s', $pluginInstance->getName()));
            } else {
                $io->comment(sprintf(' - Atualizando plugin existente: %s', $pluginInstance->getName()));
            }

            // Atribui os dados da interface para a entidade, incluindo o tipo
            $plugin->setIdentifier($identifier);
            $plugin->setName($pluginInstance->getName());
            $plugin->setDescription($pluginInstance->getDescription());
            $plugin->setUnitAmount($pluginInstance->getUnitAmount());
            $plugin->setFeatures($pluginInstance->getFeatures());
            $plugin->setType($pluginInstance->getType()); // Salvando o tipo do plugin

            $this->entityManager->persist($plugin);
            $pluginsDiscovered++;
        }

        $this->entityManager->flush();

        if ($pluginsDiscovered > 0) {
            $io->success(sprintf('Descoberta de plugins concluída. %d plugins foram atualizados ou adicionados.', $pluginsDiscovered));
        } else {
            $io->warning('Nenhum plugin foi encontrado. Verifique se as classes implementam a PluginInterface.');
        }

        return Command::SUCCESS;
    }
}
