<?php

namespace App\Bundles\Core\Onboarding;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class OnboardingRegistry
{
    public function __construct(
        #[AutowireIterator('app.onboarding_step')] 
        private iterable $steps
    ) {}

    public function getPendingSteps(): array
    {
        $pending = [];
        foreach ($this->steps as $step) {
            if (!$step->isComplete()) {
                $pending[] = $step;
            }
        }
        
        // Ordena por prioridade
        usort($pending, fn($a, $b) => $a->getPriority() <=> $b->getPriority());
        return $pending;
    }

    public function getAllSteps(): array
    {
        // Converte o iterável injetado em um array comum
        $steps = iterator_to_array($this->steps);

        // Ordena as etapas pela prioridade definida em cada classe
        usort($steps, fn($a, $b) => $a->getPriority() <=> $b->getPriority());

        return $steps;
    }

    public function stepCount(): int
    {
        return count(iterator_to_array($this->steps));
    }
    
    public function getProgressPercent(): int
    {
        $all = iterator_to_array($this->steps);
        if (empty($all)) return 100;
        
        $completed = count(array_filter($all, fn($s) => $s->isComplete()));
        return (int) (($completed / count($all)) * 100);
    }
}