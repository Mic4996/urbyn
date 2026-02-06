<?php

namespace App\Bundles\Core\Entity\Traits;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Trait para expansão de características de produtos/serviços.
 * Centraliza flags de comportamento que podem ser reutilizadas por qualquer plugin.
 */
trait ProductFeaturesTrait
{
    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    protected bool $hasColors = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    protected bool $hasSizes = false;

    public function hasColors(): bool { return $this->hasColors; }
    public function setHasColors(bool $hasColors): static { $this->hasColors = $hasColors; return $this; }

    public function hasSizes(): bool { return $this->hasSizes; }
    public function setHasSizes(bool $hasSizes): static { $this->hasSizes = $hasSizes; return $this; }
}