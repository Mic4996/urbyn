<?php

namespace App\Bundles\Core\Exception\Platform;

class PluginDisabledException extends AbstractPluginException {
    public function getStatusCode(): int { return 403; }
}