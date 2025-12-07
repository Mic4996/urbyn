<?php

namespace App\Service;

use App\Entity\UserConsole;
use App\Entity\UserConsoleLog;
use Doctrine\ORM\EntityManagerInterface;

class UserConsoleLogger
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Registra uma ação administrativa no console.
     */
    public function log(UserConsole $userConsole, string $action, ?string $details = null): void
    {
        $log = new UserConsoleLog();
        $log->setUserConsole($userConsole);
        $log->setAction($action);
        $log->setDetails($details);

        $this->em->persist($log);
        $this->em->flush();
    }
}