<?php

namespace App\Bundles\Plugins\Booking;

use App\Bundles\Plugins\Booking\DependencyInjection\BookingExtension;
use App\Bundles\Plugins\Booking\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class BookingBundle extends Bundle
{
    protected string $path = __DIR__;

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    public function getContainerExtension(): ?BookingExtension
    {
        if (null === $this->extension) {
            $this->extension = new BookingExtension();
        }
        return $this->extension;
    }

}