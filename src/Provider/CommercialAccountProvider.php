<?php

namespace App\Provider;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountNotFoundException;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use  App\Bundles\Workspace\Registry\WorkspaceProfileResolverRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\RouterInterface;

class CommercialAccountProvider
{
    private ?CommercialAccount $account = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $profileResolver,
        private readonly CommercialAccountRepository $repository,
        private readonly RouterInterface $router,
        private readonly Security $security,
    ) {}

    public function get(): ?CommercialAccount
    {
        if ($this->account !== null) {
            return $this->account;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return null;
        }

        try {
            $this->account = $this->profileResolver->resolveForCurrentUser();
            return $this->account;
        } catch (CommercialAccountNotFoundException $e) {
            return null;
        }
    }

    public function getWorkspaceUrl(): ?string
    {
        if (!$this->get()) {
            return $this->router->generate("business_creation.profile_create_wizard_start");
        }

        $route = $this->profileResolver->getWorkspaceRoute();
        if (!$route) {
            return null;
        }

        return $this->router->generate($route, [
            'business_id' => $this->account->getId()
        ]);
    }

    public function getByHandle(string $handle): ?CommercialAccount
    {
        return $this->repository->findByHandle($handle);
    }
}
