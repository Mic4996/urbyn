<?php

namespace App\Command\Setup\Modules\Task;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\EntitlementType;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\EntitlementSyncService;
use App\Console\Navigation\ConsoleBackSignal;
use App\Entity\UserConsole;
use App\Helper\Console\DynamicValueCollector;
use App\Service\UserConsoleLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Exception;

class EntitlementCreateTask
{
    public function __construct(
        private readonly EntitlementSyncService $syncService,
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger
    ) {}

    /**
     * Pergunta ao usuário por um valor. Se o valor for omitido, 
     * pergunta se ele deseja tentar novamente ou cancelar.
     * * @param SymfonyStyle $io
     * @param string $question
     * @param string $fieldDescription
     * @return string|null O valor informado ou lança ConsoleBackSignal para cancelar.
     * @throws ConsoleBackSignal
     */
    private function askWithCancel(SymfonyStyle $io, string $question, string $fieldDescription): ?string
    {
        $value = null;
        $attempt = 0;

        do {
            $value = $io->ask($question);

            if ($value !== null && $value !== '') {
                return $value;
            }

            if ($attempt > 0) {
                $choice = $io->choice(
                    "O campo '{$fieldDescription}' é obrigatório. Deseja informar o valor ou cancelar a operação?",
                    ['Informar', 'Cancelar'],
                    'Informar'
                );

                if ($choice === 'Cancelar') {
                    throw new ConsoleBackSignal();
                }
            }

            $attempt++;

        } while ($value === null || $value === '');

        return $value;
    }

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        UserConsole $userConsole
    ): void {

        $io->section('🆕 Criar Entitlement');

        try {
            $entitlement = new Entitlement();

            // Código (Obrigatório)
            $lookupKey = $this->askWithCancel($io, 'Código único do entitlement (ex: install_plugins)', 'Código lookop_key');
            $entitlement->setLookupKey($lookupKey);

            // Nome (Obrigatório)
            $name = $this->askWithCancel($io, 'Nome do entitlement', 'Nome');
            $entitlement->setName($name);

            // Tipo
            $type = $io->choice(
                'Tipo:',
                array_map(fn($t) => $t->value, EntitlementType::cases())
            );
            $entitlement->setType(EntitlementType::from($type));

            // Valor (Dinâmico, opcional)
            if ($io->confirm('Deseja informar um Valor (Array) para este entitlement?', true)) {
                $value = DynamicValueCollector::collect($io);
                $entitlement->setValue($value);
                $io->text(sprintf('Valor final do Entitlement: <info>%s</info>', json_encode($entitlement->getValue())));
            } else {
                $io->note('Valor (Array) não será definido.');
                $entitlement->setValue([]); 
            }

            $this->em->persist($entitlement);
            $this->em->flush();

            $io->success('Entitlement criado com sucesso!');
            // LOG DE CRIAÇÃO LOCAL BEM-SUCEDIDA
            $this->logger->log(
                $userConsole,
                'ENTITLEMENT_CREATED',
                sprintf('Novo Entitlement criado localmente. ID: %d, LookupKey: %s', 
                    $entitlement->getId() ?? 0, 
                    $entitlement->getLookupKey()
                )
            );

            // Pergunta se o usuário deseja sincronizar com o Stripe agora
            if ($io->confirm('Deseja sincronizar este entitlement com o Stripe agora?', true)) {
                $io->text('Sincronização com o Stripe iniciada...');
                try {
                    $this->syncService->push($entitlement);
                    $io->success('Entitlement sincronizado com o Stripe com sucesso!');

                    // LOG DE SINCRONIZAÇÃO BEM-SUCEDIDA
                    $this->logger->log(
                        $userConsole,
                        'ENTITLEMENT_STRIPE_PUSH_SUCCESS',
                        sprintf('Entitlement sincronizado com sucesso. LookupKey: %s, StripeID: %s', 
                            $entitlement->getLookupKey(), 
                            $entitlement->getStripeId()
                        )
                    );
                } catch (Exception $e) {
                    $io->error('Erro ao sincronizar com o Stripe: ' . $e->getMessage());
                    // LOG DE FALHA NA SINCRONIZAÇÃO
                    $this->logger->log(
                        $userConsole,
                        'ENTITLEMENT_STRIPE_PUSH_FAILURE',
                        sprintf('Falha ao sincronizar entitlement %s. Erro: %s', 
                            $entitlement->getLookupKey(), 
                            $e->getMessage()
                        )
                    );
                }
            } else {
                $io->note('Você pode sincronizar este entitlement com o Stripe mais tarde.');
                // LOG DE SINCRONIZAÇÃO IGNORADA PELO USUÁRIO
                $this->logger->log(
                    $userConsole,
                    'ENTITLEMENT_STRIPE_PUSH_SKIPPED',
                    sprintf('Sincronização do Entitlement %s com o Stripe ignorada pelo usuário.', 
                        $entitlement->getLookupKey()
                    )
                );
            }

        } catch (ConsoleBackSignal) {
            $io->note('<< Operação cancelada pelo usuário.');
            return;
        } catch (Exception $e) {
            $io->error('Ocorreu um erro ao criar o Entitlement: ' . $e->getMessage());
            return;
        }
    }
}