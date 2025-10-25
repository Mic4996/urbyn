<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialDailyHour;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialWeekdayHour;
use App\Enum\DeliveryType;
use App\Exception\UserFacingException;
use DateInterval;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;

class DeliverySchedulerService
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function calculateScheduledTime(
        CommercialAccount $account,
        DeliveryType $deliveryType,
        BookingPluginSettings $settings
    ): \DateTimeInterface {

        $now = new \DateTimeImmutable();

        // Define a BASE considerando o horário de processamento (se houver)
        $base = $now;
        if ($settings->getProcessingStartTime() instanceof \DateTimeInterface) {
            $procH = (int) $settings->getProcessingStartTime()->format('H');
            $procM = (int) $settings->getProcessingStartTime()->format('i');

            $todayProcessing = $now->setTime($procH, $procM);
            if ($now < $todayProcessing) {
                // ainda não começou o processamento hoje -> começa às HH:MM de hoje
                $base = $todayProcessing;
            } // se já passou, a base permanece "now"
        }

        // Soma preparo + (opcional) deslocamento a partir da BASE
        $estimated = $base->add(new \DateInterval('PT' . $settings->getDeliveryPreparationTime() . 'M'));
        if ($deliveryType->isDelivery() && $settings->getDeliveryTravelTime() > 0) {
            $estimated = $estimated->add(new \DateInterval('PT' . $settings->getDeliveryTravelTime() . 'M'));
        }

        $weekdayHour = $account->getWeekdayHour();
        if ($weekdayHour === null) {
            $this->logger->warning('[DeliverySchedulerService] Horário comercial não definido para o estabelecimento.', [
                'commercial_account_id' => $account->getId(),
                'delivery_type' => $deliveryType->value,
            ]);
            return $estimated;
        }

        if ($weekdayHour->isFullTime() || $weekdayHour->isScheduleTime()) {
            return $estimated;
        }

        if ($weekdayHour->isSelectedTime()) {
            $today = strtolower($estimated->format('D'));
            $dailyHour = $this->findDailyHourByDay($weekdayHour, $today);

            if (!$dailyHour || !$dailyHour->isBusinessOpen()) {
                $dailyHour = $this->findNextOpenDay($weekdayHour, $estimated);
                if (!$dailyHour) {
                    $this->logger->warning('[DeliverySchedulerService] Não foi possível encontrar um próximo dia útil para o estabelecimento.', [
                        'commercial_account_id' => $account->getId(),
                        'delivery_type' => $deliveryType->value,
                        'estimated_time' => $estimated->format(\DateTimeInterface::ATOM),
                    ]);
                    return $estimated;
                }

                $nextDay = new DateTimeImmutable('next ' . $dailyHour->getWeekday()->getEnglishName());
                return $nextDay->setTime(
                    (int)$dailyHour->getOpeningTime()->format('H'),
                    (int)$dailyHour->getOpeningTime()->format('i')
                );
            }

            // Obtem faixas de horário normal
            $open = (int)$dailyHour->getOpeningTime()->format('Hi');
            $close = (int)$dailyHour->getClosingTime()->format('Hi');
            $estimatedInt = (int)$estimated->format('Hi');

            // Antes da abertura normal
            if ($estimatedInt < $open) {
                return $estimated->setTime(
                    (int)$dailyHour->getOpeningTime()->format('H'),
                    (int)$dailyHour->getOpeningTime()->format('i')
                );
            }

            // Dentro do expediente normal
            if ($estimatedInt >= $open && $estimatedInt <= $close) {
                return $estimated;
            }

            // Fora do expediente normal, verificar horário adicional
            if ($dailyHour->isAdditionalTimeSaved()) {
                $addOpen = (int)$dailyHour->getAdditionalOpeningTime()->format('Hi');
                $addClose = (int)$dailyHour->getAdditionalClosingTime()->format('Hi');

                // Está antes da abertura adicional, ajusta para abertura adicional
                if ($estimatedInt < $addOpen) {
                    return $estimated->setTime(
                        (int)$dailyHour->getAdditionalOpeningTime()->format('H'),
                        (int)$dailyHour->getAdditionalOpeningTime()->format('i')
                    );
                }

                // Está dentro do horário adicional
                if ($estimatedInt >= $addOpen && $estimatedInt <= $addClose) {
                    return $estimated;
                }
            }

            // Passou de todos os horários, buscar próximo dia aberto.
            $nextDaily = $this->findNextOpenDay($weekdayHour, $estimated);
            if ($nextDaily) {
                $nextDay = new DateTimeImmutable('next ' . $nextDaily->getWeekday()->getEnglishName());
                return $nextDay->setTime(
                    (int)$nextDaily->getOpeningTime()->format('H'),
                    (int)$nextDaily->getOpeningTime()->format('i')
                );
            }
        }

        return $estimated;
    }

    /**
     * Busca o horário do dia atual.
     */
    private function findDailyHourByDay(CommercialWeekdayHour $weekdayHour, string $today): ?CommercialDailyHour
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
    private function findNextOpenDay(CommercialWeekdayHour $weekdayHour, \DateTimeInterface $from): ?CommercialDailyHour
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
}
