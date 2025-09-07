<?php

namespace App\Bundles\SupportBundle\Service;

class MessageModerationService
{
    /**
     * Palavras proibidas (pode ser movida para banco de dados ou arquivo externo).
     * Inclui variações comuns.
     */
    private array $forbiddenWords = [
        'merda', 'bosta',
        'caralho', 'cú', 'cu',
        'puta', 'puto', 'putinha',
        'pqp', 'fdp', 'desgraçado', 'desgraçada',
        'idiota', 'imbecil', 'burro', 'burra',
        'otário', 'otaria', 'corno', 'cornuda',
        'vagabunda', 'vagabundo',
        'porra', 'buceta', 'xoxota', 'piroca', 'pau',
        'pica', 'rola', 'bucetao', 'xoxotao', 'putao', 'arrombado', 'arrombada',
        'viado', 'viada', 'gay', 'sapatão', 'bichona',
        'foder', 'fodeu', 'fodase', 'foda-se', 'foda',
        'punheta', 'punheteiro', 'punheteira',
        'broxa', 'broxar',
        'cuzao', 'cuzão', 'cuzona',
        'merdao', 'merdão',
        'boquete', 'chupada', 'mamada',
        'escroto', 'escrota',
        'retardado', 'retardada',
        'mongol', 'mongoloide',
        'filho da puta', 'filha da puta',
        'vai se foder', 'vai tomar no cu',
        'puta que pariu', 'pqpp',
        'caralho a quatro', 'puta merda',
        'cacete', 'porra nenhuma',
        'cu pra caralho', 'cuzao do caralho',
        'fudido', 'fudida',
        'corninho', 'corninha',
        'puto da vida', 'puta da vida',
        'viadinho', 'sapatãozinha',
        'bichinha', 'bichona',
        'arrombadao', 'arrombadaço',
        'merdinha', 'bostinha',
        'cuzinho', 'cusinho',
        'bucetinha', 'xoxotinha',
        'piroquinha', 'paunocu',
        'picanha',
        'chupetinha', 'mamadinha',
        'escrotinho', 'escrotinha',
        'retardadinho', 'retardadinha',
        'mongolzinho', 'mongolzinha',
        'foda-se', 'foda se',
        'vai se foder', 'vai se fuder',
        'tomar no cu', 'tomar no cú',
        'enfiar no cu', 
    ];

    /**
     * Modera o conteúdo da mensagem.
     *
     * @param string $content
     * @return array<string, mixed>
     */
    public function moderate(string $content): array
    {
        $flagged = false;
        $reasons = [];

        $originalContent = $content;

        // Normalizar para minúsculo e sem acento
        $normalizedContent = $this->normalizeText($content);

        // Filtragem de palavrões
        foreach ($this->forbiddenWords as $word) {
            if (str_contains($normalizedContent, $this->normalizeText($word))) {
                $pattern = '/' . preg_quote($word, '/') . '/i';
                $content = preg_replace_callback($pattern, function ($matches) {
                    return str_repeat('*', mb_strlen($matches[0], 'UTF-8'));
                }, $content);

                $flagged = true;
                $reasons[] = 'Profanidade detectada';
            }
        }

        // Spam básico: repetição exagerada de caracteres
        if (preg_match('/(.)\1{4,}/u', $originalContent)) {
            $flagged = true;
            $reasons[] = 'Repetição de caracteres';
        }

        // Transformação de e-mails em links
        $content = preg_replace_callback(
            '/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i',
            function ($matches) use (&$flagged, &$reasons) {
                $flagged = true;
                $reasons[] = 'Email detectado';
                return '<a href="mailto:' . $matches[0] . '">' . $matches[0] . '</a>';
            },
            $content
        );

        // Transformação de números de telefone brasileiros em links
        $content = preg_replace_callback(
            '/\b(?:\+?55\s?)?(?:\(?\d{2}\)?\s?)?\d{4,5}[-\s]?\d{4}\b/',
            function ($matches) use (&$flagged, &$reasons) {
                $phone = preg_replace('/\D+/', '', $matches[0]); // só números
                if (strlen($phone) < 8) {
                    return $matches[0]; // ignora falsos positivos
                }
                $flagged = true;
                $reasons[] = 'Telefone detectado';
                return '<a href="tel:' . $phone . '">' . $matches[0] . '</a>';
            },
            $content
        );

        // Links suspeitos (URLs externas)
        if (preg_match('/https?:\/\/[^\s]+/i', $originalContent)) {
            $flagged = true;
            $reasons[] = 'Link detectado';
        }

        return [
            'content' => $content,
            'isFlagged' => $flagged,
            'reason' => $reasons ? implode(', ', array_unique($reasons)) : null,
        ];
    }

    /**
     * Normaliza o texto para comparação (sem acentos e minúsculo).
     */
    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[áàâãä]/u', 'a', $text);
        $text = preg_replace('/[éèêë]/u', 'e', $text);
        $text = preg_replace('/[íìîï]/u', 'i', $text);
        $text = preg_replace('/[óòôõö]/u', 'o', $text);
        $text = preg_replace('/[úùûü]/u', 'u', $text);
        $text = preg_replace('/ç/u', 'c', $text);
        return $text;
    }
}
