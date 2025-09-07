<?php

namespace App\Bundles\AppPanelBundle\Builder\Support;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\SupportBundle\Service\SupportService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class SupportIndexPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly SupportService $supportService
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        // Chama o nosso novo método de serviço para obter todos os tickets.
        $data = $this->supportService->getAllPaginatedTickets($request);

        // Renderiza o novo template do painel de administração.
        return new Response($this->twig->render('@AppPanel/support/index.html.twig', [
            'tickets' => $data['tickets'],
            'pagination' => $data['pagination'],
            // Valores para o macro de widget de chat
            'ticket' => null,
            'chatState' => null,
            'form' => null
        ]));
    }
}
