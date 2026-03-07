<?php

namespace App\Bundles\Workspace\Commercial\OnboardingStep;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Onboarding\OnboardingStepInterface;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.onboarding_step')]
class HoursOnboardingStep implements OnboardingStepInterface
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
    ) {}

    public function isComplete(): bool {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        return $profile->getWeekdayHour() !== null;
    }
    public function getDescription(): array
    { 
        return ['Selecione os dias e horários.'];
    }
    public function getLabel(): string { return 'Horários de Funcionamento'; }
    public function getRoute(): string { return 'wpc.weekday_hours.index'; }
    public function getPriority(): int { return 20; }
}