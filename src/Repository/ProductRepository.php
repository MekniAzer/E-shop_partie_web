<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Récupère les produits filtrés avec pagination
     *
     * @param int|null    $maxPrice
     * @param array       $categories
     * @param string      $sort        'newest' | 'price_asc' | 'price_desc'
     * @param int|null    $limit       Nombre max de résultats (pour pagination)
     * @param int|null    $offset      Décalage (pour pagination)
     * @return Product[]
     */
    public function findFiltered(
        ?int $maxPrice = null,
        array $categories = [],
        string $sort = 'newest',
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $qb = $this->createQueryBuilder('p');

        // Filtre prix
        if ($maxPrice !== null && $maxPrice > 0) {
            $qb->andWhere('p.price <= :maxPrice')
                ->setParameter('maxPrice', $maxPrice);
        }

        // Filtre catégories
        if (!empty($categories)) {
            // Sécurité : on s'assure que c'est bien un tableau
            $categories = array_filter($categories, 'is_string');
            if (!empty($categories)) {
                $qb->andWhere('p.category IN (:cats)')
                    ->setParameter('cats', $categories);
            }
        }

        // Tri
        match ($sort) {
            'price_asc'  => $qb->orderBy('p.price', 'ASC'),
            'price_desc' => $qb->orderBy('p.price', 'DESC'),
            default      => $qb->orderBy('p.createdAt', 'DESC'), // Utilise createdAt pour "nouveautés"
            // fallback si pas de createdAt : $qb->orderBy('p.id', 'DESC')
        };

        // Pagination
        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }
        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte le nombre total de produits correspondant aux filtres
     * (sans pagination – utilisé pour calculer le nombre de pages)
     */
    public function countFiltered(?int $maxPrice = null, array $categories = []): int
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)');

        // Filtre prix
        if ($maxPrice !== null && $maxPrice > 0) {
            $qb->andWhere('p.price <= :maxPrice')
                ->setParameter('maxPrice', $maxPrice);
        }

        // Filtre catégories
        if (!empty($categories)) {
            $categories = array_filter($categories, 'is_string');
            if (!empty($categories)) {
                $qb->andWhere('p.category IN (:cats)')
                    ->setParameter('cats', $categories);
            }
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Récupère les catégories avec le nombre de produits par catégorie
     */
    public function getCategoriesWithCount(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.category AS name', 'COUNT(p.id) AS count')
            ->where('p.category IS NOT NULL')
            ->groupBy('p.category')
            ->orderBy('p.category', 'ASC')
            ->getQuery()
            ->getResult();
    }


    public function findPopular(int $limit = 8): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.reviews', 'r')
            ->groupBy('p.id')
            ->orderBy('COUNT(r.id)', 'DESC')
            ->addOrderBy('AVG(r.rating)', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findTopSelling(int $limit = 5): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
        SELECT p.*, COALESCE(SUM(cp.quantity), 0) as salesCount
        FROM product p
        LEFT JOIN commande_product cp ON cp.product_id = p.id
        GROUP BY p.id
        ORDER BY salesCount DESC
        LIMIT :limit
    ';

        $stmt = $conn->prepare($sql);
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $result = $stmt->executeQuery();

        $products = $this->createQueryBuilder('p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', array_column($result->fetchAllAssociative(), 'id'))
            ->getQuery()
            ->getResult();

        // Ajouter salesCount manuellement
        $salesData = $result->fetchAllAssociative();
        $salesMap = [];
        foreach ($salesData as $row) {
            $salesMap[$row['id']] = (int)$row['salesCount'];
        }

        foreach ($products as $product) {
            $product->salesCount = $salesMap[$product->getId()] ?? 0;
        }

        return $products;
    }


}