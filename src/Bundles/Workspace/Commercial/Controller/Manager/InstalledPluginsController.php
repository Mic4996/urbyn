<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Service\Platform\PluginLinkRegistry;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\PluginStoreAccessVoter;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path:'/installed-plugins', name: 'installed_plugins.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class InstalledPluginsController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly PluginInstallationRepository $pluginInstallationRepository,
        private readonly PluginRegistry $pluginRegistry,
        private readonly PluginLinkRegistry $pluginLinkRegistry
    ) {}

    /**
     * Lista todos os plugins instalados para o perfil comercial do usuário.
     *
     * @return Response
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        // Verifica se o usuário tem permissão para a loja de plugins
        if (!$this->isGranted(PluginStoreAccessVoter::ACCESS)) {
            $this->addFlash(Toast::INFO, 'Recurso de plugins não disponível em sua assinatura.');
            return $this->redirectToRoute('wpc.index');
        }

        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        $pluginsWithDetails = [];
        foreach ($profile->getPluginInstallations() as $installation) {

            $pluginIdentifier = $installation->getPluginKernelSync()->getIdentifier();
            $plugin = $this->pluginRegistry->get($pluginIdentifier);
            if (!$plugin) {
                continue;
            }
            
            // Centraliza a coleta de dados no PluginRegistry
            $pluginsWithDetails[] = [
                'installation' => $installation,
                'plugin' => $plugin,
                'link' => $this->pluginLinkRegistry->getAdminUrl($plugin, $profile)
            ];
        }

        $pluginStoreAccess = $this->subProvider->getFeatureAccess('plugin_store_access');
        return $this->render('@wpc/installed_plugins.html.twig', [
            'pluginsWithDetails' => $pluginsWithDetails,
            'pluginStoreAccess' => $pluginStoreAccess
        ]);
    }
}
