<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Workspace\Commercial\Action\LogoUpdaterAction;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;

#[Route(path: '/logo', name: 'logo.')]
#[IsGranted('WORKSPACE_ACCESS')]
class LogoUpdaterController extends AbstractController
{
    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(
        WorkspaceProfileInterface $profile,
        Request $request, 
        LogoUpdaterAction $action
        ): Response {
        return $action->build($request, ['commercial_account' => $profile]);
    }
}
