<?php

namespace App\Bundles\Workspace\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'workspace_profiles')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'profile_type', type: 'string')]
/* 'affiliate'  => \App\Bundles\Workspace\AppAffiliateBundle\Entity\AffiliateProfile::class, */
#[ORM\DiscriminatorMap([
    'commercial' => CommercialAccount::class,
])]
abstract class WorkspaceProfile implements WorkspaceProfileInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'workspaceProfiles', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected User $user;

    #[ORM\Column(type: 'string', name: 'name', length: 120)]
    protected string $name;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }
}
