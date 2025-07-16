<?php

namespace App\Controller\User;

use App\Action\User\UpdateUserPictureAction;
use App\Builder\User\UserAddressPageBuilder;
use App\Builder\User\UserProfilePageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/app/me')]
#[IsGranted('ROLE_USER')]
class UserProfileController extends AbstractController
{
    #[Route('/profile', name:"app_profile_overview", methods:["GET"])]
    public function hub(
        Request $request, 
        UserProfilePageBuilder $builder
        ): Response {
        return $builder->build($request);
    }

    #[Route('/picture', name: 'user_profile_picture_update', methods: ['POST'])]
    public function updatePicture(
        Request $request, 
        UpdateUserPictureAction $action
        ): Response {
        return $action->build($request);
    }

    #[Route('/address', name: 'app_profile_address_edit', methods: ['GET', 'POST'])]
    public function address(
        Request $request, 
        UserAddressPageBuilder $builder
        ): Response {
        return $builder->build($request);
    }
}