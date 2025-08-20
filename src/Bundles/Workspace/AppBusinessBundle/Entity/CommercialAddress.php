<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommercialAccountRepository::class)]
#[ORM\Table(name: 'commercial__addresses')]
#[ORM\HasLifecycleCallbacks]
class CommercialAddress
{
    public const MAX_ADDRESSES = 2;
    
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CommercialAccount::class, inversedBy: 'addresses', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CommercialAccount $commercialAccount;

    /**
     * Nome do Enderço por exemplo: Sede da empresa, Filial 1, Filial 2, etc.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'name', length: 80)]
    private string $name;

    /**
     * Rua do endereço.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'street', length: 100)]
    private string $street;

    /**
     * Número do endereço.
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'number', length: 10, nullable: true)]
    private ?string $number = null;

    /**
     * Bairro do endereço.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'neighborhood', length: 100)]
    private string $neighborhood;

    /**
     * Complemento do endereço.
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'complement', length: 100, nullable: true)]
    private ?string $complement = null;

    /**
     * Cidade do endereço.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'city', length: 100)]
    private string $city;

    /**
     * Estado do endereço.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'state', length: 2)]
    private string $state;

    /**
     * Código postal do endereço.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'postalCode', length: 10)]
    private string $postalCode;

    /**
     * Coordenada de latitude do endereço.
     * @var string
     */
    #[ORM\Column(type: 'decimal', name: 'coordsLat', precision: 10, scale: 8)]
    private string $coordsLat;

    /**
     * Coordenada de longitude do endereço.
     * @var string
     */
    #[ORM\Column(type: 'decimal', name: 'coordsLng', precision: 10, scale: 8)]
    private string $coordsLng;

    #[ORM\Column(type: 'datetime_immutable', name: 'modifiedAt')]
    private \DateTimeImmutable $modifiedAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'createdAt')]
    private \DateTimeImmutable $createdAt;

    /**
     * Define se o endereço principal.
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'isMainAddress', options: ['default' => false])]
    private bool $isMainAddress = false;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->modifiedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    /**
     * @param CommercialAccount $commercialAccount O perfil associado ao endereço.
     * @return self
     */
    public function setCommercialAccount(CommercialAccount $commercialAccount): self
    {
        $this->commercialAccount = $commercialAccount;
        return $this;
    }

    public function getCommercialAccount(): CommercialAccount { return $this->commercialAccount; }
    public function setStreet(string $street): self { $this->street = $street; return $this; }
    public function getStreet(): string { return $this->street; }
    public function setNumber(?string $number): self { $this->number = $number; return $this; }
    public function getNumber(): ?string { return $this->number; }
    public function setNeighborhood(string $neighborhood): self { $this->neighborhood = $neighborhood; return $this; }
    public function getNeighborhood(): string { return $this->neighborhood; }
    public function setComplement(?string $complement): self { $this->complement = $complement; return $this; }
    public function getComplement(): ?string { return $this->complement; }
    public function getCity(): string { return $this->city; }
    public function setCity(string $city): self { $this->city = $city; return $this; }
    public function getState(): string { return $this->state; }
    public function setState(string $state): self { $this->state = $state; return $this; }
    public function getPostalCode(): ?string { return $this->postalCode; }
    public function setPostalCode(?string $postalCode): self { $this->postalCode = $postalCode; return $this; }
    public function setCoordsLat(string $coordsLat): self { $this->coordsLat = $coordsLat; return $this; }
    public function getCoordsLat(): string { return $this->coordsLat; }
    public function setCoordsLng(string $coordsLng): self { $this->coordsLng = $coordsLng; return $this; }
    public function getCoordsLng(): string { return $this->coordsLng; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }
    public function getModifiedAt(): \DateTimeImmutable { return $this->modifiedAt; }
    public function setModifiedAt(\DateTimeImmutable $modifiedAt): self { $this->modifiedAt = $modifiedAt; return $this; }
    public function isMainAddress(): bool { return $this->isMainAddress; }
    public function setIsMainAddress(bool $isMainAddress): self { $this->isMainAddress = $isMainAddress; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    
    /**
     * Retorna o endereço formatado para exibição ao usuário.
     * @return string O endereço formatado.
     */
    public function getFormattedAddress(): string
    {
        $street = $this->getStreet();
        $number = $this->getNumber();
        $complement = $this->getComplement();
        $neighborhood = $this->getNeighborhood();
        $city = $this->getCity();
        $state = $this->getState();
        $postalCode = $this->getPostalCode();

        return sprintf(
            "%s, %s%s\n%s - %s\n%s, %s",
            $street,
            $number,
            $complement ? " ($complement)" : "",
            $neighborhood,
            $city,
            $state,
            $postalCode
        );
    }

    /**
     * Retorna a URL para exibir o endereço em um iframe do Google Maps.
     *
     * @param int $zoom Nível de zoom do mapa.
     * @return string A URL completa para o iframe.
     */
    public function getMapEmbedUrl(int $zoom = 15): string
    {
        // Certifica-se de que as coordenadas não estão vazias
        if (empty($this->getCoordsLat()) || empty($this->getCoordsLng())) {
            // Retorna um mapa genérico ou uma string vazia se não houver coordenadas
            return '';
        }

        $lat = urlencode($this->getCoordsLat());
        $lng = urlencode($this->getCoordsLng());

        // Retorna a URL do Maps com as coordenadas e zoom
        return "https://maps.google.com/maps?q={$lat},{$lng}&z={$zoom}&output=embed";
    }
}
