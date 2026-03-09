<?php

namespace App\Bundles\Workspace\Commercial\EventSubscriber;

use App\Bundles\Core\Event\Workspace\WorkspaceProfilePreDeleteEvent;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Bundles\Workspace\Commercial\File\Cover\CoverManager;
use App\Bundles\Workspace\Commercial\File\Logo\LogoManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ProfileMediaCleanupSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LogoManager $logoManager,
        private readonly CoverManager $coverManager
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkspaceProfilePreDeleteEvent::NAME => 'onProfilePreDelete',
        ];
    }

    public function onProfilePreDelete(WorkspaceProfilePreDeleteEvent $event): void
    {
        $profile = $event->getProfile();

        // Garantimos que estamos lidando com um perfil comercial que possui mídias
        if (!$profile instanceof CommercialAccount) {
            return;
        }

        // Limpeza da Logo (Usando o Path relativo puro do banco)
        if ($profile->getLogoPath()) {
            // O deleteLogo internamente concatena o UploadsDir do AppConfig com este Path 
            $this->logoManager->deleteLogo($profile->getLogoPath());
        }

        // Limpeza da Capa (Usando o Path relativo puro do banco)
        if ($profile->getCoverPath()) {
            // O deleteFile da AbstractUploadManager faz a mesma lógica de reconstrução de path
            $this->coverManager->deleteFile($profile->getCoverPath());
        }
    }
}