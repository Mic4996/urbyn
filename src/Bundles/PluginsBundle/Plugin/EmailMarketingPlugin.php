<?php

namespace App\Bundles\PluginsBundle\Plugin;

use App\Bundles\PluginsBundle\Contracts\PluginDataClearerInterface;
use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Contracts\PluginNotifierInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Doctrine\ORM\EntityManagerInterface;

class EmailMarketingPlugin implements PluginInterface, PluginDataClearerInterface, PluginNotifierInterface
{
    public function getIdentifier(): string
    {
        return 'email_marketing';
    }

    public function getName(): string
    {
        return 'Ferramenta de E-mail Marketing';
    }

    public function getDescription(): string
    {
        return 'Permite a criação e o envio de campanhas de e-mail marketing.';
    }

    public function getUnitAmount(): int
    {
        return 2000; // R$ 20,00
    }

    /**
     * @return string[]
     */
    public function getFeatures(): array
    {
        return [
            'Criação de listas de contatos.',
            'Criação de campanhas de e-mail.',
            'Automação de e-mails.',
        ];
    }

    public function getType(): string
    {
        return 'commercial';
    }

    /**
     * @inheritDoc
     */
    public function clearPluginData(EntityManagerInterface $entityManager): void
    {
        /*
         * AQUI VAI A LÓGICA DE EXCLUSÃO DE DADOS DO PLUGIN.
         *
         * Por exemplo, para um plugin de e-mail marketing, você
         * deletaria as listas de contatos, campanhas e agendamentos.
         *
         * Exemplo conceitual:
         *
         * // Encontrar e remover as campanhas
         * $campaignRepository = $entityManager->getRepository(App\Entity\EmailMarketingCampaign::class);
         * $campaigns = $campaignRepository->findBy(['workspace' => 'id-do-workspace']);
         * foreach ($campaigns as $campaign) {
         * $entityManager->remove($campaign);
         * }
         *
         * // Encontrar e remover as listas de contatos
         * $listRepository = $entityManager->getRepository(App\Entity\EmailMarketingList::class);
         * $lists = $listRepository->findBy(['workspace' => 'id-do-workspace']);
         * foreach ($lists as $list) {
         * $entityManager->remove($list);
         * }
         *
         * $entityManager->flush();
         */
    }

    /**
     * Retorna o nome da rota de gerenciamento do plugin.
     */
    public function getManagementRoute(): string
    {
        return 'plugin.email_marketing_manager';
    }

    public function getNotificationsCount(WorkspaceProfileInterface $profile): int
    {
        return 0;
    }
}
