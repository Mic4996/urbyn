<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Entity\Workspace\DailyHour;
use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Repository\AbstractOrderRepository;
use DateInterval;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;

class SchedulerService
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly LoggerInterface $logger
    ) {}

    private function getDynamicOffset(WorkspaceProfile $account, DeliveryType $requestedType, Booking $booking): int
    {
        $orderStats = $this->orderRepository->countActiveOrdersByLogistics($account);
        
        $totalDelivery = $orderStats[DeliveryType::DELIVERY->value] ?? 0;
        $totalPickup = $orderStats[DeliveryType::PICKUP->value] ?? 0;

        // Obtemos o tempo base definido pelo lojista no Trait
        $basePrepTime = $booking->getDeliveryPreparationTime(); // Ex: 30

        /**
         * REGRA DE CARGA:
         * Para não simplesmente somar 30 min por pedido (o que seria irrealista, pois pedidos 
         * costumam ser feitos em paralelo), aplicamos um fator de impacto.
         * * Exemplo: Cada pedido na fila consome 20% do tempo de preparo base como atraso.
         * Se o preparo é 30min, cada pedido soma 6min extras.
         */
        $impactFactor = 0.2; 
        $extraMinutes = (int) (($totalDelivery + $totalPickup) * ($basePrepTime * $impactFactor));

        // Bônus logístico: Se for entrega e houver muitos pedidos de entrega, adicionamos o tempo de viagem 
        // uma segunda vez para simular a espera pelo entregador voltar.
        if ($requestedType->isDelivery() && $totalDelivery > 3) {
            $extraMinutes += (int) ($booking->getDeliveryTravelTime() * 0.5);
        }

        return $extraMinutes;
    }

/*     public function calculateScheduledTime(
        WorkspaceProfile $account,
        DeliveryType $deliveryType,
        Booking $booking,
        bool $onlyToday = false
    ): \DateTimeInterface {
        $now = new \DateTimeImmutable();
        
        // Base do Pedido
        $offsetMinutes = $booking->getDeliveryPreparationTime();
        
        // Setup Base da Logística
        if ($deliveryType->isDelivery()) {
            $offsetMinutes += $booking->getDeliveryTravelTime();
        }

        // Offset de Carga Dinâmica (Passando o $booking agora)
        $offsetMinutes += $this->getDynamicOffset($account, $deliveryType, $booking);

        $estimated = $now->add(new \DateInterval('PT' . $offsetMinutes . 'M'));
        
        $weekdayHour = $account->getWeekdayHour();
        if (!$weekdayHour || $weekdayHour->isFullTime() || $weekdayHour->isScheduleTime()) {
            return $estimated;
        }

        if ($weekdayHour->isSelectedTime()) {
            $currentDay = strtolower($estimated->format('D'));
            $dailyHour = $this->findDailyHourByDay($weekdayHour, $currentDay);

            // --- AJUSTE PARA QUANDO ESTÁ FECHADO OU CAI DEPOIS DO FECHAMENTO ---
            if (!$dailyHour || !$dailyHour->isBusinessOpen() || $this->isAfterClosing($estimated, $dailyHour)) {
                if ($onlyToday) return $estimated;
                
                $nextDaily = $this->findNextOpenDay($weekdayHour, $estimated);
                if ($nextDaily) {
                    $nextDate = $this->calculateNextAvailableDate($estimated, $nextDaily->getWeekday()->getEnglishName());
                    
                    // Em vez de setTime direto, definimos a abertura e SOMAMOS o offset
                    return $nextDate->setTime(
                        (int)$nextDaily->getOpeningTime()->format('H'),
                        (int)$nextDaily->getOpeningTime()->format('i')
                    )->add(new \DateInterval('PT' . $offsetMinutes . 'M'));
                }
            }

            // ---  PARA QUANDO AINDA NÃO ABRIU ---
            $openTimeStr = $dailyHour->getOpeningTime()->format('Hi');
            $estimatedTimeStr = $estimated->format('Hi');

            // Se o horário estimado de agora cair ANTES da abertura
            if ($estimatedTimeStr < $openTimeStr) {
                return $estimated->setTime(
                    (int)$dailyHour->getOpeningTime()->format('H'),
                    (int)$dailyHour->getOpeningTime()->format('i')
                )->add(new \DateInterval('PT' . $offsetMinutes . 'M'));
            }
            
            // --- AJUSTE PARA O INTERVALO (ALMOÇO) ---
            if ($dailyHour->isAdditionalTimeSaved()) {
                $closeNormal = $dailyHour->getClosingTime()->format('Hi');
                $openAdd = $dailyHour->getAdditionalOpeningTime()->format('Hi');
                
                if ($estimatedTimeStr > $closeNormal && $estimatedTimeStr < $openAdd) {
                    return $estimated->setTime(
                        (int)$dailyHour->getAdditionalOpeningTime()->format('H'),
                        (int)$dailyHour->getAdditionalOpeningTime()->format('i')
                    )->add(new \DateInterval('PT' . $offsetMinutes . 'M'));
                }
            }
        }

        return $estimated;
    } */
    public function calculateScheduledTime(
        WorkspaceProfile $account,
        DeliveryType $deliveryType,
        Booking $booking,
        bool $onlyToday = false
    ): \DateTimeInterface {
        $now = new \DateTimeImmutable();
        
        // Tempo BASE (Sempre fixo)
        $baseOffset = $booking->getDeliveryPreparationTime();
        if ($deliveryType->isDelivery()) {
            $baseOffset += $booking->getDeliveryTravelTime();
        }

        // Tempo DINÂMICO (Fila atual - Para o HOJE)
        $dynamicOffset = $this->getDynamicOffset($account, $deliveryType, $booking);

        // Estimativa para agora considera a fila
        $estimated = $now->add(new \DateInterval('PT' . ($baseOffset + $dynamicOffset) . 'M'));
        
        $weekdayHour = $account->getWeekdayHour();
        if (!$weekdayHour || $weekdayHour->isFullTime() || $weekdayHour->isScheduleTime()) {
            return $estimated;
        }

        if ($weekdayHour->isSelectedTime()) {
            $currentDay = strtolower($estimated->format('D'));
            $dailyHour = $this->findDailyHourByDay($weekdayHour, $currentDay);

            // --- CASO: FECHADO OU APÓS FECHAMENTO ---
            if (!$dailyHour || !$dailyHour->isBusinessOpen() || $this->isAfterClosing($estimated, $dailyHour)) {
                if ($onlyToday) return $estimated;
                
                $nextDaily = $this->findNextOpenDay($weekdayHour, $estimated);
                if ($nextDaily) {
                    $nextDate = $this->calculateNextAvailableDate($estimated, $nextDaily->getWeekday()->getEnglishName());
                     
                    // Para o próximo dia, ignoramos o $dynamicOffset, pois a fila de hoje não existe amanhã.
                    return $nextDate->setTime(
                        (int)$nextDaily->getOpeningTime()->format('H'),
                        (int)$nextDaily->getOpeningTime()->format('i')
                    )->add(new \DateInterval('PT' . $baseOffset . 'M'));
                }
            }

            // --- CASO: AINDA NÃO ABRIU (HOJE) ---
            $openTimeStr = $dailyHour->getOpeningTime()->format('Hi');
            $estimatedTimeStr = $estimated->format('Hi');

            if ($estimatedTimeStr < $openTimeStr) {
                // Se ainda não abriu hoje, a fila de pedidos ativos provavelmente é zero ou irrelevante,
                // mas por segurança, se você quiser manter a fila aqui, use ($baseOffset + $dynamicOffset).
                // Eu recomendo usar apenas o $baseOffset para aberturas futuras.
                return $estimated->setTime(
                    (int)$dailyHour->getOpeningTime()->format('H'),
                    (int)$dailyHour->getOpeningTime()->format('i')
                )->add(new \DateInterval('PT' . $baseOffset . 'M'));
            }
            
            // --- CASO: INTERVALO (ALMOÇO) ---
            // Mesma lógica: se vai reabrir depois, a fila de "agora" não deve punir o horário de reabertura.
            if ($dailyHour->isAdditionalTimeSaved()) {
                $closeNormal = $dailyHour->getClosingTime()->format('Hi');
                $openAdd = $dailyHour->getAdditionalOpeningTime()->format('Hi');
                
                if ($estimatedTimeStr > $closeNormal && $estimatedTimeStr < $openAdd) {
                    return $estimated->setTime(
                        (int)$dailyHour->getAdditionalOpeningTime()->format('H'),
                        (int)$dailyHour->getAdditionalOpeningTime()->format('i')
                    )->add(new \DateInterval('PT' . $baseOffset . 'M'));
                }
            }
        }

        return $estimated;
    }
    /**
     * Helper para verificar se passou do último minuto de atendimento
     */
    private function isAfterClosing(\DateTimeInterface $estimated, DailyHour $dailyHour): bool
    {
        $estimatedInt = (int)$estimated->format('Hi');
        $closing = (int)$dailyHour->getClosingTime()->format('Hi');
        
        if ($dailyHour->isAdditionalTimeSaved()) {
            $closing = (int)$dailyHour->getAdditionalClosingTime()->format('Hi');
        }
        
        return $estimatedInt > $closing;
    }

    /**
     * Calcula a data correta baseada no nome do dia
     */
    private function calculateNextAvailableDate(\DateTimeInterface $from, string $dayName): \DateTimeImmutable
    {
        $target = new \DateTimeImmutable($from->format('Y-m-d'));
        // Se o dia do $from já for o dia alvo, mas entramos aqui porque já fechou, 
        // precisamos forçar o "next"
        return $target->modify("next $dayName");
    }
    /**
     * Busca o horário do dia atual.
     */
    private function findDailyHourByDay(WeekdayHour $weekdayHour, string $today): ?DailyHour
    {
        foreach ($weekdayHour->getDailyHours() as $dailyHour) {
            if ($dailyHour->getWeekday()->matchesDay($today)) {
                return $dailyHour;
            }
        }
        return null;
    }

    /**
     * Encontra o próximo dia aberto a partir de uma data.
     */
    private function findNextOpenDay(WeekdayHour $weekdayHour, \DateTimeInterface $from): ?DailyHour
    {
        $maxDaysAhead = 7;
        $current = clone $from;

        for ($i = 0; $i < $maxDaysAhead; $i++) {
            $current = $current->modify('+1 day');
            $nextDay = strtolower($current->format('D'));

            foreach ($weekdayHour->getDailyHours() as $dailyHour) {
                if ($dailyHour->getWeekday()->matchesDay($nextDay) && $dailyHour->isBusinessOpen()) {
                    return $dailyHour;
                }
            }
        }

        return null;
    }

    /**
     * @return DayOption[]
     */
    public function getAvailableSlots(WorkspaceProfile $account, Booking $booking): array 
    {
        $slots = [];
        $now = new \DateTimeImmutable();
        $weekdayHour = $account->getWeekdayHour();

        if (!$weekdayHour) return [];

        // Cálculo dos Offsets Base (Configuração do Booking)
        $prepTime = $booking->getDeliveryPreparationTime();
        $travelTime = $booking->getDeliveryTravelTime() ?? 0;

        // Buscamos TODOS os slots lotados do período de uma só vez
        $maxPerSlot = $booking->getMaxOrdersPerSlot();
        $daysAhead = $booking->getSchedulingMaxDays();
        $unavailableSlots = $this->orderRepository->findOverloadedSlots($account, $maxPerSlot, $now, $daysAhead);

        // INTEGRAÇÃO DA CARGA DINÂMICA 
        // Calculamos o atraso real baseado nos pedidos ativos no AbstractOrderRepository
        $dynamicOffset = $this->getDynamicOffset($account, DeliveryType::DELIVERY, $booking);

        // Tempos mínimos para HOJE considerando a fila real
        $minPickup = $now->add(new \DateInterval('PT' . ($prepTime + $dynamicOffset) . 'M'));
        
        // Para delivery, somamos o deslocamento também
        $minDelivery = $now->add(new \DateInterval('PT' . ($prepTime + $travelTime + $dynamicOffset) . 'M'));

        $daysAhead = $booking->getSchedulingMaxDays();

        for ($i = 0; $i < $daysAhead; $i++) {
            $date = $now->modify("+$i day");
            $isToday = $i === 0;
            
            $dailyHour = $this->findDailyHourByDay($weekdayHour, strtolower($date->format('D')));
            
            if ($dailyHour && $dailyHour->isBusinessOpen()) {
                $baseHours = $this->generateHourIntervals(
                    $dailyHour->getOpeningTime(), 
                    $dailyHour->getClosingTime(),
                    120,
                    !$isToday
                );
                
                if ($dailyHour->isAdditionalTimeSaved()) {
                    $addHours = $this->generateHourIntervals(
                        $dailyHour->getAdditionalOpeningTime(),
                        $dailyHour->getAdditionalClosingTime(),
                        120,
                        !$isToday
                    );
                    $baseHours = array_unique(array_merge($baseHours, $addHours));
                    sort($baseHours);
                }

                $deliveryHours = $baseHours;
                $pickupHours = $baseHours;

                if ($isToday) {
                    $deliveryHours = $this->filterPastSlots($baseHours, $minDelivery, $date->format('Y-m-d'), $unavailableSlots);
                    $pickupHours = $this->filterPastSlots($baseHours, $minPickup, $date->format('Y-m-d'), $unavailableSlots);
                } else {
                    // Para dias futuros, ainda precisamos do filterPastSlots 
                    // para aplicar a trava de slots indisponíveis ($unavailableSlots)
                    $deliveryHours = $this->filterPastSlots($baseHours, null, $date->format('Y-m-d'), $unavailableSlots);
                    $pickupHours = $this->filterPastSlots($baseHours, null, $date->format('Y-m-d'), $unavailableSlots);
                }

                if (!empty($deliveryHours) || !empty($pickupHours)) {
                    $slots[] = new DayOption(
                        date: $date->format('Y-m-d'),
                        dayName: $this->getTranslatedDayName($date),
                        dayNumber: $date->format('d'),
                        fullDate: $this->getTranslatedMonth($date),
                        deliveryHours: array_values($deliveryHours),
                        pickupHours: array_values($pickupHours)
                    );
                }
            }
        }
        return $slots;
    }

    private function filterPastSlots(
        array $hours, 
        ?\DateTimeImmutable $minTime,
        ?string $dateStr = null, 
        array $unavailableSlots = []
    ): array {
        return array_filter($hours, function($slot) use ($minTime, $dateStr, $unavailableSlots) {
            // CHECAGEM DE DISPONIBILIDADE (Ocupação no banco)
            if ($dateStr) {
                $slotKey = "{$dateStr}|{$slot}";
                if (in_array($slotKey, $unavailableSlots)) {
                    return false;
                }
            }

            // LÓGICA DE TEMPO REAL (Apenas se $minTime for fornecido, ex: HOJE)
            if ($minTime) {
                $parts = explode(' - ', $slot);
                $slotStartStr = $parts[0];
                $slotStartTime = (new \DateTimeImmutable())->setTime(
                    (int) substr($slotStartStr, 0, 2),
                    (int) substr($slotStartStr, 3, 2)
                );

                // Permite que o pedido entre na janela se ficar pronto até 15 minutos após o início dela
                $toleranceMinutes = 15;
                $deadline = $slotStartTime->modify("+{$toleranceMinutes} minutes");

                return (int)$minTime->format('Hi') <= (int)$deadline->format('Hi');
            }

            // Se não tem $minTime (dias futuros), o slot é válido (já passou pela trava de disponibilidade)
            return true;
        });
    }

    /**
     * Busca slots lotados para um dia específico.
     */
    public function getOverloadedSlotsForDay(
        WorkspaceProfile $seller, 
        int $maxPerSlot, 
        \DateTimeInterface $date
    ): array {
        if ($maxPerSlot <= 0) {
            return [];
        }
        return $this->orderRepository->findOverloadedSlots(
            $seller, 
            $maxPerSlot, 
            \DateTimeImmutable::createFromInterface($date), 
            1 // daysAhead = 1 para pegar apenas "hoje" ou o dia escolhido
        );
    }

    /**
     * Helper para limpar o código do loop principal
     */
/*     private function filterPastSlots(array $hours, \DateTimeImmutable $minTime): array
    {
        return array_filter($hours, function($slot) use ($minTime) {
            // Extraímos início e fim: "11:00 - 13:00" -> ["11:00", "13:00"]
            $parts = explode(' - ', $slot);
            $slotStartStr = $parts[0];
            $slotEndStr = $parts[1] ?? $parts[0];

            $slotEndTime = (new \DateTimeImmutable())->setTime(
                (int) substr($slotEndStr, 0, 2),
                (int) substr($slotEndStr, 3, 2)
            );

            
             // O slot é válido se o tempo mínimo de entrega ($minTime) for 
             // anterior ao FIM da janela, com uma margem de segurança (ex: 15 min).
             // Assim, se o pedido fica pronto 11:05, ele ainda entra na janela das 11:00-13:00.
             
            $bufferMinutes = 15;
            $deadline = $slotEndTime->modify("-{$bufferMinutes} minutes");

            return (int)$minTime->format('Hi') <= (int)$deadline->format('Hi');
        });
    } */


/*     private function filterPastSlots(array $hours, \DateTimeImmutable $minTime): array
    {
        return array_filter($hours, function($slot) use ($minTime) {
            $slotStartStr = explode(' - ', $slot)[0];
            $slotStartTime = (new \DateTimeImmutable())->setTime(
                (int) substr($slotStartStr, 0, 2),
                (int) substr($slotStartStr, 3, 2)
            );
            return (int)$slotStartTime->format('Hi') >= (int)$minTime->format('Hi');
        });
    } */

    private function getTranslatedMonth(\DateTimeInterface $date): string
    {
        $months = [
            'Jan' => 'Jan', 'Feb' => 'Fev', 'Mar' => 'Mar', 'Apr' => 'Abr',
            'May' => 'Mai', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Ago',
            'Sep' => 'Set', 'Oct' => 'Out', 'Nov' => 'Nov', 'Dec' => 'Dez'
        ];
        return $date->format('d') . ' ' . ($months[$date->format('M')] ?? $date->format('M'));
    }

    /**
     * Tradução simples para os cards do frontend
     */
   /*  private function getTranslatedDayName(\DateTimeInterface $date): string
    {
        $days = [
            'Mon' => 'Seg', 'Tue' => 'Ter', 'Wed' => 'Qua', 
            'Thu' => 'Qui', 'Fri' => 'Sex', 'Sat' => 'Sáb', 'Sun' => 'Dom'
        ];
        
        $now = new \DateTimeImmutable();
        if ($date->format('Y-m-d') === $now->format('Y-m-d')) return 'Hoje';
        
        return $days[$date->format('D')] ?? $date->format('D');
    } */

    private function getTranslatedDayName(\DateTimeInterface $date): string
    {
        $days = [
            'Mon' => 'Segunda', 'Tue' => 'Terça', 'Wed' => 'Quarta', 
            'Thu' => 'Quinta', 'Fri' => 'Sexta', 'Sat' => 'Sábado', 'Sun' => 'Domingo'
        ];
        
        $now = new \DateTimeImmutable();
        $today = $now->format('Y-m-d');
        $tomorrow = $now->modify('+1 day')->format('Y-m-d');
        $target = $date->format('Y-m-d');

        if ($target === $today) return 'hoje';
        if ($target === $tomorrow) return 'amanhã';
        
        return $days[$date->format('D')] ?? $date->format('D');
    }

    /**
     * Gera janelas de entrega (ex: 08:00 - 10:00)
     * * @param bool $includeCurrentHour Se false, remove intervalos passados ou que iniciam na hora atual.
     */
    private function generateHourIntervals(
        \DateTimeInterface $opening, 
        \DateTimeInterface $closing, 
        int $windowSizeMinutes = 120,
        bool $includeCurrentHour = false
    ): array {
        $slots = [];
        $current = \DateTime::createFromInterface($opening);
        $end = \DateTime::createFromInterface($closing);
        $now = new \DateTime();

        while ($current < $end) {
            // Se não devemos incluir a hora atual, pulamos slots que iniciam antes ou agora
            if (!$includeCurrentHour && $current <= $now) {
                $current->modify("+{$windowSizeMinutes} minutes");
                continue;
            }

            $start = $current->format('H:i');
            $current->modify("+{$windowSizeMinutes} minutes");
            
            // Evita exibir uma janela que termina depois do fechamento
            if ($current > $end) {
                $slots[] = "$start - " . $end->format('H:i');
                break;
            }

            $slots[] = "$start - " . $current->format('H:i');
        }

        return $slots;
    }

    public function isBusinessOpenAt(WorkspaceProfile $account, \DateTimeInterface $time): bool
    {
        $weekdayHour = $account->getWeekdayHour();
        if (!$weekdayHour) return false;

        // Se for FullTime (24h), está sempre aberto
        if ($weekdayHour->isFullTime()) return true;

        // Verifica se o dia fornecido está aberto
        $day = strtolower($time->format('D'));
        $dailyHour = $this->findDailyHourByDay($weekdayHour, $day);

        if (!$dailyHour || !$dailyHour->isBusinessOpen()) return false;

        // Comparação de horário (usando inteiros Hi para performance)
        $targetTimeInt = (int)$time->format('Hi');
        
        // Horário Normal
        $open = (int)$dailyHour->getOpeningTime()->format('Hi');
        $close = (int)$dailyHour->getClosingTime()->format('Hi');
        
        // Usamos > para abertura (já abriu) e < para fechamento (ainda não fechou)
        if ($targetTimeInt >= $open && $targetTimeInt < $close) {
            return true;
        }

        // Horário Adicional
        if ($dailyHour->isAdditionalTimeSaved()) {
            $addOpen = (int)$dailyHour->getAdditionalOpeningTime()->format('Hi');
            $addClose = (int)$dailyHour->getAdditionalClosingTime()->format('Hi');
            
            if ($targetTimeInt >= $addOpen && $targetTimeInt < $addClose) {
                return true;
            }
        }

        return false;
    }

    public function getBusinessStatusCheckout(WorkspaceProfile $account, Booking $booking): ?CheckoutValidationResult
    {
        $now = new \DateTimeImmutable();
        
        // VALIDAÇÃO SOBERANA: Existe disponibilidade hoje ou no futuro?
        $isDeliveryToday = $booking->isDeliveryEnabled() && 
            $this->calculateScheduledTime($account, DeliveryType::DELIVERY, $booking, true)->format('Y-m-d') === $now->format('Y-m-d');

        $isPickupToday = $booking->isPickupEnabled() && 
            $this->calculateScheduledTime($account, DeliveryType::PICKUP, $booking, true)->format('Y-m-d') === $now->format('Y-m-d');

        $canServeToday = ($isDeliveryToday || $isPickupToday);
        $slots = $this->getAvailableSlots($account, $booking);
        $hasFutureSlots = count($slots) > 0;

        // Se não tem hoje e não tem agendamento, para tudo.
        if (!$canServeToday && !$hasFutureSlots) {
            return CheckoutValidationResult::deny("Serviço indisponível no momento.");
        }

        // SE CHEGOU AQUI, O CHECKOUT É POSSÍVEL.
        // Agora, se o agendamento está DESATIVADO, precisamos garantir que ele está dentro do horário de funcionamento.
        if (!$booking->isSchedulingEnabled()) {
            $weekdayHour = $account->getWeekdayHour();
            
            // Se não tem horário definido e não é FullTime, assume fechado por segurança
            if (!$weekdayHour) {
                return CheckoutValidationResult::deny("Horário de funcionamento não configurado.");
            }

            // Se o negócio é FullTime, ele nunca está fechado. (Corrigindo seu erro anterior)
            /* if ($weekdayHour->isFullTime()) {
                return null; 
            } */

            //$todayStr = strtolower($now->format('D'));
            //$dailyHour = $this->findDailyHourByDay($weekdayHour, $todayStr);

            // Verifica se está fechado AGORA usando o método que você já tem na classe
            if (!$this->isBusinessOpenAt($account, $now)) {
                // Tenta achar quando abre para dar a mensagem bonitinha
                $nextOpen = $this->getNextOpeningMessage($weekdayHour, $now);
                return CheckoutValidationResult::deny($nextOpen ?: "Fechado no momento.");
            }
        }

        // Se Scheduling está ativo e tem slots, ou se passou na regra de horário acima:
        return null; 
    }

    /**
     * Helper para organizar a bagunça de "Abre às..."
     */
    private function getNextOpeningMessage($weekdayHour, $now): ?string 
    {
        $todayStr = strtolower($now->format('D'));
        $dailyHour = $this->findDailyHourByDay($weekdayHour, $todayStr);
        $nowInt = (int)$now->format('Hi');

        if ($dailyHour && $dailyHour->isBusinessOpen()) {
            $openNormal = (int)$dailyHour->getOpeningTime()->format('Hi');
            if ($nowInt < $openNormal) {
                return sprintf("Fechado. Abre hoje às %s", $dailyHour->getOpeningTime()->format('H:i'));
            }
            
            if ($dailyHour->isAdditionalTimeSaved()) {
                $openAdd = (int)$dailyHour->getAdditionalOpeningTime()->format('Hi');
                if ($nowInt < $openAdd) {
                    return sprintf("Fechado. Abre hoje às %s", $dailyHour->getAdditionalOpeningTime()->format('H:i'));
                }
            }
        }

        $nextDaily = $this->findNextOpenDay($weekdayHour, $now);
        if ($nextDaily) {
            $nextDate = $this->calculateNextAvailableDate($now, $nextDaily->getWeekday()->getEnglishName());
            return sprintf("Fechado. Abre %s às %s", 
                $this->getTranslatedDayName($nextDate), 
                $nextDaily->getOpeningTime()->format('H:i')
            );
        }

        return null;
    }
}
