<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\Column(type: 'string', length: 255)]
    private $name;

    #[ORM\Column(type: 'float')]
    private $price;

    #[ORM\Column(type: 'text')]
    private $description;

    #[ORM\Column(type: 'string', length: 255)]
    private $image;

    #[ORM\Column(type: 'string', length: 100)]
    private $category;

    #[ORM\Column(type: 'integer')]
    private $stock; // New field for stock quantity

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $discount = 0;

    // === AJOUT POUR LES NOUVEAUTÉS : date de création du produit ===
    #[ORM\Column(type: 'datetime', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $createdAt ;

    // Add the reviews property with a one-to-many relationship
    #[ORM\OneToMany(mappedBy: 'product', targetEntity: Review::class, cascade: ['persist', 'remove'])]
    private $reviews;



    public function getDiscount(): int
    {
        return $this->discount;
    }

    public function setDiscount(int $discount): self
    {
        $this->discount = max(0, min(100, $discount)); // force between 0 and 100
        return $this;
    }

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->reviews = new ArrayCollection();
        // La date sera automatiquement remplie par la BDD grâce à default: CURRENT_TIMESTAMP
    }



    // Getters and setters...

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): self
    {
        $this->image = $image;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(int $stock): self
    {
        $this->stock = $stock;
        return $this;
    }

    // === GETTER / SETTER POUR createdAt ===
    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    // Getter for reviews
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    // Add a review to the product
    public function addReview(Review $review): self
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews[] = $review;
            $review->setProduct($this);  // Set the product for the review
        }

        return $this;
    }

    // Remove a review from the product
    public function removeReview(Review $review): self
    {
        if ($this->reviews->removeElement($review)) {
            // Set the owning side to null (remove the product reference)
            if ($review->getProduct() === $this) {
                $review->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * Retourne le prix après réduction (si discount > 0)
     */
    public function getDiscountedPrice(): float
    {
        if ($this->discount > 0) {
            return round($this->price * (100 - $this->discount) / 100, 2);
        }
        return $this->price;
    }

    /**
     * Retourne le prix barré (ancien prix) → c’est juste le prix d’origine quand il y a une réduction
     */
    public function getOldPrice(): ?float
    {
        return $this->discount > 0 ? $this->price : null;
    }

    /**
     * Pour Twig : vrai s’il y a une promo
     */
    public function hasDiscount(): bool
    {
        return $this->discount > 0;
    }
}