<?php

namespace App\Controller\Security;

use App\Form\Security\LoginFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class AuthenticationController extends AbstractController
{
    use TargetPathTrait;

    #[Route("/app-login", name: "app_login", methods: ["GET", "POST"])]
    public function login(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        #[Target('login_attempts.limiter')]
        RateLimiterFactoryInterface $loginAttemptsLimiter
    ): Response {

        $ip = $request->getClientIp();
        $limiter = $loginAttemptsLimiter->create($ip);

        // Verifica o limite sem consumir token
        $limit = $limiter->consume(0);
        if ($limit->getRemainingTokens() === 0) {
            $retryAfter = $limit->getRetryAfter();
            $minutes_remaining = 1;

            if ($retryAfter) {
                $secondsRemaining = $retryAfter->getTimestamp() - time();
                $minutes_remaining = max(1, (int) ceil($secondsRemaining / 60));
            }
            return $this->render('security/rate_limit_lockout.html.twig', [
                'retry_after_in_minutes' => $minutes_remaining,
                'ip_address' => $ip,
            ], new Response(null, Response::HTTP_TOO_MANY_REQUESTS));
        }

        $lastUsername = $authenticationUtils->getLastUsername();
        $targetPath = $this->getTargetPath($request->getSession(), 'main'); 

        $form = $this->createForm(LoginFormType::class, ['lastUsername' => $lastUsername], [
            "urlRedirect" => $request->query->get('redirect') ?? $targetPath
        ]);
        $form->handleRequest($request);

        return $this->render('security/login.html.twig', [
            "form" => $form->createView()
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout()
    {
        // O firewall irá intercetar esta requisição e processar o logout.
        throw new \LogicException('Algo deu errado. Verifique a sua configuração de logout...');
    }
}
