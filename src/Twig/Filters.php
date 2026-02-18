<?php

namespace App\Twig;

use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Enum\UnitType;
use App\Helper\NumberHelper;
use Cocur\Slugify\SlugifyInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class Filters extends AbstractExtension
{
    public function __construct(
        private readonly SlugifyInterface $slugifyService,
        private readonly QuantityProcessor $quantityProcessor)
    {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('format_brazilian_date', [$this, 'formatBrazilianDate']),
            new TwigFilter('format_relative_brazilian_date', [$this, 'formatRelativeBrazilianDate']),
            // O nome do filtro no Twig será 'brl'
            new TwigFilter('brl', [$this, 'formatBRL']),
            // Filtro genérico para formatar números decimais com casas específicas
            new TwigFilter('format_decimal', [$this, 'formatDecimal']),
            new TwigFilter('format_quantity', [$this, 'formatQuantity']),
            // Filtro para converter texto em um slug seguro para URLs (ex: nome do item)
            new TwigFilter('slugify', [$this, 'slugify']),
            new TwigFilter('json_decode', [$this, 'decodeJson']),
            new TwigFilter('linkify', [$this, 'linkify'], ['is_safe' => ['html']]),
            new TwigFilter('boldify', [$this, 'boldify'], ['is_safe' => ['html']]),
        ];
    }

    public function boldify(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        // Substitui **texto** por <strong>texto</strong>
        $text = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $text);

        // Opcional: também converter _texto_ em <em>texto</em>
        $text = preg_replace('/_(.*?)_/', '<em>$1</em>', $text);

        return $text;
    }

    public function linkify(string $text): string
    {
        $pattern = '/(https?:\/\/[^\s]+)/i';
        return preg_replace($pattern, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>', $text);
    }

    public function decodeJson(string $json, bool $assoc = true): mixed
    {
        return json_decode($json, $assoc);
    }

    /**
     * Converte uma string para um formato "slug" seguro para URLs, 
     * utilizando a biblioteca Cocur/Slugify injetada.
     */
    public function slugify(string $text): string
    {
        // Utiliza o serviço Slugify injetado para criar um slug limpo e seguro para URL (separador padrão é o hífen).
        return $this->slugifyService->slugify($text);
    }

    /**
     * Formata um valor numérico float para string no padrão brasileiro, 
     * com o número de casas decimais especificado.
     *
     * @param float $value O valor numérico a ser formatado.
     * @param int $decimals O número de casas decimais desejado. Padrão 2 para consistência, mas o usuário pode definir.
     * @return string O valor formatado no padrão pt_BR.
     */
    public function formatDecimal(float $value, int $decimals = 2): string
    {
        // Usa o NumberHelper centralizado para garantir a formatação pt_BR
        // O NumberHelper fará o trabalho de arredondamento e localização.
        return NumberHelper::formatDecimalForDisplay($value, $decimals);
    }

    /**
     * Formata quantidades (un/kg)
     * * @param int $value O valor inteiro do banco (ex: 1500 gramas)
     * @param string|UnitType $unitType O enum ou string (ex: 'kilogram')
     */
    public function formatQuantity(int $value, mixed $unitType): string
    {
        // Garante que temos o objeto Enum se vier como string
        $type = is_string($unitType) ? UnitType::from($unitType) : $unitType;

        return $this->quantityProcessor->formatFromInteger($value, $type);
    }

    /**
     * Formata um valor numérico para o formato de moeda brasileira.
     * * @param float|string|null $value O valor numérico (deve ser um float ou string do DB).
     * @param bool $withSymbol Se deve incluir o símbolo R$.
     * @return string
     */
    public function formatBRL(float|string|null $value, bool $withSymbol = true): string
    {
        // Delega a lógica de formatação para o helper centralizado
        return NumberHelper::formatToBRL($value, $withSymbol);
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

        if ($diff->s >= 10) {
            return sprintf('há %d segundos', $diff->s);
        }

        return 'agora mesmo';
    }
}
