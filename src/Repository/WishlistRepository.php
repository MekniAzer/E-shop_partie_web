<?php
// src/Repository/WishlistRepository.php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\Wishlist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class WishlistRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Wishlist::class);
    }


    public function isInWishlist(?Client $client = null, int $productId): bool
    {
        if ($client === null) {
            return false;
        }

        return null !== $this->findOneBy([
                'client'  => $client,
                'product' => $productId
            ]);
    }

    public function findByClient(Client $client): array
    {
        return $this->createQueryBuilder('w')
            ->leftJoin('w.product', 'p')
            ->addSelect('p')
            ->where('w.client = :client')
            ->setParameter('client', $client)
            ->orderBy('w.addedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByClient(?Client $client): int
    {
        if ($client === null) {
            return 0;
        }

        return (int) $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->where('w.client = :client')
            ->setParameter('client', $client)
            ->getQuery()
            ->getSingleScalarResult();
    }
}