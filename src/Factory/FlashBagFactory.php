<?php
# src/Factory/FlashBagFactory.php
namespace App\Factory;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

class FlashBagFactory
{
    public function __construct(private RequestStack $requestStack) {}

    public function create(): FlashBagInterface
    {
        return $this->requestStack->getSession()->getFlashBag();
    }
}
