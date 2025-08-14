<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialHandleHistoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommercialHandleHistoryRepository::class)]
#[ORM\Table(name: 'commercial_account__handle_history')]
#[ORM\HasLifecycleCallbacks]
class CommercialHandleHistory
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name:'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CommercialAccount::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CommercialAccount $commercialAccount;
    
    #[ORM\Column(type: 'string', name: 'handle', length: 20)]
    #[Assert\Length(max: 20, maxMessage: 'Handle must be at most {{ limit }} characters long')] 
    private string $handle;

    #[ORM\Column(type: 'datetime', name: 'changedAt')]
    private \DateTimeInterface $changedAt;

    public function __construct(CommercialAccount $commercialAccount, string $handle)
    {
        $this->commercialAccount = $commercialAccount;
        $this->handle = $handle;
        $this->changedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommercialAccount(): CommercialAccount
    {
        return $this->commercialAccount;
    }

    public function setCommercialAccount(CommercialAccount $commercialAccount): self
    {
        $this->commercialAccount = $commercialAccount;
        return $this;
    }

    public function getHandle(): string
    {
        return $this->handle;
    }

    public function getChangedAt(): \DateTimeInterface
    {
        return $this->changedAt;
    }

    /**
     * Verifica se é permitido alterar o handle apartir da data de alteração.
     * 
     * @return bool
     */
    public function isAllowedToChangeHandle(): bool
    {
        $now = new \DateTime();
        $diff = $now->diff($this->changedAt);
        return $diff->days >= 30;
    }
}