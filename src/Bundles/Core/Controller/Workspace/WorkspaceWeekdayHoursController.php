<?php

namespace App\Bundles\Core\Controller\Workspace;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use App\Bundles\Core\Form\Workspace\WeekdayHoursFormType;
use App\Bundles\Core\Service\Workspace\WeekdayHoursService;
use App\Bundles\Core\Validator\Workspace\Guard\WorkspaceHoursStateGuard;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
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

#[Route(path: '/workspace-weekday-hours', name: 'workspace_weekday_hours.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class WorkspaceWeekdayHoursController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly WeekdayHoursService $service,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(Request $request, WorkspaceHoursStateGuard $guard): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        // Resolve a URL de retorno dinamicamente para o Urbyn
        $returnUrl = $this->urlResolver->resolveRoute("weekday_hours.index");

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
                $guard->checkTransition(
                    $profile, 
                    $form->getData()->getHourType()
                );
                $this->service->updateWeekdayHours($profile, $form);
                $this->addFlash(Toast::SUCCESS, "Horários de funcionamento atualizados com sucesso.");
            } catch (UserFacingException|BookingConfigurationException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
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