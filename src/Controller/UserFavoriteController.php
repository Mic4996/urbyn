<?php

namespace App\Controller;

use App\Enum\FavoriteTargetType;
use App\Service\User\FavoriteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/me/favorites', name: 'user.favorites.')]
class UserFavoriteController extends AbstractController
{
    public function __construct(
        private readonly FavoriteService $favoriteService
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $pagination = $this->favoriteService->list(
            $user,
            $request->query->getInt('page', 1),
            10 // Limite por página
        );

        return $this->render('user/favorites.html.twig', [
            'favorites' => $pagination,
        ]);
    }

    #[Route('/toggle/{type}/{id}', name: 'toggle', methods: ['POST', 'GET'])]
    public function toggle(string $type, string $id): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['message' => 'Unauthorized'], 401);
        }
        
        // Validação do Tipo via Enum
        $targetType = FavoriteTargetType::tryFrom($type);
        if (!$targetType) {
            return $this->json(['message' => 'Tipo de favorito inválido.'], 400);
        }

        // Delegamos toda a lógica de persistência e contagem para o Service
        $result = $this->favoriteService->toggle($user, $targetType, $id);

        return $this->json([
            'isFavorited' => $result['isFavorited'],
            'totalFavorites' => $result['total'],
            'id' => $id
        ]);
    }
}