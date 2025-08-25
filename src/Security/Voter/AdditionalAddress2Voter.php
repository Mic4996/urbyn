<?php

namespace App\Security\Voter;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Enum\FeatureTypes;
use App\Service\Subscription\SubscriptionFeatureChecker;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class AdditionalAddress2Voter extends Voter
{
    public const ACCESS = 'ADDITIONAL_ADDRESS_2_ACCESS';

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly SubscriptionFeatureChecker $featureChecker,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $workspaceProfile = $this->workspaceProfileResolverRegistry->resolveForCurrentUser();
        if (!$workspaceProfile instanceof WorkspaceProfileInterface) {
            return false;
        }

        $product = $this->workspaceProfileResolverRegistry->getProduct();
        if ($product === null) {
            return false;
        }

        return $this->featureChecker->getFeature($product, FeatureTypes::ADDITIONAL_ADDRESS_2) !== null;
    }
}
