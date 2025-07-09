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
    #[Route('/@{handle}', name:"app_user_hub", methods:["GET"])]
    public function hub(
        string $handle,
        Request $request, 
        UserHubPageBuilder $builder
        ): Response {
        return $builder->build($request, ['handle' => $handle]);
    }
}