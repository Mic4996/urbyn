<?php

namespace App\Bundles\Workspace\Commercial\Controller\Client;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginShortcutInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Bundles\Workspace\Commercial\Service\ProfileSidebarProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class IndexController extends AbstractController
{
    public function __construct(
        private readonly ProfileSidebarProvider $sidebarProvider,
        private readonly PluginRegistry $pluginRegistry
    ) {}

    #[Route(name: 'index')]
    public function __invoke(WorkspaceProfile $profile): Response
    {
        $shortcuts = [];
        foreach ($profile->getPluginInstallations() as $installation) {

            $kernel = $this->pluginRegistry->get($installation->getPluginKernelSync()->getIdentifier());

            // Só processamos se o Plugin implementar a interface de Atalhos
            if ($kernel instanceof PluginShortcutInterface) {
                $shortcutData = $kernel->getShortcutData($profile);
                if (empty($shortcutData)) {
                    continue;
                }

                $shortcuts[] = [
                    'title'     => $kernel->getShortcutTitle(),
                    'component' => $kernel->getShortcutComponent(), // Enum (Grid, Carousel...)
                    'items'     => $shortcutData,   // Coleção de ShortcutItem
                    'template'  => $kernel->getShortcutTemplate(),
                    'link'      => $kernel->getShortcutLink($profile),
                    'linkText'  => $kernel->getShortcutLinkText()
                ];
            }
        }

        return $this->render('@wpc/client/index.html.twig', [
            'profile' => $profile,
            'shortcuts' => $shortcuts,
            'sidebar' => $this->sidebarProvider->getSidebarData($profile),
        ]);
    }
}
