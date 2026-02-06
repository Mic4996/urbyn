<?php

namespace App\Bundles\Core\Controller\Workspace;

use App\Bundles\Core\Service\Workspace\SlugService;
use App\Provider\AppProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

#[Route('/api/workspace', name: 'api_workspace_')]
class CheckSlugController extends AbstractController
{
    #[Route('/check-slug', name: 'check_slug', methods: ['GET'])]
    public function check(
        Request $request,
        SlugService $slugService,
        AppProvider $appProvider
    ): JsonResponse {
        $slug = $request->query->getString('slug');

        if (!$slug) {
            return $this->json(['available' => false, 'message' => 'Digite um endereço.']);
        }

        $isValid = $slugService->isValid($slug);
        if (!$isValid) {
            return $this->json([
                'available' => false, 
                'message' => 'Formato inválido ou endereço já ocupado.'
            ]);
        }

        return $this->json([
            'available' => true, 
            'message' => sprintf(
                'Disponível! %s/c/%s', 
                $appProvider->getAppDomain(), 
                $slug
            )
        ]);
    }
}
