<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Provider\SubscriptionProvider;
use App\Security\Voter\PluginStoreAccessVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path:'/installed-plugins', name: 'installed_plugins.')]
#[IsGranted('WORKSPACE_ACCESS')]
class InstalledPluginsController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly PluginInstallationRepository $pluginInstallationRepository,
        private readonly PluginRegistry $pluginRegistry,
    ) {}

    /**
     * Lista todos os plugins instalados para o perfil comercial do usuário.
     *
     * @return Response
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        // Verifica se o usuário tem permissão para a loja de plugins
        if (!$this->isGranted(PluginStoreAccessVoter::ACCESS)) {
            $this->addFlash(Toast::INFO, 'Recurso de plugins não disponível em sua assinatura.');
            return $this->redirectToRoute('commercial_manager.profile.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }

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

        $pluginStoreAccess = $this->subscriptionProvider->getFeatureAccess('plugin_store_access');
        return $this->render('@WorkspaceCommercial/plugins/index.html.twig', [
            'pluginsWithDetails' => $pluginsWithDetails,
            'pluginStoreAccess' => $pluginStoreAccess
        ]);
    }
}
