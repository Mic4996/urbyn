<?php

namespace App\Bundles\OrderBundle\Command;

use App\Bundles\Core\Service\Platform\Messaging\WhatsAppService;
use App\Repository\AbstractOrderRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'urbyn:test:whatsapp', description: 'Dispara templates de teste para um pedido')]
class TestWhatsAppCommand extends Command
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly WhatsAppService $whatsAppService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('orderId', InputArgument::REQUIRED, 'ID do pedido para teste')
            ->addOption('type', null, InputOption::VALUE_REQUIRED, 'Tipo: payment_req, paid, confirmed, ready, delivering, canceled');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $order = $this->orderRepository->find($input->getArgument('orderId'));

        if (!$order) {
            $io->error('Pedido não encontrado!');
            return Command::FAILURE;
        }

        $type = $input->getOption('type');

        $io->info("Disparando teste tipo: {$type} para o pedido #{$order->getId()}");

        match ($type) {
            'payment_req' => $this->whatsAppService->sendOrderConfirmationWithPaymentRequest($order, 'https://urbyn.com.br/checkout/#', 'via Pix'),
            'paid'        => $this->whatsAppService->sendPaymentConfirmed($order),
            'confirmed'   => $this->whatsAppService->sendStandardConfirmation($order),
            'ready'       => $this->whatsAppService->sendReadyForPickup($order),
            'delivering'  => $this->whatsAppService->sendOutForDelivery($order),
            'canceled'    => $this->whatsAppService->sendOrderCanceled($order, 'Teste de cancelamento do sistema.'),
            default       => $io->error('Tipo inválido! Use: payment_req, paid, confirmed, ready, delivering ou canceled')
        };

        $io->success('Comando enviado para a API do WhatsApp!');

        return Command::SUCCESS;
    }
}