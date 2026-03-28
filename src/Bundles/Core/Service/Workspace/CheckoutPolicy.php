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
use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Entity\User;

class CheckoutPolicy
{
    public function __construct(
        private readonly SchedulerService $schedulerService,
        private readonly StripeGatewayConfig $stripeConfig,
        private readonly MercadoPagoGatewayConfig $mpConfig,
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

    public function getPaymentOptions(
        WorkspaceProfile $profile, 
        int $transactionAmount = 0, 
        ?\DateTimeInterface $scheduledDate = null
    ): array {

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
                $gatewayEnum = $item['gateway'];
                $method = $item['method'];

                // Verificar se a conta está conectada no banco de dados
                $account = $profile->getConnectedAccountByGateway($gatewayEnum);
                if (!$account || !$account->getStatus()->isFullyActive()) {
                    continue;
                }

                // VALIDAR REGRAS DO BUNDLE
                if (!$this->isMethodAllowedByGatewayRules($gatewayEnum, $method, $transactionAmount)) {
                    continue;
                }

                // VALIDAR DATA (Específico para Boleto)
                if ($method === PaymentMethod::TICKET && $scheduledDate) {
                    if (!$this->isTicketValidForDate($gatewayEnum, $scheduledDate)) {
                        continue;
                    }
                }

                $options[] = new PaymentOption(
                    method: $method,
                    flow: PaymentFlow::ONLINE,
                    label: $method->getLabel(),
                    description: $method === PaymentMethod::TICKET 
                        ? "Compensação em até 2 dias úteis" 
                        : sprintf("Pagamento instantâneo via %s", $gatewayEnum->getLabel()),
                    icon: $method->getIcon() ?? $gatewayEnum->getIcon()
                );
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

    /**
     * Lógica Privada para validar os limites que definimos no Configuration.php
     */
    private function isMethodAllowedByGatewayRules(Gateway $gateway, PaymentMethod $method, int $transactionAmount): bool
    {
        // Seleciona a config correta baseada no gateway
        $config = ($gateway->isStripe()) ? $this->stripeConfig : $this->mpConfig;

        // Se o gateway estiver desativado globalmente, mata a opção
        if (!$config->isEnabled()) return false;

        // Mapeia os limites baseados no método
        [$min, $max] = match($method) {
            PaymentMethod::CREDIT_CARD => [$config->getCreditCardMinAmount(), $config->getCreditCardMaxAmount()],
            PaymentMethod::PIX => [$config->getPixMinAmount(), $config->getPixMaxAmount()],
            PaymentMethod::TICKET => [$config->getTicketMinAmount(), $config->getTicketMaxAmount()],
            default => [0, 0]
        };

        // Validação de Valor Mínimo (Se o total for 0, ignoramos a trava para a listagem inicial)
        if ($transactionAmount > 0 && $min > 0 && $transactionAmount < $min) return false;
        
        // Validação de Valor Máximo
        if ($transactionAmount > 0 && $max > 0 && $transactionAmount > $max) return false;

        return true;
    }

    /**
     * Valida se o boleto pode ser usado para a data selecionada.
     * O boleto só é válido se houver tempo hábil para compensação antes da entrega.
     */
    private function isTicketValidForDate(Gateway $gateway, \DateTimeInterface $scheduledDate): bool
    {
        $config = ($gateway->isStripe()) ? $this->stripeConfig : $this->mpConfig;
        
        // 1. Pegamos o tempo de expiração (ex: 3 dias = 4320 min)
        $expiresInMinutes = $config->getTicketExpiresInMinutes();
        
        if ($expiresInMinutes <= 0) {
            return false;
        }

        $now = new \DateTimeImmutable();

        // 2. Definimos a data limite de compensação (Agora + Tempo de Expiração)
        // Se o boleto vence em 3 dias, a compensação segura é em Agora + 3 dias.
        $compensationLimit = $now->add(new \DateInterval("PT{$expiresInMinutes}M"));

        // 3. Margem de segurança (Lead Time)
        // Além da expiração, adicionamos 24h para o banco processar e o lojista ver o saldo.
        $safeDeliveryDate = $compensationLimit->modify('+24 hours');

        /**
         * REGRA DE OURO:
         * A data da entrega ($scheduledDate) deve ser DEPOIS da data de segurança.
         * Exemplo: Se hoje é segunda e o boleto vence em 3 dias (quinta), 
         * a entrega só pode ser a partir de sexta (+24h).
         */
        return $scheduledDate >= $safeDeliveryDate;
    }
}