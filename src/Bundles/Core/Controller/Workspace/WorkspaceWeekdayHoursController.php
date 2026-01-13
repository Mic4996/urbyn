<?php

namespace App\Bundles\Core\Controller\Workspace;

use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use App\Bundles\Core\Form\Workspace\WeekdayHoursFormType;
use App\Bundles\Core\Service\Workspace\WeekdayHoursService;
use App\Exception\UserFacingException;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/workspace-weekday-hours', name: 'workspace_weekday_hours.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class WorkspaceWeekdayHoursController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly WeekdayHoursService $service,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(Request $request): Response
    {
        $profile = $this->workspaceProfileProvider->getProfile();
        if (!$profile) {
            throw new UserFacingException('Perfil não encontrado.');
        }

        // Resolve a URL de retorno dinamicamente para o Urbyn
        $returnUrl = $this->urlResolver->resolveRoute("weekday_hours.index", [
            'workspace_profile_id' => $profile->getId()
        ]);

        $weekdayHour = $profile->getWeekdayHour();
        if ($weekdayHour === null) {
            $weekdayHour = (new WeekdayHour())
                ->setProfile($profile)
                ->setDailyHours($this->service->createWeekdayHoursDefault());
        }

        $form = $this->createForm(WeekdayHoursFormType::class, $weekdayHour);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->service->updateWeekdayHours($profile, $form);
                $this->addFlash(Toast::SUCCESS, "Horários de funcionamento atualizados com sucesso.");
            } catch (UserFacingException $ufe) {
                $this->addFlash(Toast::ERROR, $ufe->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('Erro nos horários: ' . $e->getMessage());
                $this->addFlash(Toast::ERROR, "Erro inesperado ao atualizar horários.");
            }
        } elseif ($form->isSubmitted()) {
            $errors = $form->getErrors(true);
            $this->addFlash(Toast::ERROR, $errors->current()?->getMessage() ?? 'Erro no formulário de horários.');
        }

        return $this->redirect($returnUrl);
    }
}