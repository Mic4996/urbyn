<?php

namespace App\Bundles\Workspace\Commercial\Resolver;

use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileResolverInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Workspace\Commercial\Repository\CommercialAccountRepository;
use App\Provider\UserProvider;
use Soap\Url;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AutoconfigureTag('app.workspace_profile_resolver')]
class CommercialAccountResolver implements WorkspaceProfileResolverInterface
{
    public function __construct(
        private readonly UserProvider $userProvider,
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public function supports(PlanProfileType $type): bool
    {
        return $type === PlanProfileType::COMMERCIAL;
    }

    public static function getSupportedType(): PlanProfileType {
        return PlanProfileType::COMMERCIAL;
    }

    public function resolve(): ?WorkspaceProfile
    {
        $user = $this->userProvider->getUser();
        if (!$user) {
            return null;
        }

        return $this->commercialAccountRepository->findOneBy(['user' => $user]);
    }

    public function resolveUrl(): string
    {
        return $this->urlGenerator->generate('wpc.index');
    }

    public function resolveWizardUrl(): string {
        return $this->urlGenerator->generate('wpc.create');
    }
    
}
