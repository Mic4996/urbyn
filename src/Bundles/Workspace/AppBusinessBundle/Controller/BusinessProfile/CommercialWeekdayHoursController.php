<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialDailyHour;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialWeekdayHour;
use App\Bundles\Workspace\AppBusinessBundle\Enum\Weekday;
use App\Bundles\Workspace\AppBusinessBundle\Form\CommercialWeekdayHoursFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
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

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class CommercialWeekdayHoursController extends AbstractController
{

    public function __construct(private readonly BusinessContext $businessContext) {}

    /**
     * Exibe a página de gerenciamento de horários.
     */
    #[Route(path: '/weekday-hours', name: 'weekday_hours', methods: ['GET'])]
    public function index(): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $weekdayHour = $commercialAccount->getWeekdayHour();
        if ($weekdayHour === null) {
            $defaultDailyHours = $this->createWeekdayHoursDefault();
            $weekdayHour = (new CommercialWeekdayHour())
                ->setCommercialAccount($commercialAccount)
                ->setDailyHours($defaultDailyHours);
        }
        $form = $this->createForm(CommercialWeekdayHoursFormType::class, $weekdayHour);

        return $this->render('@AppBusiness/business_profile/weekday_hours.html.twig', [
            'form' => $form->createView()
        ]);
    }
    
    /**
     * Salva ou atualiza os horários de funcionamento.
     */
    #[Route(path: '/weekday-hours/save', name: 'weekday_hours_save', methods: ['POST'])]
    public function save(
        Request $request,
        CommercialWeekdayHoursService $service
    ): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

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
        
        return $this->redirectToRoute('app_business.weekday_hours');
    }

    /**
     * Obtém o perfil comercial ou redireciona.
     */
    private function getCommercialAccountOrRedirect(): ?CommercialAccount
    {
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->addFlash(Toast::ERROR, "Não foi possível acessar seu perfil comercial.");
        }
        return $commercialAccount;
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