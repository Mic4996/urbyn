<?php

namespace App\Controller;

use App\Repository\ShortUrlRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ShortUrlController extends AbstractController
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    #[Route('/pay/{shortCode}', name: 'app_short_pay')]
    public function redirectPay(string $shortCode, ShortUrlRepository $repo): Response
    {
        $link = $repo->findOneBy(['shortCode' => $shortCode]);

        if (!$link || $link->isExpired()) {        
            return $this->render("short_url/expired.html.twig", [
                'shortCode' => $shortCode
            ]);
        }

        $this->logger->info("Link acessado: " . $shortCode);

        return $this->redirect($link->getOriginalUrl());
    }

}