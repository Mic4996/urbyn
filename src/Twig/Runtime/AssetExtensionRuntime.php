<?php

namespace App\Twig\Runtime;

use App\Entity\User;
use Symfony\Component\Asset\Packages;
use Twig\Extension\RuntimeExtensionInterface;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;

class AssetExtensionRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private Packages $assetPackages,
        private string $defaultAvatarPath,
        private string $defaultLogoBusinessPath
    ) {
    }

    /**
     * Recebe um objeto User e retorna a URL correta para o seu avatar.
     */
    public function getAvatarPath(?User $user): string
    {
        if (!$user) {
            return $this->assetPackages->getUrl($this->defaultAvatarPath);
        }

        $path = $user->getDisplayAvatar();

        if (empty($path)) {
            return $this->assetPackages->getUrl($this->defaultAvatarPath);
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }
        
        return $this->assetPackages->getUrl($path);
    }

    /**
     * Recebe um objeto CommercialAccount e retorna a URL correta para a sua logo.
     */
    public function getLogoBusinessPath(?CommercialAccount $commercialAccount): string
    {
        if (!$commercialAccount) {
            // Se não houver perfil comercial, retorna a logo padrão
            return $this->assetPackages->getUrl($this->defaultLogoBusinessPath);
        }

        $path = $commercialAccount->getDisplayLogo();

        if (empty($path)) {
            // Se o perfil não tem uma logo, retorna a logo padrão
            return $this->assetPackages->getUrl($this->defaultLogoBusinessPath);
        }
        
        // Assumimos que o getLogoUrl() já retorna uma URL completa
        return $path;
    }
}
