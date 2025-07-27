<?php

namespace App\Builder\Contracts;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

interface PageBuilderInterface
{
    /**
     * Constrói e retorna os dados da página.
     * @return Response
     */
    public function build(Request $request, array $options = []): Response;
}
