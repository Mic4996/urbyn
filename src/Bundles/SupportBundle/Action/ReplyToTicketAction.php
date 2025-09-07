<?php
namespace App\Bundles\SupportBundle\Action;

use App\Builder\Contracts\ApiActionInterface;
use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Form\SupportMessageType;
use App\Bundles\SupportBundle\Service\ChatStateHelper;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use App\Bundles\SupportBundle\Service\MessageModerationService; // NOVO: Importe o novo serviço
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\User;
use Psr\Log\LoggerInterface;

class ReplyToTicketAction implements ApiActionInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly WebSocketNotifier $webSocketNotifier,
        private readonly MessageModerationService $messageModerator, // NOVO: Injeção de Dependência
        private readonly LoggerInterface $logger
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
                // NOVO: Aplica a moderação antes de persistir
                $moderationResult = $this->messageModerator->moderate($message->getContent());
                $message->setContent($moderationResult['content']); // Atualiza o conteúdo com a versão moderada
                
                // Opcional: Você pode logar a moderação para que o suporte saiba.
                if ($moderationResult['isFlagged']) {
                    // Logar a ação de moderação para análise futura.
                    $this->logger->error('Mensagem moderada: ' . $moderationResult['reason'] . ' - Ticket ID: ' . $ticket->getId());
                }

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

            return new JsonResponse($data, Response::HTTP_CREATED);
        } elseif ($form->isSubmitted() && !$form->isValid()){
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                $errors[] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['error' => 'Formulário inválido'], Response::HTTP_BAD_REQUEST);
    }
}
