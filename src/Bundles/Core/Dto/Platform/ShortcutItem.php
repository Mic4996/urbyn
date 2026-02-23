<?php

namespace App\Bundles\Core\Dto\Platform;

final class ShortcutItem
{
    /**
     * @param ShortcutColor[] $colors
     * @param ShortcutSize[] $sizes
     */
    public function __construct(
        private string $title,
        private ?string $subtitle = null,
        private ?int $price = null,
        private ?string $imageUrl = null,
        private ?string $link = null,
        private ?string $linkText = null,
        private array $colors = [],
        private array $sizes = [],
        private array $metadata = []
    ) {}

    public function getTitle(): string { return $this->title; }
    public function getSubtitle(): ?string { return $this->subtitle; }
    public function getPrice(): ?int { return $this->price; }
    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function getLink(): ?string { return $this->link; }
    public function getLinkText(): ?string { return $this->linkText; }
    public function getMetadata(): array { return $this->metadata; }
    public function getColors(): array { return $this->colors; }
    public function getSizes(): array { return $this->sizes; }

    public function hasPrice(): bool { return $this->price !== null; }
    public function hasVariants(): bool { 
        return !empty($this->colors) || !empty($this->sizes); 
    }
}