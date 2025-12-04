<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\EntitlementTableRenderer;
use App\Bundles\PaymentBundle\Repository\EntitlementRepository;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class EntitlementListTask
{
    public function __construct(
        private readonly EntitlementRepository $repo,
        private readonly EntitlementTableRenderer $renderer,
    ) {}

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): void {

        $io->section('📋 Lista de Entitlements');

        $items = $this->repo->findAll();

        if (!$items) {
            $io->warning('Nenhum entitlement encontrado.');
            return;
        }

        $this->renderer->render($output, $items);
        $io->success(sprintf('%d entitlement(s) listado(s).', count($items)));
    }
}
