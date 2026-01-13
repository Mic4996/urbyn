<?php

namespace App\Provider;

use App\Bundles\Workspace\Commercial\Exception\CommercialAccountNotFoundException;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use  App\Bundles\Core\Registry\Workspace\WorkspaceProfileResolverRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\RouterInterface;

class WorkspaceProfileProvider
{
    private ?WorkspaceProfileInterface $profile = null;

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly WorkspaceProfileResolverRegistry $profileResolver,
        private readonly RouterInterface $router,
        private readonly Security $security,
    ) {}

    public function getProfile(): ?WorkspaceProfileInterface
    {
        if ($this->profile !== null) {
            return $this->profile;
        }

        $profileType = $this->subscriptionProvider->getProfileType();
        if (!$profileType || !$this->profileResolver->supportsType($profileType)) {
            return null;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return null;
        }

        try {
            $this->profile = $this->profileResolver->resolve($user, $profileType);
            return $this->profile;
        } catch (CommercialAccountNotFoundException) {
            return null;
        }
    }

    public function getWorkspaceUrl(): ?string
    {
        $profileType = $this->subscriptionProvider->getProfileType();
        if (!$profileType) {
            return null;
        }

        $profile = $this->getProfile();

        if ($profile === null) {
            $creationRoute = $this->profileResolver->getCreationRouteName($profileType);
            return $this->router->generate($creationRoute);
        }

        $managerRoute = $this->profileResolver->getManagerRouteName($profileType);
        $managerParams = $this->profileResolver->getManagerRouteParams($profileType, $profile);

        return $this->router->generate($managerRoute, $managerParams);
    }

}
