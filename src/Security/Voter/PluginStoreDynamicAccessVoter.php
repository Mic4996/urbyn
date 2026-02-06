<?php

namespace App\Security\Voter;

use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class PluginStoreDynamicAccessVoter extends Voter
{
    // Prefixo padrão para as permissões de plugin
    public const PREFIX = 'PLUGIN_ACCESS_';

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        // Suporta qualquer atributo que comece com PLUGIN_ACCESS_
        // Ex: PLUGIN_ACCESS_BOOKING, PLUGIN_ACCESS_SHOP, etc.
        return str_starts_with($attribute, self::PREFIX);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // (Isso evita que alguém acesse um plugin mesmo que o tenha instalado, caso a assinatura expire)
        if ($this->subProvider->getFeature('plugin_store_access') === null) {
            return false;
        }

        // Extraímos o slug do plugin do atributo (ex: 'PLUGIN_ACCESS_BOOKING' vira 'booking')
        $pluginSlug = strtolower(str_replace(self::PREFIX, '', $attribute));

        // Verificamos se este plugin específico está instalado e ativo para o Workspace
        return $this->wsProvider->isPluginActive($pluginSlug);
    }
}