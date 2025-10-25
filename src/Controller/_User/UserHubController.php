<?php

namespace App\Controller\_User;

use App\Builder\User\UserHubPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserHubController extends AbstractController
{
    #[Route('/app/me', name:"app_user.hub", methods:["GET"])]
    public function hub(
        Request $request, 
        UserHubPageBuilder $builder
        ): Response {
        return $builder->build($request);
    }
}