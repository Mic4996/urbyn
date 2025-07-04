<?php
// src/Controller/Security/LoginController.php

namespace App\Controller\Security;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class LoginController extends AbstractController
{
    #[Route('/app-login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Se o usuário já estiver logado, redireciona para a página principal.
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home'); // Crie uma rota 'app_home' para sua dashboard/página inicial
        }

        // Obtém o erro de login, se houver um da tentativa anterior.
        $error = $authenticationUtils->getLastAuthenticationError();

        // Obtém o último nome de usuário que foi tentado.
        $lastUsername = $authenticationUtils->getLastUsername();

        // A responsabilidade deste método é APENAS renderizar o template do formulário de login.
        // O Symfony interceptará a submissão do formulário (POST) automaticamente através do firewall em security.yaml
        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error'         => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout()
    {
        // Este método pode ficar completamente vazio.
        // O firewall do Symfony interceptará esta rota e cuidará de deslogar o usuário.
        // A configuração para isso fica em config/packages/security.yaml
        throw new \Exception('Esta rota não deveria ser alcançada. Verifique sua configuração de logout em security.yaml.');
    }
}