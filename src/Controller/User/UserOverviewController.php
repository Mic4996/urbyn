<?php

namespace App\Controller\User;

use App\Builder\User\UserOverviewPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserOverviewController extends AbstractController
{
    #[Route('/@{handle}', name:"app_user_overview", methods:["GET"])]
    public function overview(
        string $handle,
        Request $request, 
        UserOverviewPageBuilder $builder
        ): Response {
        return $builder->build($request, ['handle' => $handle]);
    }
}