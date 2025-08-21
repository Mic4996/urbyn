<?php 

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialDailyHour;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialWeekdayHour;
use App\Bundles\Workspace\AppBusinessBundle\Enum\HourType;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialWeekdayHourRepository;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;

class CommercialWeekdayHoursService
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly LoggerInterface $logger,
        private readonly CommercialWeekdayHourRepository $weekdayHourRepository,
        private readonly EntityManagerInterface $em,
    ) {}

    public function updateWeekdayHours(CommercialAccount $commercialAccount, FormInterface $form): void 
    {
        try {

            $weekdayHour = $commercialAccount->getWeekdayHour();
            if ($weekdayHour === null) {
                $weekdayHour = new CommercialWeekdayHour();
                $weekdayHour->setCommercialAccount($commercialAccount);
            }

            /**
             * Tipo de horário de funcionamento
             * @var HourType
             **/ 
            $hourType = $form->get('hourType')->getData();
            $weekdayHour->setHourType($hourType);

            // Processa os horários de funcionamento
            $this->processWeekdayHours($form, $weekdayHour, $hourType);

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($weekdayHour) {
                $em->persist($weekdayHour);
            });

        } catch (UserFacingException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, Não foi possivel atualizar os horários de funcionamento do negocio.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    private function processWeekdayHours(
        FormInterface $form, 
        CommercialWeekdayHour $weekdayHour, 
        HourType $hourType
        ): void {
        
        // Obtém os horários diários
        $dailyHours = $weekdayHour->getDailyHours();
        $dailyHours->clear();

        // Processa os horários de funcionamento
        foreach($form->get('dailyHours')->getData() as $dailyHourData) {

            if($hourType === HourType::SELECTED_TIME){
                $message = $this->validateDailyHour($dailyHourData);
                if ($message !== null) {
                    throw new UserFacingException($message);
                }
            }

            $dailyHour = (new CommercialDailyHour())
                ->setWeekdayHour($weekdayHour)
                ->setWeekday($dailyHourData->getWeekday())
                ->setIsBusinessOpen($dailyHourData->isBusinessOpen())
                ->setOpeningTime($dailyHourData->getOpeningTime())
                ->setClosingTime($dailyHourData->getClosingTime())
                ->setAdditionalOpeningTime($dailyHourData->getAdditionalOpeningTime())
                ->setAdditionalClosingTime($dailyHourData->getAdditionalClosingTime())
                ->setIsAdditionalTimeSaved($dailyHourData->isAdditionalTimeSaved() && $hourType === HourType::SELECTED_TIME);

            $dailyHours->add($dailyHour);
        }

        $weekdayHour->setDailyHours($dailyHours);
    }

    /**
     * Valida o horário diário.
     *
     * @param CommercialDailyHour $dailyHour O horário diário.
     * @return string|null A mensagem de erro ou null se não houver erro.
     */
    private function validateDailyHour(CommercialDailyHour $dailyHour): ?string {

        if ($dailyHour->isBusinessOpen()) {

            if ($dailyHour->getOpeningTime() === null) {
                return 'O horário de abertura é obrigatório para ' . $dailyHour->getWeekday()->getDayName() . '.';
            }

            if ($dailyHour->getClosingTime() === null) {
                return 'O horário de fechamento é obrigatório para ' . $dailyHour->getWeekday()->getDayName() . '.';
            }

            if ($dailyHour->getOpeningTime() !== null && $dailyHour->getClosingTime() !== null) {
                if ($dailyHour->getOpeningTime() >= $dailyHour->getClosingTime()) {
                    return 'O horário de abertura deve ser menor que o horário de fechamento para ' . $dailyHour->getWeekday()->getDayName() . '.';
                }
            }

            // Horário adicional
            if ($dailyHour->isAdditionalTimeSaved()) {
                if ($dailyHour->getAdditionalOpeningTime() === null) {
                    return 'O horário adicional de abertura é obrigatório para ' . $dailyHour->getWeekday()->getDayName() . '.';
                }

                if ($dailyHour->getAdditionalClosingTime() === null) {
                    return 'O horário adicional de fechamento é obrigatório para ' . $dailyHour->getWeekday()->getDayName() . '.';
                }

                if ($dailyHour->getAdditionalOpeningTime() !== null && $dailyHour->getAdditionalClosingTime() !== null) {
                    if ($dailyHour->getAdditionalOpeningTime() >= $dailyHour->getAdditionalClosingTime()) {
                        return 'O horário adicional de abertura deve ser menor que o horário adicional de fechamento para ' . $dailyHour->getWeekday()->getDayName() . '.';
                    }
                }
            }
        }

        return null;
    }
}