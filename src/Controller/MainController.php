<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Client;
use App\Repository\ProductRepository;
use App\Repository\WishlistRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class MainController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(
        ProductRepository $productRepository,
        WishlistRepository $wishlistRepository,
        SessionInterface $session
    ): Response {
        $popularProducts = $productRepository->findPopular(8);

        $cartCount = array_sum(array_column($session->get('cart', []), 'quantity'));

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

        return $this->render('main/index.html.twig', [
            'popular_products'     => $popularProducts,

            'cart_count'           => $cartCount,
            'wishlist_count'       => $wishlistCount,
            'wishlist_product_ids' => $wishlistProductIds,
        ]);
    }
}