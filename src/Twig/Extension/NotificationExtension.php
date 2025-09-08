<?php

namespace App\Twig\Extension;

use App\Context\UserContext;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private readonly UserContext $userContext
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('getUnreadNotificationCount', [$this, 'getUnreadNotificationCount']),
        ];
    }

    public function getUnreadNotificationCount(): int
    {
        // Chama a lógica de contagem do UserContext
        return $this->userContext->getUnreadNotificationCount();
    }
}
