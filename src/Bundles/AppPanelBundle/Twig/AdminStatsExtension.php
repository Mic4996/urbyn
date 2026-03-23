<?php

namespace App\Bundles\AppPanelBundle\Twig;

use App\Repository\UserIdentificationRepository;
use App\Repository\UserRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AdminStatsExtension extends AbstractExtension
{
    public function __construct(
        private UserIdentificationRepository $repository,
        private UserRepository $userRepository
    ) {}

    public function getFunctions(): array
    {
        return [
            // Registra a função para usar no Twig como getPendingVerificationCount()
            new TwigFunction('getPendingVerificationCount', [$this, 'getPendingCount']),
            new TwigFunction('getNewUsersTodayCount', [$this, 'getUsersTodayCount']),
        ];
    }

    public function getPendingCount(): int
    {
        return $this->repository->countPendingVerifications();
    }

    public function getUsersTodayCount(): int
    {
        return $this->userRepository->countNewUsersToday();
    }
}