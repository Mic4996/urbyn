<?php

namespace App\Bundles\SupportBundle\Controller;

use App\Bundles\SupportBundle\Action\ReplyToTicketAction;
use App\Bundles\SupportBundle\Action\SyncTicketAction;
use App\Bundles\SupportBundle\Action\UpdatePresenceAction;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/support/ticket')]
class SupportTicketActionController extends AbstractController
{

    #[Route('/{id}/sync', name: 'sync', methods: ['GET'])]
    public function sync(
        SupportTicket $ticket,
        Request $request,
        SyncTicketAction $action
    ): JsonResponse {
        return $action->execute($request, ['ticket' => $ticket]);
    }

    /**
     * Lida com o envio de uma nova mensagem via AJAX.
     */
    #[Route('/{id}/reply', name: 'reply_ajax', methods: ['POST'])]
    public function reply(
        SupportTicket $ticket,
        Request $request,
        ReplyToTicketAction $action
    ): JsonResponse {
        // Passamos as dependências necessárias para a ação através do array de opções
        return $action->execute($request, [
            'ticket' => $ticket,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/{id}/heartbeat', name: 'heartbeat', methods: ['POST'])]
    public function heartbeat(
        SupportTicket $ticket,
        Request $request,
        UpdatePresenceAction $action
    ): JsonResponse {
        return $action->execute($request, ['ticket' => $ticket, 'user' => $this->getUser()]);
    }
}
