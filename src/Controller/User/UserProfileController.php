<?php

namespace App\Controller\User;

use App\Action\User\UpdateUserPictureAction;
use App\Builder\User\UserProfilePageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserProfileController extends AbstractController
{
    #[Route('/@{handle}/profile', name:"user_profile", methods:["GET"])]
    public function hub(
        string $handle,
        Request $request, 
        UserProfilePageBuilder $builder
        ): Response {
        return $builder->build($request, ['handle' => $handle]);
    }

    #[Route('/users/me/picture', name: 'user_profile_picture_update', methods: ['POST'])]
    public function updatePicture(
        Request $request, 
        UpdateUserPictureAction $action
        ): Response {
        return $action->build($request);
    }
}