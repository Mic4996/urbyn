<?php

namespace App\Bundles\Core\Enum\Platform;

enum ShortcutComponent: string
{
    case GRID     = 'grid';
    case CAROUSEL = 'carousel';
    case LIST     = 'list';
    case BANNER   = 'banner';

    public function isGrid(): bool { return $this === self::GRID; }
    public function isCarousel(): bool { return $this === self::CAROUSEL; }
    public function isList(): bool { return $this === self::LIST; }
    public function isBanner(): bool { return $this === self::BANNER; }
}