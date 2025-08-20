<?php
namespace App\Bundles\Workspace\AppBusinessBundle\DTO;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Validator\Constraints as AppAssert;
use Symfony\Component\Validator\Constraints as Assert;

#[AppAssert\CityInState]
class AddressDTO
{
    #[Assert\NotBlank(message: 'O nome do endereço é obrigatório.')]
    #[Assert\Length(
        min: 3,
        max: 25,
        minMessage: 'O nome do endereço deve ter pelo menos {{ limit }} caracteres.',
        maxMessage: 'O nome do endereço não pode ter mais de {{ limit }} caracteres.'
    )]
    #[Assert\Regex(
        pattern: "/^[a-zA-ZÀ-ú\s0-9]{3,25}$/u",
        message: 'Informe um nome de endereço válido com letras e números. O tamanho deve ser entre 3 e 25 caracteres.'
    )]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'O logradouro é obrigatório.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'O logradouro deve ter pelo menos {{ limit }} caracteres.',
        maxMessage: 'O logradouro não pode ter mais de {{ limit }} caracteres.'
    )]
    #[Assert\Regex(
        pattern: "/^[a-zA-ZÀ-ú\s0-9.'-]{3,100}$/u",
        message: 'Informe um logradouro válido com letras, números, espaços, pontos, apóstrofos e hifens. O tamanho deve ser entre 3 e 100 caracteres.'
    )]
    public ?string $street = null;

    #[Assert\Length(
        min: 1,
        max: 10,
        minMessage: 'O número deve ter pelo menos {{ limit }} caractere.',
        maxMessage: 'O número não pode ter mais de {{ limit }} caracteres.'
    )]
    #[Assert\Regex(
        pattern: "/^[0-9]{1,10}(?:[-\s]?[a-zA-Z0-9]+)?$/",
        message: 'Número inválido. Use formato como 123, 123A, 123-A, 123 A, etc.'
    )]
    public ?string $number = null;

    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'O complemento deve ter pelo menos {{ limit }} caracteres.',
        maxMessage: 'O complemento não pode ter mais de {{ limit }} caracteres.'
    )]
    #[Assert\Regex(
        pattern: "/^[a-zA-ZÀ-ú0-9\s.'-]{3,100}$/u",
        message: 'O complemento deve conter apenas letras, números, espaços, pontos, apóstrofos e hifens.'
    )]
    public ?string $complement = null;

    #[Assert\NotBlank(message: 'O bairro é obrigatório.')]
    #[Assert\Length(
        min: 2,
        max: 60,
        minMessage: 'O bairro deve ter pelo menos {{ limit }} caracteres.',
        maxMessage: 'O bairro não pode ter mais de {{ limit }} caracteres.'
    )]
    #[Assert\Regex(
        pattern: "/^[a-zA-ZÀ-ú0-9\s.'-]{2,60}$/u",
        message: 'Digite um nome de bairro válido com letras, números, espaços, pontos, apóstrofos e hifens.'
    )]
    public ?string $neighborhood = null;

    #[Assert\NotBlank(message: 'O CEP é obrigatório.')]
    #[Assert\Regex(
        pattern: "/^\d{5}-?\d{3}$/",
        message: 'O formato do CEP deve ser XXXXX-XXX.'
    )]
    public ?string $postalCode = null;

    #[Assert\Type(type: 'bool', message: 'O valor para isMainAddress deve ser booleano.')]
    public bool $isMainAddress = false;
    
    #[Assert\NotBlank(message: "Por favor, selecione um estado.")]
    #[Assert\Length(exactly: 2)]
    public ?string $state = null;

    #[Assert\NotBlank(message: "Por favor, selecione uma cidade.")]
    public ?string $city = null;

    #[Assert\NotBlank(message: 'Selecione sua posição no mapa.')]
    public ?string $coordsLat = null;

    #[Assert\NotBlank(message: 'Selecione sua posição no mapa.')]
    public ?string $coordsLng = null;

    public ?\DateTimeInterface $createdAt = null;
    public ?\DateTimeInterface $modifiedAt = null;


    /**
     * Cria um AddressDTO a partir de uma entidade CommercialAddress.
     */
    public static function fromEntity(CommercialAddress $address): self
    {
        $dto = new self();
        $dto->name = $address->getName();
        $dto->street = $address->getStreet();
        $dto->number = $address->getNumber();
        $dto->complement = $address->getComplement();
        $dto->neighborhood = $address->getNeighborhood();
        $dto->postalCode = $address->getPostalCode();
        $dto->isMainAddress = $address->isMainAddress();
        $dto->state = $address->getState();
        $dto->city = $address->getCity();
        $dto->coordsLat = $address->getCoordsLat();
        $dto->coordsLng = $address->getCoordsLng();
        // As datas de criação e modificação não são necessárias no formulário
        
        return $dto;
    }
}
