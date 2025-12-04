<?php

namespace App\Helper\Console;

use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Coleta valores dinamicamente para a criação/edição de arrays (Chave/Valor ou simples)
 * em comandos Symfony Console, com suporte a valores iniciais.
 */
class DynamicValueCollector
{
    /**
     * Coleta/Edita valores dinamicamente para o campo 'value' (array).
     * * @param SymfonyStyle $io A interface de estilo do console.
     * @param array<mixed> $initialValues Os valores atuais do Entitlement (opcional).
     * @return array<mixed> O array resultante da coleta/edição.
     */
    public static function collect(SymfonyStyle $io, array $initialValues = []): array
    {
        $values = $initialValues;
        
        $io->comment('--- Coleta/Edição de Valores (Array) ---');
        $io->text('Para finalizar a edição e salvar, digite <info>fim</info> ou <info>exit</info> na Ação.');
        $io->newLine();

        while (true) {
            // Exibir valores atuais
            self::renderCurrentValues($io, $values);

            $actions = self::buildActions($values);
            
            // Pergunta a ação
            $choice = $io->choice('Ação a tomar:', $actions, 'Adicionar Novo');

            if ($choice === 'Finalizar Edição') {
                break;
            }

            match ($choice) {
                'Adicionar Novo' => self::handleAddNew($io, $values),
                'Remover' => self::handleRemove($io, $values),
                'Limpar Tudo' => self::handleClearAll($io, $values),
                default => throw new \InvalidArgumentException('Opção inválida.'),
            };
        }
        
        $io->comment('--- Coleta de Valores Finalizada ---');
        $io->newLine();
        
        return $values;
    }

    /**
     * Constrói as opções de ação baseadas no estado atual dos valores.
     */
    private static function buildActions(array $values): array
    {
        $actions = ['Adicionar Novo', 'Finalizar Edição'];
        if (!empty($values)) {
            $actions[] = 'Remover';
            $actions[] = 'Limpar Tudo';
        }
        return $actions;
    }

    /**
     * Lógica para adicionar um novo par chave/valor ou valor simples.
     * @param array<mixed> $values O array que está sendo editado (passado por referência).
     */
    private static function handleAddNew(SymfonyStyle $io, array &$values): void
    {
        $io->text('Adicionando novo item:');
        $key = $io->ask('Chave (opcional, deixe em branco para valor simples)');
        $value = $io->ask('Valor');

        if (!$key && (!$value || $value === '')) {
            $io->warning('Chave e Valor vazios. Item não adicionado.');
            return;
        }
        
        $processedValue = self::normalizeValue($value);

        if ($key) {
            $values[$key] = $processedValue;
            $io->note(sprintf('Adicionado: <comment>%s</comment> => <comment>%s</comment>', $key, self::valueToString($processedValue)));
        } else {
            $values[] = $processedValue;
            $io->note(sprintf('Adicionado valor simples: <comment>%s</comment>', self::valueToString($processedValue)));
        }
    }
    
    /**
     * Lógica para remover um item.
     * @param array<mixed> $values O array que está sendo editado (passado por referência).
     */
    private static function handleRemove(SymfonyStyle $io, array &$values): void
    {
        if (empty($values)) {
            $io->warning('Não há itens para remover.');
            return;
        }

        $keys = array_map(function($key, $value) {
            return sprintf('[%s] %s', $key, self::valueToString($value));
        }, array_keys($values), array_values($values));

        $keyToRemove = $io->choice('Qual item remover?', $keys);
        
        // Extrai a chave real do índice escolhido
        $index = array_search($keyToRemove, $keys);
        $originalKey = array_keys($values)[$index];

        if (is_int($originalKey)) {
            // Se for um array indexado, refaz a indexação após a remoção
            unset($values[$originalKey]);
            $values = array_values($values); 
        } else {
            // Array associativo
            unset($values[$originalKey]);
        }
        
        $io->success(sprintf('Item [%s] removido.', $keyToRemove));
    }
    
    /**
     * Lógica para limpar todos os itens.
     * @param array<mixed> $values O array que está sendo editado (passado por referência).
     */
    private static function handleClearAll(SymfonyStyle $io, array &$values): void
    {
        if ($io->confirm('Tem certeza que deseja limpar todos os valores?')) {
            $values = [];
            $io->success('Todos os valores foram removidos.');
        } else {
            $io->note('Operação de limpeza cancelada.');
        }
    }

    /**
     * Exibe os valores atuais em um formato legível.
     */
    private static function renderCurrentValues(SymfonyStyle $io, array $values): void
    {
        $io->section('Valores Atuais (JSON)');
        if (empty($values)) {
            $io->note('Nenhum valor definido no momento.');
        } else {
            $io->text(json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            // Adicionando um diagrama simplificado do array para melhor visualização
            $io->text('');
        }
        $io->newLine();
    }
    
    /**
     * Converte strings que parecem números para int/float.
     */
    private static function normalizeValue(mixed $value): mixed
    {
        if (is_string($value) && is_numeric($value)) {
            return strpos($value, '.') !== false ? (float)$value : (int)$value;
        }
        return $value;
    }

    /**
     * Converte o valor para string para exibição na nota.
     */
    private static function valueToString(mixed $value): string
    {
        if (is_array($value)) {
            return json_encode($value);
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return 'null';
        }
        return (string)$value;
    }
}