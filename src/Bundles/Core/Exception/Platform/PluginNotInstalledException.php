<?php

namespace App\Bundles\Core\Exception\Platform;

class PluginNotInstalledException extends AbstractPluginException {
    public function getStatusCode(): int { return 404; }
}