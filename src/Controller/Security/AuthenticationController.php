<?php
// src/Controller/Security/AuthenticationController.php

namespace App\Controller\Security;

use App\Form\Security\LoginFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class AuthenticationController extends AbstractController {
    
    #[Route("/app-login", name: "app_login", methods: ["GET", "POST"])]
    public function login(
        Request $request, 
        AuthenticationUtils $authenticationUtils): Response
    {
        $lastUsername = $authenticationUtils->getLastUsername();
        
        $form = $this->createForm(LoginFormType::class, ['lastUsername' => $lastUsername]);
        $form->handleRequest($request);

        return $this->render('security/login.html.twig', [
            "form" => $form->createView()
        ]);
    }
}