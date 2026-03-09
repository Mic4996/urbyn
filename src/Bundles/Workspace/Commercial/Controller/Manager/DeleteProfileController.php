<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Workspace\Commercial\Form\DeleteProfileType;
use App\Bundles\Workspace\Commercial\Service\ProfileService;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/delete', name: 'delete', methods: ['POST'])]
#[IsGranted(WorkspaceVoter::ACCESS)]
class DeleteProfileController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly ProfileService $profileService,
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Request $request): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $profileName = $profile->getName();

        $form = $this->createForm(DeleteProfileType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    // Validação de Plugins: Bloqueia a exclusão se houver instalações ativas
                    $pluginsCount = $profile->getPluginInstallations()->count();
                    if ($pluginsCount > 0) {
                        throw new UserFacingException("Você possui **{$pluginsCount}** plugins instalados. Por favor, desinstale-os individualmente antes de excluir o perfil comercial.");
                    }

                    $this->profileService->delete($profile);
                    $this->addFlash(
                        Toast::SUCCESS, 
                        sprintf('O perfil comercial **%s** e todos os dados associados foram removidos com sucesso.', $profileName)
                    );
                    return $this->redirectToRoute('app_user.subscription'); 
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                } catch (\Throwable $e) {
                    $this->logger->error("Falha crítica na exclusão do perfil #{$profile->getId()}", [
                        'exception' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro interno ao tentar excluir seu perfil. Nossa equipe técnica foi notificada.');
                }
            } else {
                $this->addFlash(Toast::ERROR, 'Você precisa confirmar a ciência da exclusão marcando o campo obrigatório.');
            }
        }

        return $this->redirectToRoute('wpc.settings.index');
    }
}