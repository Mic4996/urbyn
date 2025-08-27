<?php

namespace App\Bundles\SupportBundle\Action;

use App\Builder\Contracts\ApiActionInterface;
use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Form\SupportMessageType;
use App\Bundles\SupportBundle\Service\ChatStateHelper;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\User;

class ReplyToTicketAction extends AbstractController implements ApiActionInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly WebSocketNotifier $webSocketNotifier
    ) {}

    public function execute(Request $request, array $options = []): JsonResponse
    {
        /** @var SupportTicket $ticket */
        $ticket = $options['ticket'];
        /** @var User $user */
        $user = $options['user'];

        $message = new SupportMessage();
        $message->setTicket($ticket);
        $message->setAuthor($user);

        $form = $this->formFactory->create(SupportMessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $chatState = $this->chatStateHelper->getChatState($ticket);
            
            if(!$chatState['disableForm']) {
                $this->em->persist($message);
                $this->em->flush();
            }

            if($chatState['disableForm'] || $chatState['isClosed']) {
                $this->webSocketNotifier->notifyTicketStateChange($ticket->getId(), $chatState);
            }

            $data = array_merge($chatState, [
                'id'        => $message->getId() ?? 0,
                'content'   => $message->getContent(),
                'author'    => [
                    'name'       => $user->getFirstName() ?? $user->getEmail(),
                    'identifier' => $user->getEmail(),
                ],
                'createdAt' => $message->getCreatedAt()?->format('H:i a') ?? date('H:i a'),
            ]);

            return $this->json($data, Response::HTTP_CREATED);
        }

        // Retorna um erro se o formulário for inválido
        return $this->json(['error' => 'Formulário inválido'], Response::HTTP_BAD_REQUEST);
    }
}
