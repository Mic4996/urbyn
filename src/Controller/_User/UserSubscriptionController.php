<?php

namespace App\Controller\_User;

use App\Builder\User\UserSubscriptionPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class UserSubscriptionController extends AbstractController
{
    #[Route("/app/me/subscription", name:"app_user.subscription", methods:["GET"])]
    public function subscription(
        Request $request, 
        UserSubscriptionPageBuilder $builder
        ): Response {
        return $builder->build($request);
    }

}