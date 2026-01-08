<?php
// src/Repository/ClientRepository.php

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    public function save(Client $client, bool $flush = false): void
    {
        $this->getEntityManager()->persist($client);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Retourne les clients paginés avec recherche optionnelle
     */
    // src/Repository/ClientRepository.php

    public function findPaginated(string $search = '', int $page = 1, int $limit = 10): array
    {
        $qb = $this->createQueryBuilder('c');

        if ($search !== '') {
            $qb->andWhere('c.firstname LIKE :search OR c.lastname LIKE :search OR c.email LIKE :search OR c.phone LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $qb->orderBy('c.id', 'DESC');

        // Total clients
        $total = (int)(clone $qb)->select('COUNT(c.id)')->getQuery()->getSingleScalarResult();

        // Clients paginés
        $clients = $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        // IDs des clients de cette page (cast en int pour sécurité)
        $clientIds = array_map(fn($c) => (int)$c->getId(), $clients);

        // Compter les commandes par client (seulement pour cette page)
        $commandeCounts = [];
        if (!empty($clientIds)) {
            try {
                $commandeCounts = $this->getEntityManager()
                    ->createQueryBuilder()
                    ->select('c.id AS clientId, COUNT(cmd.id) AS nbCommandes')
                    ->from('App\Entity\Commande', 'cmd')
                    ->leftJoin('cmd.client', 'c')
                    ->where('c.id IN (:clientIds)')
                    ->setParameter('clientIds', $clientIds)
                    ->groupBy('c.id')
                    ->getQuery()
                    ->getResult();

                $commandeCounts = array_column($commandeCounts, 'nbCommandes', 'clientId');
            } catch (\Exception $e) {
                // Si la relation cmd.client n'existe pas, on ignore silencieusement
                // (nbCommandes restera à 0)
            }
        }

        // Ajouter nbCommandes à chaque client
        foreach ($clients as $client) {
            $client->nbCommandes = (int)($commandeCounts[$client->getId()] ?? 0);
        }

        $totalPages = (int) ceil($total / $limit);

        return [
            'clients' => $clients,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'hasPrevious' => $page > 1,
            'hasNext' => $page < $totalPages,
            'previousPage' => $page - 1,
            'nextPage' => $page + 1,
        ];
    }
}