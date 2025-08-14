<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\API;

use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialHandleService;
use App\Service\SmartSlugGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

#[Route('/api', name: 'api_')]
class CheckHandleController extends AbstractController
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/check-handle', name: 'check_handle', methods: ['GET'])]
    public function check(
        Request $request,
        CommercialHandleService $handleService,
        CommercialAccountRepository $commercialAccountRepository,
        SmartSlugGenerator $slugGenerator,
    ): JsonResponse
    {
        $handle = $request->query->get('handle');

        if (!$handle) {
            return new JsonResponse(['available' => false, 'message' => 'Handle inválido.']);
        }

        $isValidSlug = $slugGenerator->validate(
            $handle, fn(string $slug) => $commercialAccountRepository->findOneBy(['handle' => $slug]) === null
        );
        if(!$isValidSlug) {
            return new JsonResponse(['available' => false, 'message' => 'Handle inválido.']);
        }

        $recentHandle = $handleService->getHandleHistoryByHandle($handle);
        if ($recentHandle && !$recentHandle->isAllowedToChangeHandle()) {
            return new JsonResponse(['available' => false, 'message' => 'Este handle foi usado recentemente.']);
        }
        
        return new JsonResponse(['available' => true, 'message' => "{$handle} disponível!"]);
    }
}
