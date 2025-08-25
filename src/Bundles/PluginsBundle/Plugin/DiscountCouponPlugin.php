<?php

namespace App\Bundles\PluginsBundle\Plugin;

use App\Bundles\PluginsBundle\Contracts\PluginDataClearerInterface;
use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Contracts\PluginNotifierInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Doctrine\ORM\EntityManagerInterface;

class DiscountCouponPlugin implements PluginInterface, PluginDataClearerInterface, PluginNotifierInterface
{
    public function getIdentifier(): string
    {
        return 'discount_coupon';
    }

    public function getName(): string
    {
        return 'Sistema de Cupons de Desconto';
    }

    public function getDescription(): string
    {
        return 'Adiciona funcionalidades de cupons de desconto ao seu e-commerce.';
    }

    public function getUnitAmount(): int
    {
        return 1500; // R$ 15,00
    }

    /**
     * @return string[]
     */
    public function getFeatures(): array
    {
        return [
            'Criação de cupons de desconto fixos e percentuais.',
            'Aplicação de cupons no carrinho de compras.',
            'Relatório de cupons utilizados.',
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
       /*  // Exemplo: Deletar todos os cupons relacionados a este plugin.
        // Você precisará de um repositório para os cupons.
        $couponRepository = $entityManager->getRepository(\App\Bundles\DiscountCouponBundle\Entity\DiscountCoupon::class);
        $coupons = $couponRepository->findBy(['plugin' => 'desconto-cupom']); // Exemplo de busca.

        foreach ($coupons as $coupon) {
            $entityManager->remove($coupon);
        }

        $entityManager->flush(); */
    }

    /**
     * Retorna o nome da rota de gerenciamento do plugin.
     */
    public function getManagementRoute(): string
    {
        return 'plugin.discount_coupon_manager';
    }

    public function getNotificationsCount(WorkspaceProfileInterface $profile): int
    {
        return 22;
    }

}
