<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\Entity\WeekdayHour;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Form\WeekdayHoursFormType;
use App\Bundles\Workspace\Service\WeekdayHoursService;
use App\Security\Voter\WorkspaceVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/weekday-hours', name: 'weekday_hours.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class WeekdayHoursController extends AbstractController
{
    /**
     * Exibe a página de gerenciamento de horários.
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(WorkspaceProfileInterface $profile, WeekdayHoursService $service): Response
    {
        $weekdayHour = $profile->getWeekdayHour();
        if ($weekdayHour === null) {
            $defaultDailyHours = $service->createWeekdayHoursDefault();
            $weekdayHour = (new WeekdayHour())
                ->setProfile($profile)
                ->setDailyHours($defaultDailyHours);
        }
        $form = $this->createForm(WeekdayHoursFormType::class, $weekdayHour);

        return $this->render('@WorkspaceCommercial/weekday_hours.html.twig', [
            'form' => $form->createView()
        ]);
    }
}