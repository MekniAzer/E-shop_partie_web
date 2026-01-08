<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\ContactMessage;
use App\Entity\Product;
use App\Repository\CommandeRepository;
use App\Repository\ContactMessageRepository;
use App\Repository\ProductRepository;
use App\Repository\ClientRepository;
use App\Repository\ReclamationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    // ===================================================================
    // MÉTHODE PRIVÉE : Récupère les notifications récentes (commandes, clients, produits)
    // ===================================================================

    private function getRecentNotifications(
        CommandeRepository $commandeRepository,
        ClientRepository   $clientRepository,
        ProductRepository  $productRepository
    ): array
    {
        $notifications = [];

        // 1. Nouvelles commandes en attente
        $pendingOrders = $commandeRepository->findBy(
            ['status' => 'en_attente'],
            ['date' => 'DESC'],
            10
        );

        foreach ($pendingOrders as $order) {
            $notifications[] = [
                'type' => 'order',
                'title' => 'Nouvelle commande',
                'message' => "Commande #{$order->getId()} par {$order->getFirstname()} {$order->getLastname()}",
                'icon' => 'fas fa-shopping-cart',
                'color' => 'text-green-600',
                'bg' => 'bg-green-100',
                'time' => $order->getDate(),
            ];
        }

        // 2. Nouveaux clients inscrits (par ID, en attendant un createdAt)
        $newClients = $clientRepository->findBy([], ['id' => 'DESC'], 10);
        foreach ($newClients as $client) {
            $notifications[] = [
                'type' => 'client',
                'title' => 'Nouveau client inscrit',
                'message' => "{$client->getFirstname()} {$client->getLastname()} ({$client->getEmail()})",
                'icon' => 'fas fa-user-plus',
                'color' => 'text-blue-600',
                'bg' => 'bg-blue-100',
                'time' => new \DateTime('-' . (100 - $client->getId()) . ' minutes'), // Approximation temporaire
            ];
        }

        // 3. Nouveaux produits ajoutés (grâce à createdAt !)
        $newProducts = $productRepository->findBy([], ['createdAt' => 'DESC'], 10);
        foreach ($newProducts as $product) {
            $notifications[] = [
                'type' => 'product',
                'title' => 'Nouveau produit ajouté',
                'message' => "{$product->getName()} ({$product->getCategory()})",
                'icon' => 'fas fa-box-open',
                'color' => 'text-purple-600',
                'bg' => 'bg-purple-100',
                'time' => $product->getCreatedAt(),
            ];
        }

        // Tri global par date descendante
        usort($notifications, fn($a, $b) => $b['time'] <=> $a['time']);

        return array_slice($notifications, 0, 20);
    }

    #[Route('/dashboard', name: 'admin_dashboard')]
    public function dashboard(
        ProductRepository  $productRepository,
        CommandeRepository $commandeRepository,
        ClientRepository   $clientRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $totalSales = $commandeRepository->getTotalSales();
        $totalOrders = $commandeRepository->count([]);
        $totalClients = $clientRepository->count([]);
        $conversionRate = $totalOrders > 0 ? round(($totalOrders / 10000) * 100, 1) : 0;
        $totalProducts = $productRepository->count([]);
        $pendingOrdersCount = $commandeRepository->count(['status' => 'en_attente']);

        $recentOrders = $commandeRepository->findBy([], ['date' => 'DESC'], 5);
        $topProducts = $productRepository->findTopSelling(5);

        $recentNotifications = $this->getRecentNotifications($commandeRepository, $clientRepository, $productRepository);
        $unreadNotifications = count($recentNotifications);

        return $this->render('admin/dashboard.html.twig', [
            'totalSales' => $totalSales,
            'totalOrders' => $totalOrders,
            'totalClients' => $totalClients,
            'conversionRate' => $conversionRate,
            'recentOrders' => $recentOrders,
            'topProducts' => $topProducts,
            'totalProducts' => $totalProducts,
            'pendingOrders' => $pendingOrdersCount,
            'unreadNotifications' => $unreadNotifications,
            'recentNotifications' => $recentNotifications,
        ]);
    }

    #[Route('/produits', name: 'admin_produits')]
    public function produits(
        ProductRepository  $productRepository,
        CommandeRepository $commandeRepository,
        ClientRepository   $clientRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $products = array_map(function ($product) {
            return [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'price' => $product->getPrice(),
                'discount' => $product->getDiscount(),
                'stock' => $product->getStock(),
                'description' => $product->getDescription(),
                'category' => $product->getCategory(),
                'image' => $product->getImage(),
                'createdAt' => $product->getCreatedAt()?->format('d/m/Y H:i'),
                'getDiscountedPrice' => $product->getDiscount()
                    ? $product->getPrice() * (1 - $product->getDiscount() / 100)
                    : $product->getPrice(),
            ];
        }, $productRepository->findAll());


        $recentNotifications = $this->getRecentNotifications($commandeRepository, $clientRepository, $productRepository);
        $unreadNotifications = count($recentNotifications);

        return $this->render('admin/produits/index.html.twig', [
            'products' => $products,
            'totalProducts' => count($products),
            'unreadNotifications' => $unreadNotifications,
            'recentNotifications' => $recentNotifications,
        ]);
    }
    #[Route('/client/{id}/archive', name: 'admin_client_archive', methods: ['POST'])]
    public function archive(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        ClientRepository $clientRepository
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $client = $clientRepository->find($id);

        if (!$client) {
            return $this->json(['success' => false, 'message' => 'Client non trouvé.'], 404);
        }

        if ($client->isArchived()) {
            return $this->json(['success' => false, 'message' => 'Ce client est déjà archivé.'], 400);
        }

        $data = json_decode($request->getContent(), true);

        if (!$this->isCsrfTokenValid('archive', $data['_token'] ?? null)) {
            return $this->json(['success' => false, 'message' => 'Token CSRF invalide.'], 400);
        }

        $client->setIsArchived(true);
        $entityManager->flush();

        return $this->json(['success' => true]);
    }

    #[Route('/client/{id}/edit', name: 'admin_client_edit', methods: ['POST'])]
    public function editClient(
        Client                      $client,
        Request                     $request,
        EntityManagerInterface      $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!$this->isCsrfTokenValid('edit', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token de sécurité invalide.');
            return $this->redirectToRoute('admin_clients');
        }

        $client->setFirstname($request->request->get('firstname'));
        $client->setLastname($request->request->get('lastname'));
        $client->setEmail($request->request->get('email'));
        $client->setPhone($request->request->get('phone') ?: null);
        $client->setAddress($request->request->get('address', ''));

        $plainPassword = $request->request->get('password');
        if ($plainPassword && trim($plainPassword) !== '') {
            $client->setPassword($passwordHasher->hashPassword($client, $plainPassword));
        }

        $entityManager->flush();

        $this->addFlash('success', 'Client modifié avec succès !');

        return $this->redirectToRoute('admin_clients');
    }

    // === AJOUT D'UN PRODUIT (via la modale) ===
    #[Route('/produits/new', name: 'admin_produit_new', methods: ['POST'])]
    public function ajouterProduit(
        Request                $request,
        EntityManagerInterface $entityManager,
        CommandeRepository     $commandeRepository,
        ClientRepository       $clientRepository,
        ProductRepository      $productRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $product = new Product();

        $product->setName($request->request->get('name'));
        $product->setPrice((float)$request->request->get('price'));
        $product->setStock((int)$request->request->get('stock'));
        $product->setCategory($request->request->get('category'));
        $product->setDescription($request->request->get('description') ?? '');

        // === AJOUT DE LA LIGNE MANQUANTE ===
        $product->setDiscount((int)$request->request->get('discount', 0));

        // Image URL
        $imageUrl = trim($request->request->get('image', ''));
        $product->setImage($imageUrl !== '' ? $imageUrl : null);

        $entityManager->persist($product);
        $entityManager->flush();

        $this->addFlash('success', 'Produit ajouté avec succès !');

        return $this->redirectToRoute('admin_produits');
    }

    #[Route('/reclam', name: 'admin_reclam')]
    public function reclam(
        ContactMessageRepository $contactMessageRepository,
        CommandeRepository $commandeRepository,
        ClientRepository $clientRepository,
        ProductRepository $productRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $messages = $contactMessageRepository->findBy(['isArchived' => false], ['createdAt' => 'DESC']);

        $reclamations = array_map(function (ContactMessage $m) {
            return [
                'id' => $m->getId(),
                'name' => $m->getName(),
                'email' => $m->getEmail(),
                'subject' => $m->getSubject(),
                'message' => $m->getMessage(),
                'isRead' => $m->isRead(),
                'isArchived' => $m->isArchived(),
                'createdAt' => $m->getCreatedAt()->format('d/m/Y H:i'),
            ];
        }, $messages);

        $recentNotifications = $this->getRecentNotifications($commandeRepository, $clientRepository, $productRepository);

        return $this->render('admin/reclam/index.html.twig', [
            'reclamations' => $reclamations,
            'unreadNotifications' => count($recentNotifications),
            'recentNotifications' => $recentNotifications,
        ]);
    }
    #[Route('/reclam/{id}', name: 'admin_reclamation_delete', methods: ['POST'])]
    public function deleteReclamation(
        int $id,
        ContactMessageRepository $repo,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $msg = $repo->find($id);
        if ($msg) {
            $em->remove($msg);
            $em->flush();
            $this->addFlash('success', 'Réclamation supprimée.');
        }

        return $this->redirectToRoute('admin_reclam');
    }

    #[Route('/produits/{id}/delete', name: 'admin_produit_delete', methods: ['POST'])]
    public function deleteProduit(
        int $id,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $product = $productRepository->find($id);

        if (!$product) {
            return $this->json(['success' => false, 'message' => 'Produit non trouvé'], 404);
        }

        $entityManager->remove($product);
        $entityManager->flush();

        return $this->json(['success' => true]);
    }

    #[Route('/notif', name: 'admin_notif')]
    public function notif(
        CommandeRepository $commandeRepository,
        ClientRepository   $clientRepository,
        ProductRepository  $productRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $recentNotifications = $this->getRecentNotifications($commandeRepository, $clientRepository, $productRepository);
        $unreadNotifications = count($recentNotifications);

        return $this->render('admin/notif/index.html.twig', [
            'recentNotifications' => $recentNotifications,
            'unreadNotifications' => $unreadNotifications,
        ]);
    }

    #[Route('/profil', name: 'admin_profil')]
    public function profil(
        CommandeRepository $commandeRepository,
        ClientRepository   $clientRepository,
        ProductRepository  $productRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $recentNotifications = $this->getRecentNotifications($commandeRepository, $clientRepository, $productRepository);
        $unreadNotifications = count($recentNotifications);

        return $this->render('admin/profil/index.html.twig', [
            'admin' => $this->getUser(),
            'unreadNotifications' => $unreadNotifications,
            'recentNotifications' => $recentNotifications,
        ]);
    }

    #[Route('/clients', name: 'admin_clients')]
    public function clients(
        ClientRepository $clientRepository,
        CommandeRepository $commandeRepository,
        ProductRepository $productRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $rawClients = $clientRepository->findBy(['isArchived' => false], ['createdAt' => 'DESC']);
        $products = $productRepository->findAll();

        $clients = [];
        foreach ($rawClients as $client) {
            $clients[] = [
                'id' => $client->getId(),
                'firstname' => $client->getFirstname(),
                'lastname' => $client->getLastname(),
                'email' => $client->getEmail(),
                'address' => $client->getAddress() ?? '',
                'phone' => $client->getPhone(),
                'nbCommandes' => $client->nbCommandes ?? 0,
                'createdAt' => $client->getCreatedAt() ? $client->getCreatedAt()->format('d/m/Y') : 'Inconnu',
                'isVerified' => $client->isVerified(),
                'isArchived' => $client->isArchived(),

            ];
        }

        $recentNotifications = $this->getRecentNotifications($commandeRepository, $clientRepository, $productRepository);
        $unreadNotifications = count($recentNotifications);

        return $this->render('admin/clients/index.html.twig', [
            'totalProducts' => count($products),
            'clients' => $clients,
            'unreadNotifications' => $unreadNotifications,
            'recentNotifications' => $recentNotifications,
        ]);
    }

    // ===================================================================
    // NOUVELLE ROUTE : Création d'un client via la modale
    // ===================================================================
    #[Route('/clients/new', name: 'admin_client_new', methods: ['POST'])]
    public function newClient(
        Request                     $request,
        EntityManagerInterface      $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        CommandeRepository          $commandeRepository,
        ClientRepository            $clientRepository,
        ProductRepository           $productRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $client = new \App\Entity\Client();

        $client->setFirstname($request->request->get('firstname'));
        $client->setLastname($request->request->get('lastname'));
        $client->setEmail($request->request->get('email'));
        $client->setPhone($request->request->get('phone'));
        $client->setAddress($request->request->get('address', ''));

        $plainPassword = $request->request->get('password');
        if (!$plainPassword) {
            $this->addFlash('error', 'Le mot de passe est obligatoire.');
            return $this->redirectToRoute('admin_clients');
        }

        $hashedPassword = $passwordHasher->hashPassword($client, $plainPassword);
        $client->setPassword($hashedPassword);

        // Client créé par admin → vérifié automatiquement
        $client->setIsVerified(true);

        $entityManager->persist($client);
        $entityManager->flush();

        $this->addFlash('success', 'Client créé avec succès !');

        return $this->redirectToRoute('admin_clients');
    }

    #[Route('/reclam/mark-read/{id}', name: 'admin_reclamation_mark_read', methods: ['POST'])]
    public function markAsRead(int $id, ContactMessageRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $msg = $repo->find($id);
        if (!$msg) {
            return $this->json(['success' => false], 404);
        }

        $msg->setIsRead(true);
        $em->flush();

        return $this->json(['success' => true]);
    }

    #[Route('/reclam/archive/{id}', name: 'admin_reclamation_archive', methods: ['POST'])]
    public function archiveReclamation(
        int $id,
        ContactMessageRepository $repo,
        EntityManagerInterface $em,
        Request $request
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $msg = $repo->find($id);

        if (!$msg) {
            return $this->json(['success' => false, 'message' => 'Réclamation non trouvée'], 404);
        }

        // Empêcher l'archivage multiple
        if ($msg->isArchived()) {
            return $this->json(['success' => false, 'message' => 'Cette réclamation est déjà archivée'], 400);
        }

        // Lecture du body JSON
        $data = json_decode($request->getContent(), true);

        // Validation CSRF
        if (!$this->isCsrfTokenValid('archive_reclamation', $data['_token'] ?? null)) {
            return $this->json(['success' => false, 'message' => 'Token CSRF invalide'], 400);
        }

        // Archivage réel en base
        $msg->setIsArchived(true);
        $em->flush();

        return $this->json(['success' => true]);
    }


}