<?php

namespace App\Bundles\PluginsBundle\Plugin;

use App\Bundles\PluginsBundle\Contracts\PluginDataInterface;
use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Contracts\PluginNotifierInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Doctrine\ORM\EntityManagerInterface;

class BookingPlugin implements PluginInterface, PluginDataInterface, PluginNotifierInterface
{

/*     public function __construct(
        private readonly BookingRepository $bookingRepository){} */
    
    public function getIdentifier(): string
    {
        return 'booking';
    }

    public function getName(): string
    {
        return 'Sistema de Reservas e Agendamentos';
    }

    public function getDescription(): string
    {
        return 'Permite a criação e gerenciamento de reservas e agendamentos para qualquer tipo de item ou serviço.';
    }

    public function getUnitAmount(): int
    {
        return 2500; // Exemplo: R$ 25,00
    }

    /**
     * @return string[]
     */
    public function getFeatures(): array
    {
        return [
            'Cadastro de itens personalizáveis para reserva (ex: quilos, unidades, horas).',
            'Painel de gerenciamento de reservas com status dinâmico (Pendente, Confirmada, Concluída).',
            'Opções de entrega configuráveis (retirada no local, agendamento de entrega).',
            'Métodos de pagamento flexíveis (comprovante de PIX, pagamento na entrega).',
            'Notificações automáticas para novas reservas e atualizações de status.',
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
                'formats' => 'image/png, image/jpeg',
                'formats_text' => 'PNG, JPG',
                'max_size' => 2 * 1024 * 1024, // 2MB
                'max_size_text' => '2MB',
                'default_path' => '/images/box-open-full.png',
                'square' => [
                    'width' => 300,
                    'height' => 300,
                    'label' => 'Quadrado (1:1)',
                    'proportion_name' => 'square'
                ],
                /* 'rectangle' => [
                    'width' => 400,
                    'height' => 300,
                    'label' => 'Retangular (4:3)',
                    'proportion_name' => 'rectangle'
                ], */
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
        // Esta lógica deve ser implementada para retornar o número de reservas
        // pendentes ou não lidas para o perfil do workspace.
        return 0;
    }
}
