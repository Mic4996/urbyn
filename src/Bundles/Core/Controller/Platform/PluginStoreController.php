<?php

namespace App\Bundles\Core\Controller\Platform;

use App\Bundles\Core\Entity\Platform\PluginKernelSync;
use App\Bundles\Core\Provider\Platform\PluginStoreProvider;
use App\Bundles\Core\Service\Platform\PluginManager;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\PluginStoreAccessVoter;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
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
        private readonly PluginManager $pluginManager,
        private readonly LoggerInterface $logger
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
    public function install(PluginKernelSync $plugin): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        try {
            // Chamada ao novo método void
            $this->pluginManager->install($plugin, $profile);
            
            $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi instalado com sucesso!', $plugin->getName()));
        } catch (UserFacingException $e) {
            // Captura erros de validação (ex: "já instalado")
            $this->addFlash(Toast::INFO, $e->getMessage());
        } catch (\Exception $e) {
            // Captura erros inesperados e loga para o admin
            $this->logger->error("Erro crítico na instalação do plugin: " . $e->getMessage());
            $this->addFlash(Toast::ERROR, 'Ocorreu um problema técnico ao tentar instalar o plugin.');
        }

        return $this->redirectToRoute('core_bundle.plugin_store.index');
    }

/*     #[Route('/uninstall/{id}', name: 'uninstall')]
    public function uninstall(PluginKernelSync $plugin): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        try {
            $this->pluginManager->uninstall($plugin, $profile);
            $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi removido e o acerto financeiro foi processado.', $plugin->getName()));
        } catch (UserFacingException $e) {
            $this->addFlash(Toast::INFO, $e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error("Erro no Uninstall: " . $e->getMessage());
            $this->addFlash(Toast::ERROR, 'Não foi possível desinstalar o plugin agora. Tente novamente em instantes.');
        }

        return $this->redirectToRoute('core_bundle.plugin_store.index');
    } */
}
