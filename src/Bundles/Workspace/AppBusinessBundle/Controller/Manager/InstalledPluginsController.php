<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\PluginsBundle\Repository\PluginInstallationRepository;
use App\Bundles\PluginsBundle\Service\PluginRegistry;
use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Security\Voter\PluginStoreVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    path:'/installed-plugins',
    name: 'installed_plugins.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['business_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class InstalledPluginsController extends AbstractController
{
    public function __construct(
        private readonly PluginInstallationRepository $pluginInstallationRepository,
        private readonly PluginRegistry $pluginRegistry,
    ) {}

    /**
     * Lista todos os plugins instalados para o perfil comercial do usuário.
     *
     * @return Response
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $commercialAccount): Response
    {
        // Verifica se o usuário tem permissão para a loja de plugins
        if (!$this->isGranted(PluginStoreVoter::ACCESS)) {
            $this->addFlash(Toast::INFO, 'Recurso de plugins não disponível em sua assinatura.');
            return $this->redirectToRoute('business_manager.profile.index', [
                'business_id' => $commercialAccount->getId()
            ]);
        }

        // Busca todas as instalações de plugins para o perfil do usuário
        $installations = $this->pluginInstallationRepository->findBy([
            'workspaceProfile' => $commercialAccount
        ]);

        $pluginsWithDetails = [];
        $notifiers = $this->pluginRegistry->notifiers();
        foreach ($installations as $installation) {

            $pluginIdentifier = $installation->getPlugin()->getIdentifier();
            if (isset($notifiers[$pluginIdentifier])) {
                $plugin = $notifiers[$pluginIdentifier];
                
                // Centraliza a coleta de dados no PluginRegistry
                $details = $this->pluginRegistry->getPluginDetails($plugin, $commercialAccount);

                $pluginsWithDetails[] = [
                    'installation' => $installation,
                    'plugin' => $plugin,
                    'details' => $details
                ];
            }
        }

        return $this->render('@AppBusiness/plugins/index.html.twig', [
            'pluginsWithDetails' => $pluginsWithDetails
        ]);
    }
}
