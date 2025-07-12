<?php

namespace App\Controller\Security;

use App\Builder\Security\ForgotPasswordRequestPageBuilder;
use App\Builder\Security\UserForgotPasswordRequestAction;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ForgotPasswordRequestController extends AbstractController
{
    #[Route("/forgot-password-request", name:"security.forgot_password_request", methods:["GET","POST"])]
    public function forgotPasswordRequest(
        Request $request, 
        ForgotPasswordRequestPageBuilder $builder,
         ): Response {

        return $builder->build($request);
    }

    #[Route('/users/me/forgot-password-request', name: 'user.forgot_password_request', methods: ['POST'])]
    public function userForgotPasswordRequest(
        Request $request, 
        UserForgotPasswordRequestAction $action
        ): Response {
        return $action->execute($request);
    }
}