<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class UserHubPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private Environment $twig
    ) {}

    public function build(Request $request, array $options = []): array|Response
    {
        return new Response($this->twig->render("user/hub.html.twig"));
    }
}