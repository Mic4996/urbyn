<?php

namespace App\Entity;

use App\Entity\User;
use App\Repository\UserEmailChangeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserEmailChangeRepository::class)]
#[ORM\Table(name: 'user__email_changes')]
class UserEmailChange
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * @var User
     */
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'emailChanges' , cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    //#[ORM\Column(type: 'string', name: "token", unique: true)]
    //private string $token;

    // old email address before the change
    #[ORM\Column(type: 'string', name: 'oldEmail')]
    private string $oldEmail;

    // new email address to be set
    #[ORM\Column(type: 'string', name: 'newEmail')]
    private string $newEmail;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    //#[ORM\Column(type: 'datetime', name: 'expiresAt')]
    //private \DateTimeInterface $expiresAt;

    //#[ORM\Column(type: 'datetime', name: 'completedAt', nullable: true)]
    //private ?\DateTimeInterface $completedAt = null;

    // Confirmed old email address
    //#[ORM\Column(type: 'boolean', name: 'confirmedOldEmail')]
    //private bool $confirmedOldEmail = false;

    // date de confirmation of the old email address
    #[ORM\Column(type: 'datetime', name: 'confirmedOldEmailAt', nullable: true)]
    private ?\DateTimeInterface $confirmedOldEmailAt = null;

    // Confirmed new email address
    //#[ORM\Column(type: 'boolean', name: 'confirmedNewEmail')]
    //private bool $confirmedNewEmail = false;

    // date de confirmation of the new email address
    //#[ORM\Column(type: 'datetime', name: 'confirmedNewEmailAt', nullable: true)]
    //private ?\DateTimeInterface $confirmedNewEmailAt = null;

    /**
     * @return string|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return null|User
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param null|User $user
     */
    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * @return string
     */
    public function getOldEmail(): string
    {
        return $this->oldEmail;
    }

    /**
     * @param string $oldEmail
     */
    public function setOldEmail(string $oldEmail): self
    {
        $this->oldEmail = $oldEmail;
        return $this;
    }

    /**
     * @return string
     */
    public function getNewEmail(): string
    {
        return $this->newEmail;
    }

    /**
     * @param string $newEmail
     */
    public function setNewEmail(string $newEmail): self
    {
        $this->newEmail = $newEmail;
        return $this;
    }

    /**
     * @return \DateTimeInterface
     */
    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    /**
     * @param \DateTimeInterface $createdAt
     */
    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * @return \DateTimeInterface|null
     */
    public function getConfirmedOldEmailAt(): ?\DateTimeInterface
    {
        return $this->confirmedOldEmailAt;
    }

    /**
     * @param \DateTimeInterface|null $confirmedOldEmailAt
     */
    public function setConfirmedOldEmailAt(?\DateTimeInterface $confirmedOldEmailAt): self
    {
        $this->confirmedOldEmailAt = $confirmedOldEmailAt;
        return $this;
    }
}