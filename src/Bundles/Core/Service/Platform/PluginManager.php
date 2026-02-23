<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginShortcutInterface;
use App\Bundles\Core\Entity\Platform\Plugin;
use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\InvoiceService;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Entity\ExternalId;
use Doctrine\ORM\EntityManagerInterface;

class PluginManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InvoiceService $invoiceService,
        private readonly PluginRegistry $pluginRegistry,
    ) {}

    /**
     * Instala um plugin para um perfil de workspace.
     */
    public function installPlugin(Plugin $plugin, ?WorkspaceProfileInterface $workspaceProfile = null): string|bool
    {
        if (!$workspaceProfile) {
            return 'Não foi possível determinar o perfil do workspace.';
        }
        
        if ($this->isPluginInstalled($plugin, $workspaceProfile)) {
            return 'Este plugin já está instalado.';
        }

        $installation = (new PluginInstallation())
            ->setPlugin($plugin)
            ->setWorkspaceProfile($workspaceProfile);

        $this->entityManager->wrapInTransaction(fn(EntityManagerInterface $em) => $em->persist($installation));

        return true;
    }

    /**
     * Desinstala um plugin e adiciona custo proporcional à fatura.
     */
    public function uninstallPlugin(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): string|bool
    {
        $installation = $this->findInstallation($plugin, $workspaceProfile);

        if (!$installation) {
            return 'Este plugin não está instalado.';
        }

        $this->clearPluginData($plugin, $workspaceProfile);

        $costInCents = $this->calculateProRataCost($plugin, $installation->getInstalledAt());

        $customerStripeId = $this->getStripeCustomerId($workspaceProfile);

        if (!$customerStripeId) {
            return 'Não foi possível encontrar seu ID de cliente.';
        }

        if ($costInCents > 0 && !$this->chargeCustomer($plugin, $installation, $customerStripeId, $costInCents)) {
            return 'Houve um erro ao tentar adicionar o custo à fatura. Tente novamente.';
        }

        $this->entityManager->wrapInTransaction(fn(EntityManagerInterface $em) => $em->remove($installation));

        return true;
    }

   /*  private function isPluginInstalled(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): ?PluginInstallation
    {
        return $this->entityManager->getRepository(PluginInstallation::class)->findOneBy([
            'workspaceProfile' => $workspaceProfile,
            'plugin' => $plugin,
        ]);
    } */

    private function isPluginInstalled(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): bool
    {
        // Se você associou, pode checar direto na collection (ou manter o repo se preferir performance pura em escrita)
        return $workspaceProfile->getPluginInstallations()->exists(
            fn($key, $element) => $element->getPlugin() === $plugin
        );
    }

    private function findInstallation(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): ?PluginInstallation
    {
        return $this->entityManager->getRepository(PluginInstallation::class)->findOneBy([
            'workspaceProfile' => $workspaceProfile,
            'plugin' => $plugin,
        ]);
    }

    private function clearPluginData(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): void
    {
        $pluginIdentifier = $plugin->getIdentifier();
        $plugins = $this->pluginRegistry->all();
        if (!isset($plugins[$pluginIdentifier])) {
            return;
        }
        $pluginService = $plugins[$pluginIdentifier];

        if ($pluginService instanceof PluginInterface) {
            $pluginService->clearData($this->entityManager, $workspaceProfile);
        }
    }

    private function calculateProRataCost(Plugin $plugin, \DateTimeImmutable $installedAt): int
    {
        $now = new \DateTimeImmutable();
        $timeDifference = $now->getTimestamp() - $installedAt->getTimestamp();
        $secondsInMonth = 30 * 24 * 60 * 60;

        return (int) round(($plugin->getUnitAmount() / $secondsInMonth) * $timeDifference);
    }

    private function getStripeCustomerId(WorkspaceProfileInterface $workspaceProfile): ?string
    {
        foreach ($workspaceProfile->getUser()->getExternalIds() as $externalId) {
            if ($externalId->getProvider() === ExternalId::PROVIDER_STRIPE_CUSTOMER_ID) {
                return $externalId->getIdentifier();
            }
        }

        return null;
    }

    private function chargeCustomer(Plugin $plugin, PluginInstallation $installation, string $customerStripeId, int $costInCents): bool
    {
        $description = sprintf(
            'Uso do plugin "%s" de %s a %s',
            $plugin->getName(),
            $installation->getInstalledAt()->format('d/m/Y'),
            (new \DateTimeImmutable())->format('d/m/Y')
        );

        return $this->invoiceService->addInvoiceItem($customerStripeId, $costInCents, $description);
    }

    /**
     * Retorna os kernels (instâncias) dos plugins instalados que suportam atalhos na Home.
     * @return array<PluginShortcutInterface>
     */
    public function getActiveShortcuts(WorkspaceProfileInterface $profile): array
    {
        $shortcuts = [];
        foreach ($profile->getPluginInstallations() as $installation) {
            /* if (!$installation->getShowOnIndex()) continue; */

            $kernel = $this->pluginRegistry->get($installation->getPlugin()->getIdentifier());
            if ($kernel instanceof PluginShortcutInterface) {
                $shortcuts[] = $kernel;
            }
        }
        return $shortcuts;
    }
}
