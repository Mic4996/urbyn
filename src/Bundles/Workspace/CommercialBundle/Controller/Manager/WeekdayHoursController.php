<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialDailyHour;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialWeekdayHour;
use App\Bundles\Workspace\CommercialBundle\Enum\Weekday;
use App\Bundles\Workspace\CommercialBundle\Form\CommercialWeekdayHoursFormType;
use App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile\CommercialWeekdayHoursService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/weekday-hours', name: 'weekday_hours.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class WeekdayHoursController extends AbstractController
{
    /**
     * Exibe a página de gerenciamento de horários.
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        $weekdayHour = $profile->getWeekdayHour();
        if ($weekdayHour === null) {
            $defaultDailyHours = $this->createWeekdayHoursDefault();
            $weekdayHour = (new CommercialWeekdayHour())
                ->setCommercialAccount($profile)
                ->setDailyHours($defaultDailyHours);
        }
        $form = $this->createForm(CommercialWeekdayHoursFormType::class, $weekdayHour);

        return $this->render('@WorkspaceCommercial/weekday_hours.html.twig', [
            'form' => $form->createView()
        ]);
    }
    
    /**
     * Salva ou atualiza os horários de funcionamento.
     */
    #[Route(path: '/save', name: 'save', methods: ['POST'])]
    public function save(
        WorkspaceProfileInterface $profile,
        CommercialWeekdayHoursService $service,
        Request $request,
    ): Response
    {
        $weekdayHour = $profile->getWeekdayHour();
        if ($weekdayHour === null) {
            $defaultDailyHours = $this->createWeekdayHoursDefault();
            $weekdayHour = (new CommercialWeekdayHour())
                ->setCommercialAccount($profile)
                ->setDailyHours($defaultDailyHours);
        }

        $form = $this->createForm(CommercialWeekdayHoursFormType::class, $weekdayHour);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            try {
                $service->updateWeekdayHours($profile, $form);
                $this->addFlash(Toast::SUCCESS, "Horários atualizados com sucesso!");
            } catch (UserFacingException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $th) {
                $this->addFlash(Toast::ERROR, "Algo deu errado, Não foi possivel atualizar os horários de funcionamento do negocio.");
            }
        }
        
        return $this->redirectToRoute('commercial_manager.weekday_hours.index', [
            'workspace_profile_id' => $profile->getId()
        ]);
    }

    /**
     * Cria um horário padrão para cada dia da semana.
     */
    private function createWeekdayHoursDefault(): Collection
    {
        $dailyHours = new ArrayCollection();
        foreach (Weekday::cases() as $weekday) {
            $dailyHour = (new CommercialDailyHour())
                ->setWeekday($weekday)
                ->setIsBusinessOpen(false)
                ->setOpeningTime(new \DateTime('00:00'))
                ->setClosingTime(new \DateTime('00:00'))
                ->setAdditionalOpeningTime(new \DateTime('00:00'))
                ->setAdditionalClosingTime(new \DateTime('00:00'));
            $dailyHours->add($dailyHour);
        }
        return $dailyHours;
    }
}