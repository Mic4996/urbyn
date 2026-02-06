<?php

namespace App\Bundles\Core\Exception\Workspace;

use Exception;
use Throwable;

class WorkspaceNotFoundException extends Exception
{
    private string $wizardUrl;

    public function __construct(
        string $message, 
        string $wizardUrl,
        int $code = 0, 
        ?Throwable $previous = null
    ) {
        $this->wizardUrl = $wizardUrl;
        parent::__construct($message, $code, $previous);
    }

    public function getWizardUrl(): string
    {
        return $this->wizardUrl;
    }
}
