<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ManifestController extends AbstractController
{
    public function __construct(
        private readonly string $appName, // Parâmetro do nome do app
        private readonly string $appShortName, // Parâmetro do nome curto do app
        private readonly string $appThemeColor, // Parâmetro da cor do tema
        private readonly UrlGeneratorInterface $router
    ) {}

    #[Route('/manifest.json', name: 'app_manifest')]
    public function index(): JsonResponse
    {
        // Construção do array com os dados do manifest.json
        $manifest = [
            "name" => $this->appName,
            "short_name" => $this->appShortName,
            "display" => "standalone",
            "background_color" => "#ffffff",
            "theme_color" => $this->appThemeColor,
            "icons" => [
                [
                    "src" => $this->asset('assets/favicon/android-chrome-192x192.png'),
                    "sizes" => "192x192",
                    "type" => "image/png"
                ],
                [
                    "src" => $this->asset('assets/favicon/android-chrome-512x512.png'),
                    "sizes" => "512x512",
                    "type" => "image/png"
                ]
            ]
        ];

        return $this->json($manifest);
    }

    /**
     * Helper para gerar caminhos de assets.
     */
    private function asset(string $path): string
    {
        // Você pode usar o serviço de Assets do Symfony aqui
        return $this->router->generate('app_homepage', [], UrlGeneratorInterface::ABSOLUTE_URL) . $path;
    }
}
