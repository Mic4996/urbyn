<?php

namespace App\Bundles\Plugins\Booking\Provider;

use App\Bundles\Core\Contracts\Platform\PluginLinkProviderInterface;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Plugins\Booking\BookingKernel;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AutoconfigureTag('platform.plugin_link_provider')]
class BookingLinkProvider implements PluginLinkProviderInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public function supports(mixed $subject): bool
    {
        // Suporta se for a instância do Kernel, a classe ou a string identificadora
        return $subject instanceof BookingKernel 
            || $subject === BookingKernel::class 
            || $subject === 'booking';
    }

    public function getClientLink(WorkspaceProfileInterface $profile, mixed $subject = null): string
    {
        return $this->urlGenerator->generate('booking_client.catalog.index', [
            'workspace_profile_slug' => $profile->getSlug()
        ]);
    }

    public function getAdminLink(WorkspaceProfileInterface $profile, mixed $subject = null): string
    {
        return $this->urlGenerator->generate('booking_manager.catalog.index');
    }
}