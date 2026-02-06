<?php

namespace App\Bundles\Core\Validator\Workspace\Guard\Plugin;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PluginStateGuard
{
    /** @param iterable<PluginStateValidatorInterface> $validators */
    public function __construct(
        #[AutowireIterator(tag: 'app.plugin_state_validator')]
        private iterable $validators
    ) {}

    /**
     * Verifica se uma transição de estado é permitida.
     * Lança exceção se for negada.
     */
    public function checkTransition(WorkspaceProfile $profile, string $pluginAlias, bool $targetState): void
    {
        foreach ($this->validators as $validator) {
            if ($validator->supports($pluginAlias)) {
                $validator->validate($profile, $targetState);
            }
        }
    }
}