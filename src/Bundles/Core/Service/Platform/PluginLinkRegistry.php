<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Platform\PluginLinkProviderInterface;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PluginLinkRegistry
{
    public function __construct(
        #[AutowireIterator(tag: 'platform.plugin_link_provider')]
        private readonly iterable $providers
    ) {}

    public function getProvider(mixed $subject): ?PluginLinkProviderInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($subject)) {
                return $provider;
            }
        }
        return null;
    }

    public function getClientUrl(mixed $subject, WorkspaceProfileInterface $profile): string
    {
        $provider = $this->getProvider($subject);
        return $provider ? $provider->getClientLink($profile, $subject) : '#';
    }

    public function getAdminUrl(mixed $subject, WorkspaceProfileInterface $profile): string
    {
        $provider = $this->getProvider($subject);
        return $provider ? $provider->getAdminLink($profile, $subject) : '#';
    }
}