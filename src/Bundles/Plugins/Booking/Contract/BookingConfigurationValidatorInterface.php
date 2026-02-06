<?php

namespace App\Bundles\Plugins\Booking\Contract;

use App\Bundles\Plugins\Booking\Entity\Booking;

interface BookingConfigurationValidatorInterface
{
    /**
     * Valida se uma alteração específica na configuração é permitida.
     * Deve lançar BookingConfigurationException se for negada.
     */
    public function validate(Booking $booking, array $changeSet): void;
    
    /**
     * Define a prioridade de execução.
     */
    public static function getPriority(): int;
}