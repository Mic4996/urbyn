<?php

namespace App\Bundles\PluginsBundle\Service;

use App\Bundles\PluginsBundle\Contracts\PluginDataClearerInterface;
use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Entity\Plugin;
use App\Bundles\PluginsBundle\Entity\PluginInstallation;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Service\Stripe\InvoiceService;
use Doctrine\ORM\EntityManagerInterface;

class PluginManager
{
    /**
     * @var array<string, PluginInterface>
     */
    private array $plugins = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InvoiceService $invoiceService,
        iterable $plugins
    ) {
        foreach ($plugins as $plugin) {
            if (!$plugin instanceof PluginInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'Comportamento inválido: %s não implementa PluginInterface.',
                    get_class($plugin)
                ));
            }

            $this->plugins[$plugin->getIdentifier()] = $plugin;
        }
    }

    /**
     * Instala um plugin para um perfil de workspace.
     */
    public function installPlugin(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): string|bool
    {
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

        $this->clearPluginData($plugin);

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

    private function isPluginInstalled(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): ?PluginInstallation
    {
        return $this->entityManager->getRepository(PluginInstallation::class)->findOneBy([
            'workspaceProfile' => $workspaceProfile,
            'plugin' => $plugin,
        ]);
    }

    private function findInstallation(Plugin $plugin, WorkspaceProfileInterface $workspaceProfile): ?PluginInstallation
    {
        return $this->entityManager->getRepository(PluginInstallation::class)->findOneBy([
            'workspaceProfile' => $workspaceProfile,
            'plugin' => $plugin,
        ]);
    }

    private function clearPluginData(Plugin $plugin): void
    {
        $pluginIdentifier = $plugin->getIdentifier();

        if (!isset($this->plugins[$pluginIdentifier])) {
            return;
        }

        $pluginService = $this->plugins[$pluginIdentifier];

        if ($pluginService instanceof PluginDataClearerInterface) {
            $pluginService->clearPluginData($this->entityManager);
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
            if ($externalId->getProvider() === 'stripe_customer_id') {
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
}
