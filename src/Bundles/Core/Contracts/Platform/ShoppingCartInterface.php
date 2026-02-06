<?php

namespace App\Bundles\Core\Contracts\Platform;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Entity\User;
use Doctrine\Common\Collections\Collection;

interface ShoppingCartInterface
{
    public function getWorkspace(): WorkspaceProfile;
    public function getUser(): ?User;
    public function getSessionId(): ?string;

    public function getItems(): Collection;
    public function getSubtotal(): int;
    public function getTotal(): int;
    public function getItemsCount(): int;
}