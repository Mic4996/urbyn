<?php

namespace App\Entity\Abstracts\Traits;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Entity\OrderChangeLog;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

trait OrderPaymentTrait
{
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: Payment::class, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    protected Collection $payments;

    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderChangeLog::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['changedAt' => 'DESC'])]
    private Collection $changeLogs;

    protected function initializeOrderPayments(): void
    {
        $this->changeLogs = new ArrayCollection();
        $this->payments = new ArrayCollection();
    }

    public function getPayments(): Collection { return $this->payments; }
    public function getPayment(): ?Payment { return $this->payments->first() ?: null; }
    
    public function addPayment(Payment $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments->add($payment);
            $payment->setOrder($this); 
        }
        return $this;
    }

    public function hasApprovedPayment(): bool
    {
        foreach ($this->payments as $payment) {
            if ($payment->isPaid()) return true;
        }
        return false;
    }

    public function getChangeLogs(): Collection { return $this->changeLogs; }
    public function addChangeLog(OrderChangeLog $changeLog): self
    {
        if (!$this->changeLogs->contains($changeLog)) {
            $this->changeLogs->add($changeLog);
            $changeLog->setOrder($this);
        }
        return $this;
    }
}