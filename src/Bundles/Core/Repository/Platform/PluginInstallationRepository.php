<?php

namespace App\Bundles\Core\Repository\Platform;

use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PluginInstallation>
 */
class PluginInstallationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PluginInstallation::class);
    }

    /**
     * Verifica se um plugin específico está instalado e ativo para um perfil.
     */
    public function isPluginActiveForProfile(string $pluginIdentifier, WorkspaceProfile $profile): bool
    {
        return (int) $this->createQueryBuilder('pi')
            ->select('COUNT(pi.id)')
            ->innerJoin('pi.plugin', 'p')
            ->where('p.identifier = :identifier')
            ->andWhere('pi.workspaceProfile = :profile')
            ->andWhere('p.active = :active')
            ->andWhere('p.archived = :archived')
            // Definindo cada parâmetro individualmente
            ->setParameter('identifier', $pluginIdentifier)
            ->setParameter('profile', $profile)
            ->setParameter('active', true)
            ->setParameter('archived', false)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}