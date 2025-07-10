<?php

namespace App\Controller\User;

use App\Action\User\UpdateUserPictureAction;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserProfileActionsController extends AbstractController
{
    #[Route('/user-picture', name: 'user_update_picture', methods: ['POST'])]
    public function updatePicture(Request $request, UpdateUserPictureAction $action): Response
    {
        return $action->build($request);
    }

}