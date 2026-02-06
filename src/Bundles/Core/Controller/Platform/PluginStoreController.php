<?php

namespace App\Bundles\Core\Controller\Platform;

use App\Bundles\Core\Entity\Platform\Plugin;
use App\Bundles\Core\Provider\Platform\PluginStoreProvider;
use App\Bundles\Core\Service\Platform\PluginManager;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Provider\SubscriptionProvider;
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
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly PluginManager $pluginManager
    ) {}

    /**
     * Rota para a loja de plugins.
     * Lista todos os plugins disponíveis para o usuário, filtrados por perfil.
     */
    #[Route(name: 'index')]
    public function index(PluginStoreProvider $pluginStoreProvider): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        // Busca plugins compatíveis e verifica o status de instalação em uma única consulta
        $plugins = $pluginStoreProvider->getStorePlugins($profile);

        // Renderiza o template Twig com a lista filtrada de plugins e os IDs dos instalados
        return $this->render('@Core/platform/plugin_store/index.html.twig', [
            'plugins' => $plugins,
        ]);
    }

    #[Route('/install/{id}', name: 'install')]
    public function install(Plugin $plugin): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $result = $this->pluginManager->installPlugin($plugin, $profile);

        $result === true
            ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi instalado com sucesso!', $plugin->getName()))
            : $this->addFlash(Toast::INFO, $result);

        return $this->redirectToRoute('core_bundle.plugin_store.index');
    }

    #[Route('/uninstall/{id}', name: 'uninstall')]
    public function uninstall(Plugin $plugin): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $result = $this->pluginManager->uninstallPlugin($plugin, $profile);

        $result === true
            ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi desinstalado com sucesso!', $plugin->getName()))
            : $this->addFlash(Toast::INFO, $result);

        return $this->redirectToRoute('core_bundle.plugin_store.index');
    }
}
