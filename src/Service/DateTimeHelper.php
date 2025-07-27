<?php

// src/Service/DateTimeHelper.php
namespace App\Service;

class DateTimeHelper
{
    private string $defaultTimezone;

    public function __construct(string $defaultTimezone)
    {
        $this->defaultTimezone = $defaultTimezone;
    }

    /**
     * Converte um timestamp para um objeto DateTimeImmutable.
     *
     * @param int $timestamp O timestamp UNIX.
     * @param string|null $timezone Opcional: fuso horário para o DateTime. Se nulo, usa o padrão.
     * @return \DateTimeImmutable
     */
    public function fromTimestamp(int $timestamp, ?string $timezone = null): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($timezone ?? $this->defaultTimezone);
        // Usar DateTimeImmutable é a melhor prática
        return (new \DateTimeImmutable('@' . $timestamp))->setTimezone($tz);
    }

    /**
     * Converte um objeto DateTimeImmutable para um timestamp UNIX.
     *
     * @param \DateTimeImmutable $dateTime
     * @return int
     */
    public function toTimestamp(\DateTimeImmutable $dateTime): int
    {
        return $dateTime->getTimestamp();
    }
}