<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\PaymentBundle\Contract\CheckoutValidatorInterface;
use App\Bundles\PaymentBundle\Service\CheckoutValidationResult;
use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Service\Workspace\CheckoutPolicy;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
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
        private readonly CheckoutPolicy $checkoutPolicy,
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

        $availableSlots = $this->schedulerService->getAvailableSlots($workspace, $booking);
        $scheduleOptions = $this->checkoutPolicy->getAvailableScheduleOptions($workspace, $booking, DeliveryType::DELIVERY);
        if (empty($availableSlots) && empty($scheduleOptions)) {
            return CheckoutValidationResult::deny(
                'No momento, não há horários disponíveis para entrega ou retirada deste pedido. Por favor, verifique os horários de funcionamento deste estabelecimento e tente novamente mais tarde.'
            );
        }

        // --- VALIDAÇÃO DE SELF-CHECKOUT ---
        $currentUser = $this->security->getUser();
        $owner = $workspace->getUser();
        if ($currentUser && $owner && $currentUser->getId() === $owner->getId()) {
            return CheckoutValidationResult::deny(
                'Você não pode realizar pedidos no seu próprio estabelecimento. Remova os items para que eles voltem ao estoque.'
            );
        }

        // --- VALIDAÇÃO DE PEDIDO ATIVO ---
        // Buscamos se existe algum pedido que NÃO esteja finalizado para este usuário e catálogo
        $activeOrder = $this->em->getRepository(BookingOrder::class)
            ->createQueryBuilder('o')
            ->select('o.id')
            ->where('o.user = :user')
            ->andWhere('o.catalog = :catalog')
            ->andWhere('o.status NOT IN (:statuses)')
            ->setParameter('user', $currentUser)
            ->setParameter('catalog', $shoppingCart->getBooking()->getCatalog())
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

        if ($activeOrder) {
            return CheckoutValidationResult::deny(sprintf(
                'Você já possui um pedido em andamento (#%s). Aguarde a conclusão para realizar um novo.',
                $activeOrder['id']
            ));
        }

        // Validação de Itens Vazios
        if ($shoppingCart->getItems()->isEmpty()) {
            return CheckoutValidationResult::deny('Sua lista de itens está vazia.');
        }

        // Verificar se tem itens qua nao estão mais disponiveis
        foreach ($shoppingCart->getItems() as $item) {
            if (!$item->getItem()->isAvailable() && $item->getItem()->getEffectiveMaxQuantity() >= $item->getItem()->getMaxQuantity()) {
                return CheckoutValidationResult::deny(sprintf(
                    'O item "%s" não está mais disponível. Por favor, remova-o da lista para continuar.',
                    $item->getItem()->getName()
                ));
            }
        }
        
        // Validação de Conflito de Logística (Entrega vs Retirada)
        if ($this->hasShippingTypeConflict($shoppingCart)) {
            return CheckoutValidationResult::deny(
                'Conflito detectado: Alguns itens exigem entrega e outros apenas retirada. ' .
                'Padronize os itens para prosseguir.'
            );
        }

        // Validação de Valor Mínimo
        $minimumOrderValue = $shoppingCart->getBooking()->getMinimumOrderValueCents();
        if ($minimumOrderValue > 0 && $shoppingCart->getSubtotal() < $minimumOrderValue) {
            return CheckoutValidationResult::deny(sprintf('O valor mínimo é R$ %s', NumberHelper::formatToBRL($minimumOrderValue / 100)));
        }

        return CheckoutValidationResult::allow();
    }

    private function hasShippingTypeConflict(ShoppingList $list): bool
    {
        if ($list->getItems()->isEmpty()) return false;

        $canDeliverGlobally = true;
        $canPickupGlobally = true;

        foreach ($list->getItems() as $item) {
            // Se um item NÃO aceita delivery, a entrega global é invalidada
            if (!$item->isDelivery()) {
                $canDeliverGlobally = false;
            }
            // Se um item NÃO aceita pickup, a retirada global é invalidada
            if (!$item->isPickup()) {
                $canPickupGlobally = false;
            }
            
            // Se em algum momento descobrimos que não dá nem pra entregar tudo, 
            // nem pra retirar tudo, temos o conflito real.
            if (!$canDeliverGlobally && !$canPickupGlobally) {
                return true;
            }
        }

        return false;
    }
}