<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Exception;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CommercialAccountUnavailableException extends HttpException
{
    private CommercialAccount $commercialAccount;

    public function __construct(
        CommercialAccount $commercialAccount,
        string $message = 'Esta conta comercial está temporariamente indisponível.',
        ?Throwable $previous = null,
        array $headers = [],
        int $code = 0
    ) {
        $this->commercialAccount = $commercialAccount;
        // Usa o código de status 410 Gone, que é apropriado para indicar que um recurso não está mais disponível permanentemente.
        parent::__construct(Response::HTTP_GONE, $message, $previous, $headers, $code);
    }

    public function getCommercialAccount(): CommercialAccount
    {
        return $this->commercialAccount;
    }
}
