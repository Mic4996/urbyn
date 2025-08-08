<?php
namespace App\Twig\Extension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class JsonDecodeExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('json_decode', [$this, 'decodeJson']),
        ];
    }

    public function decodeJson(string $json, bool $assoc = true): mixed
    {
        return json_decode($json, $assoc);
    }
}
