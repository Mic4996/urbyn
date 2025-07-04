<?php
namespace App\Builder\Contracts;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

interface PageBuilderInterface
{
    /**
     * Constrói e retorna os dados da página.
     * Pode ser um array de dados para o template ou uma Response.
     * @return array|Response
     */
    public function build(Request $request, array $options = []): array|Response;
}
