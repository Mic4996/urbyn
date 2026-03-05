<?php

namespace App\Bundles\Core\Controller\Workspace;

use App\Bundles\Core\Enum\Workspace\CategorySubcategoryMap;
use App\Bundles\Core\Enum\Workspace\CategoryType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/api/workspace', name: 'api_workspace.')]
class CategoryDiscoveryController extends AbstractController
{
    public function __construct(
        private readonly CategorySubcategoryMap $subcategoryMap,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/subcategories/{category?}', name: 'subcategories', methods: ['GET'])] // Rota para obter subcategorias
    public function getSubcategories(?string $category): JsonResponse
    {
        if($category == null){
           return $this->json([]);
        }
        // Tenta converter a string da categoria para o Enum CategoryType
        $categoryEnum = CategoryType::tryFrom($category);

        if ($categoryEnum === null) {
            // Loga a categoria inválida e retorna um erro 400
            $this->logger->warning(sprintf('Requisição de subcategorias com categoria inválida: "%s".', $category));
            return $this->json(
                ['error' => 'Categoria inválida fornecida.'],
                Response::HTTP_BAD_REQUEST // 400 Bad Request
            );
        }

        try {
            // Obtém as opções de subcategoria usando o Enum
            $options = $this->subcategoryMap->getSubcategoryOptions($categoryEnum);
            return $this->json($options, Response::HTTP_OK); // 200 OK
        } catch (\Throwable $e) {
            // Loga o erro interno e retorna um erro 500
            $this->logger->error('Erro ao buscar subcategorias para categoria: ' . $category, [
                'exception' => $e,
                'category' => $category,
            ]);
            return $this->json(
                ['error' => 'Erro interno ao carregar subcategorias.'],
                Response::HTTP_INTERNAL_SERVER_ERROR // 500 Internal Server Error
            );
        }
    }
}
