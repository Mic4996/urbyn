<?php

namespace App\Controller\Legal;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class LegalController extends AbstractController
{
    /**
     * Exibe a página de Termos de Uso.
     */
    #[Route('/termos-de-uso', name: 'app_legal_terms', methods: ['GET'])]
    #[IsGranted('PUBLIC_ACCESS')] // Garante que esta página seja acessível publicamente
    public function termsOfUse(): Response
    {
        return $this->render('legal/terms_of_use.html.twig', [
            'pageTitle' => 'Termos de Uso',
        ]);
    }

    /**
     * Exibe a página de Política de Privacidade.
     */
    #[Route('/politica-de-privacidade', name: 'app_legal_privacy', methods: ['GET'])]
    #[IsGranted('PUBLIC_ACCESS')] // Garante que esta página seja acessível publicamente
    public function privacyPolicy(): Response
    {
        return $this->render('legal/privacy_policy.html.twig', [
            'pageTitle' => 'Política de Privacidade',
        ]);
    }
}
