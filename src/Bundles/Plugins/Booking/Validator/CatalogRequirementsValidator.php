<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Core\Enum\Workspace\HourType;
use App\Bundles\Plugins\Booking\Contract\BookingConfigurationValidatorInterface;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.booking_configuration_validator')]
class CatalogRequirementsValidator implements BookingConfigurationValidatorInterface
{
    public static function getPriority(): int { return 90; } // Roda logo após os horários

    public function validate(Booking $booking, array $changeSet): void
    {
        // Só validamos se o plugin estiver sendo ativado ou já estiver ativo
        $isAttemptingToActivate = $changeSet['isActive'] ?? false;
        
        if (!$isAttemptingToActivate && !$booking->isActive()) {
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
                'Não é possível ativar o plugin. Você precisa configurar um Horário de Funcionamento (Horários Selecionados ou 24h) no seu perfil.'
            );
        }
        
        if ($weekdayHours?->getHourType() === HourType::SELECTED_TIME) {
            if ($weekdayHours->getOpenDays()->isEmpty()) {
                 throw new BookingConfigurationException(
                    'Não é possível ativar o plugin porque todos os dias na sua agenda de horários estão marcados como "Fechado".'
                );
            }
        }

        $items = $booking->getCatalog()?->getItems();

        // Verifica se o catálogo está totalmente vazio
        if ($items === null || $items?->isEmpty()) {
            throw new BookingConfigurationException(
                'Não é possível ativar o plugin. Seu catálogo está vazio. Adicione pelo menos um item primeiro.'
            );
        }

        // Verifica se existe pelo menos UM item ativo/disponível
        $hasActiveItem = false;
        foreach ($items as $item) {
            if ($item->isAvailable()) {
                $hasActiveItem = true;
                break;
            }
        }

        if (!$hasActiveItem) {
            throw new BookingConfigurationException(
                'Ação negada: Todos os itens do seu catálogo estão desativados. Ative pelo menos um item para habilitar o plugin.'
            );
        }

        $settings = $workspace->getPaymentMethods();

        // Verificamos se existe QUALQUER método local/entrega ativo
        $hasLocalActive = $settings && (
            $settings->isAcceptCash() || 
            $settings->isAcceptCardOnDelivery() || 
            $settings->isAcceptPixOnDelivery() ||
            $settings->isAcceptStoreCredit()
        );

        // Verificamos se existe QUALQUER método online habilitado
        $hasOnlineEnabled = $settings && (
            $settings->isPixOnlineEnabled() || 
            $settings->isCardOnlineEnabled() || 
            $settings->isTicketOnlineEnabled()
        );

        // Bloqueio total: se não tiver absolutamente nada configurado
        if (!$settings || (!$hasLocalActive && !$hasOnlineEnabled)) {
            throw new BookingConfigurationException(
                'Ação Negada: Você ainda não configurou nenhuma forma de recebimento ativa. ' .
                'Configure seus métodos de pagamento (Online ou Presencial) antes de ativar o plugin de Reservas.'
            );
        }
    }
}