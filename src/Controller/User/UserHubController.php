<?php

namespace App\Controller\User;

use App\Builder\User\UserHubPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserHubController extends AbstractController
{
    #[Route('/app/me', name:"app_me_profile", methods:["GET"])]
    public function hub(
        Request $request, 
        UserHubPageBuilder $builder
        ): Response {
        return $builder->build($request);
    }
}