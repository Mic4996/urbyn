<?php

namespace App\Bundles\Core\Validator\Workspace\Guard;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspacePaymentValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class WorkspacePaymentGuard
{
    /** @param iterable<WorkspacePaymentValidatorInterface> $validators */
    public function __construct(
        #[AutowireIterator(tag: 'app.workspace_payment_validator')]
        private iterable $validators
    ) {}

    /**
     * Valida se a transição de configurações de pagamento é permitida.
     * @throws \DomainException Caso algum validador negue a operação.
     */
    public function checkTransition(WorkspaceProfile $profile, PaymentMethodSetting $targetSettings): void
    {
        foreach ($this->validators as $validator) {
            $validator->validate($profile, $targetSettings);
        }
    }
}