<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Event\Workspace\BeforeWorkspaceAddressDeletedEvent;
use App\Bundles\Core\Event\Workspace\BeforeWorkspaceWeekdayHoursChangedEvent;
use App\Bundles\Core\Event\Workspace\WorkspaceStateChangedEvent;
use App\Bundles\Core\Validator\Workspace\Guard\Plugin\PluginStateGuard;
use App\Bundles\PaymentBundle\Event\BeforePaymentMethodsChangedEvent;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingWorkspaceSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly BookingRepository $repository,
        private readonly PluginStateGuard $pluginGuard,
        private readonly EntityManagerInterface $em
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkspaceStateChangedEvent::NAME => 'onWorkspaceStateChanged',
            BeforeWorkspaceWeekdayHoursChangedEvent::NAME => 'onBeforeWorkspaceWeekdayHoursChanged',
            BeforePaymentMethodsChangedEvent::NAME => 'onBeforePaymentMethodsChanged',
            BeforeWorkspaceAddressDeletedEvent::NAME => 'onBeforeWorkspaceAddressDeleted',
        ];
    }

    public function onBeforeWorkspaceAddressDeleted(BeforeWorkspaceAddressDeletedEvent $event): void
    {
        $address = $event->getAddress();
        $workspace = $address->getProfile();
        
        $booking = $this->repository->findOneBy(['workspace' => $workspace]);

        // Só validamos se o plugin estiver ativo e a logística de retirada ligada
        if (!$booking || !$booking->isActive() || !$booking->isPickupEnabled()) {
            return;
        }

        $totalAddresses = $workspace->getAddresses()->count();

        // Se o usuário está tentando deletar o último endereço
        if ($totalAddresses <= 1) {
            throw new UserFacingException(
                'Você não pode remover seu único endereço enquanto a "Retirada no Local" estiver ativa no Plugin Booking. ' .
                'Desative a retirada ou adicione outro endereço antes.'
            );
        }
    }

    public function onBeforePaymentMethodsChanged(BeforePaymentMethodsChangedEvent $event): void
    {
        $paymentMethods = $event->getPaymentMethods();
        $workspace = $paymentMethods->getProfile();
        
        $booking = $this->repository->findOneBy(['workspace' => $workspace]);
       
        // Só validamos se o Booking estiver ATIVO
        if (!$booking || !$booking->isActive()) {
            return;
        }

        // Se o Booking está ativo, ele EXIGE ao menos um método de pagamento
        $hasAnyMethod = $paymentMethods->hasOnDeliveryOptions() || $paymentMethods->hasOnlineOptions();

        if (!$hasAnyMethod) {
            throw new UserFacingException(
                'Você não pode desativar todos os métodos de pagamento enquanto o Plugin Booking estiver ativo. ' .
                'Mantenha ao menos uma forma de recebimento configurada.'
            );
        }
    }

    public function onBeforeWorkspaceWeekdayHoursChanged(BeforeWorkspaceWeekdayHoursChangedEvent $event): void
    {
        $booking = $this->repository->findOneBy(['workspace' => $event->getWorkspaceId()]);

        // Se o plugin não existe ou agendamento não está ativo, não há o que validar
        if (!$booking || !$booking->isActive() || !$booking->isSchedulingEnabled()) {
            return;
        }

        // Se o novo tipo de horário for "Agendado" (SCHEDULE_TIME)
        if ($event->getHourType()->isScheduling()) {
            throw new UserFacingException(
                'Não é possível alterar para "Hora Marcada" pois o Agendamento do Plugin Booking está ativo. ' .
                'Desative o agendamento no painel do plugin primeiro.'
            );
        }
    }

    public function onWorkspaceStateChanged(WorkspaceStateChangedEvent $event): void
    {
        // Só agimos se o Workspace estiver sendo DESATIVADO
        if ($event->isActive() === false) {

            $booking = $this->repository->findOneBy(['workspace' => $event->getWorkspaceId()]);
            
            // Só tentamos desativar se o plugin já não estiver desativado
            if ($booking && $booking->isActive()) {

                // VALIDAÇÃO: Verifica se o plugin PODE ser desativado (ex: pedidos pendentes)
                // Passamos 'false' como targetState pois o objetivo é desativar.
                $this->pluginGuard->checkTransition(
                    $booking->getWorkspace(), 
                    'booking', 
                    false 
                );

                $booking->setIsActive(false);
                $this->em->persist($booking);
                $this->em->flush();
            }
        }
    }
}