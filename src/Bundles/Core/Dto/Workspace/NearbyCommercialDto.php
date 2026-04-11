<?php

namespace App\Bundles\Core\Dto\Workspace;

use App\Bundles\Core\Entity\Workspace\WeekdayHour;

class NearbyCommercialDto
{
    public ?string $displayLogo = null;
    public bool $isOpen = false;

    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public bool $isActive,
        public ?string $logoPath,
        public ?string $category,
        public ?string $slogan,
        public ?string $neighborhood,
        public ?string $city,
        public float $distance,
        ?WeekdayHour $hours = null
    ) {
        // Lógica de renderização simplificada dentro do DTO
        $this->displayLogo = $this->logoPath 
            ? '/uploads/' . $this->logoPath 
            : null; // Se for null, o helper commercial_logo_path cuidará do asset padrão
            
        if ($hours) {
            $this->isOpen = $hours->isOpenNow();
        }
    }
}