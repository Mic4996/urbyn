<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\PriceTableRenderer;
use App\Bundles\PaymentBundle\Entity\Price as LocalPrice;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ListPricesTask
{
    public function __construct(
        private readonly PriceTableRenderer $priceTableRenderer,
        private readonly EntityManagerInterface $em,
    ) {}

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): void {
        $io->newLine();
        $io->section('💰 Listar Preços (Local)');

        // Lista apenas locais
        $this->listLocal($io, $output);
        return;
    }

    private function listLocal(SymfonyStyle $io, OutputInterface $output): void
    {
        $repo = $this->em->getRepository(LocalPrice::class);
        /** @var LocalPrice[] $prices */
        $prices = $repo->findBy([], ['id' => 'ASC']);

        if (empty($prices)) {
            $io->warning('Nenhum preço local encontrado.');
            return;
        }

        $this->priceTableRenderer->render($output, $prices);
        $io->newLine();
        $io->success(sprintf('%d preço(s) listado(s) localmente.', count($prices)));
    }

}
