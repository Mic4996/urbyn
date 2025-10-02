<?php

namespace App\Support\Router;

use Symfony\Component\HttpFoundation\Request;

/**
 * Trait para auxiliar Value Resolvers a buscar a configuração de falha
 * (fail_route e fail_params) aninhada no Request attributes.
 * * Esta configuração é tipicamente definida no 'defaults' de uma rota, 
 * por exemplo, em '@Route' annotations ou atributos:
 * id: { fail_route: 'alguma.rota', fail_params: { 'param_a': null, 'param_b': 'valor' } }
 */
trait RouteConfigTrait
{
    /**
     * Busca a configuração de falha aninhada ao parâmetro da rota no Request.
     * * @param Request $request O objeto Request atual.
     * @param string $paramName O nome do parâmetro da rota (ex: 'id', 'item_id').
     * @return array{fail_route?: string, fail_params?: array}
     */
    protected function getFailConfig(Request $request, string $paramName): array
    {
        // A configuração é armazenada sob o prefixo '_' seguido pelo nome do parâmetro.
        // Ex: para o parâmetro 'id', a chave é '_id'.
        $config = $request->attributes->get('_' . $paramName, []);

        if (is_array($config)) {
            // Se 'fail_params' contiver valores nulos, preenche-os com o valor
            // real do atributo da Request (o que permite injetar 'commercial_handle'
            // na rota de falha dinamicamente).
            if (isset($config['fail_params']) && is_array($config['fail_params'])) {
                foreach ($config['fail_params'] as $key => $value) {
                    if ($value === null && $request->attributes->has($key)) {
                        $config['fail_params'][$key] = $request->attributes->get($key);
                    }
                }
            }
            return $config;
        }

        // Retorna um array vazio se não houver configuração específica ou se for inválida.
        return [];
    }
}
