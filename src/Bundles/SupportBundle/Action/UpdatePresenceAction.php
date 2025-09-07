<?php
namespace App\Bundles\SupportBundle\Action;

use App\Builder\Contracts\ApiActionInterface;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Service\UserPresenceService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserInterface;

class UpdatePresenceAction implements ApiActionInterface
{
    public function __construct(private readonly UserPresenceService $presenceService) {}

    public function execute(Request $request, array $options = []): JsonResponse
    {
        /** @var SupportTicket $ticket */
        $ticket = $options['ticket'];
        /** @var UserInterface $user */
        $user = $options['user'];

        $this->presenceService->markPresence($ticket, $user);
        // Retorna uma resposta vazia e rápida.
        return new JsonResponse();
    }
}
