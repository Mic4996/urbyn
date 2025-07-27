<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class Filters extends AbstractExtension
{
    public function __construct(){}

    public function getFilters(): array
    {
        return [
            new TwigFilter('format_brazilian_date', [$this, 'formatBrazilianDate']),
            new TwigFilter('format_relative_brazilian_date', [$this, 'formatRelativeBrazilianDate']),
        ];
    }

    /**
     * Formata uma data no formato brasileiro.
     *
     * @param \DateTimeInterface|null $date A data a ser formatada.
     * @param string $pattern O padrão de formatação (opcional).
     * @return string A data formatada.
     */
    public function formatBrazilianDate(?\DateTimeInterface $date, string $pattern = "d 'de' MMMM 'de' y"): string
    {
        if (!$date) {
            return '';
        }

        $formatter = new \IntlDateFormatter(
            'pt_BR',
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            $date->getTimezone()->getName(),
            \IntlDateFormatter::GREGORIAN,
            $pattern
        );

        return $formatter->format($date);
    }

    /**
     * Formata uma data em relação à data atual.
     *
     * @param \DateTimeInterface|null $date A data a ser formatada.
     * @return string A data formatada em relação à data atual.
     */
    public function formatRelativeBrazilianDate(?\DateTimeInterface $date): string
    {
        if (!$date) {
            return '';
        }

        $now = new \DateTimeImmutable('now', $date->getTimezone());
        $diff = $now->diff($date);

        if ($diff->d > 0 || $diff->m > 0 || $diff->y > 0) {
            return $date->format('d/m/Y');
        }

        if ($diff->h > 0) {
            return sprintf('há %d hora%s', $diff->h, $diff->h > 1 ? 's' : '');
        }

        if ($diff->i > 0) {
            return sprintf('há %d minuto%s', $diff->i, $diff->i > 1 ? 's' : '');
        }

        return sprintf('há %d segundo%s', $diff->s, $diff->s > 1 ? 's' : '');
    }
}
