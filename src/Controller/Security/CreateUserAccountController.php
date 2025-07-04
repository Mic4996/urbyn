<?php
namespace App\Controller\Security;

use App\Builder\Security\CreateUserAccountPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CreateUserAccountController extends AbstractController
{
    #[Route("/register", name: "app_register", methods: ["GET", "POST"])]
    public function register(
        Request $request,
        CreateUserAccountPageBuilder $builder,
    ): Response {
        return $builder->build($request);
    }
}


