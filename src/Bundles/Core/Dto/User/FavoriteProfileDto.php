<?php

namespace App\Bundles\Core\Dto\User;

use App\Enum\FavoriteTargetType;
use DateTimeImmutable;

readonly class FavoriteProfileDto
{
    public function __construct(
        public int $favoriteId,
        public string $targetId,
        public FavoriteTargetType $targetType,
        public DateTimeImmutable $favoritedAt,
        public array $commercialAccount,
        public array $product
    ) {
    }
}