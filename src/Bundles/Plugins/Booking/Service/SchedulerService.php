<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Entity\Workspace\DailyHour;
use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Plugins\Booking\Entity\Booking;
use DateInterval;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;

class SchedulerService
{
    public function __construct(private readonly LoggerInterface $logger) {}

/*     public function calculateScheduledTime(
        WorkspaceProfile $account,
        DeliveryType $deliveryType,
        Booking $booking,
        bool $onlyToday = false
    ): \DateTimeInterface {
        $now = new \DateTimeImmutable();
        
        // 1. A BASE é sempre AGORA (já que removemos o processing time)
        $estimated = $now->add(new \DateInterval('PT' . $booking->getDeliveryPreparationTime() . 'M'));
        
        if ($deliveryType->isDelivery() && $booking->getDeliveryTravelTime() > 0) {
            $estimated = $estimated->add(new \DateInterval('PT' . $booking->getDeliveryTravelTime() . 'M'));
        }

        $weekdayHour = $account->getWeekdayHour();
        if (!$weekdayHour || $weekdayHour->isFullTime() || $weekdayHour->isScheduleTime()) {
            return $estimated;
        }

        // 2. LÓGICA DE VERIFICAÇÃO DE EXPEDIENTE
        if ($weekdayHour->isSelectedTime()) {
            $currentDay = strtolower($estimated->format('D'));
            $dailyHour = $this->findDailyHourByDay($weekdayHour, $currentDay);

            // Se estiver fechado hoje ou o horário estimado já passou do fechamento
            if (!$dailyHour || !$dailyHour->isBusinessOpen() || $this->isAfterClosing($estimated, $dailyHour)) {

                // Se for apenas para hoje, retornamos o limite do dia (ou tratamos no controller)
                if ($onlyToday) {
                    return $estimated; // Retorna o estimado mesmo fora do horário para o Controller negar o card
                }
                
                $nextDaily = $this->findNextOpenDay($weekdayHour, $estimated);
                if ($nextDaily) {
                    // Ajuste crítico: calcular a data do próximo dia aberto corretamente
                    $nextDate = $this->calculateNextAvailableDate($estimated, $nextDaily->getWeekday()->getEnglishName());
                    
                    return $nextDate->setTime(
                        (int)$nextDaily->getOpeningTime()->format('H'),
                        (int)$nextDaily->getOpeningTime()->format('i')
                    );
                }
            }

            // 3. Se está ANTES de abrir hoje, ajusta para a abertura
            $openTime = (int)$dailyHour->getOpeningTime()->format('Hi');
            $estimatedTime = (int)$estimated->format('Hi');

            if ($estimatedTime < $openTime) {
                return $estimated->setTime(
                    (int)$dailyHour->getOpeningTime()->format('H'),
                    (int)$dailyHour->getOpeningTime()->format('i')
                );
            }
            
            // Se houver intervalo (almoço), e cair no meio dele:
            if ($dailyHour->isAdditionalTimeSaved()) {
                $closeNormal = (int)$dailyHour->getClosingTime()->format('Hi');
                $openAdd = (int)$dailyHour->getAdditionalOpeningTime()->format('Hi');
                
                if ($estimatedTime > $closeNormal && $estimatedTime < $openAdd) {
                    return $estimated->setTime(
                        (int)$dailyHour->getAdditionalOpeningTime()->format('H'),
                        (int)$dailyHour->getAdditionalOpeningTime()->format('i')
                    );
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
        
        // Calculamos o deslocamento necessário (Preparo + Entrega)
        $offsetMinutes = $booking->getDeliveryPreparationTime();
        if ($deliveryType->isDelivery() && $booking->getDeliveryTravelTime() > 0) {
            $offsetMinutes += $booking->getDeliveryTravelTime();
        }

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

        // Cálculo dos offsets (Minutos)
        $prepTime = $booking->getDeliveryPreparationTime();
        $travelTime = $booking->getDeliveryTravelTime() ?? 0;
        $daysAhead = $booking->getSchedulingMaxDays();

        // Tempos mínimos para HOJE
        $minPickup = $now->add(new \DateInterval('PT' . $prepTime . 'M'));
        $minDelivery = $now->add(new \DateInterval('PT' . ($prepTime + $travelTime) . 'M'));

        for ($i = 0; $i < $daysAhead; $i++) {
            $date = $now->modify("+$i day");
            $isToday = $i === 0;
            
            $dailyHour = $this->findDailyHourByDay($weekdayHour, strtolower($date->format('D')));
            
            if ($dailyHour && $dailyHour->isBusinessOpen()) {
                // Gera as janelas base (abertura, fechamento e adicionais)
                $baseHours = $this->generateHourIntervals($dailyHour->getOpeningTime(), $dailyHour->getClosingTime());
                if ($dailyHour->isAdditionalTimeSaved()) {
                    $addHours = $this->generateHourIntervals($dailyHour->getAdditionalOpeningTime(), $dailyHour->getAdditionalClosingTime());
                    $baseHours = array_unique(array_merge($baseHours, $addHours));
                    sort($baseHours);
                }

                $deliveryHours = $baseHours;
                $pickupHours = $baseHours;

                // Filtros independentes para o dia atual
                if ($isToday) {
                    $deliveryHours = $this->filterPastSlots($baseHours, $minDelivery);
                    $pickupHours = $this->filterPastSlots($baseHours, $minPickup);
                }

                // Só adiciona o dia se houver horários em pelo menos uma das modalidades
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

    /**
     * Helper para limpar o código do loop principal
     */
    private function filterPastSlots(array $hours, \DateTimeImmutable $minTime): array
    {
        return array_filter($hours, function($slot) use ($minTime) {
            $slotStartStr = explode(' - ', $slot)[0];
            $slotStartTime = (new \DateTimeImmutable())->setTime(
                (int) substr($slotStartStr, 0, 2),
                (int) substr($slotStartStr, 3, 2)
            );
            return (int)$slotStartTime->format('Hi') >= (int)$minTime->format('Hi');
        });
    }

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
    private function getTranslatedDayName(\DateTimeInterface $date): string
    {
        $days = [
            'Mon' => 'Seg', 'Tue' => 'Ter', 'Wed' => 'Qua', 
            'Thu' => 'Qui', 'Fri' => 'Sex', 'Sat' => 'Sáb', 'Sun' => 'Dom'
        ];
        
        $now = new \DateTimeImmutable();
        if ($date->format('Y-m-d') === $now->format('Y-m-d')) return 'Hoje';
        
        return $days[$date->format('D')] ?? $date->format('D');
    }

    /**
     * Gera janelas de entrega (ex: 08:00 - 10:00)
     */
    private function generateHourIntervals(
        \DateTimeInterface $opening, 
        \DateTimeInterface $closing, 
        int $windowSizeMinutes = 120 // 2 horas
    ): array {
        $slots = [];
        $current = \DateTime::createFromInterface($opening);
        $end = \DateTime::createFromInterface($closing);

        while ($current < $end) {
            $start = $current->format('H:i');
            $current->modify("+{$windowSizeMinutes} minutes");
            
            // Evita exibir uma janela que termina depois do fechamento
            if ($current > $end) {
                // Opcional: pode ajustar o último slot para terminar no horário de fechamento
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
}
