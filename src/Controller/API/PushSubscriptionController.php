<?php

namespace App\Controller\API;

use App\Action\API\SubscribePushAction;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/push')]
class PushSubscriptionController extends AbstractController
{
    #[Route('/subscribe', name: 'api_push_subscribe', methods: ['POST'])]
    public function subscribe(Request $request, SubscribePushAction $action): Response
    {
       /*  if($this->getUser() === null) {
            return $this->json(['status' => 'error', 'message' => 'Usuario não logado!'], Response::HTTP_BAD_REQUEST);
        } */
        return $action->execute($request, ['user' => $this->getUser()]);
    }
}
