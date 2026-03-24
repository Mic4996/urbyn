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
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Entity\User;

class CheckoutPolicy
{
    public function __construct(
        private readonly SchedulerService $schedulerService,
    ) {}

    public function getAvailableScheduleOptions(WorkspaceProfile $profile, Booking $booking): array 
    {

        $options = [];
        $now = new \DateTimeImmutable();

        // Verificamos se o negócio ESTÁ ABERTO NESTE MOMENTO
        // Em vez de checar se estará aberto na hora da entrega, checamos se pode receber pedidos agora
        $isBusinessOpenNow = $this->schedulerService->isBusinessOpenAt($profile, $now);

        if ($isBusinessOpenNow) {
            $descriptionParts = [];
            $timePickup = null;
            $timeDelivery = null;
            $canShowToday = false;

            // Cenário de Entrega
            if ($booking->isDeliveryEnabled()) {
                $timeDelivery = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::DELIVERY, $booking, true);
                
                // Só mostramos "Hoje" se a entrega ainda for tecnicamente hoje (mesmo que após o fechamento)
                if ($timeDelivery->format('Y-m-d') === $now->format('Y-m-d')) {
                    $canShowToday = true;
                    $descriptionParts[] = sprintf(
                        '<span data-schedule-delivery-desc>Receba hoje por volta das <b class="js-hour-up" data-time="%s">%s</b> finalizando agora!</span>',
                        $timeDelivery->format('H:i'),
                        $timeDelivery->format('H:i')
                    );
                }
            }

            // Cenário de Retirada
            if ($booking->isPickupEnabled()) {
                $timePickup = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::PICKUP, $booking, true);
                
                if ($timePickup->format('Y-m-d') === $now->format('Y-m-d')) {
                    $canShowToday = true;
                    // Se entrega também estiver ativa, este span começa 'hidden' por padrão
                    $hiddenClass = $booking->isDeliveryEnabled() ? 'hidden' : '';
                    
                    $descriptionParts[] = sprintf(
                        '<span data-schedule-pickup-desc class="%s">Pronto para retirada a partir das <b class="js-hour-up" data-time="%s">%s</b> finalizando agora!</span>',
                        $hiddenClass,
                        $timePickup->format('H:i'),
                        $timePickup->format('H:i')
                    );
                }
            }

            if ($canShowToday) {
                $options[] = new ScheduleOption(
                    type: ScheduleType::IMMEDIATE,
                    label: "Hoje",
                    description: implode('', $descriptionParts),
                    icon: "lucide:zap",
                    timeDelivery: $timeDelivery?->format('H:i') ?? null,
                    timePickup: $timePickup?->format('H:i') ?? null
                );
            }
        }

/*         $options = [];
        $now = new \DateTimeImmutable();

        // 1. Verificamos se há suporte para pelo menos um tipo de entrega hoje
        // Usamos DELIVERY como base para o primeiro check de "Ainda está aberto hoje?"
        $baseType = $booking->isDeliveryEnabled() ? DeliveryType::DELIVERY : DeliveryType::PICKUP;
        
        $estimatedToday = $this->schedulerService->calculateScheduledTime($profile, $baseType, $booking, true);
        $isStillToday = $estimatedToday->format('Y-m-d') === $now->format('Y-m-d');
        $isOpenAtEstimatedTime = $this->schedulerService->isBusinessOpenAt($profile, $estimatedToday);

        if ($isOpenAtEstimatedTime && $isStillToday) {
            
            $descriptionParts = [];
            $timePickup = null;
            $timeDelivery = null;

            // Cenário de Entrega (se habilitado no Booking)
            if ($booking->isDeliveryEnabled()) {
                $timeDelivery = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::DELIVERY, $booking, true);
                $descriptionParts[] = sprintf(
                    '<span class="js-schedule-delivery-desc">Receba hoje por volta das <b class="js-hour-up" data-time="%s">%s</b> finalizando agora!</span>',
                    $timeDelivery->format('H:i'),
                    $timeDelivery->format('H:i')
                );
            }

            // Cenário de Retirada (se habilitado no Booking)
            if ($booking->isPickupEnabled()) {
                $timePickup = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::PICKUP, $booking, true);
                // Se entrega também estiver ativa, este span começa 'hidden' por padrão
                $hiddenClass = $booking->isDeliveryEnabled() ? 'hidden' : '';
                
                $descriptionParts[] = sprintf(
                    '<span class="js-schedule-pickup-desc %s">Pronto para retirada a partir das <b class="js-hour-up" data-time="%s">%s</b> finalizando agora!</span>',
                    $hiddenClass,
                    $timePickup->format('H:i'),
                    $timePickup->format('H:i')
                );
            }

            $options[] = new ScheduleOption(
                type: ScheduleType::IMMEDIATE,
                label: "Hoje",
                description: implode('', $descriptionParts),
                icon: "lucide:zap",
                timeDelivery: $timeDelivery?->format('H:i') ?? null,
                timePickup: $timePickup?->format('H:i') ?? null
            );
        } */

        // Opção de Agendamento (Calendário)
        if ($booking->isSchedulingEnabled()) {
            $availableSlots = $this->schedulerService->getAvailableSlots($profile, $booking);

            if (!empty($availableSlots)) {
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
     * Retorna as opções de logística baseadas na configuração global do lojista.
     *
     * @return array<int, DeliveryOption>|array{}
     */
    public function getAvailableDeliveryTypes(Booking $booking): array
    {
        $options = [];

        if ($booking->isDeliveryEnabled()) {
            $options[] = new DeliveryOption(
                type: DeliveryType::DELIVERY,
                feeCents: $booking->getDeliveryFeeCents(),
                label: DeliveryType::DELIVERY->getLabel(),
                description: 'Receba no seu endereço.',
                icon: 'truck'
            );
        }

        if ($booking->isPickupEnabled()) {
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

    public function getPaymentOptions(WorkspaceProfile $profile): array
    {
        $options = [];
        $settings = $profile->getPaymentMethods();

        if (!$settings) {
            return $options;
        }

        // PROCESSAMENTO DE MÉTODOS ONLINE
        $onlineMap = [
            ['enabled' => $settings->isPixOnlineEnabled(), 'gateway' => $settings->getPixOnlineGateway(), 'method' => PaymentMethod::PIX],
            ['enabled' => $settings->isCardOnlineEnabled(), 'gateway' => $settings->getCardOnlineGateway(), 'method' => PaymentMethod::CREDIT_CARD],
            ['enabled' => $settings->isTicketOnlineEnabled(), 'gateway' => $settings->getTicketOnlineGateway(), 'method' => PaymentMethod::TICKET],
        ];

        foreach ($onlineMap as $item) {
            if ($item['enabled'] && $item['gateway']) {
                $gateway = $item['gateway'];
                $account = $profile->getConnectedAccountByGateway($gateway);

                // Só adiciona se o gateway estiver configurado e ativo
                if ($account && $account->getStatus()->isFullyActive()) {
                    /** @var PaymentMethod $method */
                    $method = $item['method'];
                    
                    $options[] = new PaymentOption(
                        method: $method,
                        flow: PaymentFlow::ONLINE,
                        label: $method->getLabel(),
                        description: sprintf("Pagamento instantâneo via %s", $gateway->getLabel()),
                        icon: $method->getIcon() ?? $gateway->getIcon()
                    );
                }
            }
        }

        // PROCESSAMENTO DE MÉTODOS LOCAIS / PRESENCIAIS
        $localMap = [
            ['enabled' => $settings->isAcceptCash(), 'method' => PaymentMethod::CASH, 'desc' => 'Pague em dinheiro ao receber'],
            ['enabled' => $settings->isAcceptCardOnDelivery(), 'method' => PaymentMethod::CARD_POS, 'desc' => 'Levamos a maquininha até você'],
            ['enabled' => $settings->isAcceptPixOnDelivery(), 'method' => PaymentMethod::PIX_DELIVERY, 'desc' => 'Pagamento via PIX no ato da entrega'],
            ['enabled' => $settings->isAcceptStoreCredit(), 'method' => PaymentMethod::STORE_CREDIT, 'desc' => 'Usar saldo da sua carteira'],
        ];

        foreach ($localMap as $item) {
            if ($item['enabled']) {
                /** @var PaymentMethod $method */
                $method = $item['method'];
                
                $options[] = new PaymentOption(
                    method: $method,
                    flow: PaymentFlow::ON_DELIVERY,
                    label: $method->getLabel(),
                    description: $item['desc'],
                    icon: $method->getIcon() ?? 'lucide:hand-coins'
                );
            }
        }

        return $options;
    }
}