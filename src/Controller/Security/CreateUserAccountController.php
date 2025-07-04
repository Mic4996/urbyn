<?php
namespace App\Controller\Security;

use App\Form\Security\RegisterFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CreateUserAccountController extends AbstractController
{
    #[Route("/register", name: "app_register", methods: ["GET", "POST"])]
    public function register(
        Request $request,
        /* CreateUserAccountBuilder $builder, */
    ): Response {
       /*  $result = $builder->build($request);

        if ($result instanceof Response) {
            return $result;
        } */

     /*    return $this->renderWithCspAndNamespace(
            '/register.html.twig',
            Policy::CSP_ALLOW_INLINE,
            $result
        ); */

        $form = $this->createForm(RegisterFormType::class);
        $form->handleRequest($request);

        return $this->render('security/register.html.twig', [
            "form" => $form->createView()
        ]);
    }
}


