<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginShortcutInterface;
use App\Bundles\Core\Dto\Workspace\NearbyCommercialDto;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\ORM\EntityManagerInterface;

// src/Service/Platform/ShortcutProvider.php

final class ShortcutProvider 
{
    public function __construct(
        private readonly PluginRegistry $pluginRegistry,
        private readonly EntityManagerInterface $em // Adicione o EM para buscar o perfil se necessário
    ) {}

    /**
     * @param WorkspaceProfile|NearbyCommercialDto $subject
     */
    public function getShortcuts(mixed $subject, int $itemLimit = 3): array
    {
        $profileId = null;

        if ($subject instanceof WorkspaceProfile) {
            $profile = $subject;
        } elseif ($subject instanceof NearbyCommercialDto) {
            $profileId = $subject->id; // Certifique-se que o DTO tem o ID [cite: 2026-04-02]
        } elseif (is_array($subject) && isset($subject['id'])) {
            $profileId = $subject['id'];
        }

        // Se temos um ID mas não a entidade, buscamos [cite: 2026-04-02]
        if (isset($profileId) && !isset($profile)) {
            // find() usará o cache interno do Doctrine se o perfil já foi carregado
            $profile = $this->em->getRepository(WorkspaceProfile::class)->find($profileId);
        }

        if (!isset($profile) || !$profile instanceof WorkspaceProfile) {
            return [];
        }

        $shortcuts = [];
        // O Symfony/Doctrine carregará as instalações apenas aqui se necessário
        foreach ($profile->getPluginInstallations() as $installation) {
            $kernel = $this->pluginRegistry->get($installation->getPluginKernelSync()->getIdentifier());

            if ($kernel instanceof PluginShortcutInterface) {
                $shortcutData = $kernel->getShortcutData($profile);
                
                if (empty($shortcutData)) continue;

                $shortcuts[] = [
                    'title'     => $kernel->getShortcutTitle(),
                    'items'     => array_slice($shortcutData, 0, $itemLimit),
                    'template'  => $kernel->getShortcutTemplate(),
                    'miniTemplate' => $kernel->getMiniShortcutTemplate(),
                    'link'      => $kernel->getShortcutLink($profile),
                ];
            }
        }
        return $shortcuts;
    }
}