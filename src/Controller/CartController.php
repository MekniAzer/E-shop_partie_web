<?php
// src/Controller/CartController.php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\CommandeProduct;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    private function getCart(SessionInterface $session): array
    {
        return $session->get('cart', []);
    }

    private function setCart(SessionInterface $session, array $cart): void
    {
        $session->set('cart', $cart);
    }

    // ==================== AJOUTER AU PANIER ====================
    #[Route('/add', name: 'cart_add', methods: ['POST'])]
    public function add(Request $request, SessionInterface $session): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $cart = $this->getCart($session);

        $id = $data['id'];

        if (isset($cart[$id])) {
            $cart[$id]['quantity'] += $data['quantity'];
        } else {
            $cart[$id] = [
                'id'       => $id,
                'name'     => $data['name'],
                'price'    => $data['price'],
                'image'    => $data['image'],
                'quantity' => $data['quantity'],
            ];
        }

        $this->setCart($session, $cart);

        return $this->json([
            'success'    => true,
            'totalItems' => array_sum(array_column($cart, 'quantity')),
        ]);
    }

    // ==================== AFFICHER LE PANIER ====================
    #[Route('', name: 'cart_show')]
    public function show(SessionInterface $session): Response
    {
        $cart = $this->getCart($session);
        $cartItems = array_values($cart); // pour une boucle propre dans Twig

        return $this->render('cart/index.html.twig', [
            'cart' => $cartItems,
        ]);
    }

    // ==================== METTRE À JOUR LA QUANTITÉ ====================
    #[Route('/update', name: 'cart_update', methods: ['POST'])]
    public function update(Request $request, SessionInterface $session): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $cart = $this->getCart($session);

        $id     = $data['id'];
        $change = $data['change']; // +1 ou -1

        if (isset($cart[$id])) {
            $cart[$id]['quantity'] += $change;

            if ($cart[$id]['quantity'] <= 0) {
                unset($cart[$id]);
            }

            $this->setCart($session, $cart);
        }

        return $this->json(['success' => true]);
    }

    // ==================== SUPPRIMER UN ARTICLE ====================
    #[Route('/remove', name: 'cart_remove', methods: ['POST'])]
    public function remove(Request $request, SessionInterface $session): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $cart = $this->getCart($session);

        unset($cart[$data['id']]);
        $this->setCart($session, $cart);

        return $this->json(['success' => true]);
    }

    // ==================== VIDER LE PANIER ====================
    #[Route('/clear', name: 'cart_clear')]
    public function clear(SessionInterface $session): Response
    {
        $session->remove('cart');
        $this->addFlash('success', 'Panier vidé !');

        return $this->redirectToRoute('cart_show');
    }

    // src/Controller/CartController.php (ou CheckoutController.php)

    #[Route('/checkout', name: 'checkout')]
    public function checkout(SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('warning', 'Votre panier est vide !');
            return $this->redirectToRoute('cart_show');
        }

        // Calcul du total
        $total = array_sum(array_map(fn($item) => $item['price'] * $item['quantity'], $cart));

        return $this->render('checkout/index.html.twig', [
            'cart' => array_values($cart),
            'total' => $total,
        ]);
    }
    #[Route('/save-info', name: 'checkout_save_info', methods: ['POST'])]
    public function saveInfo(Request $request, SessionInterface $session): Response
    {
        $info = $request->request->all();

        // On filtre proprement les champs autorisés
        $customerInfo = array_intersect_key($info, array_flip([
            'firstname', 'lastname', 'phone', 'address', 'city', 'postal', 'country'
        ]));

        // Valeur par défaut si pays manquant
        $customerInfo['country'] ??= 'TN';

        $session->set('customer_info', $customerInfo);

        return $this->json(['success' => true]);
    }




// src/Controller/CheckoutController.php

// src/Controller/CheckoutController.php

    #[Route('/checkout/cod', name: 'checkout_cod')]
    public function cod(): Response
    {
        return $this->render('checkout/livpay.html.twig');
    }

    #[Route('/checkout/card', name: 'checkout_card')]
    public function card(): Response
    {
        return $this->render('checkout/cardpay.html.twig');
    }

// src/Controller/CheckoutController.php

    #[Route('/checkout/save-temp', name: 'checkout_save_temp', methods: ['POST'])]
    public function saveTemp(Request $request, SessionInterface $session): JsonResponse
    {
        $data = $request->request;

        $session->set('checkout_data', [
            'customer'       => [
                'firstname' => $data->get('firstname'),
                'lastname'  => $data->get('lastname'),
                'phone'     => $data->get('phone'),
                'address'   => $data->get('address'),
                'postal'    => $data->get('postal'),
                'city'      => $data->get('city'),
                'country'   => $data->get('country'),
            ],
            'cart'           => json_decode($data->get('cart'), true),
            'total'          => (float)$data->get('total'),
            'shipping_cost'  => (float)$data->get('shipping_cost'),
            'payment_method' => $data->get('payment_method'),
        ]);

        return $this->json(['success' => true]);
    }

    #[Route('/checkout/card', name: 'checkout_card')]
    public function cardPay(SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('warning', 'Votre panier est vide !');
            return $this->redirectToRoute('cart_show');
        }

        // Calcul rapide du total (recalculé côté serveur = sécurité)
        $subtotal = array_reduce($cart, fn($sum, $item) => $sum + $item['price'] * ($item['quantity'] ?? 1), 0);
        $shipping = 0; // ou récupère depuis la session si tu veux
        $total = $subtotal + $shipping;

        return $this->render('checkout/cardpay.html.twig', [
            'cart'     => $cart,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total'    => $total,
        ]);
    }


    #[Route('/order/success/{id}', name: 'order_success')]
    public function success(int $id, EntityManagerInterface $em): Response
    {
        $commande = $em->getRepository(Commande::class)->find($id);

        if (!$commande) {
            throw $this->createNotFoundException('Commande non trouvée');
        }

        $cart = [];
        foreach ($commande->getCommandeProducts() as $item) {
            $cart[] = [
                'id'       => $item->getProductId(),
                'name'     => $item->getProductName(),
                'price'    => $item->getPrice(),
                'quantity' => $item->getQuantity(),
            ];
        }

        $order = [
            'order_id'      => 'CMD-' . str_pad($commande->getId(), 6, '0', STR_PAD_LEFT),
            'total'         => $commande->getTotal(),
            'shipping_cost' => $commande->getShippingCost(),
            'payment_method'=> $commande->getPaymentMethod(),
            'customer'      => [
                'firstname' => $commande->getFirstname(),
                'lastname'  => $commande->getLastname(),
                'phone'     => $commande->getPhone(),
                'address'   => $commande->getAddress(),
                'postal'    => $commande->getPostal(),
                'city'      => $commande->getCity(),
                'country'   => $commande->getCountry(),
            ],
            'cart'          => $cart,
        ];

        return $this->render('checkout/success.html.twig', [
            'order' => $order
        ]);
    }

    #[Route('/fail', name: 'order_fail')]
    public function fail(): Response
    {
        return $this->render('checkout/fail.html.twig');
    }

    // src/Controller/CheckoutController.php

    #[Route('/order/create', name: 'order_create', methods: ['POST'])]
    public function createOrder(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): JsonResponse {
        $checkout = $session->get('checkout_data');

        if (!$checkout || empty($checkout['cart'])) {
            return $this->json(['success' => false, 'message' => 'Données manquantes'], 400);
        }

        try {
            $commande = new Commande();
            $commande->setClient($this->getUser());
            $commande->setStatus('en_attente');
            $commande->setDate(new \DateTimeImmutable());
            $commande->setPaymentMethod($request->request->get('payment_method', 'cod'));
            $commande->setShippingMethod($checkout['shipping_cost'] > 0 ? 'express' : 'standard');
            $commande->setTotal((string)$checkout['total']);
            $commande->setShippingCost((string)$checkout['shipping_cost']);

            // Infos client
            $c = $checkout['customer'];
            $commande->setFirstname($c['firstname'] ?? '');
            $commande->setLastname($c['lastname'] ?? '');
            $commande->setPhone($c['phone'] ?? '');
            $commande->setAddress($c['address'] ?? '');
            $commande->setPostal($c['postal'] ?? '');
            $commande->setCity($c['city'] ?? '');
            $commande->setCountry($c['country'] ?? 'Tunisie');

            // Produits
            foreach ($checkout['cart'] as $item) {
                $cp = new CommandeProduct();
                $cp->setProductId($item['id'] ?? 0);
                $cp->setProductName($item['name']);
                $cp->setPrice((string)$item['price']);
                $cp->setQuantity((int)$item['quantity']);
                $commande->addCommandeProduct($cp);
            }

            $em->persist($commande);
            $em->flush();

            // Vidage session
            $session->remove('checkout_data');
            $session->remove('cart');

            // ON ENVOIE TOUT CE QUE LA PAGE SUCCESS ATTEND
            return $this->json([
                'success' => true,
                'redirect' => $this->generateUrl('order_success', ['id' => $commande->getId()])
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage()
            ], 500);
        }
    }
}