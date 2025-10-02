<?php

namespace App\Contracts;

interface RedirectableExceptionInterface
{
    public function getRedirectRoute(): ?string;

    /**
     * @return array<string, mixed>
     */
    public function getRedirectParams(): array;

    public function isAutoRedirect(): bool;
}
