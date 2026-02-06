<?php

namespace App\Bundles\Core\Http;

use Symfony\Component\HttpFoundation\Request;

final class ParamIdentifier
{
    private ?string $key;
    private mixed $value;

    private function __construct(?string $key, mixed $value)
    {
        $this->key = $key;
        $this->value = $value;
    }

    public static function from(?string $key, mixed $value): self
    {
        return new self($key, $value);
    }

    public static function empty(): self
    {
        return new self(null, null);
    }

    /**
     * Cria um identificador a partir do Request, checando a lista de chaves fornecidas.
     */
    public static function fromRequest(Request $request, array $keys): self
    {
        foreach ($keys as $key) {
            if ($request->attributes->has($key)) {
                return new self($key, $request->attributes->get($key));
            }
        }

        return self::empty();
    }

    /** Checa se o valor é um identificador numérico positivo */
    public function isNumericId(): bool
    {
        return is_numeric($this->value) && (int)$this->value > 0;
    }

    /** Checa se o valor é uma string não vazia */
    public function isStringId(): bool
    {
        return is_string($this->value) && trim($this->value) !== '';
    }

    /** Checa se é UUID válido (v4 por ex.) */
   /*  public function isUuid(): bool
    {
        if (!is_string($this->value)) {
            return false;
        }

        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $this->value
        );
    } */

    /** Checa se é slug (somente letras, números, traços e underscores) */
   /*  public function isSlug(): bool
    {
        return is_string($this->value) && (bool) preg_match('/^[a-z0-9-_]+$/i', $this->value);
    } */

    //public function isSlugCommercial(): bool;

    public function getKey(): ?string
    {
        return $this->key;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function isEmpty(): bool
    {
        return $this->key === null || $this->value === null;
    }

    public function __toString(): string
    {
        return $this->isEmpty()
            ? 'empty'
            : sprintf('%s=%s', $this->key, (string) $this->value);
    }
}
