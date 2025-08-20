<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Enum\Weekday;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialDailyHourRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommercialDailyHourRepository::class)]
#[ORM\Table(name: 'commercial__daily_hours')]
class CommercialDailyHour
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * @var CommercialWeekdayHour
     */
    #[ORM\ManyToOne(targetEntity: CommercialWeekdayHour::class, inversedBy: 'commercialWeekdayHour')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private CommercialWeekdayHour $commercialWeekdayHour;

    /**
     * @var Weekday
     */
    #[ORM\Column(type: 'string', enumType: Weekday::class, name: 'weekday', length: 3)]
    private Weekday $weekday;

    /**
     * @var bool
     */
    #[ORM\Column(type: "boolean", name: "isBusinessOpen")]
    private bool $isBusinessOpen = false;
    
    /**
     * @var \DateTimeInterface
     */
    #[ORM\Column(type: "time", name: "openingTime")]
    private \DateTimeInterface $openingTime;
    
    /**
     * @var \DateTimeInterface
     */
    #[ORM\Column(type: "time", name: "closingTime")]
    private \DateTimeInterface $closingTime;
    
    /**
     * @var \DateTimeInterface
     */
    #[ORM\Column(type: "time", name: "additionalOpeningTime")]
    private \DateTimeInterface $additionalOpeningTime;
    
    /**
     * @var \DateTimeInterface
     */
    #[ORM\Column(type: "time", name: "additionalClosingTime")]
    private \DateTimeInterface $additionalClosingTime;
    
    /**
     * @var bool
     */
    #[ORM\Column(type: "boolean", name: "isAdditionalTimeSaved")]
    private bool $isAdditionalTimeSaved = false;


    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Retorna o horario associado.
     * @return CommercialWeekdayHour
     */
    public function getCommercialWeekdayHour(): CommercialWeekdayHour
    {
        return $this->commercialWeekdayHour;
    }

    /**
     * Define o horario associado.
     * @param CommercialWeekdayHour $commercialWeekdayHour
     * @return self
     */
    public function setWeekdayHour(CommercialWeekdayHour $commercialWeekdayHour): self
    {
        $this->commercialWeekdayHour = $commercialWeekdayHour;
        return $this;
    }

    /**
     * Retorna o dia da semana.
     * @return Weekday
     */
    public function getWeekday(): Weekday
    {
        return $this->weekday;
    }

    /**
     * Define o dia da semana.
     * @param Weekday $weekday
     * @return self
     */
    public function setWeekday(Weekday $weekday): self
    {
        $this->weekday = $weekday;
        return $this;
    }

    /**
     * Retorna se o negócio está aberto.
     * @return bool
     */
    public function isBusinessOpen(): bool
    {
        return $this->isBusinessOpen;
    }

    /**
     * Define se o negócio está aberto.
     * @param bool $isBusinessOpen
     * @return self
     */
    public function setIsBusinessOpen(bool $isBusinessOpen): self
    {
        $this->isBusinessOpen = $isBusinessOpen;
        return $this;
    }

    /**
     * Retorna o horário de abertura.
     * @param bool $formated Se deve retornar formatado.
     * @return \DateTimeInterface|string
     */
    public function getOpeningTime(bool $formated = false): \DateTimeInterface|string
    {
        if ($formated) {
            return $this->openingTime->format('H:i');
        }
        return $this->openingTime;
    }

    /**
     * Define o horário de abertura.
     * @param \DateTimeInterface $openingTime
     * @return self
     */
    public function setOpeningTime(\DateTimeInterface $openingTime): self
    {
        $this->openingTime = $openingTime;
        return $this;
    }

    /**
     * Retorna o horário de fechamento.
     * @param bool $formated Se deve retornar formatado.
     * @return \DateTimeInterface|string
     */
    public function getClosingTime(bool $formated = false): \DateTimeInterface|string
    {
        if ($formated) {
            return $this->closingTime->format('H:i');
        }
        return $this->closingTime;
    }

    /**
     * Define o horário de fechamento.
     * @param \DateTimeInterface $closingTime
     * @return self
     */
    public function setClosingTime(\DateTimeInterface $closingTime): self
    {
        $this->closingTime = $closingTime;
        return $this;
    }

    /**
     * Retorna o horário de abertura adicional.
     * @param bool $formated Se deve retornar formatado.
     * @return \DateTimeInterface|string
     */
    public function getAdditionalOpeningTime(bool $formated = false): \DateTimeInterface|string
    {
        if ($formated) {
            return $this->additionalOpeningTime->format('H:i');
        }
        return $this->additionalOpeningTime;
    }

    /**
     * Define o horário de abertura adicional.
     * @param \DateTimeInterface $additionalOpeningTime
     * @return self
     */
    public function setAdditionalOpeningTime(\DateTimeInterface $additionalOpeningTime): self
    {
        $this->additionalOpeningTime = $additionalOpeningTime;
        return $this;
    }

    /**
     * Retorna o horário de fechamento adicional.
     * @param bool $formated Se deve retornar formatado.
     * @return \DateTimeInterface|string
     */
    public function getAdditionalClosingTime(bool $formated = false): \DateTimeInterface|string
    {
        if ($formated) {
            return $this->additionalClosingTime->format('H:i');
        }
        return $this->additionalClosingTime;
    }

    /**
     * Define o horário de fechamento adicional.
     * @param \DateTimeInterface $additionalClosingTime
     * @return self
     */
    public function setAdditionalClosingTime(\DateTimeInterface $additionalClosingTime): self
    {
        $this->additionalClosingTime = $additionalClosingTime;
        return $this;
    }

    /**
     * Retorna se o horário adicional foi salvo.
     * @return bool
     */
    public function isAdditionalTimeSaved(): bool
    {
        return $this->isAdditionalTimeSaved;
    }

    /**
     * Define se o horário adicional foi salvo.
     * @param bool $isAdditionalTimeSaved
     * @return self
     */
    public function setIsAdditionalTimeSaved(bool $isAdditionalTimeSaved): self
    {
        $this->isAdditionalTimeSaved = $isAdditionalTimeSaved;
        return $this;
    }
}