<?php

namespace App\Bundles\Workspace\Commercial\Repository;

use App\Bundles\Core\Dto\Workspace\NearbyCommercialDto;
use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialAccount>
 */
class CommercialAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialAccount::class);
    }

/**
 * Localiza CommercialAccounts próximos, com filtro opcional por nome.
 */
public function findNearbyCommercials(
    float $lat, 
    float $lng, 
    float $radiusKm = 10.0, 
    int $currentPage = 1,
    int $limitRows = 10,
    ?string $search = null,
    ?int $currentUserId = null
): array {
$em = $this->getEntityManager();
    $radiusMeters = $radiusKm * 1000;
    $offset = ($currentPage - 1) * $limitRows;

    $whereClauses = [
        "addr.isMainAddress = 1",
        "wp.isActive = 1",
        "ST_Distance_Sphere(point(addr.coordsLng, addr.coordsLat), point(:lng, :lat)) <= :radius"
    ];

    if ($search && !empty(trim($search))) {
        $whereClauses[] = "wp.name LIKE :searchTerm";
    }

    $whereSql = implode(" AND ", $whereClauses);

    // SQL Otimizado: Removemos GROUP BY e usamos Subqueries indexadas
    $sql = "
    SELECT 
        wp.id, wp.name, wp.slug, wp.isActive,
        ca.logo_path, ca.category, ca.slogan,
        addr.neighborhood as neighborhood, addr.city as city,
        ST_Distance_Sphere(point(addr.coordsLng, addr.coordsLat), point(:lng, :lat)) as distance,

        -- Verificação de favorito do usuário logado (Usa índice uniq_user_favorite_item)
        (SELECT COUNT(*) FROM user__favorites f_user 
         WHERE f_user.target_id = wp.id 
         AND f_user.target_type = 'profile' 
         AND f_user.user_id = :userId) as is_favorited,

        -- Contagem total de favoritos (Usa índice idx_user_favorite_type)
        (SELECT COUNT(*) FROM user__favorites f_all 
         WHERE f_all.target_id = wp.id 
         AND f_all.target_type = 'profile') as total_favorites

    FROM workspace_profiles wp
    INNER JOIN commercial__accounts ca ON ca.id = wp.id
    INNER JOIN workspace_profile__addresses addr ON addr.profile_id = wp.id
    WHERE {$whereSql}
    ORDER BY distance ASC
    LIMIT :limit OFFSET :offset
    ";

    $sqlCount = "
        SELECT COUNT(wp.id) as total
        FROM workspace_profiles wp
        INNER JOIN commercial__accounts ca ON ca.id = wp.id
        INNER JOIN workspace_profile__addresses addr ON addr.profile_id = wp.id
        WHERE {$whereSql}
    ";

    // 2. Mapeamento de Resultados (RSM)
    $rsm = new \Doctrine\ORM\Query\ResultSetMapping();
    $rsm->addEntityResult(CommercialAccount::class, 'ca');
    $rsm->addFieldResult('ca', 'id', 'id');
    $rsm->addFieldResult('ca', 'name', 'name');
    $rsm->addFieldResult('ca', 'slug', 'slug');
    $rsm->addFieldResult('ca', 'isActive', 'isActive');
    $rsm->addFieldResult('ca', 'logo_path', 'logoPath');
    $rsm->addFieldResult('ca', 'category', 'category');
    $rsm->addFieldResult('ca', 'slogan', 'slogan');
    $rsm->addScalarResult('neighborhood', 'neighborhood');
    $rsm->addScalarResult('city', 'city');
    $rsm->addScalarResult('distance', 'distance');
    $rsm->addScalarResult('is_favorited', 'is_favorited');
    $rsm->addScalarResult('total_favorites', 'total_favorites');

    // 3. Execução da Query
    $query = $em->createNativeQuery($sql, $rsm);
    $query->setParameter('lat', $lat);
    $query->setParameter('lng', $lng);
    $query->setParameter('radius', $radiusMeters);
    $query->setParameter('limit', $limitRows);
    $query->setParameter('offset', $offset);
    $query->setParameter('userId', $currentUserId ?? 0); // Passa 0 para não logados

    if ($search && !empty(trim($search))) {
        $query->setParameter('searchTerm', '%' . $search . '%');
    }

    // Executa contagem
    $countQuery = $em->createNativeQuery($sqlCount, (new \Doctrine\ORM\Query\ResultSetMapping())->addScalarResult('total', 'total'));
    $countQuery->setParameters(['lat' => $lat, 'lng' => $lng, 'radius' => $radiusMeters]);
    if ($search) $countQuery->setParameter('searchTerm', '%' . $search . '%');
    
    $totalRows = (int) $countQuery->getSingleScalarResult();
    $results = $query->getArrayResult();

    if (empty($results)) return [];

    // 4. Eager Loading de Horários (Otimizado)
    $ids = array_map(fn($row) => $row[0]['id'], $results);

    $hoursData = $em->createQuery("
        SELECT wh, dh 
        FROM App\Bundles\Core\Entity\Workspace\WeekdayHour wh
        LEFT JOIN wh.dailyHours dh
        WHERE wh.profile IN (:ids)
    ")
    ->setParameter('ids', $ids)
    ->getResult();

    $indexedHours = [];
    foreach ($hoursData as $hourEntity) {
        $indexedHours[$hourEntity->getProfile()->getId()] = $hourEntity;
    }

    // 5. Transformação para DTO
    $items = array_map(function ($row) use ($indexedHours) {
        $entityData = $row[0];
        $profileId = $entityData['id'];

        return new NearbyCommercialDto(
            id: (int) $profileId,
            name: $entityData['name'],
            slug: $entityData['slug'],
            isActive: (bool) $entityData['isActive'],
            logoPath: $entityData['logoPath'] ?? null,
            category: CategoryType::tryFrom($entityData['category'])?->getLabel() ?? null,
            slogan: $entityData['slogan'] ?? null,
            neighborhood: $row['neighborhood'] ?? null,
            city: $row['city'] ?? null,
            distance: (float) $row['distance'],
            totalFavorites: (int) ($row['total_favorites'] ?? 0),
            isFavoritedValue: $row['is_favorited'] ?? 0,
            hours: $indexedHours[$profileId] ?? null
        );
    }, $results);

    return [
        'items' => $items, // Transformação para DTO
        'totalRows' => $totalRows
    ];
}

/*     
    public function findNearbyCommercials(float $lat, float $lng, float $radiusKm = 10.0, int $limit = 20): array
    {
        $em = $this->getEntityManager();
        $radiusMeters = $radiusKm * 1000;

        $sql = "
            SELECT 
                wp.id, wp.name, wp.slug, wp.isActive,
                ca.logo_path, ca.category, ca.slogan,
                addr.neighborhood as neighborhood, addr.city as city,
                ST_Distance_Sphere(point(addr.coordsLng, addr.coordsLat), point(:lng, :lat)) as distance
            FROM workspace_profiles wp
            INNER JOIN commercial__accounts ca ON ca.id = wp.id
            INNER JOIN workspace_profile__addresses addr ON addr.profile_id = wp.id
            WHERE addr.isMainAddress = 1
            AND wp.isActive = 1
            AND ST_Distance_Sphere(point(addr.coordsLng, addr.coordsLat), point(:lng, :lat)) <= :radius
            ORDER BY distance ASC
            LIMIT :limit
        ";

        $rsm = new \Doctrine\ORM\Query\ResultSetMapping();
        $rsm->addEntityResult(CommercialAccount::class, 'ca');
        
        // Campos de WorkspaceProfile (Tabela base)
        $rsm->addFieldResult('ca', 'id', 'id');
        $rsm->addFieldResult('ca', 'name', 'name');
        $rsm->addFieldResult('ca', 'slug', 'slug');
        $rsm->addFieldResult('ca', 'isActive', 'isActive');

        // Campos de CommercialAccount (Tabela estendida)
        $rsm->addFieldResult('ca', 'logo_path', 'logoPath');
        $rsm->addFieldResult('ca', 'category', 'category');
        $rsm->addFieldResult('ca', 'slogan', 'slogan');

        // Campos da Entidade Address
        $rsm->addScalarResult('neighborhood', 'neighborhood');
        $rsm->addScalarResult('city', 'city');

        // Resultado Escalar (Distância)
        $rsm->addScalarResult('distance', 'distance');

        $query = $em->createNativeQuery($sql, $rsm);
        $query->setParameter('lat', $lat);
        $query->setParameter('lng', $lng);
        $query->setParameter('radius', $radiusMeters);
        $query->setParameter('limit', $limit);

        $results = $query->getArrayResult();

        if (empty($results)) return [];

        // Coletar IDs encontrados para buscar os horários de uma vez só
        $ids = array_map(fn($row) => $row[0]['id'], $results);

        // Buscar as entidades WeekdayHour indexadas pelo ID do profile
        // Importante: Usamos JOIN para trazer DailyHours e evitar queries repetidas
        $hoursData = $em->createQuery("
            SELECT wh, dh 
            FROM App\Bundles\Core\Entity\Workspace\WeekdayHour wh
            LEFT JOIN wh.dailyHours dh
            WHERE wh.profile IN (:ids)
        ")
        ->setParameter('ids', $ids)
        ->getResult();

        // Indexar por ID para acesso rápido
        $indexedHours = [];
        foreach ($hoursData as $hourEntity) {
            $indexedHours[$hourEntity->getProfile()->getId()] = $hourEntity;
        }

        // Mapear para o DTO passando a entidade de horário correspondente
        return array_map(function ($row) use ($indexedHours) {
            $entityData = $row[0];
            $profileId = $entityData['id'];

            return new NearbyCommercialDto(
                id: (int) $profileId,
                name: $entityData['name'],
                slug: $entityData['slug'],
                isActive: (bool) $entityData['isActive'],
                logoPath: $entityData['logoPath'] ?? null,
                category: $entityData['category'] ?? null,
                slogan: $entityData['slogan'] ?? null,
                neighborhood: $row['neighborhood'] ?? null,
                city: $row['city'] ?? null,
                distance: (float) $row['distance'],
                hours: $indexedHours[$profileId] ?? null // Passa os horários aqui
            );
        }, $results);
    } */

    public function findByHandle(string $handle): ?CommercialAccount
    {
        return $this->createQueryBuilder('c')
            ->where('c.handle = :handle')
            ->setParameter('handle', $handle)
            ->getQuery()
            ->getOneOrNullResult();
    }
    
}