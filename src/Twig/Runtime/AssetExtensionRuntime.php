<?php

namespace App\Twig\Runtime;

use App\Entity\User;
use Symfony\Component\Asset\Packages;
use Twig\Extension\RuntimeExtensionInterface;

class AssetExtensionRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private Packages $assetPackages,
        private string $defaultAvatarPath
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

}
