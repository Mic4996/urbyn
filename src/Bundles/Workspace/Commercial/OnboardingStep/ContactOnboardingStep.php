<?php

namespace App\Bundles\Workspace\Commercial\OnboardingStep;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Onboarding\OnboardingStepInterface;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.onboarding_step')]
class ContactOnboardingStep implements OnboardingStepInterface
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
    ) {}

    public function isComplete(): bool {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $contact = $profile->getContact();
        
        if (null === $contact) {
            return false;
        }

        return !empty($contact->getPhone());
    }
    
    public function getDescription(): array
    { 
        return [
            'Adicione um telefone para atendimento.', 
            'Informe e-mails para suporte e cobrança. (Opcional)'
        ];
    }

    public function getLabel(): string { 
        return 'Informações de Contato'; 
    }

    public function getRoute(): string { 
        // Ajuste conforme a sua estrutura de rotas
        return 'wpc.contact.index'; 
    }

    public function getPriority(): int { 
        // Prioridade 30, aparecendo após Endereço (10) e Horários (20)
        return 30; 
    }
}