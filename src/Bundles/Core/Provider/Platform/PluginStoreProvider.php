<?php

namespace App\Bundles\Core\Provider\Platform;

use App\Bundles\Core\Dto\StorePluginView;
use App\Bundles\Core\Repository\Platform\PluginKernelSyncRepository;
use App\Bundles\Core\Service\Platform\PluginRegistry;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Service\Platform\PluginLinkRegistry;

class PluginStoreProvider {

    public function __construct(
        private readonly PluginKernelSyncRepository $pluginRepository,
        private readonly PluginRegistry $registry,
        private readonly PluginLinkRegistry $linkRegistry
    ) {
    }

    public function getStorePlugins(WorkspaceProfileInterface $profile): array
    {
        $rawData = $this->pluginRepository->findStorePluginsForProfile($profile);
        $views = [];

        foreach ($rawData as $item) {
            $entity = $item['plugin'];
            $url = null;

            if ($item['installed']) {
                $service = $this->registry->get($entity->getIdentifier());
                if ($service) {
                    $url = $this->linkRegistry->getAdminUrl($service, $profile);
                }
            }

            $views[] = new StorePluginView(
                $entity,
                $item['installed'],
                $url,
                $item['installedAt'],
                $item['lastPaymentAt']
            );
        }

        return $views;
    }
}