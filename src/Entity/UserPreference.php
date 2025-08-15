<?php

namespace App\Entity;

use App\Repository\UserPreferenceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserPreferenceRepository::class)]
#[ORM\Table(name: 'user__preference')]
class UserPreference
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?bool $themeDark = false;

    #[ORM\Column]
    private ?bool $cookieConsent = false;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'preference', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setThemeDark(bool $themeDark): static
    {
        $this->themeDark = $themeDark;

        return $this;
    }

    public function getThemeDark(): ?bool
    {
        return $this->themeDark;
    }

    public function getTheme(): string
    {
        return $this->themeDark ? 'dark' : 'light';
    }

    public function getCookieConsent(): ?bool
    {
        return $this->cookieConsent;
    }

    public function setCookieConsent(bool $cookieConsent): static
    {
        $this->cookieConsent = $cookieConsent;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
