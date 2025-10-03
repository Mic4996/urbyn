<?php

namespace App\Bundles\PluginsBundle\Controller\SubscriptionFeature;

use App\Bundles\PluginsBundle\Entity\Plugin;
use App\Bundles\PluginsBundle\Repository\PluginRepository;
use App\Bundles\PluginsBundle\Service\PluginManager;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Context\AccessContext;
use App\Security\Voter\PluginStoreVoter;
use App\Service\Subscription\SubscriptionFeatureChecker;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    path: '/plugin-store',
    name: 'plugin_store.',
    defaults: [
        'context' => AccessContext::CLIENT,
        '_product_type' => [
            'fail_route' => 'app_user.subscription',
            'fail_params' => []
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted(PluginStoreVoter::ACCESS)]
class PluginStoreController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly SubscriptionFeatureChecker $featureChecker,
        private readonly PluginManager $pluginManager
    ) {
        $this->workspaceProfile = $workspaceProfileResolverRegistry->resolveForCurrentUser();
    }

    /**
     * Rota para a loja de plugins.
     * Lista todos os plugins disponíveis para o usuário, filtrados por perfil.
     */
    #[Route(name: '_index')]
    public function index(PluginRepository $pluginRepository): Response
    {
        try {
            $this->denyAccessUnlessGranted(PluginStoreVoter::ACCESS);

            // Busca plugins compatíveis e verifica o status de instalação em uma única consulta
            $plugins = $pluginRepository->findStorePluginsForProfile($this->workspaceProfile);

            // Renderiza o template Twig com a lista filtrada de plugins e os IDs dos instalados
            return $this->render('@Plugin/plugin_store/index.html.twig', [
                'plugins' => $plugins
            ]);
        } catch (AccessDeniedException $e) {
            $this->addFlash(Toast::INFO, 'Recurso de loja de plugins não disponível para o seu plano.');
            return $this->redirectToRoute('app_user.subscription');
        }
    }

    #[Route('/install/{id}', name: '_install')]
    public function install(Plugin $plugin): Response
    {
        try {
            $this->denyAccessUnlessGranted(PluginStoreVoter::ACCESS);

            $result = $this->pluginManager->installPlugin($plugin, $this->workspaceProfile);

            $result === true
                ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi instalado com sucesso!', $plugin->getName()))
                : $this->addFlash(Toast::INFO, $result);

            return $this->redirectToRoute('subscription_feature.plugin_store_index');
        } catch (AccessDeniedException $e) {
            $this->addFlash(Toast::INFO, 'Recurso de loja de plugins não disponível para o seu plano.');
            return $this->redirectToRoute('app_user.subscription');
        }
    }

    #[Route('/uninstall/{id}', name: '_uninstall')]
    public function uninstall(Plugin $plugin): Response
    {
        try {
            $this->denyAccessUnlessGranted(PluginStoreVoter::ACCESS);

            $result = $this->pluginManager->uninstallPlugin($plugin, $this->workspaceProfile);

            $result === true
                ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi desinstalado com sucesso!', $plugin->getName()))
                : $this->addFlash(Toast::INFO, $result);

            return $this->redirectToRoute('subscription_feature.plugin_store_index');
        } catch (AccessDeniedException $e) {
            $this->addFlash(Toast::INFO, 'Recurso de loja de plugins não disponível para o seu plano.');
            return $this->redirectToRoute('app_user.subscription');
        }
    }
}
