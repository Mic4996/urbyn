<?php
// src/Controller/Security/SecurityController.php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class TestController extends AbstractController
{
    #[Route('/test', name: 'app_login')]
    public function login(): Response
    {
        // A responsabilidade deste método é APENAS renderizar o template do formulário de login.
        // O Symfony interceptará a submissão do formulário (POST) automaticamente através do firewall em security.yaml
        return $this->render('test.html.twig', [
            'last_username' => 'ukdhfs'
        ]);
    }

}