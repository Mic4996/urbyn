<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Backend;

use App\Bundles\PluginsBundle\Repository\PluginInstallationRepository;
use App\Bundles\PluginsBundle\Service\PluginRegistry;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Security\Voter\CommercialAccountVoter;
use App\Security\Voter\PluginStoreVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class CommercialPluginController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly PluginInstallationRepository $pluginInstallationRepository,
        private readonly PluginRegistry $pluginRegistry,
    ) {}

    /**
     * Lista todos os plugins instalados para o perfil comercial do usuário.
     *
     * @return Response A resposta HTTP contendo a lista de plugins.
     */
    #[Route('/plugins', name: 'plugins', methods: ['GET'])]
    public function listInstallations(): Response
    {
        // Verifica se o usuário tem permissão para a loja de plugins
        if (!$this->isGranted(PluginStoreVoter::ACCESS)) {
            $this->addFlash(Toast::INFO, 'Recurso de plugins não disponível em sua assinatura.');
            return $this->redirectToRoute('app_business.profile');
        }

        // Verifica se o usuário tem permissão de acesso ao perfil comercial
        if (!$this->isGranted(CommercialAccountVoter::ACCESS)) {
            $this->addFlash(Toast::INFO, 'Você precisa de uma assinatura compativel para acessar plugins.');
            return $this->redirectToRoute('app_business.profile');
        }

        // Obtém o perfil comercial (agora sabemos que existe)
        $commercialAccount = $this->businessContext->getCommercialAccount();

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
