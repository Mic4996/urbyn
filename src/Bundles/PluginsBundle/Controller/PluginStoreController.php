<?php

namespace App\Bundles\PluginsBundle\Controller;

use App\Bundles\PluginsBundle\Entity\Plugin;
use App\Bundles\PluginsBundle\Repository\PluginRepository;
use App\Bundles\PluginsBundle\Service\PluginManager;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/subscription/feature/plugins', name: 'plugin_store')]
class PluginStoreController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly PluginManager $pluginManager
    ) {
        $this->workspaceProfile = $workspaceProfileResolverRegistry->resolveForCurrentUser();
    }

    /**
     * Rota para a loja de plugins.
     * Lista todos os plugins disponíveis para o usuário, filtrados por perfil.
     */
    #[Route('/', name: '_index')]
    public function index(PluginRepository $pluginRepository): Response
    {
        // Garante que o perfil do usuário foi resolvido
        if ($this->workspaceProfile === null) {
            $this->addFlash(Toast::INFO, 'Algo deu errado, não conseguimos abrir a loja.');
            return $this->redirectToRoute('app_user.subscription');
        }

        $profileType = $this->workspaceProfile->getType();
        
        // Busca plugins compatíveis e verifica o status de instalação em uma única consulta
        $plugins = $pluginRepository->findStorePluginsForProfile($profileType, $this->workspaceProfile);

        // Renderiza o template Twig com a lista filtrada de plugins e os IDs dos instalados
        return $this->render('@Plugin/plugin_store/index.html.twig', [
            'plugins' => $plugins,
        ]);
    }

    /**
     * Rota para instalar um plugin.
     */
    #[Route('/install/{id}', name: '_install')]
    public function install(Plugin $plugin): Response
    {
        if ($this->workspaceProfile === null) {
            $this->addFlash(Toast::ERROR, 'Não foi possível instalar o plugin. O perfil não foi encontrado.');
            return $this->redirectToRoute('plugin.plugin_store_index');
        }

        $result = $this->pluginManager->installPlugin($plugin, $this->workspaceProfile);

        if ($result === true) {
            $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi instalado com sucesso!', $plugin->getName()));
        } else {
            $this->addFlash(Toast::INFO, $result);
        }

        return $this->redirectToRoute('plugin.plugin_store_index');
    }

    /**
     * Rota para desinstalar um plugin.
     */
    #[Route('/uninstall/{id}', name: '_uninstall')]
    public function uninstall(Plugin $plugin): Response
    {
        if ($this->workspaceProfile === null) {
            $this->addFlash(Toast::ERROR, 'Não foi possível desinstalar o plugin. O perfil não foi encontrado.');
            return $this->redirectToRoute('plugin.plugin_store_index');
        }

        $result = $this->pluginManager->uninstallPlugin($plugin, $this->workspaceProfile);
        
        if ($result === true) {
            $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi desinstalado com sucesso!', $plugin->getName()));
        } else {
            $this->addFlash(Toast::INFO, $result);
        }

        return $this->redirectToRoute('plugin.plugin_store_index');
    }
}
