<?php 

namespace App\Bundles\Core\Service\Workspace;

use App\Bundles\Core\Entity\Workspace\DailyHour;
use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Workspace\HourType;
use App\Bundles\Core\Enum\Workspace\Weekday;
use App\Bundles\Core\Event\Workspace\BeforeWorkspaceWeekdayHoursChangedEvent;
use App\Bundles\Core\Event\Workspace\WorkspaceWeekdayHoursChangedEvent;
use App\Exception\UserFacingException;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormInterface;

class WeekdayHoursService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $dispatcher
    ) {}

    /**
     * Cria um objeto de horários padrão para inicialização.
     */
    public function createWeekdayHoursDefault(): Collection
    {
        $dailyHours = new ArrayCollection();
        foreach (Weekday::cases() as $weekday) {
            $dailyHour = (new DailyHour())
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

    public function updateWeekdayHours(WorkspaceProfile $profile, FormInterface $form): void 
    {
        try {

            $weekdayHour = $profile->getWeekdayHour();
            if ($weekdayHour === null) {
                $weekdayHour = new WeekdayHour();
                $weekdayHour->setProfile($profile);
            }

            /**
             * Tipo de horário de funcionamento
             * @var HourType
             **/ 
            $hourType = $form->get('hourType')->getData();
            $weekdayHour->setHourType($hourType);

            // Processa os horários de funcionamento
            $this->processWeekdayHours($form, $weekdayHour, $hourType);

            // DISPARA A VALIDAÇÃO (ANTES DA TRANSAÇÃO)
            $event = new BeforeWorkspaceWeekdayHoursChangedEvent($profile->getId(), $hourType);
            $this->dispatcher->dispatch($event); 
            // Se algum plugin lançar exceção aqui, o fluxo para antes de encostar no banco.

            // SE PASSOU, PERSISTE
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($weekdayHour, $profile, $hourType) {
                $em->persist($weekdayHour);
                $em->flush(); // Garante que salvou antes de notificar o sucesso

                // NOTIFICAÇÃO DE SUCESSO (O QUE JÁ ACONTECEU)
                $this->dispatcher->dispatch(
                    new WorkspaceWeekdayHoursChangedEvent($profile->getId(), $hourType, $profile->getName()),
                    WorkspaceWeekdayHoursChangedEvent::NAME
                );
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
        WeekdayHour $weekdayHour, 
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

            $dailyHour = (new DailyHour())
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
     * @param DailyHour $dailyHour O horário diário.
     * @return string|null A mensagem de erro ou null se não houver erro.
     */
    private function validateDailyHour(DailyHour $dailyHour): ?string {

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