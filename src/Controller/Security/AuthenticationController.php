<?php
// src/Controller/Security/AuthenticationController.php

namespace App\Controller\Security;

use App\Form\Security\LoginFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class AuthenticationController extends AbstractController {
    
    #[Route("/app-login", name: "app_login", methods: ["GET", "POST"])]
    public function login(
        Request $request, 
        AuthenticationUtils $authenticationUtils,
        RateLimiterFactory $loginAttemptsLimiter
        ): Response
    {

        $ip = $request->getClientIp();
        $limiter = $loginAttemptsLimiter->create($ip);

        // Verifica o limite sem consumir token
        $limit = $limiter->consume(0);
        if ($limit->getRemainingTokens() === 0) {
            $retryAfter = $limit->getRetryAfter();
            $minutes_remaining = 1;
            if ($retryAfter) {
                $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
                $secondsRemaining = $retryAfter->getTimestamp() - $now->getTimestamp();
                $minutes_remaining = max(1, ceil($secondsRemaining / 60));
            }
            return $this->render('security/rate_limit_lockout.html.twig', [
                'retry_after_in_minutes' => $minutes_remaining,
                'ip_address' => $ip,
            ], new Response(null, Response::HTTP_TOO_MANY_REQUESTS));
        }
        
        $lastUsername = $authenticationUtils->getLastUsername();
        
        $form = $this->createForm(LoginFormType::class, ['lastUsername' => $lastUsername]);
        $form->handleRequest($request);

        return $this->render('security/login.html.twig', [
            "form" => $form->createView()
        ]);
    }
}