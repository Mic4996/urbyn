<?php

namespace App\Service\User;

use App\Bundles\Core\Dto\User\FavoriteProfileDto;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Entity\User;
use App\Entity\UserFavorite;
use App\Enum\FavoriteTargetType;
use App\Helper\NumberHelper;
use App\Repository\UserFavoriteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;

class FavoriteService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserFavoriteRepository $repository,
        private readonly PaginatorInterface $paginator
    ) {}

    /**
     * Alterna o estado do favorito (Toggle). 
     * Mais eficiente que ter add/remove separados para chamadas via Fetch.
     */
    public function toggle(User $user, FavoriteTargetType $type, string $targetId): array
    {
        $favorite = $this->repository->findOneBy([
            'user' => $user,
            'targetType' => $type,
            'targetId' => $targetId
        ]);

        if ($favorite) {
            $this->em->remove($favorite);
            $isAdded = false;
        } else {
            $favorite = new UserFavorite($user, $type, $targetId);
            $this->em->persist($favorite);
            $isAdded = true;
        }

        $this->em->flush();

        return [
            'isFavorited' => $isAdded,
            'total' => $this->repository->count(['targetType' => $type, 'targetId' => $targetId])
        ];
    }

    /**
     * Lista os favoritos com os dados dos perfis acoplados (Eager Loading).
     */
public function list(User $user, int $page = 1, int $limit = 10): PaginationInterface
    {
        $qb = $this->repository->createQueryBuilder('f')
            ->select(
                'f.id', 'f.targetId', 'f.targetType', 'f.createdAt',
                'ca.name as ca_name', 'ca.slug as ca_slug', 'ca.logoPath as ca_logo', 'ca.category as ca_category',
                'i.name as i_name', 'i.slug as i_slug', 'i.imagePath as i_image', 'i.unitAmount as i_price',
                'ws.slug as wpc_slug' 
            )
            ->leftJoin(CommercialAccount::class, 'ca', 'WITH', 'ca.id = f.targetId AND f.targetType = :typeProfile')
            ->leftJoin(Item::class, 'i', 'WITH', 'i.id = f.targetId AND f.targetType = :typeProduct')
    
            ->leftJoin('i.catalog', 'cat')
            ->leftJoin('cat.booking', 'b')
            ->leftJoin('b.workspace', 'ws')

            ->where('f.user = :user')
            ->setParameter('user', $user)
            ->setParameter('typeProfile', FavoriteTargetType::PROFILE)
            ->setParameter('typeProduct', FavoriteTargetType::PRODUCT)
            ->orderBy('f.createdAt', 'DESC');

        $pagination = $this->paginator->paginate($qb->getQuery(), $page, $limit);

        $items = [];
        foreach ($pagination->getItems() as $row) {
            $isProduct = $row['targetType']?->isProduct();
            
            $items[] = new FavoriteProfileDto(
                favoriteId: (int) $row['id'],
                targetId: (string) $row['targetId'],
                targetType: $row['targetType'],
                favoritedAt: $row['createdAt'],
                commercialAccount: $row['targetType']?->isProfile() ? [
                    'name' => $row['ca_name'],
                    'slug' => $row['ca_slug'],
                    'logo' => $row['ca_logo'] ? '/uploads/' . $row['ca_logo'] : null,
                    'category' => $row['ca_category']?->getLabel() ?? 'Categoria não definida',
                ] : [],
                product: $isProduct ? [
                    'wpc_slug' => $row['wpc_slug'],
                    'name' => $row['i_name'],
                    'slug' => $row['i_slug'],
                    'logo' => $row['i_image'] ? '/uploads/' . $row['i_image'] : null,
                    'price' => NumberHelper::formatToBRL($row['i_price'] / 100),
                ] : []
            );
        }
        
        $pagination->setItems($items);
        return $pagination;
    }

    /**
     * Útil para injetar em loops ou listagens externas.
     */
    public function isFavorited(User $user, FavoriteTargetType $type, string $targetId): bool
    {
        return $this->repository->count([
            'user' => $user,
            'targetType' => $type,
            'targetId' => $targetId
        ]) > 0;
    }
}