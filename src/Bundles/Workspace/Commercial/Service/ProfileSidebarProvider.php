<?php

namespace App\Bundles\Workspace\Commercial\Service;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

class ProfileSidebarProvider 
{
    public function getSidebarData(WorkspaceProfile $profile): array
    {
        return [
            'address' => $this->getAddressCardData($profile),
            'hours'   => $this->getHoursCardData($profile),
            'contact' => $this->getContactCardData($profile),
        ];
    }

    /**
     * Processa os dados de endereço (Principal e contador).
     */
    private function getAddressCardData(WorkspaceProfile $profile): ?array
    {
        $mainAddress = $profile->getMainAddress();
        if (!$mainAddress) return null;

        return [
            'main' => $mainAddress,
            'has_multiple' => $profile->getAddresses()->count() > 1,
            'count' => $profile->getAddresses()->count()
        ];
    }

    private function getHoursCardData(WorkspaceProfile $profile): ?array
    {
        $weekdayHour = $profile->getWeekdayHour();
        if (!$weekdayHour) return null;

        // Se for 24h, simplificamos direto
        if ($weekdayHour->isFullTime()) {
            return [
                'is_open' => true,
                'status_text' => 'Aberto 24h',
                'today_label' => 'Atendimento ininterrupto',
                'tomorrow_label' => '24 horas',
                'is_full_time' => true
            ];
        }

        $now = new \DateTimeImmutable();
        $todayKey = strtolower($now->format('D'));
        $tomorrowKey = strtolower(date('D', strtotime('+1 day')));

        $today = null;
        $tomorrow = null;

        foreach ($weekdayHour->getDailyHours() as $day) {
            if ($day->getWeekday()->value === $todayKey) $today = $day;
            if ($day->getWeekday()->value === $tomorrowKey) $tomorrow = $day;
        }

        // Lógica para o label de HOJE (suportando 2 turnos)
        $todayLabel = "Não há expediente";
        if ($today && $today->isBusinessOpen()) {
            $todayLabel = $today->getOpeningTime(true) . ' às ' . $today->getClosingTime(true);
            if ($today->isAdditionalTimeSaved()) {
                $todayLabel .= ' • ' . $today->getAdditionalOpeningTime(true) . ' às ' . $today->getAdditionalClosingTime(true);
            }
        }

        // Lógica para o label de AMANHÃ
        $tomorrowLabel = "Fechado";
        if ($tomorrow && $tomorrow->isBusinessOpen()) {
            $tomorrowLabel = $tomorrow->getOpeningTime(true) . ' - ' . $tomorrow->getClosingTime(true);
        }

        return [
            'is_open' => $weekdayHour->isOpenNow(),
            'status_text' => $weekdayHour->isOpenNow() ? 'Aberto agora' : 'Fechado no momento',
            'today_label' => $todayLabel,
            'tomorrow_label' => $tomorrowLabel,
            'is_full_time' => false
        ];
    }

    /**
     * Processa os canais de contato baseados na entidade Contact.
     */
    private function getContactCardData(WorkspaceProfile $profile): ?array
    {
        $contactEntity = $profile->getContact(); // Assume-se que a relação no Profile é getContact()
        if (!$contactEntity) return null;

        $contacts = [];

        // Telefone / WhatsApp
        $rawPhone = $contactEntity->getPhone(false);
        $isWhatsapp = $contactEntity->getPhoneIsWhatsapp();

        $contacts['phone'] = [
            'label' => $isWhatsapp ? 'WhatsApp Comercial' : 'Telefone',
            'value' => $contactEntity->getPhone(true), // Telefone formatado
            'link'  => $isWhatsapp ? "https://wa.me/{$rawPhone}" : "tel:{$rawPhone}",
            'icon'  => $isWhatsapp ? 'lucide:message-circle' : 'lucide:phone'
        ];

        // E-mail
        if ($contactEntity->getEmail()) {
            $contacts['email'] = [
                'label' => 'E-mail',
                'value' => $contactEntity->getEmail(),
                'link'  => "mailto:{$contactEntity->getEmail()}",
                'icon'  => 'lucide:mail'
            ];
        }

        // Instagram (Mantendo o seu slug como referência de arroba por enquanto)
/*         if ($profile->getSlug()) {
            $contacts['social'] = [
                'label' => "@{$profile->getSlug()}",
                'value' => $profile->getSlug(),
                'link'  => "https://instagram.com/{$profile->getSlug()}",
                'icon'  => 'lucide:instagram'
            ];
        } */

        return $contacts;
    }
}