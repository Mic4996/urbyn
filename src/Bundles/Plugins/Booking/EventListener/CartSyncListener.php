<?php

namespace App\Bundles\Plugins\Booking\EventListener;

use App\Bundles\Plugins\Booking\Repository\ShoppingListRepository;
use App\Provider\UserProvider;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Doctrine\ORM\EntityManagerInterface;

#[AsEventListener(event: LoginSuccessEvent::class)]
class CartSyncListener
{
    public function __construct(
        private readonly ShoppingListRepository $cartRepository,
        private readonly UserProvider $userProvider,
        private readonly EntityManagerInterface $em
    ) {}

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $this->userProvider->getUser();
        if (!$user) {
            return;
        }

        // Pegamos o ID da sessão que o visitante estava usando
        $sessionId = $this->userProvider->getGuestId();
        if (!$sessionId) {
            return;
        }

        // Buscamos carrinhos anônimos associados a esta sessão
        // Importante: Um usuário pode ter carrinhos em diferentes Workspaces/Bookings
        $anonymousCarts = $this->cartRepository->findBy([
            'sessionId' => $sessionId,
            'customer' => null
        ]);

        foreach ($anonymousCarts as $cart) {
            // Verifica se o usuário já tem um carrinho nesse mesmo Booking
            $existingCart = $this->cartRepository->findOneBy([
                'booking' => $cart->getBooking(),
                'customer' => $user
            ]);

            if (!$existingCart) {
                $cart->setCustomer($user);
            } else {
                // Deletar o anônimo para não poluir
                $this->em->remove($cart);
            }
        }

        $this->em->flush();
    }
}