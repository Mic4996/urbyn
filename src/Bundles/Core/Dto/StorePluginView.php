<?php
namespace App\Bundles\Core\Dto;

use App\Bundles\Core\Entity\Platform\Plugin;

class StorePluginView
{
    public function __construct(
        public readonly Plugin $entity,
        public readonly bool $isInstalled,
        public readonly ?string $managerUrl = null,
        public readonly int $notificationCount = 0,
        public readonly ?\DateTimeImmutable $installedAt = null,
        public readonly ?\DateTimeImmutable $lastPaymentAt = null,
    ) {}
}