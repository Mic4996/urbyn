<?php

namespace App\Bundles\Workspace\Commercial\OnboardingStep;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Onboarding\OnboardingStepInterface;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.onboarding_step')]
class AddressOnboardingStep implements OnboardingStepInterface
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
    ) {}

    public function isComplete(): bool {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $address = $profile->getAddresses();
        return $address && $address->count() > 0;
    }

    public function getLabel(): string { 
        return 'Endereço Comercial'; 
    }

    public function getDescription(): array
    { 
        return [
            'Informe o endereço do seu local.'
        ];
    }

    public function getRoute(): string {
        return 'wpc.address.index'; 
    }

    public function getPriority(): int { 
        return 10; 
    }
}