<?php

// src/Twig/Runtime/AssetExtensionRuntime.php

namespace App\Twig\Runtime;

use App\Entity\User;
use Symfony\Component\Asset\Packages;
use Twig\Extension\RuntimeExtensionInterface;

class AssetExtensionRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private Packages $assetPackages,
        private string $defaultAvatarPath // Injetaremos o caminho do avatar padrão
    ) {
    }

    /**
     * Recebe um objeto User e retorna a URL correta para o seu avatar.
     */
    public function getAvatarPath(?User $user): string
    {
        if (!$user) {
            // Se não houver usuário, retorna o avatar padrão
            return $this->assetPackages->getUrl($this->defaultAvatarPath);
        }

        $path = $user->getDisplayAvatar();

        // Se o caminho for nulo ou vazio, retorna o avatar padrão
        if (empty($path)) {
            return $this->assetPackages->getUrl($this->defaultAvatarPath);
        }

        // Se o caminho for uma URL completa (http ou https), retorna diretamente
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }
        
        // Se não for uma URL, usa o sistema de assets do Symfony para gerar o caminho correto
        return $this->assetPackages->getUrl($path);
    }
}