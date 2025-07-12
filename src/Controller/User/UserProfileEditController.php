<?php

namespace App\Controller\User;

use App\Builder\User\UserProfileEditPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserProfileEditController extends AbstractController
{
    #[Route('/app/me/profile/edit', name:"app_profile_edit", methods:["GET","POST"])]
    public function edit(
        Request $request, 
        UserProfileEditPageBuilder $builder
        ): Response {
        return $builder->build($request);
    }
}