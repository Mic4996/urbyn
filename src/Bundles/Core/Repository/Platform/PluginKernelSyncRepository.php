<?php

namespace App\Bundles\Core\Repository\Platform;

use App\Bundles\Core\Entity\Platform\PluginKernelSync;
use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PluginKernelSync>
 */
class PluginKernelSyncRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PluginKernelSync::class);
    }

    /**
     * Busca plugins ativos compatíveis com um perfil,
     * retornando se está instalado e a data de instalação.
     *
     * @return array<array{plugin: Plugin, installed: bool, installedAt: \DateTimeImmutable|null, lastPaymentAt: \DateTimeImmutable|null}>
     */
    public function findStorePluginsForProfile(?WorkspaceProfileInterface $workspaceProfile = null): array
    {
        if (!$workspaceProfile) {
            return [];
        }

        return $this->createQueryBuilder('p')
            ->leftJoin(
                PluginInstallation::class,
                'pi',
                'WITH',
                'p.id = pi.plugin AND pi.workspaceProfile = :profile'
            )
            ->select('p AS plugin')
            ->addSelect('CASE WHEN pi.id IS NOT NULL THEN true ELSE false END AS installed')
            ->addSelect('pi.installedAt AS installedAt')
            ->addSelect('pi.lastPaymentAt AS lastPaymentAt')
            ->where('p.active = :active')
            ->andWhere('p.type = :profileType')
            ->setParameter('profile', $workspaceProfile)
            ->setParameter('active', true)
            ->setParameter('profileType', $workspaceProfile->getType()->value)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

}