<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Core\Enum\Workspace\HourType;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\Plugins\Booking\Contract\BookingConfigurationValidatorInterface;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\RouterInterface;

#[AutoconfigureTag('app.booking_configuration_validator')]
class CatalogRequirementsValidator implements BookingConfigurationValidatorInterface
{
    public function __construct(
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly RouterInterface $router
    ){}

    public static function getPriority(): int { return 90; }

    public function validate(Booking $booking, array $changeSet): void
    {
        $isAttemptingToActivate = $changeSet['isActive'] ?? false;
        
        if (!$isAttemptingToActivate && !$booking->isActive()) {
            return;
        }

        $workspace = $booking->getWorkspace();
        $weekdayHours = $workspace->getWeekdayHour();
        
        // URLs de Destino
        $urlHours = $this->urlResolver->resolveRoute("weekday_hours.index");
        $urlCatalog = $this->router->generate('booking_manager.catalog.index', [
            'workspaceSlug' => $workspace->getSlug()
        ]);
        $urlPayments = $this->urlResolver->resolveRoute('settings.index', ['highlight' => 'payment_settings']);

        // Validação de Horários
        $allowedModes = [HourType::SELECTED_TIME, HourType::FULL_TIME];
        if (!in_array($weekdayHours?->getHourType(), $allowedModes) || $weekdayHours->getOpenDays()->isEmpty()) {
            throw new BookingConfigurationException(
                sprintf('Defina seu horário de funcionamento para ativar seu catálogo. <a href="%s" class="underline font-bold">Configurar Horários</a>', $urlHours)
            );
        }

        // Validação de Itens no Catálogo
        $items = $booking->getCatalog()?->getItems();
        if (!$items || $items->isEmpty()) {
            throw new BookingConfigurationException(
                sprintf('Seu catálogo está vazio. Adicione itens para habilitar este serviço. <a href="%s" class="underline font-bold">Gerenciar Catálogo</a>', $urlCatalog)
            );
        }

        // Validação de Itens Disponíveis
        $hasActiveItem = false;
        foreach ($items as $item) {
            if ($item->isAvailable()) {
                $hasActiveItem = true;
                break;
            }
        }

        if (!$hasActiveItem) {
            throw new BookingConfigurationException(
                sprintf('Você não possui itens ativos no catálogo. Ative ao menos um item. <a href="%s" class="underline font-bold">Ver Catálogo</a>', $urlCatalog)
            );
        }

        // Validação de Pagamentos
        $settings = $workspace->getPaymentMethods();
        $hasLocal = $settings && ($settings->isAcceptCash() || $settings->isAcceptCardOnDelivery() || $settings->isAcceptPixOnDelivery() || $settings->isAcceptStoreCredit());
        $hasOnline = $settings && ($settings->isPixOnlineEnabled() || $settings->isCardOnlineEnabled() || $settings->isTicketOnlineEnabled());

        if (!$settings || (!$hasLocal && !$hasOnline)) {
            throw new BookingConfigurationException(
                sprintf('Configure ao menos um método de pagamento para receber pedidos. <a href="%s" class="underline font-bold">Configurar Pagamentos</a>', $urlPayments)
            );
        }
    }
}