<?php

namespace App\Builder\Contracts;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

interface ActionInterface
{
    /**
     * @return Response
     */
    public function execute(Request $request, array $options = []): Response;
}
