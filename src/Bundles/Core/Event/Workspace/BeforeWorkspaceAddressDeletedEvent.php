<?php

namespace App\Bundles\Core\Event\Workspace;

use App\Bundles\Core\Entity\Workspace\Address;
use Symfony\Contracts\EventDispatcher\Event;

class BeforeWorkspaceAddressDeletedEvent extends Event
{
    public const NAME = 'address.before_delete';

    public function __construct(
        private readonly Address $address
    ) {}

    public function getAddress(): Address { return $this->address; }
    
    public function getWorkspaceId(): int { 
        return $this->address->getProfile()->getId(); 
    }
}