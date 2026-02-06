<?php 

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceHoursValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Workspace\HourType;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_hours_validator')]
class BookingHoursDependencyValidator implements WorkspaceHoursValidatorInterface
{
    public function __construct(private readonly BookingRepository $bookingRepository){}

    public function validate(WorkspaceProfile $profile, HourType $targetHourType): void
    {
        $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);

        // Se o plugin não existe ou agendamento não está em uso, não bloqueamos a transição do Workspace
        if (!$booking || !$booking->isActive() || !$booking->isSchedulingEnabled()) {
            return;
        }

        // Validar Tipo de Horário Incompatível
        $forbiddenModes = [
            HourType::SCHEDULING // Se este modo for o "Sempre Fechado" ou incompatível
        ];

        if (in_array($targetHourType, $forbiddenModes)) {
            throw new BookingConfigurationException(
                'O Plugin Booking está com agendamento ativo. Desative o agendamento no plugin antes de alterar o modo de funcionamento.'
            );
        }

        // Validar Disponibilidade Efetiva (se for horário selecionado)
        if ($targetHourType === HourType::SELECTED_TIME || $targetHourType === HourType::FULL_TIME) {
            $weekdayHours = $profile->getWeekdayHour();
            
            // Usamos o seu método getOpenDays() que já filtra isBusinessOpen()
            if ($weekdayHours->getOpenDays()->isEmpty()) {
                throw new BookingConfigurationException(
                    'Você não pode salvar os horários todos como "Fechado" enquanto o Agendamento do Booking estiver ativo. Ative pelo menos um dia de trabalho.'
                );
            }
        }
    }
}