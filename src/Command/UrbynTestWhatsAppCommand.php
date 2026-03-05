<?php

namespace App\Command;

use App\Bundles\Core\Service\Platform\Messaging\WhatsAppService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'urbyn:whatsapp:test', description: 'Envia um template de teste do WhatsApp')]
class UrbynTestWhatsAppCommand extends Command
{
    public function __construct(
        private readonly WhatsAppService $whatsAppService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('phone', InputArgument::REQUIRED, 'Número de destino (ex: 55119XXXXXXXX)')
            ->addArgument('template', InputArgument::OPTIONAL, 'Nome do template', 'hello_world');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $phone = $input->getArgument('phone');
        $template = $input->getArgument('template');

        $io->title("Urbyn WhatsApp - Teste de Envio");
        $io->info("Enviando template '$template' para: $phone");

        // O 'hello_world' da Meta não costuma exigir parâmetros no body
        $result = $this->whatsAppService->sendTemplate($phone, $template);

        if (isset($result['error'])) {
            $io->error("Falha no envio: " . $result['error']);
            return Command::FAILURE;
        }

        $io->success("Mensagem enviada com sucesso!");
        $io->note("Message ID: " . ($result['messages'][0]['id'] ?? 'N/A'));

        return Command::SUCCESS;
    }
}