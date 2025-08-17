<?php

namespace App\Bundles\AppPanelBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted("ROLE_ADMIN", statusCode:404, message:"Page not found")]
class MainPageController extends AbstractController
{
    #[Route('', name: 'main')]
    public function __invoke(): Response
    {
        return $this->render('@AppPanel/main_page/index.html.twig');
    }
}
