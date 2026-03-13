<?php

namespace App\Bundles\Core\Service\Workspace;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Dto\Order\DeliveryOption;
use App\Bundles\Core\Dto\Order\PaymentOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Entity\User;
use Doctrine\Common\Collections\Collection;

class CheckoutPolicy
{
    public function __construct(
        private readonly SchedulerService $schedulerService,
    ) {}

    public function getAvailableScheduleOptions(WorkspaceProfile $profile, Booking $booking, ?DeliveryType $firstType): array 
    {
        $options = [];

        // Calcula o tempo real que levaria (ex: Agora + 40min)
        $estimatedToday = $this->schedulerService->calculateScheduledTime($profile, $firstType, $booking, true);
        // Verificamos se o cálculo não pulou para amanhã (caso o calculateScheduledTime retorne amanhã por padrão)
        $isStillToday = $estimatedToday->format('Y-m-d') === (new \DateTimeImmutable())->format('Y-m-d');
        // O negocio ainda estará aberto quando esse tempo chegar?
        $isOpenAtEstimatedTime = $this->schedulerService->isBusinessOpenAt($profile, $estimatedToday);

        if ($isOpenAtEstimatedTime && $isStillToday && $firstType) {
            // Calculamos os dois cenários
            $timeDelivery = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::DELIVERY, $booking, true);
            $timePickup = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::PICKUP, $booking, true);

            // Definimos qual span começa visível baseado no tipo de entrega atual
            $isDelivery = $firstType->isDelivery();

            $description = sprintf(
                '<span class="js-schedule-delivery-desc %s">Receba hoje por volta das <b class="js-hour-up" data-time="%s">%s</b> finalizando agora!</span>' .
                '<span class="js-schedule-pickup-desc %s">Pronto para retirada a partir das <b class="js-hour-up" data-time="%s">%s</b> finalizando agora!</span>',
                $isDelivery ? '' : 'hidden', 
                $timeDelivery->format('H:i'), // data-time do Delivery
                $timeDelivery->format('H:i'), // Texto inicial do Delivery
                !$isDelivery ? '' : 'hidden', 
                $timePickup->format('H:i'),   // data-time do Pickup
                $timePickup->format('H:i')    // Texto inicial do Pickup
            );

            $options[] = new ScheduleOption(
                type: ScheduleType::IMMEDIATE,
                label: "Hoje",
                description: $description,
                icon: "lucide:zap"
            );
        }

        if ($booking->isSchedulingEnabled() && $firstType) {
            $availableSlots = $this->schedulerService->getAvailableSlots($profile, $booking);

            if (!empty($availableSlots)) {
                // Usamos o método getDayName() de cada DTO
                $dayNames = array_map(
                    fn(DayOption $slot) => $slot->getDayName(), 
                    array_slice($availableSlots, 0, 4)
                );

                $daysDescription = implode(', ', $dayNames) . (count($availableSlots) > 4 ? '...' : '');

                $options[] = new ScheduleOption(
                    type: ScheduleType::SCHEDULED,
                    label: "Agendar",
                    description: $daysDescription,
                    icon: "lucide:calendar-range"
                );
            }
        }
       
        return $options;
    }

    public function getAvailablePickupAddresses(WorkspaceProfile $profile): array
    {
        // Retornamos a coleção de objetos Address. 
        // O ChoiceType usará esses objetos para popular o DTO.
        return $profile->getAddresses()->toArray();
    }

    public function getAvailableUserDeliveryAddresses(?User $user): array
    {
        if (!$user) return [];
        
        $addr = $user->getAddress();
        // Retornamos o objeto, não a string formatada.
        return $addr ? [$addr] : [];
    }

    /**
     * Retorna as opções de logística para uso administrativo.
     * * @return array<int, DeliveryOption>
     */
    public function getGlobalDeliveryOptions(Booking $booking): array
    {
        return [
            new DeliveryOption(
                type: DeliveryType::DELIVERY,
                feeCents: $booking->getDeliveryFeeCents(),
                label: DeliveryType::DELIVERY->getLabel(),
                description: 'Receba no seu endereço.',
                icon: 'truck'
            ),
            new DeliveryOption(
                type: DeliveryType::PICKUP,
                feeCents: $booking->getPickupFeeCents(),
                label: DeliveryType::PICKUP->getLabel(),
                description: 'Retire em nossa unidade.',
                icon: 'store'
            )
        ];
    }

    /**
     * Retorna apenas os tipos de entrega que TODOS os itens do carrinho suportam.
     * Graças ao BookingRulesValidator, sabemos que este array nunca será vazio.
     * @return array<int, DeliveryOption>|array{}
     */
    public function getAvailableDeliveryTypes(Collection $items, Booking $booking): array
    {
        $supportsDelivery = true;
        $supportsPickup = true;

        foreach ($items as $item) {
            if (!$item->isDelivery()) $supportsDelivery = false;
            if (!$item->isPickup()) $supportsPickup = false;
        }

        $options = [];

        if ($supportsDelivery) {
            $options[] = new DeliveryOption(
                type: DeliveryType::DELIVERY,
                feeCents: $booking->getDeliveryFeeCents(),
                label: DeliveryType::DELIVERY->getLabel(),
                description: 'Receba no seu endereço.',
                icon: 'truck'
            );
        }

        if ($supportsPickup) {
            $options[] = new DeliveryOption(
                type: DeliveryType::PICKUP,
                feeCents: $booking->getPickupFeeCents(),
                label: DeliveryType::PICKUP->getLabel(),
                description: 'Retire em nossa unidade.',
                icon: 'store'
            );
        }

        return $options;
    }

/*     public function getAvailablePaymentOnlineOptions(WorkspaceProfile $profile): array {
        $options = [];
        if ($profile->getPaymentMethodSetting()?->getEnableOnlinePayment()){
            $gateway = $profile->getPreferredGateway();
            $account = $gateway ? $profile->getConnectedAccountByGateway($gateway) : null;

            // Pagamento ONLINE (Baseado no Gateway Conectado)
            if ($account && $account->isFullyEnabled()) {
                $methods = [];
                // Métodos Online
                if ($account->isAllowPix()) $methods[] = PaymentMethod::PIX;
                if ($account->isAllowCreditCard()) $methods[] = PaymentMethod::CREDIT_CARD;
                if ($account->isAllowTicket()) $methods[] = PaymentMethod::TICKET;

                if (!empty($methods)) {
                    $options[] = new PaymentOption(
                        flow: PaymentFlow::ONLINE,
                        label: PaymentFlow::ONLINE->getLabel(),
                        description: sprintf("Via %s", $gateway->getLabel()),
                        icon: $gateway->getIcon(),
                        methods: $methods
                    );
                }
            }
        }
        return $options;
    }
 */

    public function getAvailablePaymentOnlineOptions(WorkspaceProfile $profile): array
    {
        $options = [];
        
        $settings = $profile->getPaymentMethods();
        if (!$settings) {
            return $options;
        }

        // Estrutura para agrupar métodos por gateway
        $methodsByGateway = [];

        // Mapeamento atômico
        $map = [
            ['enabled' => $settings->isPixOnlineEnabled(), 'gateway' => $settings->getPixOnlineGateway(), 'method' => PaymentMethod::PIX],
            ['enabled' => $settings->isCardOnlineEnabled(), 'gateway' => $settings->getCardOnlineGateway(), 'method' => PaymentMethod::CREDIT_CARD],
            ['enabled' => $settings->isTicketOnlineEnabled(), 'gateway' => $settings->getTicketOnlineGateway(), 'method' => PaymentMethod::TICKET],
        ];

        foreach ($map as $item) {
            if ($item['enabled'] && $item['gateway']) {
                $gatewayKey = $item['gateway']->value;
                $methodsByGateway[$gatewayKey]['gateway'] = $item['gateway'];
                $methodsByGateway[$gatewayKey]['methods'][] = $item['method'];
            }
        }

        foreach ($methodsByGateway as $group) {
            /** @var Gateway $gateway */
            $gateway = $group['gateway'];
            
            // Buscamos a conta conectada específica deste gateway
            $account = $profile->getConnectedAccountByGateway($gateway);

            if ($account && $account->getStatus()->isFullyActive()) {
                $options[] = new PaymentOption(
                    flow: PaymentFlow::ONLINE,
                    label: PaymentFlow::ONLINE->getLabel(),
                    description: sprintf("Pagamento processado via %s", $gateway->getLabel()),
                    icon: $gateway->getIcon(),
                    methods: $group['methods']
                );
            }
        }

        return $options;
    }

/*     public function getAvailablePaymentLocalOptions(
        WorkspaceProfile $profile,
        string $optionLabel = 'Pagamento na Entrega/Retirada',
        string $optionDescription = 'Ao entregador ou no balcão'
    ): array
    {
        $options = [];
        $settings = $profile->getPaymentMethodSetting();

        if ($settings && $settings->getEnableCashOnDelivery()) {
            $methods = [];

            // Métodos Físicos
            if ($settings->isAcceptCash()) $methods[] = PaymentMethod::CASH;
            if ($settings->isAcceptCardOnDelivery()) $methods[] = PaymentMethod::CARD_POS;
            if ($settings->isAcceptPixOnDelivery()) $methods[] = PaymentMethod::PIX_DELIVERY;

            // Só adiciona a opção de fluxo "Local" se houver pelo menos um método ativo
            if (!empty($methods)) {
                $options[] = new PaymentOption(
                    flow: PaymentFlow::ON_DELIVERY,
                    label: $optionLabel,
                    description: $optionDescription,
                    icon: 'lucide:hand-coins',
                    methods: $methods
                );
            }
        }

        return $options;
    } */

    public function getAvailablePaymentLocalOptions(
        WorkspaceProfile $profile,
        string $optionLabel = 'Pagamento na Entrega/Retirada',
        string $optionDescription = 'Pague ao receber seu pedido'
    ): array {
        $options = [];
        $settings = $profile->getPaymentMethods();

        if (!$settings) {
            return $options;
        }

        $methods = [];

        if ($settings->isAcceptCash()) {
            $methods[] = PaymentMethod::CASH;
        }
        
        if ($settings->isAcceptCardOnDelivery()) {
            $methods[] = PaymentMethod::CARD_POS;
        }
        
        if ($settings->isAcceptPixOnDelivery()) {
            $methods[] = PaymentMethod::PIX_DELIVERY;
        }
        
        // Crédito da loja também é um fluxo "Local/Interno"
        if ($settings->isAcceptStoreCredit()) {
            $methods[] = PaymentMethod::STORE_CREDIT;
        }

        // Se houver qualquer método ativo, criamos a opção de fluxo
        if (!empty($methods)) {
            $options[] = new PaymentOption(
                flow: PaymentFlow::ON_DELIVERY,
                label: $optionLabel,
                description: $optionDescription,
                icon: 'lucide:truck', // 'lucide:hand-coins'
                methods: $methods
            );
        }

        return $options;
    }
}