<?php

declare(strict_types=1);

namespace App\Bundles\CoreBundle\Controller;

use App\Provider\UserProvider;
use App\Bundles\CoreBundle\Repository\NotificationRepository;
use App\Bundles\CoreBundle\Entity\Notification;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/notifications', name: 'notifications.')]
class NotificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository,
        private readonly UserProvider $userProvider,
        private readonly EntityManagerInterface $entityManager
    ) {}

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->userProvider->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Preparamos os alvos (User + Workspace)
        $owners = [['type' => Notification::OWNER_USER, 'id' => $user->getId()]];
        $profile = $this->userProvider->getWorkspaceProfile();
        
        if ($profile) {
            $owners[] = ['type' => Notification::OWNER_WORKSPACE, 'id' => $profile->getId()];
        }

        // Buscamos todas (ou as últimas 50 para não pesar)
        $notifications = $this->notificationRepository->findRecentForOwners($owners, null, 50);

        return $this->render('@Core/notifications/index.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    #[Route('/read/{id}', name: 'read', methods: ['GET'])]
    public function read(Notification $notification, Request $request): Response
    {
        $user = $this->userProvider->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Você precisa estar logado.');
        }

        // Validação de Propriedade
        $isOwner = false;
        if ($notification->getOwnerType() === Notification::OWNER_USER) {
            $isOwner = (int) $notification->getOwnerId() === (int) $user->getId();
        } elseif ($notification->getOwnerType() === Notification::OWNER_WORKSPACE) {
            $profile = $this->userProvider->getWorkspaceProfile();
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
}