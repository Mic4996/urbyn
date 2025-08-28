<?php

namespace App\Bundles\SupportBundle\Action;

use App\Builder\Contracts\ApiActionInterface;
use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Repository\TicketEventRepository;
use App\Bundles\SupportBundle\Service\ChatStateHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class SyncTicketAction extends AbstractController implements ApiActionInterface
{
    public function __construct(
        private readonly TicketEventRepository $eventRepository,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function execute(Request $request, array $options = []): JsonResponse
    {
        /** @var SupportTicket $ticket */
        $ticket = $options['ticket'];
        // O cliente envia o timestamp do último evento que ele viu.
        // Agora esperamos um timestamp Unix (inteiro). O padrão é 0 (o início dos tempos).
        $lastTimestampInt = (int) $request->query->get('since', 0);
        //$this->logger->error("lastTimestampInt : $lastTimestampInt");
        
        // Criamos o objeto DateTime a partir do timestamp numérico.
        $since = (new \DateTimeImmutable())->setTimestamp($lastTimestampInt);

        // Busca todos os eventos que aconteceram desde então
        $events = $this->eventRepository->findEventsSince($ticket, $since);

        $actions = [];
        $latestTimestamp = $lastTimestampInt;

        foreach ($events as $event) {
            $payload = $event->getPayload();
            switch ($event->getEventType()) {
                case TicketEventType::MESSAGE_CREATED:
                    // Monta a ação de 'new_message'
                    $message = $this->em->getRepository(SupportMessage::class)->find($payload['id']);
                    if ($message) {
                        $author = $message->getAuthor();
                        $actions[] = [
                            'action' => 'new_message',
                            'message' => [
                                'id' => $message->getId(),
                                'content' => $message->getContent(),
                                'author' => ['identifier' => $author->getEmail()],
                                'createdAt' => $message->getCreatedAt()->format('H:i a'),
                            ]
                        ];
                    }
                    break;
                
                case TicketEventType::MESSAGE_DELETED:
                    $actions[] = [
                        'action' => 'delete_message',
                        'message_id' => $payload['entityMessageId'],
                        'telegramMessageId' => $payload['telegramMessageId'],
                    ];
                    break;

                case TicketEventType::MESSAGE_EDITED:
                    $actions[] = [
                        'action' => 'edit_message',
                        'message_id' => $payload['entityMessageId'],
                        'telegramMessageId' => $payload['telegramMessageId'],
                        'content' => $payload['content'],
                    ];
                    break;

                /* case TicketEventType::STATUS_CHANGED:
                    $actions[] = [
                        'action' => 'form_chat',
                        'chat' => $payload['chat'],
                    ];
                    break; */
            }
            $latestTimestamp = $event->getCreatedAt()->getTimestamp();
        }

        // Retorna a lista de ações, o estado atual do chat e o timestamp mais recente
        return $this->json([
            'actions' => $actions,
            'chatState' => $this->chatStateHelper->getChatState($ticket),
            'latestTimestamp' => $latestTimestamp,
        ]);
    }
}
