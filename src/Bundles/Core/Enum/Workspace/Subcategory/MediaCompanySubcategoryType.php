<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum MediaCompanySubcategoryType: string implements LabelledEnumInterface
{
    // Produção Musical e Áudio
    case MUSIC_AUDIO_PRODUCTION = 'producao-musical-e-audio';

    // Produção de Vídeo e Cinema
    case VIDEO_FILM_PRODUCTION = 'producao-de-video-e-cinema';

    // Estúdio Criativo (Design, Animação, Arte)
    case CREATIVE_STUDIO = 'estudio-criativo';

    // Estúdio de Fotografia
    case PHOTOGRAPHY_STUDIO = 'estudio-de-fotografia';

    // Agência de Publicidade e Mídia
    case AD_MEDIA_AGENCY = 'agencia-de-publicidade-e-midia';

    // Canal Digital (YouTube, Podcast, Blog)
    case DIGITAL_CHANNEL = 'canal-digital';

    public function getLabel(): string
    {
        return match($this) {
            self::MUSIC_AUDIO_PRODUCTION => 'Produção musical e áudio',
            self::VIDEO_FILM_PRODUCTION => 'Produção de vídeo e cinema',
            self::CREATIVE_STUDIO => 'Estúdio criativo (design, animação, arte)',
            self::PHOTOGRAPHY_STUDIO => 'Estúdio de fotografia',
            self::AD_MEDIA_AGENCY => 'Agência de publicidade e mídia',
            self::DIGITAL_CHANNEL => 'Canal digital (YouTube, podcast, blog)',
        };
    }
}
