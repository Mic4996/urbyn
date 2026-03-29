<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginShortcutInterface;
use App\Bundles\Core\Entity\Platform\PluginKernelSync;
use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\InvoiceService;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Event\Workspace\PluginInstalledEvent;
use App\Bundles\Core\Event\Workspace\PluginUninstalledEvent;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class PluginManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InvoiceService $invoiceService,
        private readonly PluginRegistry $pluginRegistry,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {}

    public function uninstall(PluginKernelSync $plugin, WorkspaceProfile $workspaceProfile): void 
    {
        $installation = $this->findInstallation($plugin, $workspaceProfile);

        if (!$installation) {
            throw new UserFacingException('Este plugin não está instalado ou já foi removido.');
        }

        // Usamos transação para garantir que a cobrança e a remoção ocorram juntas
        $this->entityManager->wrapInTransaction(function (EntityManagerInterface $em) use ($installation, $workspaceProfile) {
            
            // Disparamos o evento ANTES de remover a instalação do banco
            // Assim os subscribers ainda conseguem consultar relações da $installation
            $this->eventDispatcher->dispatch(
                new PluginUninstalledEvent($installation), 
                PluginUninstalledEvent::NAME
            );

            // Cálculo e Cobrança de Pro-rata
            $costInCents = $installation->getEstimatedDueInCents();
            if ($costInCents > 50) {
                $customerStripeId = $workspaceProfile->getUser()->getStripeExternalId()?->getIdentifier();
                if (!$customerStripeId) {
                    throw new UserFacingException(
                        'Sua conta Stripe não foi localizada. Por favor, conecte-a em suas preferências de perfil para processar o acerto financeiro e concluir a desinstalação.'
                    );
                }
                $charged = $this->chargeCustomer($installation, $customerStripeId, $costInCents);
                if (!$charged) {
                    throw new \RuntimeException('Não foi possível registrar o acerto financeiro. Tente novamente.');
                }
            }

            $em->remove($installation);
        });
    }

    /**
     * Instala um plugin para um perfil de workspace.
     */
    public function install(PluginKernelSync $plugin, WorkspaceProfile $workspaceProfile): void
    {
        if ($this->isPluginInstalled($plugin, $workspaceProfile)) {
            throw new UserFacingException('Este plugin já está instalado.');
        }

        $installation = (new PluginInstallation())
            ->setPluginKernelSync($plugin)
            ->setWorkspaceProfile($workspaceProfile);

        $this->entityManager->persist($installation);
        $this->entityManager->flush();

        // Dispara o evento para os bundles de plugins reagirem
        $this->eventDispatcher->dispatch(
            new PluginInstalledEvent($installation), 
            PluginInstalledEvent::NAME
        );
    }

    private function isPluginInstalled(PluginKernelSync $plugin, WorkspaceProfile $workspaceProfile): bool
    {
        // Se você associou, pode checar direto na collection (ou manter o repo se preferir performance pura em escrita)
        return $workspaceProfile->getPluginInstallations()->exists(
            fn($key, $element) => $element->getPlugin() === $plugin
        );
    }

    private function findInstallation(PluginKernelSync $plugin, WorkspaceProfile $workspaceProfile): ?PluginInstallation
    {
        return $this->entityManager->getRepository(PluginInstallation::class)->findOneBy([
            'workspaceProfile' => $workspaceProfile,
            'plugin' => $plugin,
        ]);
    }

    private function chargeCustomer(PluginInstallation $installation, string $customerStripeId, int $costInCents): bool
    {
        $plugin = $installation->getPluginKernelSync();
        
        // Define a data de início (último pagamento ou instalação)
        $startDate = $installation->getLastPaymentAt() ?? $installation->getInstalledAt();
        $now = new \DateTimeImmutable();

        $isSameDay = $startDate->format('Y-m-d') === $now->format('Y-m-d');

        $description = $isSameDay 
            ? sprintf('Uso do plugin "%s" em %s', $plugin->getName(), $now->format('d/m/Y'))
            : sprintf('Uso proporcional do plugin "%s" (%s a %s)', 
                $plugin->getName(), 
                $startDate->format('d/m/Y'), 
                $now->format('d/m/Y')
            );

        // Chave de idempotência baseada na instalação e no timestamp para evitar duplicidade
        $idempotencyKey = sprintf('uninst_%d_cents_%d', $installation->getId(), $costInCents);

        return $this->invoiceService->addInvoiceItem(
            $customerStripeId,
            $costInCents,
            $description,
            'brl',
            $idempotencyKey
        );
    }

    /**
     * Retorna os kernels (instâncias) dos plugins instalados que suportam atalhos na Home.
     * @return array<PluginShortcutInterface>
     */
    public function getActiveShortcuts(WorkspaceProfile $profile): array
    {
        $shortcuts = [];
        foreach ($profile->getPluginInstallations() as $installation) {
            $kernel = $this->pluginRegistry->get($installation->getPluginKernelSync()->getIdentifier());
            if ($kernel instanceof PluginShortcutInterface) {
                $shortcuts[] = $kernel;
            }
        }
        return $shortcuts;
    }
}
