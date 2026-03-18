<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\PaymentBundle\Contract\CheckoutValidatorInterface;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;
use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Helper\NumberHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.checkout_validator')]
class BookingRulesValidator implements CheckoutValidatorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly SchedulerService $schedulerService,
        private readonly EntityManagerInterface $em
    ) {}

    public static function getPriority(): int { return 50; } // Roda depois da infra de pagamento

    public function validate(ShoppingCartInterface $shoppingCart, ?string $returnUrl = null): CheckoutValidationResult
    {
        // Se não for um pedido de Booking, este validador ignora
        if (!$shoppingCart instanceof ShoppingList) {
            return CheckoutValidationResult::allow();
        }

        $booking = $shoppingCart->getBooking();
        $workspace = $booking->getWorkspace();
        $user = $this->security->getUser();

        // VALIDAÇÃO DE DISPONIBILIDADE (HORÁRIOS)
        $statusMsg = $this->schedulerService->getBusinessStatusMessage($workspace);
        if ($statusMsg) {
            return CheckoutValidationResult::deny($statusMsg);
        }

        // --- VALIDAÇÃO DE CONFIGURAÇÃO DE LOGÍSTICA ---
        if (!$booking->isDeliveryEnabled() && !$booking->isPickupEnabled()) {
            return CheckoutValidationResult::deny(
                'Este estabelecimento não está aceitando pedidos para entrega ou retirada no momento.'
            );
        }

        // VALIDAÇÃO DE INTEGRIDADE DA LISTA
        if ($shoppingCart->getItems()->isEmpty()) {
            return CheckoutValidationResult::deny('Sua lista de desejos está vazia.');
        }

        foreach ($shoppingCart->getItems() as $item) {
            $product = $item->getItem();
            // Verifica disponibilidade real e estoque
            if (!$product->isAvailable() || $product->getEffectiveMaxQuantity() <= 0) {
                return CheckoutValidationResult::deny(sprintf('O item "%s" acabou de ficar indisponível.', $product->getName()));
            }
        }

        // VALIDAÇÃO DE IDENTIDADE (ANTI-SELF-ORDER)
        if ($user && $workspace->getUser() && $user->getId() === $workspace->getUser()->getId()) {
            return CheckoutValidationResult::deny('Gestores não podem realizar pedidos no próprio estabelecimento.');
        }

        // VALIDAÇÃO DE PEDIDOS EM ANDAMENTO (TRAVA DE SEGURANÇA)
        if ($this->hasActiveOrder($user, $booking->getCatalog())) {
            return CheckoutValidationResult::deny('Você já possui um pedido em processamento. Aguarde a conclusão.');
        }

        // VALIDAÇÃO DE VALOR MÍNIMO
        $minCents = $booking->getMinimumOrderValueCents();
        if ($minCents > 0 && $shoppingCart->getSubtotal() < $minCents) {
            return CheckoutValidationResult::deny(sprintf(
                'O valor mínimo para pedido é %s (Faltam %s)', 
                NumberHelper::formatToBRL($minCents / 100),
                NumberHelper::formatToBRL(($minCents - $shoppingCart->getSubtotal()) / 100)
            ));
        }

        return CheckoutValidationResult::allow();
    }
    
    private function hasActiveOrder(?User $user, Catalog $catalog): bool
    {
        if (!$user) return false;

        $activeOrder = $this->em->getRepository(BookingOrder::class)
            ->createQueryBuilder('o')
            ->select('o.id')
            ->where('o.user = :user')
            ->andWhere('o.catalog = :catalog')
            ->andWhere('o.status NOT IN (:statuses)')
            ->setParameter('user', $user)
            ->setParameter('catalog', $catalog)
            ->setParameter('statuses', [
                    OrderStatus::DRAFT,
                    OrderStatus::COMPLETED,
                    OrderStatus::CANCELED,
                    OrderStatus::REJECTED_NO_STOCK,
                    OrderStatus::REJECTED_END_ESPEDIENT  
            ])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $activeOrder !== null;
    }
}