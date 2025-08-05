<?php

// src/Twig/Extension/AssetExtension.php

namespace App\Twig\Extension;

use App\Twig\Runtime\AssetExtensionRuntime;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AssetExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('avatar_path', [AssetExtensionRuntime::class, 'getAvatarPath']),
            new TwigFunction('logo_business_path', [AssetExtensionRuntime::class, 'getLogoBusinessPath']),
        ];
    }
}