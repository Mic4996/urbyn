<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Workspace\Commercial\Action\LogoUpdaterAction;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;

#[Route(path: '/logo', name: 'logo.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class LogoUpdaterController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider
    ) {}

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(
        Request $request, 
        LogoUpdaterAction $action
        ): Response {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        return $action->build($request, ['commercial_account' => $profile]);
    }
}
