<?php
// src/Controller/Security/EmailVerificationController.php

namespace App\Controller\Security;

use App\Action\Security\CancelEmailChangeAction;
use App\Action\Security\ResendVerifyEmailAction;
use App\Action\Security\ResendVerifyEmailToChangeAction;
use App\Action\Security\VerifyEmailAction;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EmailVerificationController extends AbstractController
{
    /**
     * Verifica o e-mail do usuário através do token enviado.
     */
    #[Route('/email/verify/{token}', name: 'app_email_verify', methods: ['GET'])]
    public function verifyEmail(Request $request, VerifyEmailAction $action): Response
    {
        return $action->execute($request, ['action' => VerifyEmailAction::SIMPLE_VERIFY]);
    }

    /**
     * Verifica o novo e-mail durante o processo de alteração de e-mail.
     */
    #[Route('/email/verify-change/{token}', name: 'app_email_verify_change', methods: ['GET'])]
    public function verifyEmailChange(Request $request, VerifyEmailAction $action): Response
    {
        return $action->execute($request, ['action' => VerifyEmailAction::VERIFY_CHANGE]);
    }

    /**
     * Permite ao usuário reenviar o e-mail de verificação da conta.
     */
    #[Route('/email/verify/resend', name: 'app_email_verify_resend', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function resendVerificationEmail(
        Request $request, 
        ResendVerifyEmailAction $action
    ): Response {
        return $action->execute($request);
    }

    /**
     * Permite ao usuário reenviar o e-mail de verificação para alterar o e-mail cadastrado.
     */
    #[Route('/email/verify-change/resend', name: 'app_email_verify_change_resend', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function resendVerificationEmailChange(
        Request $request, 
        ResendVerifyEmailToChangeAction $action
    ): Response {
        return $action->execute($request);
    }

    /**
     * Permite ao usuário cancelar uma solicitação de alteração de e-mail pendente.
     */
    #[Route('/email/change/cancel', name: 'app_email_change_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function cancelEmailChange(Request $request, CancelEmailChangeAction $action): Response
    {
        return $action->execute($request);
    }
}
