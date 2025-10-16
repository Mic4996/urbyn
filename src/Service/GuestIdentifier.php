<?php

namespace App\Service;

use Symfony\Component\Uid\Uuid;

class GuestIdentifier
{
    private const COOKIE_NAME = 'guest_id';
    private const COOKIE_TTL_DAYS = 30;

    /**
     * Obtém o identificador do visitante (guest_id), criando um novo se necessário.
     */
    public function getOrCreateId(): string
    {
        // Já existe cookie? Retorna o valor atual
        if (isset($_COOKIE[self::COOKIE_NAME]) && $this->isValidUuid($_COOKIE[self::COOKIE_NAME])) {
            return $_COOKIE[self::COOKIE_NAME];
        }

        // Cria novo UUID (garantido único)
        $id = Uuid::v4()->toRfc4122();

        // Define cookie com tempo de expiração (30 dias)
        $this->setCookie($id);

        return $id;
    }

    /**
     * Limpa o cookie de identificação do visitante.
     */
    public function clear(): void
    {
        $this->setCookie('', time() - 3600);
        unset($_COOKIE[self::COOKIE_NAME]);
    }

    /**
     * Define o cookie de visitante com configurações seguras.
     */
    private function setCookie(string $value, ?int $expires = null): void
    {
        if ($expires === null) {
            $expires = time() + (self::COOKIE_TTL_DAYS * 86400);
        }

        // Evita definir cookie múltiplas vezes no mesmo request
        if (headers_sent()) {
            return;
        }

        setcookie(
            self::COOKIE_NAME,
            $value,
            [
                'expires'  => $expires,
                'path'     => '/',
                'secure'   => isset($_SERVER['HTTPS']), // só HTTPS
                'httponly' => true,                     // não acessível via JS
                'samesite' => 'Lax',                    // protege contra CSRF básico
            ]
        );

        // Atualiza o valor local para evitar divergência até o próximo request
        $_COOKIE[self::COOKIE_NAME] = $value;
    }

    /**
     * Valida se o valor é um UUID v4 válido.
     */
    private function isValidUuid(string $uuid): bool
    {
        return Uuid::isValid($uuid);
    }
}
