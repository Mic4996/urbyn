<?php

namespace App\Bundles\Core\Entity\Workspace;

use App\Bundles\Core\Repository\Workspace\SlugChangeHistoryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SlugChangeHistoryRepository::class)]
#[ORM\Table(name: 'workspace_profile__slug_change_history')]
#[ORM\HasLifecycleCallbacks]
class SlugChangeHistory
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name:'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $workspaceProfile;
    
    #[ORM\Column(type: Types::STRING, length: 20)]
    #[Assert\Length(max: 20, maxMessage: 'Handle must be at most {{ limit }} characters long')] 
    private string $slug;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private \DateTimeInterface $changedAt;

    public function __construct(WorkspaceProfile $workspaceProfile, string $slug)
    {
        $this->workspaceProfile = $workspaceProfile;
        $this->slug = $slug;
        $this->changedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorkspaceProfile(): WorkspaceProfile
    {
        return $this->workspaceProfile;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getChangedAt(): \DateTimeInterface
    {
        return $this->changedAt;
    }

    /**
     * Verifica se é permitido alterar o slug apartir da data de alteração.
     * 
     * @return bool
     */
    public function isAllowedToChangeSlug(): bool
    {
        $now = new \DateTime();
        $diff = $now->diff($this->changedAt);
        return $diff->days >= 30;
    }
}