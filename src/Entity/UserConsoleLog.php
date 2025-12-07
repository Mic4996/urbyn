<?php

namespace App\Entity;

use App\Repository\UserConsoleLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserConsoleLogRepository::class)]
#[ORM\Table(name: 'user_console_logs')]
class UserConsoleLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * O registro de acesso do console que realizou a ação.
     */
    #[ORM\ManyToOne(targetEntity: UserConsole::class)]
    #[ORM\JoinColumn(nullable: false)]
    private UserConsole $userConsole;

    /**
     * Identificador da ação (ex: 'role_provisioning', 'password_change', 'user_deactivation').
     */
    #[ORM\Column(length: 255)]
    private string $action;

    /**
     * Detalhes adicionais da operação (ex: 'User: 123, Role: ROLE_ADMIN').
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $details = null;

    /**
     * Timestamp da ação.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $loggedAt;

    public function __construct()
    {
        $this->loggedAt = new \DateTimeImmutable();
    }

    // --- Getters e Setters ---

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserConsole(): UserConsole
    {
        return $this->userConsole;
    }

    public function setUserConsole(UserConsole $userConsole): static
    {
        $this->userConsole = $userConsole;

        return $this;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function setAction(string $action): static
    {
        $this->action = $action;

        return $this;
    }

    public function getDetails(): ?string
    {
        return $this->details;
    }

    public function setDetails(?string $details): static
    {
        $this->details = $details;

        return $this;
    }

    public function getLoggedAt(): \DateTimeImmutable
    {
        return $this->loggedAt;
    }

    public function setLoggedAt(\DateTimeImmutable $loggedAt): static
    {
        $this->loggedAt = $loggedAt;

        return $this;
    }
}