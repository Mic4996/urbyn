<?php

namespace App\Bundles\Core\Dto\Platform;

// Representa uma cor (vinda do ColorTrait)
final class ShortcutColor {
    public function __construct(
        public string $name,
        public ?string $hex = null,
        public int $priceModifier = 0
    ) {}
}