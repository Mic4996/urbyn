<?php

namespace App\Bundles\Workspace\Commercial\Twig;

use App\Bundles\Core\Onboarding\OnboardingRegistry;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class CommercialExtension extends AbstractExtension
{
    public function __construct(
        private readonly Packages $assetPackages,
        private readonly ParameterBagInterface $parameterBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly OnboardingRegistry $onboardingRegistry,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('commercial_config', [$this, 'getConfig']),
            new TwigFunction('commercial_logo_path', [$this, 'getLogoPath']),
            new TwigFunction('commercial_cover_path', [$this, 'getCoverPath']),
            new TwigFunction('commercial_url', [$this, 'getProfileUrl']),
            new TwigFunction('onboarding_registry', [$this, 'getOnboardingRegistry']),
        ];
    }

    public function getOnboardingRegistry(): OnboardingRegistry
    {
        return $this->onboardingRegistry;
    }

    public function getConfig(string $key)
    {
        // Facilita o acesso aos parâmetros definidos no nosso bundle
        $fullKey = "commercial_bundle.{$key}";
        
        if ($this->parameterBag->has($fullKey)) {
            return $this->parameterBag->get($fullKey);
        }

        return null;
    }

    public function getLogoPath(?CommercialAccount $commercialAccount): string
    {
        $default = $this->getConfig('logo.default_path');

        if (!$commercialAccount) {
            // Se não houver perfil comercial, retorna a logo padrão
            return $this->assetPackages->getUrl($default);
        }

        $path = $commercialAccount->getDisplayLogo();
        if (empty($path)) {
            // Se o perfil não tem uma logo, retorna a logo padrão
            return $this->assetPackages->getUrl($default);
        }
        return $path;
    }

    public function getCoverPath(?CommercialAccount $commercialAccount): string
    {
        $default = $this->getConfig('cover.default_path');

        if (!$commercialAccount) {
            // Se não houver perfil comercial, retorna a capa padrão
            return $this->assetPackages->getUrl($default);
        }

        $path = $commercialAccount->getDisplayCover();
        if (empty($path)) {
            return $this->assetPackages->getUrl($default);
        }
        return $path;
    }

    public function getProfileUrl(?CommercialAccount $account, int $referenceType = UrlGeneratorInterface::ABSOLUTE_URL): string
    {
        // Se não houver conta ou não houver slug, evitamos o erro de rota
        if (!$account || !$account->getSlug()) {
            return '#';
        }

        return $this->urlGenerator->generate(
            "wpc.client.index",
            ["workspace_profile_slug" => $account->getSlug()],
            $referenceType
        );
    }
}
