<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\ProductTableRenderer;
use App\Bundles\PaymentBundle\Repository\ProductRepository;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ListProductsTask
{
    public function __construct(
        private readonly ProductTableRenderer $renderer,
        private readonly ProductRepository $productRepository
    ) {}

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): void {

        $io->newLine();
        $io->section('📦 Listar Produtos (Local)');
        $this->listLocal($io, $output);
        return;
    }

    private function listLocal(SymfonyStyle $io, OutputInterface $output): void
    {
        $products = $this->productRepository->findBy(
            [], ['id' => 'ASC']
        );

        if (!$products) {
            $io->warning('Nenhum produto local encontrado.');
            return;
        }

        $this->renderer->renderLocal($output, $products);
        $io->success(count($products) . ' produto(s) local(is).');
    }
}
