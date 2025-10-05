<?php

namespace App\Bundles\PluginsBundle\Controller\SubscriptionFeature;

use App\Bundles\PluginsBundle\Entity\Plugin;
use App\Bundles\PluginsBundle\Repository\PluginRepository;
use App\Bundles\PluginsBundle\Service\PluginManager;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Context\AccessContext;
use App\Security\Voter\PluginStoreVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    path: '/plugin-store',
    name: 'plugin_store.',
    defaults: [
        'context' => AccessContext::MANAGER,
        '_workspace_product_type' => [
            'fail_route' => 'app_user.subscription',
            'fail_params' => []
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted(PluginStoreVoter::ACCESS)]
class PluginStoreController extends AbstractController
{
    public function __construct(
        private readonly PluginManager $pluginManager
    ) {
    }

    /**
     * Rota para a loja de plugins.
     * Lista todos os plugins disponíveis para o usuário, filtrados por perfil.
     */
    #[Route(name: 'index')]
    public function index(WorkspaceProfileInterface $profile, PluginRepository $pluginRepository): Response
    {
        // Busca plugins compatíveis e verifica o status de instalação em uma única consulta
        $plugins = $pluginRepository->findStorePluginsForProfile($profile);

        // Renderiza o template Twig com a lista filtrada de plugins e os IDs dos instalados
        return $this->render('@Plugin/plugin_store/index.html.twig', [
            'plugins' => $plugins
        ]);
    }

    #[Route('/install/{id}', name: 'install')]
    public function install(WorkspaceProfileInterface $profile, Plugin $plugin): Response
    {
        $result = $this->pluginManager->installPlugin($plugin, $profile);

        $result === true
            ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi instalado com sucesso!', $plugin->getName()))
            : $this->addFlash(Toast::INFO, $result);

        return $this->redirectToRoute('subscription_feature.plugin_store.index', [
            'workspace_product_type' => $profile->getType()
        ]);
    }

    #[Route('/uninstall/{id}', name: 'uninstall')]
    public function uninstall(WorkspaceProfileInterface $profile, Plugin $plugin): Response
    {
        $result = $this->pluginManager->uninstallPlugin($plugin, $profile);

        $result === true
            ? $this->addFlash(Toast::SUCCESS, sprintf('O plugin "%s" foi desinstalado com sucesso!', $plugin->getName()))
            : $this->addFlash(Toast::INFO, $result);

        return $this->redirectToRoute('subscription_feature.plugin_store.index', [
            'workspace_product_type' => $profile->getType()
        ]);
    }
}
