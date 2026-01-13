<?php

namespace App\Bundles\Plugins\Booking;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginDataInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginNotifierInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('platform.plugin')]
final class Booking implements PluginInterface, PluginDataInterface, PluginNotifierInterface
{
    public function __construct(
        private BookingConfig $config,
        private EntityManagerInterface $em,
    ) {}

    public function getIdentifier(): string
    {
        return 'booking';
    }

    public function getUnitAmount(): int
    {
        return $this->config->getUnitAmount();
    }

    public function getLabel(): string
    {
        return 'Booking - Reservas e Agendamentos';
    }

    public function getDescription(): string
    {
        return 'Transforme seu catálogo em um sistema de reservas inteligente. Ideal para produtos que exigem controle de estoque por variação com agendamento de retirada ou entrega.';
    }

    /**
     * @return string[]
     */
    public function getFeatures(): array
    {
        return [
            'Gestão por Variações: Suporte nativo para cores e tamanhos em cada item.',
            'Unidades Flexíveis: Venda por Quilo (kg) ou Unidade (un).',
            'Logística Personalizada: Configure taxas de entrega e valor mínimo para pedidos.',
            'Modos de Retirada: Gestão completa de agendamentos para entrega ou busca no local.',
            'Catálogo Dinâmico: Controle de disponibilidade imediata para o cliente final.',
        ];
    }

    public function getType(): string
    {
        return 'commercial';
    }

    /**
     * @inheritDoc
     */
    public function clearData(EntityManagerInterface $entityManager, WorkspaceProfileInterface $profile): void
    {
        // Apaga todos os dados relacionados ao plugin de reservas para o perfil do workspace.
 /*        $bookings = $this->bookingRepository->findBy(['workspace' => $profile]);
        foreach ($bookings as $booking) {
            $entityManager->remove($booking);
        }

        $entityManager->flush(); */
    }

    public function getDataPath(string $dataType): string
    {
        $identifier = self::getIdentifier();
        return match ($dataType) {
            self::DATA_TYPE_IMAGE => $identifier . '/items/images/',
            default => throw new \InvalidArgumentException("Tipo de dado inválido: $dataType"),
        };
    }

    public function getDataConfig(string $dataType): array
    {
        return match ($dataType) {
            self::DATA_TYPE_IMAGE => [
                'formats' => implode(', ', $this->config->getImageAllowedFormats()),
                'formats_text' => 'PNG, JPG',
                'max_size' => $this->config->getImageMaxSize(),
                'max_size_text' => '2MB', // Poderia ser calculado, mas mantemos simples por enquanto
                'default_path' => '/images/box-open-full.png',
                'square' => [
                    'width' => $this->config->getImageThumbWidth(),
                    'height' => $this->config->getImageThumbHeight(),
                    'label' => 'Quadrado (1:1)',
                    'proportion_name' => 'square'
                ],
            ],
            default => throw new \InvalidArgumentException("Tipo de dado inválido: $dataType"),
        };
    }

    /**
     * Retorna o nome da rota de gerenciamento do plugin.
     */
    public function getManagerRouteName(): string
    {
        return 'booking_manager.catalog.index';
    }

    public function getManagerRouteParams(WorkspaceProfileInterface $profile): array
    {
        return []; //['workspace_profile_id' => $profile->getId()];
    }

    public function getNotificationsCount(WorkspaceProfileInterface $profile): int
    {
        //return $this->container->get(BookingPluginService::class)->getNotificationsCount($profile);
        return 0; //$this->orderRepository->countPendingActions($profile);
    }
}
