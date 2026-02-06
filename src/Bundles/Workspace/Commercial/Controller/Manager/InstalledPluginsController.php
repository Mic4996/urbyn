<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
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
        // Busca todas as instalações de plugins para o perfil do usuário
        $installations = $this->pluginInstallationRepository->findBy([
            'workspaceProfile' => $profile
        ]);

        $pluginsWithDetails = [];
        $notifiers = $this->pluginRegistry->notifiers();
        foreach ($installations as $installation) {

            $pluginIdentifier = $installation->getPlugin()->getIdentifier();
            if (isset($notifiers[$pluginIdentifier])) {
                $plugin = $notifiers[$pluginIdentifier];
                
                // Centraliza a coleta de dados no PluginRegistry
                $details = $this->pluginRegistry->getPluginDetails($plugin, $profile);

                $pluginsWithDetails[] = [
                    'installation' => $installation,
                    'plugin' => $plugin,
                    'details' => $details
                ];
            }
        }

        $pluginStoreAccess = $this->subProvider->getFeatureAccess('plugin_store_access');
        return $this->render('@wpc/installed_plugins.html.twig', [
            'pluginsWithDetails' => $pluginsWithDetails,
            'pluginStoreAccess' => $pluginStoreAccess
        ]);
    }
}
