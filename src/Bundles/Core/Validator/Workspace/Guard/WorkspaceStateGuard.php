<?php

namespace App\Bundles\Core\Validator\Workspace\Guard;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Event\Workspace\WorkspaceStateChangedEvent;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class WorkspaceStateGuard
{
    /** @param iterable<WorkspaceStateValidatorInterface> $validators */
    public function __construct(
        #[AutowireIterator('app.workspace_state_validator')]
        private iterable $validators,
        private readonly EventDispatcherInterface $dispatcher
    ) {}

    public function toggleState(WorkspaceProfile $profile, bool $activate): void
    {
        // Roda as validações (Lança exceção se algo falhar)
        foreach ($this->validators as $validator) {
            $validator->validate($profile, $activate);
        }

        // Persistência
        $profile->setIsActive($activate);

        // Notificação para o Ecossistema
        $this->dispatcher->dispatch(
            new WorkspaceStateChangedEvent($profile->getId(), $activate),
            WorkspaceStateChangedEvent::NAME
        );
    }

}