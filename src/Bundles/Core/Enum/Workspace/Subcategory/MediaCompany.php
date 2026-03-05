<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class MediaCompany implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::MEDIA_COMPANY;
    }

    public static function getList(): array
    {
        return [
            'Produção musical e áudio',
            'Produção de vídeo e cinema',
            'Estúdio criativo (design, animação, arte)',
            'Estúdio de fotografia',
            'Agência de publicidade e mídia',
            'Canal digital (YouTube, podcast, blog)',
        ];
    }
}