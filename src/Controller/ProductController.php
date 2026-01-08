<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Product;
use App\Entity\Review;
use App\Entity\Wishlist;
use App\Repository\ProductRepository;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{

    private const PRODUCTS_PER_PAGE = 12;

    private function getCart(SessionInterface $session): array
    {
        return $session->get('cart', []);
    }

    private function setCart(SessionInterface $session, array $cart): void
    {
        $session->set('cart', $cart);
    }

    private function getCartCount(SessionInterface $session): int
    {
        $cart = $this->getCart($session);
        return array_sum(array_column($cart, 'quantity'));
    }

    #[Route('/produits', name: 'product_list')]
    public function index(
        Request            $request,
        ProductRepository  $productRepository,
        WishlistRepository $wishlistRepository,
        SessionInterface   $session
    ): Response
    {
        $maxPrice = $request->query->getInt('max_price', 999999);
        $selectedCategories = $request->query->all('categories');
        $sort = $request->query->get('sort', 'newest');

        $page = max(1, $request->query->getInt('page', 1));
        $offset = ($page - 1) * self::PRODUCTS_PER_PAGE;

        $products = $productRepository->findFiltered(
            $maxPrice,
            $selectedCategories,
            $sort,
            self::PRODUCTS_PER_PAGE,
            $offset
        );

        $totalProducts = $productRepository->countFiltered($maxPrice, $selectedCategories);

        $totalPages = (int)ceil($totalProducts / self::PRODUCTS_PER_PAGE);

        $categories = $productRepository->getCategoriesWithCount();

        $cartCount = $this->getCartCount($session);

        $wishlistCount = 0;
        $wishlistProductIds = [];

        if ($this->getUser()) {
            $wishlistCount = $wishlistRepository->countByClient($this->getUser());

            $wishlistProductIds = $wishlistRepository->createQueryBuilder('w')
                ->select('p.id')
                ->join('w.product', 'p')
                ->where('w.client = :client')
                ->setParameter('client', $this->getUser())
                ->getQuery()
                ->getResult();

            $wishlistProductIds = array_column($wishlistProductIds, 'id');
        }

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'categories' => $categories,
            'max_price' => $maxPrice,
            'selected_categories' => $selectedCategories,
            'sort' => $sort,

            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_products' => $totalProducts,

            'cart_count' => $cartCount,
            'wishlist_count' => $wishlistCount,
            'wishlist_product_ids' => $wishlistProductIds,
        ]);
    }

    #[Route('/produit/{id}', name: 'product_detail')]
    public function detail(
        int                $id,
        ProductRepository  $repo,
        WishlistRepository $wishlistRepository,
        SessionInterface   $session
    ): Response
    {
        $product = $repo->find($id);
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable');
        }

        $cartCount = array_sum(array_column($session->get('cart', []), 'quantity'));

        $wishlistCount = 0;
        $isInWishlist = false;

        if ($this->getUser()) {
            $wishlistCount = $wishlistRepository->countByClient($this->getUser());
            $isInWishlist = $wishlistRepository->isInWishlist($this->getUser(), $product->getId());
        }

        return $this->render('product/detail.html.twig', [
            'product' => $product,
            'cart_count' => $cartCount,
            'wishlist_count' => $wishlistCount,
            'is_in_wishlist' => $isInWishlist,
        ]);
    }

    #[Route('/cart/add', name: 'cart_add', methods: ['POST'])]
    public function addCart(Request $request, SessionInterface $session): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $id = $data['id'] ?? null;
        $quantity = max(1, (int)($data['quantity'] ?? 1));
        $name = $data['name'] ?? 'Produit inconnu';
        $price = (float)($data['price'] ?? 0);
        $image = $data['image'] ?? '';

        if (!$id) {
            return $this->json(['success' => false, 'message' => 'ID manquant'], 400);
        }

        $cart = $this->getCart($session);

        if (isset($cart[$id])) {
            $cart[$id]['quantity'] += $quantity;
        } else {
            $cart[$id] = [
                'id' => $id,
                'name' => $name,
                'price' => $price,
                'image' => $image,
                'quantity' => $quantity,
            ];
        }

        $this->setCart($session, $cart);

        return $this->json([
            'success' => true,
            'totalItems' => $this->getCartCount($session),
            'message' => 'Ajouté au panier !'
        ]);
    }

    #[Route('/cart/count', name: 'cart_count')]
    public function cartCount(SessionInterface $session): JsonResponse
    {
        return $this->json([
            'totalItems' => $this->getCartCount($session)
        ]);
    }

    #[Route('/wishlist/toggle', name: 'wishlist_toggle', methods: ['POST'])]
    public function toggleWishlist(EntityManagerInterface $em, Request $request): JsonResponse
    {
        /** @var Client $client */
        $client = $this->getUser();

        if (!$client) {
            return $this->json(['success' => false, 'message' => 'Connecte-toi d\'abord'], 401);
        }

        $data = json_decode($request->getContent(), true);
        $productId = $data['productId'] ?? null;

        // VÉRIFICATION STRICTE (c'est ÇA qui manquait !)
        if (!$productId || !is_numeric($productId)) {
            return $this->json([
                'success' => false,
                'message' => 'ID du produit manquant ou invalide'
            ], 400);
        }

        $product = $em->getRepository(Product::class)->find((int)$productId);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit introuvable'
            ], 404);
        }

        // Maintenant c'est safe
        $wishlistItem = $em->getRepository(Wishlist::class)->findOneBy([
            'client' => $client,
            'product' => $product
        ]);

        if ($wishlistItem) {
            $em->remove($wishlistItem);
            $added = false;
        } else {
            $wishlistItem = new Wishlist();
            $wishlistItem->setClient($client);
            $wishlistItem->setProduct($product);
            $em->persist($wishlistItem);
            $added = true;
        }

        $em->flush();

        $count = $em->getRepository(Wishlist::class)->count(['client' => $client]);

        return $this->json([
            'success' => true,
            'added' => $added,
            'wishlistCount' => $count
        ]);
    }

    #[Route('/review/add', name: 'review_add', methods: ['POST'])]
    public function addReview(Request $request, EntityManagerInterface $em): JsonResponse
    {
        // Sécurité : forcer AJAX
        if (!$request->isXmlHttpRequest()) {
            return $this->json([
                'success' => false,
                'message' => 'Requête invalide'
            ], 400);
        }

        /** @var Client $client */
        $client = $this->getUser();

        if (!$client) {
            return $this->json([
                'success' => false,
                'message' => 'Vous devez être connecté pour laisser un avis.'
            ], 401);
        }

        $data = $request->request->all();

        $productId = $data['product_id'] ?? null;
        $rating = (int)($data['rating'] ?? 0);
        $title = trim($data['title'] ?? '');
        $content = trim($data['content'] ?? '');

        if (!$productId || $rating < 1 || $rating > 5 || $title === '' || $content === '') {
            return $this->json([
                'success' => false,
                'message' => 'Tous les champs sont obligatoires.'
            ], 400);
        }

        $product = $em->getRepository(Product::class)->find($productId);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit introuvable.'
            ], 404);
        }

        $existingReview = $em->getRepository(Review::class)->findOneBy([
            'product' => $product,
            'client' => $client
        ]);

        if ($existingReview) {
            return $this->json([
                'success' => false,
                'message' => 'Vous avez déjà laissé un avis sur ce produit.'
            ], 400);
        }

        $review = new Review();
        $review->setProduct($product);
        $review->setClient($client);
        $review->setAuthor(
            trim($client->getFirstname() . ' ' . $client->getLastname())
        );
        $review->setTitle($title);
        $review->setContent($content);
        $review->setRating($rating);

        $em->persist($review);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Merci ! Votre avis a été publié.'
        ]);
    }
}