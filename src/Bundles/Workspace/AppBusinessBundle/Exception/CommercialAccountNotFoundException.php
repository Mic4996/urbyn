<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Exception;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Exceção lançada quando um CommercialAccount não é encontrado para um usuário.
 */
class CommercialAccountNotFoundException extends NotFoundHttpException
{
    public function __construct(string $message = 'Perfil comercial não encontrado para o usuário.', ?\Throwable $previous = null, int $code = 0, array $headers = [])
    {
        parent::__construct($message, $previous, $code, $headers);
    }
}