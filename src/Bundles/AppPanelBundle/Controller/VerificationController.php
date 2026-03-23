<?php

namespace App\Bundles\AppPanelBundle\Controller;

use App\Bundles\AppPanelBundle\Form\VerificationRejectionType;
use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Entity\UserIdentification;
use App\Repository\UserIdentificationRepository;
use App\Enum\UserIdentificationStatus;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/verifications', name: 'verification.')]
#[IsGranted("ROLE_ADMIN", statusCode: 404, message: "Page not found")]
class VerificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly EntityManagerInterface $em
    ) {}

    #[Route('', name: 'index')]
    public function index(UserIdentificationRepository $repo): Response
    {
        $pending = $repo->findBy(
            ['status' => UserIdentificationStatus::PENDING],
            ['createdAt' => 'ASC']
        );

        $rejectionForms = [];
        foreach ($pending as $iden) {
            $rejectionForms[$iden->getId()] = $this->createForm(VerificationRejectionType::class, null, [
                'action' => $this->generateUrl('app_panel.verification.reject', ['id' => $iden->getId()])
            ])->createView();
        }

        return $this->render('@AppPanel/verification/index.html.twig', [
            'identifications' => $pending,
            'rejectionForms' => $rejectionForms
        ]);
    }

    #[Route('/{id}/approve', name: 'approve', methods: ['POST'])]
    public function approve(int $id, UserIdentificationRepository $repo): Response
    {
        /** @var UserIdentification|null $iden */
        $iden = $repo->find($id);
        if (!$iden) throw $this->createNotFoundException();

        $user = $iden->getUser();

        $iden->setStatus(UserIdentificationStatus::VERIFIED);
        $iden->setRejectionNote(null);
        $iden->setFailedAttempts(0);
        $iden->setVerifiedAt(new \DateTimeImmutable());

        // Disparar Notificação de Sucesso
        $this->notificationService->notifyUser(
            $user->getId(),
            "Identidade Verificada! ✅",
            "Sua conta na Urbyn foi validada. Agora você tem acesso total a pagamentos e vendas na plataforma.",
            Notification::TYPE_SUCCESS,
            $this->generateUrl('app_user.profile') // Link para ele ver o status no perfil
        );

        $this->em->flush();

        $this->addFlash(Toast::SUCCESS, "Identificação de {$iden->getFullName()} aprovada!");
        return $this->redirectToRoute('app_panel.verification.index');
    }

    #[Route('/{id}/reject', name: 'reject', methods: ['POST'])]
    public function reject(int $id, Request $request, UserIdentificationRepository $repo): Response
    {
        /** @var UserIdentification|null $iden */
        $iden = $repo->find($id);
        if (!$iden) throw $this->createNotFoundException();

        $form = $this->createForm(VerificationRejectionType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $iden->getUser();
            $note = $form->get('rejectionNote')->getData();
            
            $iden->setStatus(UserIdentificationStatus::REJECTED);
            $iden->setRejectionNote($note);
            $iden->setFailedAttempts($iden->getFailedAttempts() + 1);
            $iden->setVerifiedAt(null);
            
            // Disparar Notificação de Erro/Alerta
            $this->notificationService->notifyUser(
                $user->getId(),
                "Divergência na Identificação ⚠️",
                "Não conseguimos validar seus dados. **Motivo:** {$note}. Por favor, revise suas informações no perfil.",
                Notification::TYPE_ERROR,
                $this->generateUrl('app_user.profile')
            );

            $this->em->flush();

            $this->addFlash(Toast::ERROR, "Identificação rejeitada.");
        }

        return $this->redirectToRoute('app_panel.verification.index');
    }
}