<?php

namespace App\Bundles\Core\Service\Workspace;

use App\Bundles\Workspace\Context\WorkspaceProfileContext;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

class WorkspaceUrlResolver
{
    public function __construct(
        private readonly WorkspaceProfileContext $profileContext,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    /**
     * Resolve a rota dinamicamente com base no prefixo do perfil.
     * Caso a rota não exista, retorna a URL base do workspace.
     */
    public function resolveRoute(string $suffix, array $params = []): ?string
    {
        $context = $this->profileContext->getContext();
        $workspaceData = $context['workspace'] ?? [];
        /** @var WorkspaceProfileInterface|null $profile  */
        $profile = $workspaceData['profile'] ?? null;
        $baseUrl = $workspaceData['url'] ?? '/';

        if (!$profile) {
            return $baseUrl;
        }

        try {
            // Tenta gerar a rota: prefixo_do_perfil.sufixo (ex: commercial_manager.gateway.index)
            $routeName = sprintf('%s.%s', $profile->getRoutePrefix(), $suffix);
            
            return $this->urlGenerator->generate($routeName, $params);
        } catch (RouteNotFoundException|MissingMandatoryParametersException $e) { 
            // Fallback: Se a rota específica falhar, retornamos para a base do workspace
            return null;
        }
    }
}