<?php

namespace App\Controller;

use App\Entity\Client;
use App\Repository\WishlistRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class WishlistController extends AbstractController
{
    #[Route('/wishlist', name: 'wishlist')]
    public function index(WishlistRepository $repo ,SessionInterface $session): Response
    {
        /** @var Client $client */
        $client = $this->getUser();
        $cartCount = array_sum(array_column($session->get('cart', []), 'quantity'));


        if (!$client) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('wishlist/index.html.twig', [
            'wishlistItems' => $repo->findByClient($client),
            'wishlist_count' => $repo->countByClient($client),
            'cart_count'           => $cartCount,
        ]);
    }
}