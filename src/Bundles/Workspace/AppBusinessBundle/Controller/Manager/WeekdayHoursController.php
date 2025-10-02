<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialDailyHour;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialWeekdayHour;
use App\Bundles\Workspace\AppBusinessBundle\Enum\Weekday;
use App\Bundles\Workspace\AppBusinessBundle\Form\CommercialWeekdayHoursFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialWeekdayHoursService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/weekday-hours',
    name: 'weekday_hours.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['business_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class WeekdayHoursController extends AbstractController
{

    /**
     * Exibe a página de gerenciamento de horários.
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $commercialAccount): Response
    {
        $weekdayHour = $commercialAccount->getWeekdayHour();
        if ($weekdayHour === null) {
            $defaultDailyHours = $this->createWeekdayHoursDefault();
            $weekdayHour = (new CommercialWeekdayHour())
                ->setCommercialAccount($commercialAccount)
                ->setDailyHours($defaultDailyHours);
        }
        $form = $this->createForm(CommercialWeekdayHoursFormType::class, $weekdayHour);

        return $this->render('@AppBusiness/weekday_hours.html.twig', [
            'form' => $form->createView()
        ]);
    }
    
    /**
     * Salva ou atualiza os horários de funcionamento.
     */
    #[Route(path: '/save', name: 'save', methods: ['POST'])]
    public function save(
        CommercialAccount $commercialAccount,
        CommercialWeekdayHoursService $service,
        Request $request,
    ): Response
    {
        $weekdayHour = $commercialAccount->getWeekdayHour();
        if ($weekdayHour === null) {
            $defaultDailyHours = $this->createWeekdayHoursDefault();
            $weekdayHour = (new CommercialWeekdayHour())
                ->setCommercialAccount($commercialAccount)
                ->setDailyHours($defaultDailyHours);
        }

        $form = $this->createForm(CommercialWeekdayHoursFormType::class, $weekdayHour);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            try {
                $service->updateWeekdayHours($commercialAccount, $form);
                $this->addFlash(Toast::SUCCESS, "Horários atualizados com sucesso!");
            } catch (UserFacingException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $th) {
                $this->addFlash(Toast::ERROR, "Algo deu errado, Não foi possivel atualizar os horários de funcionamento do negocio.");
            }
        }
        
        return $this->redirectToRoute('business_manager.weekday_hours.index', [
            'business_id' => $commercialAccount->getId()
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