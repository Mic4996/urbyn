<?php

namespace App\Service;

use App\Entity\ShortUrl;
use Doctrine\ORM\EntityManagerInterface;

class ShortUrlService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function create(string $url, int $daysToExpire = 7): string
    {
        $shortCode = $this->generateUniqueCode();

        $shortUrl = new ShortUrl();
        $shortUrl->setOriginalUrl($url);
        $shortUrl->setShortCode($shortCode);
        $shortUrl->setExpiresAt(new \DateTimeImmutable("+$daysToExpire days"));

        $this->em->persist($shortUrl);
        $this->em->flush();

        return $shortCode;
    }

    private function generateUniqueCode(int $length = 7): string
    {
        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }

        // Verifica se já existe no banco
        $exists = $this->em->getRepository(ShortUrl::class)->findOneBy(['shortCode' => $code]);
        
        return $exists ? $this->generateUniqueCode($length) : $code;
    }
}