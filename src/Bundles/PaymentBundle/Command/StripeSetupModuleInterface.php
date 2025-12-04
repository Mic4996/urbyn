<?php

namespace App\Bundles\PaymentBundle\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

interface StripeSetupModuleInterface
{
    public function getModuleName(): string;
    public function getLabel(): string;
    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output): void;
}
