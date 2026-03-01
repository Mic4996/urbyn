<?php

namespace App\Provider;

use App\Bundles\Workspace\Commercial\Exception\CommercialAccountNotFoundException;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Registry\Workspace\WorkspaceProfileResolverRegistry;
use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;

class WorkspaceProfileProvider
{
    private const DEFAULT_URL = '/app/me';
    private ?WorkspaceProfile $profile = null;
    private array $pluginCache = [];

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly WorkspaceProfileResolverRegistry $profileResolver,
        private readonly PluginInstallationRepository $pluginInstallationRepository,
    ) {}

    public function getUrl(): string 
    {
        $type = $this->subscriptionProvider->getDto()->getProfileType();

        // Se não houver tipo ou o resolver não retornar URL, usamos o fallback constante
        return ($type ? $this->profileResolver->resolveUrl($type) : null) ?? self::DEFAULT_URL;
    }

    public function getWizardUrl(): string
    {
        $type = $this->subscriptionProvider->getDto()->getProfileType();

        // Se não houver tipo ou o resolver não retornar URL, usamos o fallback constante
        return ($type ? $this->profileResolver->resolveWizardUrl($type) : null) ?? self::DEFAULT_URL;
    }

    public function getProfile(): ?WorkspaceProfile
    {
        if ($this->profile !== null) {
            return $this->profile;
        }

        $type = $this->subscriptionProvider->getDto()->getProfileType();
        if (!$type) {
            return null;
        }

        try {
            $this->profile = $this->profileResolver->resolve($type);
            return $this->profile;
        } catch (CommercialAccountNotFoundException) {
            return null;
        }
    }

    public function isPluginActive(string $pluginSlug): bool
    {
        $profile = $this->getProfile();
        if (!$profile) {
            return false;
        }

        // Cache para evitar múltiplas queries no mesmo request
        $cacheKey = $profile->getId() . '_' . $pluginSlug;
        if (isset($this->pluginCache[$cacheKey])) {
            return $this->pluginCache[$cacheKey];
        }

        $active = $this->pluginInstallationRepository->isPluginActiveForProfile(
            $pluginSlug, 
            $profile
        );

        return $this->pluginCache[$cacheKey] = $active;
    }
}
