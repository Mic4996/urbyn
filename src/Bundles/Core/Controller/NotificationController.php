<?php

declare(strict_types=1);

namespace App\Bundles\Core\Controller;

use App\Provider\UserProvider;
use App\Bundles\Core\Repository\NotificationRepository;
use App\Bundles\Core\Entity\Notification;
use App\Helper\RequestHelper;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/notifications', name: 'notifications.')]
class NotificationController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly UserProvider $userProvider,
        private readonly NotificationRepository $notificationRepository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->userProvider->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Preparamos os alvos (User + Workspace)
        $owners = [['type' => Notification::OWNER_USER, 'id' => $user->getId()]];
        $profile = $this->wsProvider->getProfile();
        
        if ($profile) {
            $owners[] = ['type' => Notification::OWNER_WORKSPACE, 'id' => $profile->getId()];
        }
        
        // Buscamos as notificações paginadas
        $notificationsData = $this->getPaginatedNotifications($request, $owners);

        return $this->render('@Core/notifications/index.html.twig', [
            'notifications' => $notificationsData['notifications'],
            'pagination' => $notificationsData['pagination']
        ]);
    }

    public function getPaginatedNotifications(Request $request, array $owners): array
    {
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->notificationRepository->getPaginatedNotifications(
            $owners,
            $currentPage,
            $limitRows
        );

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = $result['totalPages'];

        // Junta os resultados com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }

    #[Route('/read/{id}', name: 'read', methods: ['GET'])]
    public function read(int $id, Request $request): Response
    {
        $notification = $this->notificationRepository->find($id);
        if (!$notification) {
            $this->addFlash(Toast::ERROR, 'Notificação não encontrada.');
            return $this->redirectToRoute('core_bundle.notifications.index');
        }

        $user = $this->userProvider->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Você precisa estar logado.');
        }

        // Validação de Propriedade
        $isOwner = false;
        if ($notification->getOwnerType() === Notification::OWNER_USER) {
            $isOwner = (int) $notification->getOwnerId() === (int) $user->getId();
        } elseif ($notification->getOwnerType() === Notification::OWNER_WORKSPACE) {
            $profile = $this->wsProvider->getProfile();
            $isOwner = $profile && (int) $notification->getOwnerId() === (int) $profile->getId();
        }

        if (!$isOwner) {
            throw $this->createAccessDeniedException('Permissão negada.');
        }

        // Marcar como lida
        if (!$notification->isRead()) {
            $notification->setRead(true);
            $this->entityManager->flush();
        }

        // Lógica de Redirecionamento Baseada em Parâmetro
        $shouldRedirect = $request->query->getBoolean('redirect', false);
        $destination = $notification->getLink();

        if ($shouldRedirect && $destination) {
            return $this->redirect($destination);
        }

        // Se não for para redirecionar ou não houver link, volta para a lista
        return $this->redirectToRoute('core_bundle.notifications.index');
    }

    #[Route('/read-all', name: 'read_all', methods: ['POST', 'GET'])]
    public function readAll(Request $request): Response
    {
        $user = $this->userProvider->getUser();
        if (!$user) {
            return $this->json(['success' => false], Response::HTTP_UNAUTHORIZED);
        }

        $profile = $this->wsProvider->getProfile();
        
        // Marcar todas como lidas via Repositório (mais performático que carregar todas as entidades)
        $this->notificationRepository->markAllAsRead(
            (int) $user->getId(), 
            $profile ? (int) $profile->getId() : null
        );

        $this->addFlash(Toast::SUCCESS, 'Todas as notificações foram marcadas como lidas.');

        // Redireciona de volta para onde o usuário estava
        $referer = $request->headers->get('referer');
        return $referer ? $this->redirect($referer) : $this->redirectToRoute('notifications.index');
    }
}