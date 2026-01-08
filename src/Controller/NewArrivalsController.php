<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class NewArrivalsController extends AbstractController
{
    #[Route('/nouveautes', name: 'new_arrivals')]
    public function index(
        EntityManagerInterface $em,
        WishlistRepository $wishlistRepository,
        SessionInterface $session
    ): Response {
        // Récupération des 20 produits les plus récents
        $products = $em->getRepository(Product::class)
            ->findBy([], ['createdAt' => 'DESC'], 20);

        // Compteur panier (pour le header)
        $cartCount = array_sum(array_column($session->get('cart', []), 'quantity'));

        // Wishlist : initialisation
        $wishlistCount = 0;
        $wishlistProductIds = [];

        $user = $this->getUser();
        if ($user instanceof Client) {
            $wishlistCount = $wishlistRepository->countByClient($user);

            $result = $wishlistRepository->createQueryBuilder('w')
                ->select('p.id')
                ->join('w.product', 'p')
                ->where('w.client = :client')
                ->setParameter('client', $user)
                ->getQuery()
                ->getResult();

            $wishlistProductIds = array_column($result, 'id');
        }

        return $this->render('new_arrivals/index.html.twig', [
            'products'              => $products,
            'cart_count'            => $cartCount,
            'wishlist_count'        => $wishlistCount,
            'wishlist_product_ids'  => $wishlistProductIds,
        ]);
    }
}