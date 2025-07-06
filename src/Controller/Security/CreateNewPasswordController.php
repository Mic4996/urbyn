<?php

namespace App\Controller\Security;

use App\Builder\Security\CreateNewPasswordPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CreateNewPasswordController extends AbstractController
{
    #[Route("/create-new-password/{token}", name:"security.create_new_password", methods:["GET","POST"])]
    public function createNewPassword(
        string $token,
        Request $request, 
        CreateNewPasswordPageBuilder $builder,
         ): Response {
        return $builder->build($request, ['token' => $token]);
    }

}