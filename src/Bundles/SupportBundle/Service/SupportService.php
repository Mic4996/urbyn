<?php

namespace App\Bundles\SupportBundle\Service;

use App\AppConst;
use App\Bundles\SupportBundle\DTO\EmailSupportDTO;
use App\Bundles\SupportBundle\Entity\ChatPresence;
use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Entity\TicketEvent;
use App\Bundles\SupportBundle\Enum\TicketClaimSource;
use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Enum\TicketPriority;
use App\Bundles\SupportBundle\Enum\TicketStatus;
use App\Bundles\SupportBundle\Enum\TicketType;
use App\Bundles\SupportBundle\Mailer\AdminReplyMailer;
use App\Bundles\SupportBundle\Repository\SupportTicketRepository;
use App\Entity\User;
use App\Helper\RequestHelper;
use App\Repository\UserRepository;
use App\Security\Exception\UserNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Throwable;
use Twig\Environment;

class SupportService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly SupportTicketRepository $ticketRepository,
        private readonly UserRepository $userRepository,
        private readonly TelegramNotifier $telegramNotifier,
        private readonly AdminReplyMailer $adminReplyMailer,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly WebSocketNotifier $webSocketNotifier,
        private readonly Environment $twig,
        private readonly string $telegramSupportGroupId,
        private readonly string $appName,
        private readonly EntityManagerInterface $em 
    ) {}

    /**
     * Verifica se um utilizador já tem um ou mais tickets de suporte ativos.
     */
    public function hasActiveTicket(User $user, TicketPriority $priority): bool
    {
        return $this->ticketRepository->countActiveTicketsForUser($user, $priority) > 0;
    }

    /**
     * Cria e persiste um novo ticket de suporte dentro de uma transação segura.
     *
     * @throws Throwable Se ocorrer um erro durante a persistência.
     */
    public function createTicket(SupportTicket $ticket, User $user, TicketPriority $priority = TicketPriority::NORMAL): void
    {
        // Chamamos o método transactional, passando a nossa lógica de negócio como um callback.
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($ticket, $user, $priority) {
            
            // Define as propriedades de negócio
            $ticket->setUser($user);
            $ticket->setPriority($priority);
            $ticket->setType(TicketType::CHAT);
            $em->persist($ticket);
        });
    }

    /**
     * Obtém uma lista paginada de tickets para um utilizador,
     * incluindo os metadados de paginação.
     *
     * @param User $user O utilizador para quem buscar os tickets.
     * @param Request $request O objeto Request para extrair os parâmetros de página/limite.
     * @param TicketPriority $priority
     * @return array Um array contendo os tickets e os dados de paginação.
     */
    public function getPaginatedTicketsForUser(User $user, Request $request, TicketPriority $priority): array
    {
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->ticketRepository->getPaginatedTickets($user, $priority, $currentPage, $limitRows);

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $limitRows);

        // Junta os resultados dos tickets com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }

    /**
     * Lida com a criação de um ticket a partir de um formulário de e-mail.
     * A sua única responsabilidade é criar e persistir as entidades.
     * Retorna o ticket recém-criado, que agora terá um ID.
     */
    public function createTicketFromEmailForm(EmailSupportDTO $dto, User $user, TicketPriority $priority): SupportTicket
    {
        // Usamos o seu Trait para garantir a atomicidade da criação.
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($dto, $user, $priority) {
            
            // Cria a entidade Ticket
            $ticket = new SupportTicket();
            $ticket->setUser($user);
            $ticket->setSubject($dto->subject);
            $ticket->setType(TicketType::EMAIL);
            $ticket->setPriority($priority);
            $em->persist($ticket);

            // Cria a primeira mensagem
            $message = new SupportMessage();
            $message->setTicket($ticket);
            $message->setAuthor($user);
            $message->setContent($dto->body);
            $em->persist($message);
            
            // O flush() do trait será chamado aqui.
            // O SupportMessageListener será acionado, notificando os admins no Telegram.
            
            return $ticket; // Retorna o ticket, que agora terá um ID.
        });
    }

    /**
     * Cria um novo ticket a partir de um formulário público.
     * AGORA, ele exige que o e-mail fornecido corresponda a um utilizador existente.
     *
     * @throws UserNotFoundException Se o e-mail não for encontrado no sistema.
     * @throws \Throwable Se ocorrer outro erro durante a transação.
     */
    public function createTicketHelpChannel(EmailSupportDTO $dto): SupportTicket
    {
        // Procura pelo utilizador ANTES de iniciar a transação.
        /** @var User|null $user*/
        $user = $this->userRepository->findOneBy(['email' => $dto->email]);

        // Se o utilizador não for encontrado, lança a sua exceção customizada.
        if (!$user) {
            throw new UserNotFoundException("O endereço de e-mail fornecido não corresponde a nenhuma conta registada. Por favor, verifique o e-mail ou crie uma conta.");
        }

        $telegramChatId = $this->getUserTelegramChatId($user);
        if(in_array('ROLE_ADMIN', $user->getRoles()) || $telegramChatId !== null) {
            throw new \LogicException("Usuarios com credencias de admin não podem solicitar suporte atraves do canal publico de suporte.");
        }
        
        // Verificar se o usuario ja possue um ticket em aberto
        $ticket = $this->ticketRepository->findActiveTicketForUser($user, TicketPriority::NORMAL);

        // Se o utilizador foi encontrado, prossegue com a criação do ticket dentro da transação.
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($dto, $user, $ticket) {
            
            if($ticket === null) {
                $ticket = (new SupportTicket())
                    ->setUser($user)
                    ->setSubject($dto->subject)
                    ->setType(TicketType::EMAIL)
                    ->setPriority(TicketPriority::NORMAL);
                $em->persist($ticket);
            }

            $message = (new SupportMessage())
                ->setTicket($ticket)
                ->setAuthor($user)
                ->setContent($dto->body);
            
            $em->persist($message);
            
            return $ticket;
        });
    }

    /**
     * Obtém todos os tickets para o painel de administração, com dados de paginação.
     */
    public function getAllPaginatedTickets(Request $request): array
    {
        $pagination = RequestHelper::getPagination($request, 15);
        
        $paginator = $this->ticketRepository->findAllPaginated(
            $pagination['currentPage'], 
            $pagination['limitRows']
        );

        $totalRows = count($paginator);
        $tickets = iterator_to_array($paginator);

        $pagination['totalRows'] = $totalRows;
        $pagination['totalPages'] = (int) ceil($totalRows / $pagination['limitRows']);

        return [
            'tickets' => $tickets,
            'pagination' => $pagination,
        ];
    }

    private function handleTicketChat(SupportTicket $ticket, SupportMessage $message, User $adminUser): void 
    {
        $this->logger->info("Admin {admin} respondeu ao ticket de chat #{ticketId}.", ['admin' => $adminUser->getEmail(), 'ticketId' => $ticket->getId()]);  
    }

    private function handleTicketEmail(SupportTicket $ticket, SupportMessage $message, User $adminUser): void 
    {
        // Envia a resposta por e-mail
        $this->adminReplyMailer->send($adminUser, $ticket, $message->getContent());
        $this->logger->info("Admin {admin} respondeu ao ticket de e-mail #{ticketId}.", ['admin' => $adminUser->getEmail(), 'ticketId' => $ticket->getId()]);  
    }

    /**
     * Adiciona uma nova resposta de um administrador a um ticket existente.
     * Este método lida com a associação, atualização de status e persistência.
     */
    public function addAdminReplyToTicket(SupportTicket $ticket, SupportMessage $message, User $adminUser): void
    {
        // Usamos o seu Trait para garantir que tudo acontece de forma atómica.
        // Se a persistência da mensagem falhar, a mudança de status também é revertida.
         $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($ticket, $message, $adminUser) {

            // Associa a mensagem ao ticket e ao autor (o admin).
            $message->setTicket($ticket);
            $message->setAuthor($adminUser);
            /* 
            // Atualiza o status do ticket.
            $ticket->setStatus(TicketStatus::OPEN)
                ->setClaimedVia(TicketClaimSource::PANEL); */
            // Persiste a nova mensagem.
            $em->persist($message);

            switch($ticket->getType()) {
                case TicketType::CHAT:
                    $this->handleTicketChat(
                        $ticket, $message, $adminUser
                    );
                    break;
                case TicketType::EMAIL:
                    $this->handleTicketEmail(
                        $ticket, $message, $adminUser
                    );
                    break;
                default:
                return;
            }
            // O flush() é chamado automaticamente pelo seu trait.
            // O SupportMessageListener será acionado aqui, enviando todas as notificações
            // (WebSocket, Push, Telegram) de forma automática.
        });
    }

    /**
     * Fecha um ticket de suporte, executa a limpeza e envia mensagens de encerramento.
     */
    public function closeTicket(SupportTicket $ticket, User $adminUser): void
    {
        // Usamos o seu Trait para garantir que tudo acontece de forma atómica.
         $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($ticket, $adminUser) {
            
            // Verifica se o ticket já está fechado para evitar ações duplicadas.
            if ($ticket->getStatus() === TicketStatus::CLOSED) {
                return; // Não faz nada se já estiver fechado.
            }

            // Define o novo status.
            $ticket->setStatus(TicketStatus::RESOLVED);

            if($ticket->getType() === TicketType::CHAT) {
                $exitMessage1 = (new SupportMessage())
                    ->setTicket($ticket)
                    ->setAuthor($adminUser)
                    ->setContent("Vou encerrar esta conversa por agora, mas estamos sempre por aqui se precisar de mais alguma coisa.");
                
                $exitMessage2 = (new SupportMessage())
                    ->setTicket($ticket)
                    ->setAuthor($adminUser)
                    ->setContent("A " . $this->appName . " agradece o seu contato. Tenha um excelente dia!");

                $em->persist($exitMessage1);
                $em->persist($exitMessage2);

                //  Executa a limpeza dos dados de eventos e presença.
                $this->cleanupTicketData($ticket);

                $chatState = $this->chatStateHelper->getChatState($ticket);
                $this->createEvent(
                    $ticket, 
                    TicketEventType::STATUS_CHANGED, 
                    $chatState, 
                    $em
                );

            }else{
                $em->persist($ticket);
            }

        });
        
        // O flush() do trait é chamado, e o SupportMessageListener irá automaticamente
        // notificar o cliente sobre as novas mensagens e a mudança de estado.
    }

    /**
     * Remove todos os dados de eventos e de presença associados a um ticket.
     * Esta função é chamada quando um ticket é resolvido ou fechado.
     */
    public function cleanupTicketData(SupportTicket $ticket): void
    {
        $this->logger->info("A iniciar limpeza de dados para o ticket #{id}", ['id' => $ticket->getId()]);

        // Remove a entrada de presença do chat
        $presence = $this->em->getRepository(ChatPresence::class)->findOneBy(['ticket' => $ticket]);
        if ($presence) {
            $this->em->remove($presence);
            $this->logger->info("Registo de presença para o ticket #{id} removido.", ['id' => $ticket->getId()]);
        }

        // Remove todos os eventos do ticket de forma eficiente com DQL
        $query = $this->em->createQuery(
            'DELETE FROM App\Bundles\SupportBundle\Entity\TicketEvent e WHERE e.ticket = :ticket'
        )->setParameter('ticket', $ticket);
        
        $numDeleted = $query->execute();
        $this->logger->info("{count} evento(s) removidos para o ticket #{id}.", ['count' => $numDeleted, 'id' => $ticket->getId()]);
        
        // O flush() final será chamado no método após esta função retornar.
    }

    /**
     * Reabre um ticket que foi fechado ou resolvido.
     * Altera o status para 'Em Atendimento' e adiciona uma mensagem informativa.
     */
    public function reopenTicket(SupportTicket $ticket, User $adminUser): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($ticket, $adminUser) {
            
            // Verifica se o ticket está realmente fechado para evitar ações desnecessárias.
            if (!in_array($ticket->getStatus(), [TicketStatus::CLOSED, TicketStatus::RESOLVED])) {
                return; // Não faz nada se o ticket já estiver ativo.
            }

            // Define o novo status. 'OPEN' é o mais apropriado para continuar o atendimento.
            $ticket->setStatus(TicketStatus::OPEN);

            // Adiciona uma mensagem automática para notificar o utilizador no chat/e-mail.
            $reopenMessage = (new SupportMessage())
                ->setTicket($ticket)
                ->setAuthor($adminUser)
                ->setContent("Este ticket foi reaberto para que possamos continuar o atendimento.");

            $em->persist($reopenMessage);

            $chatState = $this->chatStateHelper->getChatState($ticket);
            $this->createEvent(
                $ticket, 
                TicketEventType::STATUS_CHANGED, 
                $chatState, 
                $em
            );

            // O flush() do trait é chamado, e o SupportMessageListener irá automaticamente
            // notificar o cliente sobre a nova mensagem e a mudança de estado.
        });
    }

    private function createEvent(SupportTicket $ticket, TicketEventType $eventType, array $payload, EntityManagerInterface $em
    ): void {
        $event = (new TicketEvent())
            ->setTicket($ticket)
            ->setEventType($eventType)
            ->setPayload($payload);
        
        $em->persist($event);
    }

    /**
     * Lógica central para assumir um ticket, seja via Telegram ou Painel.
     * Atribui o ticket, atualiza o status, notifica o grupo e envia o histórico para o admin.
     */
    public function claimTicket(SupportTicket $ticket, User $adminUser, TicketClaimSource $source, ?array $telegramContext = []): bool
    {
        // Verifica se o ticket já está atribuído para evitar condições de corrida.
        if ($ticket->getAssignedAdmin()) {
            $this->logger->warning('Tentativa de assumir um ticket já atribuído.', ['ticket_id' => $ticket->getId()]);
            // Se a ação veio do Telegram, envia uma resposta de erro.
            if ($source === TicketClaimSource::TELEGRAM && isset($telegramContext['callback_query_id'])) {
                $text = 'Este ticket já foi assumido por ' . $ticket->getAssignedAdmin()->getFirstName();
                $this->telegramNotifier->answerCallbackQuery($telegramContext['callback_query_id'], $text, true);
            }
            return false;
        }

        // Lida com as notificações PÓS-transação.
        try {

            // Executa a lógica de negócio dentro de uma transação.
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($ticket, $adminUser, $source) {
                $ticket->setAssignedAdmin($adminUser);
                $ticket->setStatus(TicketStatus::OPEN);
                $ticket->setClaimedVia($source);

                // Mensagem automática de saudação
                if($ticket->getType() === TicketType::CHAT) {
                    $greetingMessage = new SupportMessage();
                    $greetingMessage->setTicket($ticket);
                    $greetingMessage->setAuthor($adminUser);
                    $greetingMessage->setContent("Olá! O meu nome é " . $adminUser->getFirstName() . " e estarei a iniciar o seu atendimento.");
                    $em->persist($greetingMessage);
                }

                // O flush é chamado pelo trait.
            });

            // Se a notificação original do Telegram existir...
            if ($ticket->getTelegramNotificationId()) {
                // ...e a ação veio do PAINEL, simplesmente apagamos a notificação do grupo.
                if ($source === TicketClaimSource::PANEL) {
                    $this->telegramNotifier->deleteMessage($this->telegramSupportGroupId, $ticket->getTelegramNotificationId());
                } 
                // ...e a ação veio do TELEGRAM, editamos a mensagem original.
                elseif ($source === TicketClaimSource::TELEGRAM && isset($telegramContext['original_text'])) {
                    $newText = $telegramContext['original_text'] . "\n\n*✅ Assumido por: " . $adminUser->getFirstName() . "*";
                    $this->telegramNotifier->editMessage(
                        $telegramContext['group_chat_id'],
                        $telegramContext['message_id'],
                        $newText,
                        []
                    );
                }
            }

            // Responde ao clique no botão do Telegram
            if ($source === TicketClaimSource::TELEGRAM && isset($telegramContext['callback_query_id'])) {
                $telegramChatId = $this->getUserTelegramChatId($adminUser);
                if($telegramChatId !== null){
                    // Envia o histórico e a mensagem de boas-vindas para a conversa privada do admin.
                    $historyText = $this->buildHistoryMessage($ticket);
                    $this->telegramNotifier->sendMessage($telegramChatId, $historyText);
                    $this->telegramNotifier->sendMessage($telegramChatId, "A partir de agora, as suas respostas aqui serão enviadas para o utilizador deste ticket.");
                }
                $this->telegramNotifier->answerCallbackQuery($telegramContext['callback_query_id'], "Você assumiu o ticket #{$ticket->getId()}!");
            }

        } catch (ClientExceptionInterface $e) {
            $this->logger->error("Erro da API do Telegram ao tentar atualizar a notificação do grupo.", [
                'response_body' => $e->getResponse()->getContent(false)
            ]);
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error("Erro ao tentar assumir o ticket.", [
                'message' => $e->getMessage()
            ]);
            throw $e;
        }

        $this->logger->info("Admin {admin} assumiu o ticket #{ticketId} via {source}.", [
            'admin' => $adminUser->getEmail(), 
            'ticketId' => $ticket->getId(),
            'source' => $source->value
        ]);

        return true;
    }

    /**
     * Constrói a mensagem de histórico para ser enviada ao Telegram,
     * garantindo que todo o conteúdo do utilizador é devidamente "escapado".
     */
    private function buildHistoryMessage(SupportTicket $ticket): string
    {
        $ticketCreator = $ticket->getUser();

        // Tipo de ticket
        $typeText = $ticket->getType() === TicketType::CHAT ? 'Chat' : 'E-mail';
        $typeIcon = $ticket->getType() === TicketType::CHAT ? '💬' : '📧';
        // Prepara os dados do cabeçalho, escapando o conteúdo dinâmico
        $headerText = sprintf(
            $typeIcon ." *Detalhes do Ticket de ".$typeText.": #%d*\n\n" .
            "👤 *De:* %s\n" .
            "🏷️ *Assunto:* %s\n" .
            "✨ *Prioridade:* %s\n\n" .
            "--- *Histórico da Conversa* ---",
            $ticket->getId(),
            $ticketCreator->getEmail(),
            $ticket->getSubject(),
            $ticket->getPriority()->getLabel()
        );

        // Monta o corpo do histórico, escapando cada parte
        $historyLines = [];
        foreach ($ticket->getMessages() as $msg) {
            // Escapa tanto o nome do autor como o conteúdo da mensagem
            $authorName = $msg->getAuthor()->getFirstName() ?? 'Utilizador';
            $content = $msg->getContent();
            
            $historyLines[] = "*{$authorName}*: {$content}";
        }
        $historyBody = implode("\n\n", $historyLines);

        // Junta tudo numa única mensagem
        $fullMessage = $headerText . "\n\n" . $historyBody;

        return substr($fullMessage, 0, 4000); // Mantém a salvaguarda de limite de caracteres
    }

    private function getUserTelegramChatId(?User $user): ?string {

        if(null === $user){
            return null;
        }

        foreach($user->getExternalIds() as $externalId){

            if($externalId->getProvider() === 'telegram_chat' && $externalId->getIdentifier() !== null){
                return $externalId->getIdentifier();
            }
        }

        return null;
    }
}
