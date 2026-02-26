<?php

namespace App\Command\Setup\Modules;

use App\Bundles\PaymentBundle\Repository\EntitlementRepository;
use App\Bundles\PaymentBundle\Repository\PriceRepository;
use App\Bundles\PaymentBundle\Repository\ProductRepository;
use App\Command\Setup\AbstractSetupModule;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Repository\SubscriptionRepository;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleManager;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class StripeReset extends AbstractSetupModule
{
    public function __construct(
        AppProvider $appProvider,
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker,
        private readonly EntitlementRepository $entitlementRepository,
        private readonly PriceRepository $priceRepository,
        private readonly ProductRepository $productRepository,
        private readonly SubscriptionRepository $subscriptionRepository
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string { return 'stripe_reset'; }
    public function getLabel(): string { return 'Remove todos os dados do stripe local ex: Produtos, Preços, Entitlements, Assinaturas.'; }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        // AUTORIZAÇÃO: Solicitar Senha Privada da Aplicação
        $questionHash = new Question('SOLICITAÇÃO DE ADMIN: Digite a Senha Privada da Aplicação para autorizar: ');
        $questionHash->setHidden(true);
        $questionHash->setHiddenFallback(false);
        $helper = $command->getHelper('question');
        $password = $helper->ask($input, $output, $questionHash);

        if (!$this->userConsoleManager->isValid($this->appProvider->getAppHash(), $password)) {
            // Lança exceção para ser capturada pelo SetupCommand
            throw new RuntimeException('Senha Privada da Aplicação (app.hash) inválida. Ação negada.');
        }
        
        $io->title('🗑️ Iniciando remoção de dados do Stripe.');

        // Ordem inversa para evitar conflito de FK (Foreign Keys)
        $repos = [
            'Assinaturas'  => $this->subscriptionRepository,
            'Entitlements' => $this->entitlementRepository,
            'Preços'       => $this->priceRepository,
            'Produtos'     => $this->productRepository,
        ];

        foreach ($repos as $label => $repo) {
            $io->text("Limpando $label...");
            $repo->truncate();
        }

        $io->success('Todos os dados locais do Stripe foram removidos com sucesso.');
    }
}