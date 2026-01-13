<?php

namespace App\Bundles\Core\Provider\Platform;

use App\Bundles\Core\Dto\StorePluginView;
use App\Bundles\Core\Repository\Platform\PluginRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PluginStoreProvider {

    public function __construct(
        private readonly PluginRepository $pluginRepository,
        private readonly PluginRegistry $registry,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function getStorePlugins(WorkspaceProfileInterface $profile): array
    {
        $rawData = $this->pluginRepository->findStorePluginsForProfile($profile);
        $views = [];

        foreach ($rawData as $item) {
            $entity = $item['plugin'];
            $url = null;
            $count = 0;

            if ($item['installed']) {
                $service = $this->registry->get($entity->getIdentifier());
                if ($service) {
                    $details = $this->registry->getPluginDetails($service, $profile);
                    $url = $this->urlGenerator->generate($details['route'], $details['routeParams']);
                    $count = $details['notificationCount'];
                }
            }

            $views[] = new StorePluginView(
                $entity,
                $item['installed'],
                $url,
                $count,
                $item['installedAt'],
                $item['lastPaymentAt']
            );
        }

        return $views;
    }
}