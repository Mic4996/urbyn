<?php

namespace App\Action\API;

use App\Builder\Contracts\ApiActionInterface;
use App\Entity\PushSubscription;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class SubscribePushAction extends AbstractController implements ApiActionInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * @return JsonResponse
     */
    public function execute(Request $request, array $options = []): JsonResponse
    {
        /** @var User $user */
        $user = $options['user'] ?? null;
        if (!$user) {
            throw new AccessDeniedException('É necessário estar autenticado para se inscrever para notificações.');
        }

        $subscriptionData = $request->toArray();

        if (!isset($subscriptionData['endpoint'])) {
            return $this->json(['status' => 'error', 'message' => 'Dados de subscrição inválidos'], Response::HTTP_BAD_REQUEST);
        }

        $endpoint = $subscriptionData['endpoint'];
        $repository = $this->em->getRepository(PushSubscription::class);

        // Procura por uma subscrição existente com este endpoint
        $subscription = $repository->findOneBy(['endpoint' => $endpoint]);

        if ($subscription) {
            // Se a subscrição já existe, verificamos se pertence ao utilizador correto.
            if ($subscription->getUser() !== $user) {
                // Se não pertencer, atualizamos a posse para o utilizador atual.
                $subscription->setUser($user);
                $this->em->flush();
                return $this->json(['status' => 'updated', 'message' => 'Posse da subscrição atualizada.'], Response::HTTP_OK);
            }
            
            // Se já pertencer ao utilizador correto, não fazemos nada.
            return $this->json(['status' => 'ok', 'message' => 'Subscrição já existe e está correta.'], Response::HTTP_OK);
        }
        
        // Se não existir nenhuma subscrição para este endpoint, criamos uma nova.
        $newSubscription = new PushSubscription(
            $endpoint,
            $subscriptionData['keys']['p256dh'] ?? null,
            $subscriptionData['keys']['auth'] ?? null
        );
        $newSubscription->setUser($user);
        
        $this->em->persist($newSubscription);
        $this->em->flush();
        
        return $this->json(['status' => 'created', 'message' => 'Subscrição guardada!'], Response::HTTP_CREATED);
    }
}
