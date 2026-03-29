<?php

namespace App\Bundles\Plugins\Booking;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginKernelInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginShortcutInterface;
use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\Core\Enum\Platform\ShortcutComponent;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\File\Item\ImageManager;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use App\Enum\ProfileType;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AutoconfigureTag('platform.plugin')]
final class BookingKernel implements
    PluginKernelInterface,
    PluginShortcutInterface
{
    public function __construct(
        private readonly BookingConfig $config,
        private readonly BookingRepository $bookingRepository,
        private readonly CatalogService $catalogService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly ImageManager $imageManager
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

    public function getType(): ProfileType
    {
        return ProfileType::COMMERCIAL;
    }

    /**
     * Provisiona os dados iniciais necessários para o funcionamento do plugin.
     */
    public function provisionData(EntityManagerInterface $em, PluginInstallation $installation): void
    {
        $profile = $installation->getWorkspaceProfile();

        // Evita duplicidade se o evento disparar duas vezes por erro de queue/processo
        $existing = $this->bookingRepository->findOneBy(['workspace' => $profile]);
        if ($existing) {
            return;
        }

        $booking = new Booking();
        $booking->setWorkspace($profile);
        $booking->setInstallation($installation);
        $booking->setIsActive(false); // Sempre começa desativado por segurança

        $catalog = new Catalog();
        $catalog->setBooking($booking);
        $booking->setCatalog($catalog);

        $em->persist($booking);
        $em->persist($catalog);
        
        // O flush aqui garante que o ID do Booking e Catalog existam 
        // para qualquer processo posterior no mesmo request.
        $em->flush();
    }

    public function clearData(EntityManagerInterface $em, WorkspaceProfileInterface $profile): void
    {
        $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);

        if (!$booking) {
            return;
        }

        // Validação de estado antes da remoção
        if ($booking->isActive()) {
            throw new UserFacingException(
                'O módulo de Reserva ainda está ativo. Para garantir a segurança dos seus dados, desative-o antes de realizar a desinstalação.'
            );
        }

        try {
            $items = $booking->getCatalog()?->getItems();
            $pathsToDelete = [];

            // 1. Coletamos os caminhos primeiro (sem executar o delete ainda)
            if ($items) {
                foreach ($items as $item) {
                    if ($item->getImagePath()) {
                        $pathsToDelete[] = $item->getImagePath();
                    }
                }
            }

            // 2. Removemos do Banco de Dados primeiro
            // Isso garante que se houver erro de FK, o rollback aconteça ANTES de perdermos os arquivos
            $em->remove($booking);
            $em->flush(); 

            // 3. Só deletamos os arquivos físicos APÓS o sucesso do banco (Commit)
            foreach ($pathsToDelete as $path) {
                $this->imageManager->deleteFile($path);
            }

        } catch (\Exception $e) {
            // Se o banco falhar, caímos aqui e os arquivos físicos continuam lá (segurança)
            throw new UserFacingException('Erro ao remover dados do Booking. Verifique dependências.' . $e->getMessage());
        }
    }

    //  --- Shortcut data --- //
    public function getShortcutComponent(): ShortcutComponent
    {
        return ShortcutComponent::GRID;
    }

    public function getShortcutTitle(): string
    {
        return 'Nossas Opções';
    }

    public function getShortcutData(WorkspaceProfileInterface $profile): array
    {
        $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);
        $catalog = $booking?->getCatalog();

        if (!$catalog || !$booking->isActive()) {
            return [];
        }

        // Retorna os dados prontos via Service
        return $this->catalogService->getItemsForShortcut($catalog, limit: 3);
    }

    public function getShortcutTemplate(): string
    {
        return '@Booking/partials/_shortcut_card.html.twig';
    }

    public function getShortcutLink(WorkspaceProfileInterface $profile): string
    {
        return $this->urlGenerator->generate('booking_client.catalog.index', [
            'workspace_profile_slug' => $profile->getSlug()
        ]);
    }

    public function getShortcutLinkText(): string
    {
        //return 'Ver Catálogo';
        return 'Ver Cardápio';
    }
}
