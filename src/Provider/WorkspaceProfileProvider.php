<?php

namespace App\Provider;

use App\Bundles\Workspace\CommercialBundle\Exception\CommercialAccountNotFoundException;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use  App\Bundles\Workspace\Registry\WorkspaceProfileResolverRegistry;
use App\Context\AccessContext;
use App\Enum\ProductType;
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

        $productType = $this->subscriptionProvider->getProductType();
        if (!$productType || !$this->profileResolver->supportsType($productType)) {
            return null;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return null;
        }

        try {
            $this->profile = $this->profileResolver->resolve($user, $productType);
            return $this->profile;
        } catch (CommercialAccountNotFoundException) {
            return null;
        }
    }

    public function getWorkspaceUrl(): ?string
    {
        $productType = $this->subscriptionProvider->getProductType();
        if (!$productType) {
            return null;
        }

        $profile = $this->getProfile();

        if ($profile === null) {
            $creationRoute = $this->profileResolver->getCreationRouteName($productType);
            return $this->router->generate($creationRoute);
        }

        $managerRoute = $this->profileResolver->getManagerRouteName($productType);
        $managerParams = $this->profileResolver->getManagerRouteParams($productType, $profile);

        return $this->router->generate($managerRoute, $managerParams);
    }

}
