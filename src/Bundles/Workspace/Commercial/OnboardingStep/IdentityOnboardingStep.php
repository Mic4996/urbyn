<?php

namespace App\Bundles\Workspace\Commercial\OnboardingStep;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Onboarding\OnboardingStepInterface;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/* #[AutoconfigureTag('app.onboarding_step')] */
class IdentityOnboardingStep implements OnboardingStepInterface
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
    ) {}

    public function isComplete(): bool {
        /** @var CommercialAccount $profile */
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        return !empty($profile->getDescription());
    }

    public function getLabel(): string { 
        return 'Identidade do Negócio'; 
    }

    public function getDescription(): array 
    { 
        return [
            'Escreva uma breve descrição de apresentação.',
            'Adicione uma capa. (Opcional)'
        ];
    }

    public function getRoute(): string { 
        // Rota onde o usuário edita a logo e o slogan
        return 'wpc.about.index'; 
    }

    public function getPriority(): int { 
        return 5; 
    }
}