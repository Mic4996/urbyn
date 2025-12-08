<?php

namespace App\Command\Setup\Modules;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Command\Setup\AbstractSetupModule;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Repository\UserRepository;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use App\Bundles\PaymentBundle\Service\CustomerService;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
use App\Entity\ExternalId;
use App\Entity\User;
use App\Provider\UserProvider;
use Stripe\StripeClient;
use Stripe\Customer;
use Stripe\Subscription as StripeSubscription;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class StripeSyncModule extends AbstractSetupModule
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserConsoleLogger $logger,
        private readonly CustomerService $customerService,
        private readonly SubscriptionService $subscriptionService,
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly UserProvider $userProvider,
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    public function getModuleName(): string
    {
        return 'stripe_sync';
    }

    public function getLabel(): string
    {
        return 'Sincronizar Customer/Assinatura Stripe - [Funcional Incompleto:[?Remover Customer ID, ?Remover Assinstura]]';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('🔄 Sincronização Manual Stripe (Customer & Assinatura)');
        $helper = $command->getHelper('question');

        // Confirmação de Senha (Operação crítica)
        if (!$this->confirmPassword($command, $io, $input, $output, $userConsole, $this->logger)) {
            $io->error('Sincronização cancelada devido à falha na confirmação de senha.');
            return;
        }

        // Obter E-mail
        $email = $helper->ask($input, $output, new Question('E-mail do usuário a ser sincronizado: '));
        if (empty($email)) {
             $io->note('Operação cancelada.');
             return;
        }

        // Encontrar Usuário Local
        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (!$user) {
            $io->error(sprintf('Usuário com o email "%s" não encontrado.', $email));
            return;
        }

        $io->note(sprintf('Iniciando sincronização para o usuário: %s (ID: %d)', $user->getEmail(), $user->getId()));
        
        // Buscar Customer e Assinatura no Stripe
        try {
            $customer = $this->findStripeCustomer($user, $email, $io);
            if ($customer) {
                $this->syncCustomer($customer, $io);
                $this->syncSubscription($customer, $io);
            } else {
                $io->warning('Nenhum Customer Stripe encontrado ou associado a este usuário.');
            }
            
            // LOG DE AUDITORIA: SUCESSO
            $this->logger->log(
                $userConsole, 
                'STRIPE_MANUAL_SYNC_SUCCESS', 
                sprintf('Sincronização manual do Stripe concluída para o usuário ID: %d.', $user->getId())
            );

        } catch (\Throwable $e) {
            $io->error('❌ Falha na sincronização Stripe: ' . $e->getMessage());
            
            // LOG DE AUDITORIA: FALHA
            $this->logger->log(
                $userConsole, 
                'STRIPE_MANUAL_SYNC_FAILURE', 
                sprintf('Falha na sincronização manual do Stripe para o usuário ID: %d. Erro: %s', $user->getId(), $e->getMessage())
            );
        }
    }

    /**
     * Tenta encontrar o Customer ID da Stripe via email ou ExternalId.
     */
    private function findStripeCustomer(User $user, string $email, SymfonyStyle $io): ?Customer
    {
        $io->section('Buscando Customer Stripe');

        // Tentar encontrar o ID existente via ExternalId
        $customerId = $this->userProvider->getUserExternalId(
            $user,
            ExternalId::PROVIDER_STRIPE_CUSTOMER_ID
        );

        if ($customerId) {
            $io->text(sprintf('Customer ID local encontrado: %s', $customerId));
            try {
                return $this->stripeClient->customers->retrieve($customerId);
            } catch (\Throwable $e) {
                $io->warning(sprintf('Customer ID (%s) inválido ou inativo no Stripe. Tentando buscar por e-mail...', $customerId));
            }
        }
        
        // Buscar por E-mail (se falhou ou não existia ExternalId)
        $customers = $this->stripeClient->customers->all(['email' => $email, 'limit' => 1]);
        if (count($customers->data) > 0) {
            $customer = $customers->data[0];
            $io->text(sprintf('Customer ID encontrado por e-mail: %s', $customer->id));
            return $customer;
        }

        return null;
    }

    /**
     * Sincroniza o Customer ID localmente usando o CustomerService.
     * @throws \Throwable Se a associação do Customer ID falhar.
     */
    private function syncCustomer(Customer $customer, SymfonyStyle $io): void
    {
        $io->section('Sincronizando Customer ID');

        $this->customerService->attachCustomerId($customer);
        $io->success(sprintf('Customer ID %s sincronizado/associado com sucesso.', $customer->id));
    }

    /**
     * Sincroniza a Assinatura localmente usando o SubscriptionService.
     */
    private function syncSubscription(Customer $customer, SymfonyStyle $io): void
    {
        $io->section('Sincronizando Assinatura');
        
        // Buscar assinatura ativa (ou a mais recente)
        $subscriptions = $this->stripeClient->subscriptions->all([
            'customer' => $customer->id, 
            'status' => 'active', 
            'limit' => 1
        ]);
        
        if (count($subscriptions->data) > 0) {
            /** @var StripeSubscription $stripeSubscription */
            $stripeSubscription = $subscriptions->data[0];
            $io->text(sprintf('Assinatura ativa encontrada: %s', $stripeSubscription->id));
            
            // Chamar o service para processar (atualizar status, datas e produtos/roles)
            $this->subscriptionService->processSubscriptionUpdate($stripeSubscription);
            $io->success('Assinatura sincronizada com sucesso. Status, datas e permissões locais atualizados.');

        } else {
             $io->warning('Nenhuma Assinatura Stripe ativa encontrada para este Customer.');
             // Você pode adicionar aqui uma lógica para cancelar a assinatura local se não houver ativa no Stripe
        }
    }
}