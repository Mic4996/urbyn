<?php

namespace App\Bundles\Core\Dto\Platform;

// Representa um tamanho (vindo do SizeTrait)
final class ShortcutSize {
    public function __construct(
        public string $abbreviation,
        public ?string $name = null,
        public int $priceModifier = 0
    ) {}
}