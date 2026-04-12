<?php

namespace App\Service\User;

use App\Bundles\Core\Dto\User\FavoriteProfileDto;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Entity\User;
use App\Entity\UserFavorite;
use App\Enum\FavoriteTargetType;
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
            ->select('f.id', 'f.targetId', 'f.targetType', 'f.createdAt', 'ca.name','ca.category', 'ca.slug', 'ca.logoPath')
            ->innerJoin(CommercialAccount::class, 'ca', 'WITH', 'ca.id = f.targetId')
            ->where('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.createdAt', 'DESC');

        $pagination = $this->paginator->paginate($qb->getQuery(), $page, $limit);

        /**
         * Transformamos cada item da página para o seu novo DTO.
         * O KnpPaginator permite sobrescrever os itens processados.
         */
        $items = [];
        foreach ($pagination->getItems() as $row) {
            $items[] = new FavoriteProfileDto(
                favoriteId: (int) $row['id'],
                targetId: (string) $row['targetId'],
                targetType: $row['targetType'],
                favoritedAt: $row['createdAt'],
                commercialAccount: [
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'logo' => $row['logoPath'] === null ? null : '/uploads/' . $row['logoPath'],
                    'category' => $row['category']?->getLabel() ?? 'Categoria não definida',
                ]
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