<?php

namespace App\Bundles\Core\Onboarding;

interface OnboardingStepInterface
{
    public function getLabel(): string;        // "Configurar Horários"
    /** @return string[] */
    public function getDescription(): array;
    public function isComplete(): bool;        // Lógica de verificação
    public function getRoute(): string;        // Rota para o formulário
    public function getPriority(): int;        // Ordem de exibição
}