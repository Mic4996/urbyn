<?php

namespace App\Provider;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class AppProvider
{
    public function __construct(
        private readonly ParameterBagInterface $param
    ) {
    }

    public function getAppName(): string {
        return $this->param->get('app_name');
    }

    public function getAppDomain(): string {
        return $this->param->get('app.domain');
    }

    public function getAppHash(): string {
        return $this->param->get('app.hash');
    }
}