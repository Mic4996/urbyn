<?php

namespace App\Bundles\PluginsBundle\Controller\SubscriptionFeature;

use App\Bundles\PluginsBundle\Entity\Plugin;
use App\Bundles\PluginsBundle\Repository\PluginRepository;
use App\Bundles\PluginsBundle\Service\PluginManager;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\PluginStoreAccessVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/plugin-store', name: 'plugin_store.')]
#[IsGranted(PluginStoreAccessVoter::ACCESS)]
class PluginStoreController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly PluginManager $pluginManager
    ) {
        $this->workspaceProfile = $this->workspaceProfileProvider->getProfile();
    }

    /**
     * Rota para a loja de plugins.
     * Lista todos os plugins disponíveis para o usuário, filtrados por perfil.
     */
    #[Route(name: 'index')]
    public function index(PluginRepository $pluginRepository): Response
    {
        // Busca plugins compatíveis e verifica o status de instalação em uma única consulta
        $plugins = $pluginRepository->findStorePluginsForProfile($this->workspaceProfile);

        // Renderiza o template Twig com a lista filtrada de plugins e os IDs dos instalados
        return $this->render('@Plugin/plugin_store/index.html.twig', [
            'plugins' => $plugins
        ]);
    }

    #[Route('/install/{id}', name: 'install')]
    public function install(Plugin $plugin): Response
    {
        $result = $this->pluginManager->installPlugin($plugin, $this->workspaceProfile);

        $result === true
            ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi instalado com sucesso!', $plugin->getName()))
            : $this->addFlash(Toast::INFO, $result);

        return $this->redirectToRoute('subscription_feature.plugin_store.index');
    }

    #[Route('/uninstall/{id}', name: 'uninstall')]
    public function uninstall(Plugin $plugin): Response
    {
        $result = $this->pluginManager->uninstallPlugin($plugin, $this->workspaceProfile);

        $result === true
            ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi desinstalado com sucesso!', $plugin->getName()))
            : $this->addFlash(Toast::INFO, $result);

        return $this->redirectToRoute('subscription_feature.plugin_store.index');
    }
}
