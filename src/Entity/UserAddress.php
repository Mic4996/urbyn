<?php

namespace App\Entity;

use App\Contracts\EncryptedFieldInterface;
use App\Repository\UserAddressRepository;
use App\Security\Crypto\EncryptedField;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserAddressRepository::class)]
#[ORM\Table(name: 'user__addresses')]
#[ORM\HasLifecycleCallbacks]
class UserAddress implements EncryptedFieldInterface
{

    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'address', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    /**
     * Rua do endereço.
     */
    #[ORM\Column(type: 'binary', name: 'street', length: 512)]
    #[EncryptedField]
    private $street;
    
    /**
     * Número do endereço.
     */
    #[ORM\Column(type: 'binary', name: 'number', length: 512, nullable: true)]
    #[EncryptedField]
    private $number = null;
    
    /**
     * Bairro do endereço.
     */
    #[ORM\Column(type: 'binary', name: 'neighborhood', length: 512)]
    #[EncryptedField]
    private $neighborhood;
    
    /**
     * Complemento do endereço.
     */
    #[ORM\Column(type: 'binary', name: 'complement', length: 512, nullable: true)]
    #[EncryptedField]
    private $complement = null;
    
    /**
     * Cidade do endereço.
     */
    #[ORM\Column(type: 'string', name: 'city', length: 124)]
    private string $city;
    
    /**
     * Estado do endereço.
     */
    #[ORM\Column(type: 'string', name: 'state', length: 2)]
    private string $state;
    
    /**
     * Código postal do endereço.
     */
    #[ORM\Column(type: 'string', name: 'postalCode', length: 10)]
    private string $postalCode;
    
    /**
     * Cordenada de latitude do endereço.
     * 
     * @var string
     */
    #[ORM\Column(type: 'binary', name: 'coordsLat', length: 512)]
    #[EncryptedField]
    private $coordsLat;
    
    /**
     * Cordenada de longitude do endereço.
     * 
     * @var string
     */
    #[ORM\Column(type: 'binary', name: 'coordsLng', length: 512)]
    #[EncryptedField]
    private $coordsLng;
    
    #[ORM\Column(type: 'datetime', name: 'modifiedAt')]
    private \DateTimeInterface $modifiedAt;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTime();
        $this->modifiedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTime();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function setStreet(string $street): self
    {
        $this->street = $street;
        return $this;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function setNumber(?string $number): self
    {
        $this->number = $number;
        return $this;
    }

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function setNeighborhood(string $neighborhood): self
    {
        $this->neighborhood = $neighborhood;
        return $this;
    }

    public function getNeighborhood(): string
    {
        return $this->neighborhood;
    }

    public function setComplement(?string $complement): self
    {
        $this->complement = $complement;
        return $this;
    } 

    public function getComplement(): ?string
    {
        return $this->complement;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): self
    {
        $this->city = $city;
        return $this;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): self
    {
        $this->state = $state;
        return $this;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): self
    {
        $this->postalCode = $postalCode;
        return $this;
    } 

    public function setCoordsLat(string $coordsLat): self
    {
        $this->coordsLat = $coordsLat;
        return $this;
    }

    public function getCoordsLat(): string
    {
        return $this->coordsLat;
    }

    public function setCoordsLng(string $coordsLng): self
    {
        $this->coordsLng = $coordsLng;
        return $this;
    }

    public function getCoordsLng(): string
    {
        return $this->coordsLng;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getModifiedAt(): \DateTimeInterface
    {
        return $this->modifiedAt;
    }

    public function setModifiedAt(\DateTime $modifiedAt): self
    {
        $this->modifiedAt = $modifiedAt;
        return $this;
    }
    

    /**
     * Retorna o endereço formatado para exibição ao usuário.
     *
     * Este método compõe e retorna uma string formatada contendo todos os detalhes do endereço
     * do usuário de maneira legível e amigável para exibição na interface do usuário.
     *
     * @return string O endereço formatado.
     */
    public function getFormattedAddress(): string
    {
        // Obtém os detalhes do endereço
        $street = $this->getStreet(); // Método para obter a rua
        $number = $this->getNumber(); // Método para obter o número
        $complement = $this->getComplement(); // Método para obter o complemento
        $district = $this->getNeighborhood(); // Método para obter o bairro
        $city = $this->getCity(); // Método para obter a cidade
        $state = $this->getState(); // Método para obter o estado
        $postalCode = $this->getPostalCode(); // Método para obter o código postal

        // Formata o endereço
        return sprintf(
            "%s, %s%s\n%s - %s\n%s, %s",
            $street,
            $number,
            $complement ? " ($complement)" : "",
            $district,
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
