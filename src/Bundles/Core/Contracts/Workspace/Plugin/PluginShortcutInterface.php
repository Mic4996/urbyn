<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Dto\Platform\ShortcutItem;
use App\Bundles\Core\Enum\Platform\ShortcutComponent;

interface PluginShortcutInterface
{
    /**
     * Retorna a Enum que define o comportamento visual.
     */
    public function getShortcutComponent(): ShortcutComponent;

    /**
     * Título amigável do módulo.
     */
    public function getShortcutTitle(): string;

    /**
     * Os dados (produtos, serviços, etc) para renderização.
     * @return ShortcutItem[]
     */
    public function getShortcutData(WorkspaceProfileInterface $profile): array;

    /**
     * O caminho do template (ex: @Booking/client/_shortcut.html.twig).
     */
    public function getShortcutTemplate(): string;
    
    /**
     * Template para listagens reduzidas (ex: busca por localização).
     */
    public function getMiniShortcutTemplate(): string;

    /**
     * Link
     */
    public function getShortcutLink(WorkspaceProfileInterface $profile): string;

    // Text do link
    public function getShortcutLinkText(): string;
}