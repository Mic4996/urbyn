<?php

namespace App\Twig\Extension;

use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class RouteResolverExtension extends AbstractExtension
{
    public function __construct(private readonly RouterInterface $router)
    {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('resolve_route', [$this, 'resolveRoute']),
        ];
    }

    /**
     * Resolve o nome de uma rota e retorna a URL se ela existir,
     * caso contrário, retorna um fallback.
     *
     * @param string|null $routeName O nome da rota a ser resolvida.
     * @param string|null $prefix O prefixo da rota (ex: 'app_business').
     */
    public function resolveRoute(?string $routeName, ?string $prefix = null): string
    {
        if (is_null($routeName)) {
            return 'javascript:void(0)';
        }

        // Tenta encontrar a rota sem o prefixo primeiro
        if ($this->router->getRouteCollection()->get($routeName)) {
            return $this->router->generate($routeName);
        }

        // Se a rota original não existir e um prefixo for fornecido,
        // tenta encontrar a rota com o prefixo
        $fullRouteName = $prefix ? $prefix . '.' . $routeName : $routeName;
        if ($prefix && $this->router->getRouteCollection()->get($fullRouteName)) {
            return $this->router->generate($fullRouteName);
        }

        // Se nenhuma rota for encontrada, retorna o fallback
        return 'javascript:void(0)';
    }
}