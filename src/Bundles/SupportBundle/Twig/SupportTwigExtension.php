<?php

namespace App\Bundles\SupportBundle\Twig;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class SupportTwigExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ParameterBagInterface $parameterBag
    ) {}

    /**
     * Este método define as variáveis globais que estarão disponíveis em todos os templates Twig.
     */
    public function getGlobals(): array
    {
        // Em vez de criar muitas variáveis globais, criamos um único objeto 'support_config'.
        // Isto mantém o namespace global do Twig limpo e organizado.
        // Se no futuro você tiver mais configurações, basta adicioná-las aqui.
        return [
            'support_config' => [
                'websocket_enabled' => $this->parameterBag->get("support_websocket_enabled"),
                'websocket_host' => $this->parameterBag->get("support_websocket_host"),
                'websocket_broadcast_url' => $this->parameterBag->get("support_websocket_broadcast_url"),
                'vapid_public_key' => $this->parameterBag->get("support_vapid_public_key"),
            ],
        ];
    }

    public function getFunctions(): array
    {
        return [];
    }
}
