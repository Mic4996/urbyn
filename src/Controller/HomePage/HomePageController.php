<?php

namespace App\Controller\HomePage;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class HomePageController extends AbstractController
{
    /**
     * Rota para a página inicial da aplicação.
     * Atualmente, redireciona para o hub do usuário se logado.
     * No futuro, esta será a página pública de boas-vindas do site.
     */
    #[Route('/', name: 'app_homepage')]
    #[IsGranted('PUBLIC_ACCESS')] // Acesso público permitido
    public function index(): Response
    {
        // Se o usuário estiver logado, redireciona para o hub principal.
        /* if ($this->getUser()) {
            return $this->redirectToRoute('app_user.hub');
        } */

        // TODO: Renderizar o template da homepage pública no futuro.
        // Por enquanto, vamos apenas renderizar uma página simples.
        return $this->render('homepage/index.html.twig', [
            'controller_name' => 'HomepageController',
        ]);
    }
}
