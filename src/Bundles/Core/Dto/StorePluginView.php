<?php

namespace App\Bundles\Core\Dto;

use App\Bundles\Core\Entity\Platform\PluginKernelSync;

class StorePluginView
{
    public function __construct(
        public readonly PluginKernelSync $entity,
        public readonly bool $isInstalled,
        public readonly ?string $managerUrl = null,
        public readonly ?\DateTimeImmutable $installedAt = null,
        public readonly ?\DateTimeImmutable $lastPaymentAt = null,
    ) {}
}