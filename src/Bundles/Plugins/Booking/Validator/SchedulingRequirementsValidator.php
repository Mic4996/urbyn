<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Core\Enum\Workspace\HourType;
use App\Bundles\Plugins\Booking\Contract\BookingConfigurationValidatorInterface;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.booking_configuration_validator')]
class SchedulingRequirementsValidator implements BookingConfigurationValidatorInterface
{
    public static function getPriority(): int { return 100; }

    public function validate(Booking $booking, array $changeSet): void
    {
        // Só validamos se 'isSchedulingEnabled' estiver sendo ativado ou já estiver ativo
        $isAttemptingToEnable = $changeSet['isSchedulingEnabled'] ?? false;
        
        if (!$isAttemptingToEnable && !$booking->isSchedulingEnabled()) {
            return;
        }

        $workspace = $booking->getWorkspace();
        $weekdayHours = $workspace->getWeekdayHour();

        // Regra: Exige "Horário Selecionado" ou "Tempo Integral (24h)"
        // Se estiver em modo "Sempre Fechado" ou algo incompatível, bloqueia.
        $allowedModes = [
            HourType::SELECTED_TIME,
            HourType::FULL_TIME
        ];

        if (!in_array($weekdayHours?->getHourType(), $allowedModes)) {
            throw new BookingConfigurationException(
                'Para habilitar o agendamento, você precisa configurar um Horário de Funcionamento (Horários Selecionados ou 24h) no seu perfil.'
            );
        }
        
        if ($weekdayHours?->getHourType() === HourType::SELECTED_TIME) {
            if ($weekdayHours->getOpenDays()->isEmpty()) {
                 throw new BookingConfigurationException(
                    'Não é possível ativar o agendamento porque todos os dias na sua agenda de horários estão marcados como "Fechado".'
                );
            }
        }
    }
}