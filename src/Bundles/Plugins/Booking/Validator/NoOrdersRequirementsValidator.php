<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Plugins\Booking\Contract\BookingConfigurationValidatorInterface;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use App\Repository\AbstractOrderRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.booking_configuration_validator')]
class NoOrdersRequirementsValidator implements BookingConfigurationValidatorInterface
{
    public function __construct(private readonly AbstractOrderRepository $repo) {}

    public static function getPriority(): int { return 100; }

    public function validate(Booking $booking, array $changeSet): void
    {
        // Verificamos se a chave 'isActive' existe e se o novo valor é FALSE
        if (!isset($changeSet['isActive']) || $changeSet['isActive'] === true) {
            return;
        }

        $seller = $booking->getWorkspace();
        
        // Verificação no repositório
        if ($this->repo->hasPendingOrders($seller, 'booking')) {
            throw new BookingConfigurationException(
                'Ação bloqueada: Existem pedidos de agendamento pendentes. Finalize ou cancele todos os pedidos antes de desativar o plugin.'
            );
        }
    }
}