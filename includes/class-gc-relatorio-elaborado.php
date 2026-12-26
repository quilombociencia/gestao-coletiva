<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Relatórios para prestar contas e planejar. Cada um é uma lista de blocos (resumo, gráfico,
 * tabela ou texto), que esta classe mostra na tela e GC_Pdf põe no papel: o conteúdo é o mesmo.
 */
class GC_Relatorio_Elaborado {
    
    /** Mais que isso não cabe em um relatório: a lista completa sai no CSV */
    const MAXIMO_LINHAS = 1500;
    
    public static function tipos() {
        return array(
            'prestacao' => __('Prestação de contas', 'gestao-coletiva'),
            'previsao' => __('Previsão', 'gestao-coletiva'),
            'consolidado' => __('Todos os fundos', 'gestao-coletiva'),
            'patrimonio' => __('Patrimônio', 'gestao-coletiva')
        );
    }
    
    /**
     * @param string $inicio Primeiro dia, AAAA-MM-DD
     * @param string $fim Último dia
     * @return array|WP_Error Só o que a pessoa conectada pode ver
     */
    public static function gerar($tipo, $inicio, $fim, $projeto_id) {
        if (!isset(self::tipos()[$tipo])) {
            return new WP_Error('invalid_type', 'Relatório inválido');
        }
        
        // Uma recorrência não tem fim: a previsão para em cinco anos
        $limite = wp_date('Y-m-d', strtotime(max($inicio, current_time('Y-m-d')) . ' +5 years'));
        $fim = min($fim, $limite);
        
        $relatorio = array(
            'tipo' => $tipo,
            'titulo' => self::tipos()[$tipo],
            'inicio' => $inicio,
            'fim' => $fim,
            'fundo' => get_bloginfo('name'),
            'slug' => 'fundos'
        );
        
        if ($tipo === 'consolidado') {
            return $relatorio + array('blocos' => self::consolidado($inicio, $fim));
        }
        
        $projeto = GC_Projeto::se_puder_ver(GC_Projeto::get_by_id((int) $projeto_id));
        if (!$projeto) {
            return new WP_Error('permission_denied', 'Projeto não encontrado');
        }
        
        $relatorio['fundo'] = $projeto->nome;
        $relatorio['slug'] = $projeto->slug;
        $relatorio['blocos'] = self::$tipo($inicio, $fim, (int) $projeto->id);
        return $relatorio;
    }
    
    public static function url_pdf($tipo, $inicio, $fim, $projeto_id = 0) {
        return add_query_arg(array(
            'action' => 'gc_relatorio_pdf',
            'tipo' => $tipo,
            'projeto_id' => (int) $projeto_id,
            'inicio' => $inicio,
            'fim' => $fim
        ), admin_url('admin-ajax.php'));
    }
    
    // ==================== PRESTAÇÃO DE CONTAS ====================
    
    private static function prestacao($inicio, $fim, $projeto_id) {
        $dados = GC_Relatorio::gerar_relatorio_periodo("$inicio 00:00:00", "$fim 23:59:59", $projeto_id);
        $realizados = array_values(array_filter($dados['lancamentos'], function($lancamento) {
            return in_array($lancamento->estado, GC_Lancamento::REALIZADOS, true);
        }));
        
        $blocos = array(array('tipo' => 'resumo', 'itens' => array(
            array(__('Saldo no início', 'gestao-coletiva'), $dados['saldo_inicial']),
            array(__('Receitas', 'gestao-coletiva'), $dados['movimentacao']['receitas']),
            array(__('Despesas', 'gestao-coletiva'), $dados['movimentacao']['despesas']),
            array(__('Saldo no fim', 'gestao-coletiva'), $dados['saldo_final'])
        )));
        
        $meses = self::por_mes($realizados, array(), $dados['saldo_inicial']);
        if (count($meses) > 1) {
            $blocos[] = array(
                'tipo' => 'grafico',
                'titulo' => __('Receitas e despesas por mês', 'gestao-coletiva'),
                'svg' => self::grafico_barras($meses)
            );
        }
        
        $blocos[] = self::tabela(__('Movimentação por mês', 'gestao-coletiva'), array(
            array(__('Mês', 'gestao-coletiva'), 24, 'L'),
            array(__('Receitas', 'gestao-coletiva'), 19, 'R'),
            array(__('Despesas', 'gestao-coletiva'), 19, 'R'),
            array(__('Resultado', 'gestao-coletiva'), 19, 'R'),
            array(__('Saldo ao fim', 'gestao-coletiva'), 19, 'R')
        ), array_map(function($mes) {
            return array($mes['nome'], self::reais($mes['receitas']), self::reais($mes['despesas']),
                self::reais($mes['receitas'] - $mes['despesas']), self::reais($mes['saldo']));
        }, $meses));
        
        foreach (array('receita' => __('Receitas por forma', 'gestao-coletiva'), 'despesa' => __('Despesas por forma', 'gestao-coletiva')) as $tipo => $titulo) {
            $blocos[] = self::por_forma($titulo, $realizados, $tipo);
        }
        
        $comparacao = self::estimado_e_pago($realizados);
        if ($comparacao) {
            $blocos[] = $comparacao;
        }
        
        $contestacoes = self::contestacoes($inicio, $fim, $projeto_id);
        if ($contestacoes) {
            $blocos[] = $contestacoes;
        }
        
        $patrimonio = GC_Recursos::evolucao(GC_Recurso::donos_do_fundo(GC_Projeto::get_by_id($projeto_id)), $inicio, $fim);
        if ($patrimonio) {
            $blocos[] = $patrimonio;
        }
        
        $sem_comprovante = count(array_filter($realizados, array('GC_Lancamento', 'falta_comprovante')));
        $blocos[] = self::tabela(__('Lançamentos realizados', 'gestao-coletiva'), array(
            array(__('Data', 'gestao-coletiva'), 10, 'L'),
            array(__('Número', 'gestao-coletiva'), 14, 'L'),
            array(__('Descrição', 'gestao-coletiva'), 28, 'L'),
            array(__('Forma', 'gestao-coletiva'), 12, 'L'),
            array(__('Quem lançou', 'gestao-coletiva'), 14, 'L'),
            array(__('Receita', 'gestao-coletiva'), 11, 'R'),
            array(__('Despesa', 'gestao-coletiva'), 11, 'R')
        ), array_map(function($lancamento) {
            return array(
                mysql2date('d/m/Y', $lancamento->data_criacao),
                $lancamento->numero_unico,
                $lancamento->descricao_curta . (GC_Lancamento::falta_comprovante($lancamento) ? ' (' . __('sem comprovante', 'gestao-coletiva') . ')' : ''),
                GC_Lancamento::texto_recorrencia($lancamento),
                self::nome_publico($lancamento),
                $lancamento->tipo === 'receita' ? self::reais($lancamento->valor) : '',
                $lancamento->tipo === 'despesa' ? self::reais($lancamento->valor) : ''
            );
        }, $realizados), array(
            __('Total', 'gestao-coletiva'), '', '', '', '',
            self::reais($dados['movimentacao']['receitas']),
            self::reais($dados['movimentacao']['despesas'])
        ), $sem_comprovante ? sprintf(
            _n('%d despesa não tem comprovante anexado.', '%d despesas não têm comprovante anexado.', $sem_comprovante, 'gestao-coletiva'),
            $sem_comprovante
        ) : '');
        
        return $blocos;
    }
    
    private static function por_forma($titulo, $lancamentos, $tipo) {
        $formas = array(
            'recorrente' => $tipo === 'receita' ? __('Compromissos recorrentes', 'gestao-coletiva') : __('Pagamentos recorrentes', 'gestao-coletiva'),
            'parcelado' => __('Parcelamentos', 'gestao-coletiva'),
            'coletivo' => __('Contribuições feitas pela página de outros projetos', 'gestao-coletiva'),
            'unico' => $tipo === 'receita' ? __('Contribuições únicas', 'gestao-coletiva') : __('Pagamentos únicos', 'gestao-coletiva')
        );
        
        $grupos = array();
        $total = 0.0;
        foreach ($lancamentos as $lancamento) {
            if ($lancamento->tipo !== $tipo) {
                continue;
            }
            $forma = $lancamento->recorrencia !== 'unica' ? 'recorrente'
                : ($lancamento->parcelas > 1 ? 'parcelado' : ($lancamento->projeto_origem_id ? 'coletivo' : 'unico'));
            $grupos[$forma] = $grupos[$forma] ?? array(0, 0.0);
            $grupos[$forma][0]++;
            $grupos[$forma][1] += (float) $lancamento->valor;
            $total += (float) $lancamento->valor;
        }
        
        $linhas = array();
        foreach ($formas as $forma => $nome) {
            if (isset($grupos[$forma])) {
                $linhas[] = array($nome, (string) $grupos[$forma][0], self::reais($grupos[$forma][1]),
                    number_format($grupos[$forma][1] / $total * 100, 1, ',', '.') . '%');
            }
        }
        
        return self::tabela($titulo, array(
            array(__('Forma', 'gestao-coletiva'), 46, 'L'),
            array(__('Lançamentos', 'gestao-coletiva'), 16, 'R'),
            array(__('Valor', 'gestao-coletiva'), 22, 'R'),
            array(__('Parte do total', 'gestao-coletiva'), 16, 'R')
        ), $linhas);
    }
    
    /** O que se esperava de cada pagamento recorrente e o que foi pago */
    private static function estimado_e_pago($lancamentos) {
        $linhas = array();
        $esperado = $pago = 0.0;
        foreach ($lancamentos as $lancamento) {
            if ($lancamento->tipo !== 'despesa' || $lancamento->recorrencia === 'unica' || $lancamento->valor_previsto === null) {
                continue;
            }
            
            $valor = (float) $lancamento->valor;
            $previsto = (float) $lancamento->valor_previsto;
            $minimo = (float) ($lancamento->valor_minimo ?? $previsto);
            $maximo = (float) ($lancamento->valor_maximo ?? $previsto);
            $linhas[] = array(
                mysql2date('d/m/Y', $lancamento->data_criacao),
                $lancamento->descricao_curta,
                self::reais($previsto),
                GC_Relatorio::texto_variacao($minimo, $maximo) ?: __('Valor fixo', 'gestao-coletiva'),
                self::reais($valor),
                self::reais($valor - $previsto),
                $valor > $maximo ? __('Acima', 'gestao-coletiva') : ($valor < $minimo ? __('Abaixo', 'gestao-coletiva') : __('Dentro', 'gestao-coletiva'))
            );
            $esperado += $previsto;
            $pago += $valor;
        }
        
        return $linhas ? self::tabela(__('Despesas recorrentes: estimado e pago', 'gestao-coletiva'), array(
            array(__('Data', 'gestao-coletiva'), 11, 'L'),
            array(__('Descrição', 'gestao-coletiva'), 25, 'L'),
            array(__('Esperado', 'gestao-coletiva'), 12, 'R'),
            array(__('Estimativa', 'gestao-coletiva'), 18, 'R'),
            array(__('Pago', 'gestao-coletiva'), 12, 'R'),
            array(__('Diferença', 'gestao-coletiva'), 12, 'R'),
            array(__('Situação', 'gestao-coletiva'), 10, 'L')
        ), $linhas, array(__('Total', 'gestao-coletiva'), '', self::reais($esperado), '', self::reais($pago), self::reais($pago - $esperado), '')) : null;
    }
    
    private static function contestacoes($inicio, $fim, $projeto_id) {
        global $wpdb;
        
        $nomes = array(
            'pendente' => __('Aguardando resposta', 'gestao-coletiva'),
            'respondida' => __('Respondida, em análise', 'gestao-coletiva'),
            'aceita' => __('Resposta aceita', 'gestao-coletiva'),
            'rejeitada' => __('Resposta rejeitada', 'gestao-coletiva'),
            'em_disputa' => __('Em disputa', 'gestao-coletiva'),
            'votacao_aberta' => __('Em votação', 'gestao-coletiva'),
            'disputa_finalizada' => __('Decidida pela comunidade', 'gestao-coletiva'),
            'expirada' => __('Expirada', 'gestao-coletiva')
        );
        $linhas = array();
        foreach ($wpdb->get_results($wpdb->prepare(
            "SELECT c.estado, COUNT(*) AS total FROM {$wpdb->prefix}gc_contestacoes c
             JOIN {$wpdb->prefix}gc_lancamentos l ON l.id = c.lancamento_id
             WHERE l.projeto_id = %d AND c.data_criacao BETWEEN %s AND %s
             GROUP BY c.estado ORDER BY total DESC",
            $projeto_id, "$inicio 00:00:00", "$fim 23:59:59"
        )) as $grupo) {
            $linhas[] = array($nomes[$grupo->estado] ?? $grupo->estado, $grupo->total);
        }
        
        return $linhas ? self::tabela(__('Contestações abertas no período', 'gestao-coletiva'), array(
            array(__('Situação', 'gestao-coletiva'), 75, 'L'),
            array(__('Quantidade', 'gestao-coletiva'), 25, 'R')
        ), $linhas) : null;
    }
    
    // ==================== PREVISÃO ====================
    
    private static function previsao($inicio, $fim, $projeto_id) {
        $dados = GC_Relatorio::gerar_relatorio_previsao("$inicio 00:00:00", "$fim 23:59:59", $projeto_id);
        $prevista = $dados['movimentacao_prevista'];
        $previstos = $dados['lancamentos_previstos'];
        usort($previstos, function($a, $b) {
            return strcmp($a->data_criacao, $b->data_criacao);
        });
        $meses = self::por_mes($dados['lancamentos_realizados'], $previstos, $dados['saldo_inicial']);
        
        $blocos = array(array('tipo' => 'resumo', 'itens' => array(
            array(__('Saldo já realizado', 'gestao-coletiva'), $dados['saldo_realizado']),
            array(__('Receitas previstas', 'gestao-coletiva'), $prevista['receitas']),
            array(__('Despesas previstas', 'gestao-coletiva'), $prevista['despesas'], GC_Relatorio::texto_variacao($prevista['despesas_minimo'], $prevista['despesas_maximo'])),
            array(__('Saldo previsto', 'gestao-coletiva'), $dados['saldo_previsto'], GC_Relatorio::texto_variacao($dados['saldo_previsto_minimo'], $dados['saldo_previsto_maximo']))
        )));
        
        $aviso = self::aviso_de_falta($meses);
        if ($aviso) {
            $blocos[] = array('tipo' => 'aviso', 'texto' => $aviso);
        }
        
        if (count($meses) > 1) {
            $blocos[] = array(
                'tipo' => 'grafico',
                'titulo' => __('Saldo ao fim de cada mês', 'gestao-coletiva'),
                'svg' => self::grafico_saldo($meses)
            );
        }
        
        $blocos[] = self::tabela(__('Previsão por mês', 'gestao-coletiva'), array(
            array(__('Mês', 'gestao-coletiva'), 13, 'L'),
            array(__('Receitas', 'gestao-coletiva'), 12, 'R'),
            array(__('Despesas: mínimo', 'gestao-coletiva'), 12.5, 'R'),
            array(__('Esperado', 'gestao-coletiva'), 12.5, 'R'),
            array(__('Máximo', 'gestao-coletiva'), 12.5, 'R'),
            array(__('Saldo: pior caso', 'gestao-coletiva'), 12.5, 'R'),
            array(__('Esperado', 'gestao-coletiva'), 12.5, 'R'),
            array(__('Melhor caso', 'gestao-coletiva'), 12.5, 'R')
        ), array_map(function($mes) {
            return array_merge(array($mes['nome']), array_map(array(__CLASS__, 'reais'), array(
                $mes['receitas'], $mes['despesas_minimo'], $mes['despesas'], $mes['despesas_maximo'],
                $mes['saldo_minimo'], $mes['saldo'], $mes['saldo_maximo']
            )));
        }, $meses), null, __('Soma o que já foi realizado e o que está previsto. No pior caso, as despesas estimadas chegam ao máximo; no melhor, ficam no mínimo.', 'gestao-coletiva'));
        
        $blocos = array_merge($blocos, self::nao_confirmados($dados));
        $blocos[] = self::recorrentes($projeto_id);
        $blocos[] = self::parcelamentos($projeto_id);
        
        $blocos[] = self::tabela(__('Lançamentos previstos', 'gestao-coletiva'), array(
            array(__('Data', 'gestao-coletiva'), 11, 'L'),
            array(__('Descrição', 'gestao-coletiva'), 32, 'L'),
            array(__('Forma', 'gestao-coletiva'), 14, 'L'),
            array(__('Receita', 'gestao-coletiva'), 12, 'R'),
            array(__('Despesa', 'gestao-coletiva'), 12, 'R'),
            array(__('Estimativa', 'gestao-coletiva'), 19, 'R')
        ), array_map(function($lancamento) {
            return array(
                mysql2date('d/m/Y', $lancamento->data_criacao),
                $lancamento->descricao_curta,
                GC_Lancamento::texto_recorrencia($lancamento),
                $lancamento->tipo === 'receita' ? self::reais($lancamento->valor) : '',
                $lancamento->tipo === 'despesa' ? self::reais($lancamento->valor) : '',
                GC_Lancamento::texto_faixa($lancamento)
            );
        }, $previstos), array(
            __('Total', 'gestao-coletiva'), '', '', self::reais($prevista['receitas']), self::reais($prevista['despesas']),
            GC_Relatorio::texto_variacao($prevista['despesas_minimo'], $prevista['despesas_maximo'])
        ));
        
        return $blocos;
    }
    
    /**
     * O que se esperava e o que aconteceu, até o mês atual, e os previstos que expiraram
     *
     * @param array $dados De GC_Relatorio::gerar_relatorio_previsao
     */
    public static function nao_confirmados($dados) {
        $hoje = current_time('Y-m-d');
        if (substr($dados['periodo']['inicio'], 0, 10) > $hoje) {
            return array();
        }
        
        $meses = array();
        foreach (array('realizado' => 'lancamentos_realizados', 'previsto' => 'lancamentos_previstos', 'nao_confirmado' => 'nao_confirmados') as $situacao => $lista) {
            foreach ($dados[$lista] as $lancamento) {
                $mes = substr($lancamento->data_criacao, 0, 7);
                if ($mes <= substr($hoje, 0, 7)) {
                    $meses[$mes][$lancamento->tipo][$situacao] = ($meses[$mes][$lancamento->tipo][$situacao] ?? 0.0) + (float) $lancamento->valor;
                }
            }
        }
        ksort($meses);
        
        $linhas = array();
        $total = array_fill(0, 6, 0.0);
        foreach ($meses as $mes => $tipos) {
            $valores = array();
            foreach (array('receita', 'despesa') as $tipo) {
                $partes = $tipos[$tipo] ?? array();
                array_push($valores, array_sum($partes), $partes['realizado'] ?? 0.0, $partes['nao_confirmado'] ?? 0.0);
            }
            foreach ($valores as $i => $valor) {
                $total[$i] += $valor;
            }
            $linhas[] = array_merge(array(mysql2date('M/Y', "$mes-01")), array_map(array(__CLASS__, 'reais'), $valores));
        }
        
        $soma = GC_Relatorio::somar_lancamentos($dados['nao_confirmados']);
        return array(
            self::tabela(__('Esperado e realizado', 'gestao-coletiva'), array(
                array(__('Mês', 'gestao-coletiva'), 13, 'L'),
                array(__('Receitas esperadas', 'gestao-coletiva'), 14.5, 'R'),
                array(__('Realizadas', 'gestao-coletiva'), 14.5, 'R'),
                array(__('Não confirmadas', 'gestao-coletiva'), 14.5, 'R'),
                array(__('Despesas esperadas', 'gestao-coletiva'), 14.5, 'R'),
                array(__('Realizadas', 'gestao-coletiva'), 14.5, 'R'),
                array(__('Não confirmadas', 'gestao-coletiva'), 14.5, 'R')
            ), $linhas, array_merge(array(__('Total', 'gestao-coletiva')), array_map(array(__CLASS__, 'reais'), $total)),
            __('Até o mês atual. O esperado soma o realizado, o que ainda está previsto e o que não se confirmou.', 'gestao-coletiva')),
            self::tabela(__('Previstos e não confirmados', 'gestao-coletiva'), array(
                array(__('Data', 'gestao-coletiva'), 13, 'L'),
                array(__('Descrição', 'gestao-coletiva'), 41, 'L'),
                array(__('Forma', 'gestao-coletiva'), 16, 'L'),
                array(__('Receita', 'gestao-coletiva'), 15, 'R'),
                array(__('Despesa', 'gestao-coletiva'), 15, 'R')
            ), array_map(function($lancamento) {
                return array(
                    mysql2date('d/m/Y', $lancamento->data_criacao),
                    $lancamento->descricao_curta,
                    GC_Lancamento::texto_recorrencia($lancamento),
                    $lancamento->tipo === 'receita' ? self::reais($lancamento->valor) : '',
                    $lancamento->tipo === 'despesa' ? self::reais($lancamento->valor) : ''
                );
            }, $dados['nao_confirmados']), array(__('Total', 'gestao-coletiva'), '', '', self::reais($soma['receitas']), self::reais($soma['despesas'])),
            __('Lançamentos que expiraram sem confirmação. Não entram nos saldos.', 'gestao-coletiva'))
        );
    }
    
    /** Em que mês o dinheiro pode faltar */
    private static function aviso_de_falta($meses) {
        foreach (array(
            'saldo' => __('Com os valores esperados, o saldo fica negativo em %s.', 'gestao-coletiva'),
            'saldo_minimo' => __('Se as despesas chegarem ao máximo estimado, o saldo fica negativo em %s.', 'gestao-coletiva')
        ) as $saldo => $frase) {
            foreach ($meses as $mes) {
                if ($mes[$saldo] < 0) {
                    return sprintf($frase, $mes['nome']);
                }
            }
        }
        
        return '';
    }
    
    /** Compromissos sem data para terminar, das duas direções, e quanto pesam por mês */
    private static function recorrentes($projeto_id) {
        global $wpdb;
        
        $linhas = array();
        $por_mes = array('receita' => array(0.0, 0.0, 0.0), 'despesa' => array(0.0, 0.0, 0.0));
        foreach ($wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}gc_lancamentos
             WHERE projeto_id = %d AND recorrencia != 'unica' AND recorrencia_ativa = 1 AND lancamento_pai_id IS NULL
             ORDER BY tipo ASC, data_proxima_recorrencia ASC",
            $projeto_id
        )) as $serie) {
            $estimativa = GC_Lancamento::estimativa_da_serie($serie);
            $esperado = $estimativa['valor_previsto'];
            $minimo = $estimativa['valor_minimo'] ?? $esperado;
            $maximo = $estimativa['valor_maximo'] ?? $esperado;
            
            foreach (array($minimo, $esperado, $maximo) as $i => $valor) {
                $por_mes[$serie->tipo][$i] += $valor / GC_Lancamento::INTERVALOS[$serie->recorrencia];
            }
            $linhas[] = array(
                $estimativa['descricao_curta'],
                $serie->tipo === 'receita' ? __('Receita', 'gestao-coletiva') : __('Despesa', 'gestao-coletiva'),
                GC_Lancamento::texto_recorrencia($serie),
                $serie->data_proxima_recorrencia ? mysql2date('d/m/Y', $serie->data_proxima_recorrencia) : '',
                self::reais($esperado),
                GC_Relatorio::texto_variacao($minimo, $maximo) ?: __('Valor fixo', 'gestao-coletiva')
            );
        }
        
        $variacao = GC_Relatorio::texto_variacao($por_mes['despesa'][0], $por_mes['despesa'][2]);
        return self::tabela(__('Compromissos recorrentes', 'gestao-coletiva'), array(
            array(__('Descrição', 'gestao-coletiva'), 32, 'L'),
            array(__('Tipo', 'gestao-coletiva'), 11, 'L'),
            array(__('Frequência', 'gestao-coletiva'), 13, 'L'),
            array(__('Próximo', 'gestao-coletiva'), 12, 'L'),
            array(__('Esperado', 'gestao-coletiva'), 13, 'R'),
            array(__('Estimativa', 'gestao-coletiva'), 19, 'R')
        ), $linhas, null, $linhas ? sprintf(
            __('Em média, por mês: %1$s de receitas e %2$s de despesas%3$s.', 'gestao-coletiva'),
            self::reais($por_mes['receita'][1]),
            self::reais($por_mes['despesa'][1]),
            $variacao ? " ($variacao)" : ''
        ) : '');
    }
    
    private static function parcelamentos($projeto_id) {
        global $wpdb;
        
        $linhas = array();
        $total = 0.0;
        foreach ($wpdb->get_results($wpdb->prepare(
            "SELECT COALESCE(lancamento_pai_id, id) AS serie, MIN(descricao_curta) AS descricao, MAX(parcelas) AS parcelas,
                    SUM(estado = 'previsto') AS faltam, SUM(IF(estado = 'previsto', valor, 0)) AS valor,
                    SUM(estado IN ('" . implode("','", GC_Lancamento::REALIZADOS) . "')) AS pagas,
                    MIN(IF(estado = 'previsto', data_criacao, NULL)) AS proxima, MAX(IF(estado = 'previsto', data_criacao, NULL)) AS ultima
             FROM {$wpdb->prefix}gc_lancamentos WHERE projeto_id = %d AND parcelas > 1
             GROUP BY serie HAVING faltam > 0 ORDER BY proxima ASC",
            $projeto_id
        )) as $serie) {
            $linhas[] = array(
                preg_replace('/ \(parcela \d+ de \d+\)$/', '', $serie->descricao),
                sprintf(__('%1$d de %2$d', 'gestao-coletiva'), $serie->pagas, $serie->parcelas),
                $serie->faltam,
                mysql2date('d/m/Y', $serie->proxima),
                mysql2date('d/m/Y', $serie->ultima),
                self::reais($serie->valor)
            );
            $total += (float) $serie->valor;
        }
        
        return self::tabela(__('Parcelamentos em aberto', 'gestao-coletiva'), array(
            array(__('Descrição', 'gestao-coletiva'), 36, 'L'),
            array(__('Pagas', 'gestao-coletiva'), 11, 'L'),
            array(__('Previstas', 'gestao-coletiva'), 11, 'L'),
            array(__('Próxima', 'gestao-coletiva'), 13, 'L'),
            array(__('Última', 'gestao-coletiva'), 13, 'L'),
            array(__('Falta pagar', 'gestao-coletiva'), 16, 'R')
        ), $linhas, $linhas ? array(__('Total', 'gestao-coletiva'), '', '', '', '', self::reais($total)) : null);
    }
    
    // ==================== TODOS OS FUNDOS ====================
    
    private static function consolidado($inicio, $fim) {
        $linhas = array();
        $total = array_fill(0, 8, 0.0);
        foreach (GC_Projeto::get_all() as $projeto) {
            if (!GC_Permissao::pode('ver', $projeto->id)) {
                continue;
            }
            
            $dados = GC_Relatorio::gerar_relatorio_previsao("$inicio 00:00:00", "$fim 23:59:59", (int) $projeto->id);
            $prevista = $dados['movimentacao_prevista'];
            $valores = array($dados['saldo_inicial'], $dados['movimentacao_realizada']['receitas'], $dados['movimentacao_realizada']['despesas'],
                $dados['saldo_realizado'], $prevista['receitas'], $prevista['despesas_minimo'], $prevista['despesas_maximo'], $dados['saldo_previsto']);
            foreach ($valores as $i => $valor) {
                $total[$i] += $valor;
            }
            $linhas[] = array_merge(array($projeto->nome), self::linha_do_fundo($valores));
        }
        
        $patrimonio = GC_Recursos::evolucao(array_keys(GC_Recursos::donos_visiveis()), $inicio, $fim);
        return array_merge(array(
            array('tipo' => 'resumo', 'itens' => array(
                array(__('Saldo no início', 'gestao-coletiva'), $total[0]),
                array(__('Receitas', 'gestao-coletiva'), $total[1]),
                array(__('Despesas', 'gestao-coletiva'), $total[2]),
                array(__('Saldo realizado', 'gestao-coletiva'), $total[3])
            )),
            self::tabela(__('Fundos', 'gestao-coletiva'), array(
                array(__('Fundo', 'gestao-coletiva'), 21, 'L'),
                array(__('Saldo no início', 'gestao-coletiva'), 11, 'R'),
                array(__('Receitas', 'gestao-coletiva'), 11, 'R'),
                array(__('Despesas', 'gestao-coletiva'), 11, 'R'),
                array(__('Saldo realizado', 'gestao-coletiva'), 11, 'R'),
                array(__('A receber', 'gestao-coletiva'), 11, 'R'),
                array(__('A pagar', 'gestao-coletiva'), 13, 'R'),
                array(__('Saldo previsto', 'gestao-coletiva'), 11, 'R')
            ), $linhas, array_merge(array(__('Total', 'gestao-coletiva')), self::linha_do_fundo($total)),
            __('Só os fundos que você pode ver. "A pagar" mostra a faixa estimada quando há despesas de valor variável.', 'gestao-coletiva'))
        ), $patrimonio ? array($patrimonio) : array());
    }
    
    private static function linha_do_fundo($valores) {
        $linha = array_map(array(__CLASS__, 'reais'), $valores);
        array_splice($linha, 5, 2, array(GC_Relatorio::texto_variacao($valores[5], $valores[6]) ?: $linha[5]));
        return $linha;
    }
    
    // ==================== PATRIMÔNIO ====================
    
    /** Inventário e reservas têm nomes de pessoas: só para quem participa, mesmo em fundo público */
    private static function patrimonio($inicio, $fim, $projeto_id) {
        $donos = array_values(array_filter(GC_Recurso::donos_do_fundo(GC_Projeto::get_by_id($projeto_id)), array('GC_Recurso', 'pode_ver_valor')));
        return $donos ? GC_Recursos::blocos($donos, $inicio, $fim) : array(array('tipo' => 'aviso', 'texto' => is_user_logged_in()
            ? __('Este projeto não tem instâncias com patrimônio que você possa ver.', 'gestao-coletiva')
            : __('Entre na sua conta para ver o patrimônio.', 'gestao-coletiva')));
    }
    
    // ==================== PARTES COMUNS ====================
    
    public static function reais($valor) {
        return gc_valor_em_reais($valor);
    }
    
    /** Dinheiro vem como número; horas já vêm escritas */
    public static function valor_do_resumo($valor) {
        return is_numeric($valor) ? self::reais($valor) : $valor;
    }
    
    /** O relatório circula: vale o nome que qualquer pessoa veria no livro-caixa */
    private static function nome_publico($lancamento) {
        if (!gc_deve_mostrar_autoria_publica($lancamento)) {
            return __('Anônimo', 'gestao-coletiva');
        }
        $autor = get_user_by('ID', $lancamento->autor_id);
        return $autor ? $autor->display_name : __('Usuário removido', 'gestao-coletiva');
    }
    
    public static function tabela($titulo, $colunas, $linhas, $rodape = null, $nota = '') {
        if (count($linhas) > self::MAXIMO_LINHAS) {
            $nota = trim($nota . ' ' . sprintf(
                __('Mostrando %1$d de %2$d linhas. A lista completa está na exportação CSV.', 'gestao-coletiva'),
                self::MAXIMO_LINHAS, count($linhas)
            ));
            $linhas = array_slice($linhas, 0, self::MAXIMO_LINHAS);
        }
        
        return array('tipo' => 'tabela') + compact('titulo', 'colunas', 'linhas', 'rodape', 'nota');
    }
    
    /**
     * Totais e saldo ao fim de cada mês, do primeiro ao último com movimento
     */
    private static function por_mes($realizados, $previstos, $saldo_inicial) {
        $vazio = array('receitas' => 0.0, 'despesas' => 0.0, 'despesas_minimo' => 0.0, 'despesas_maximo' => 0.0);
        $meses = array();
        foreach (array_merge($realizados, $previstos) as $lancamento) {
            $chave = substr($lancamento->data_criacao, 0, 7);
            $meses[$chave] = $meses[$chave] ?? $vazio;
            foreach (GC_Relatorio::somar_lancamentos(array($lancamento)) as $campo => $valor) {
                if (isset($vazio[$campo])) {
                    $meses[$chave][$campo] += $valor;
                }
            }
        }
        if (!$meses) {
            return array();
        }
        
        $lista = array();
        $saldo = $minimo = $maximo = (float) $saldo_inicial;
        $ultimo = max(array_keys($meses));
        for ($chave = min(array_keys($meses)); $chave <= $ultimo; $chave = substr(GC_Lancamento::somar_meses("$chave-01", 1), 0, 7)) {
            $mes = $meses[$chave] ?? $vazio;
            $saldo += $mes['receitas'] - $mes['despesas'];
            $minimo += $mes['receitas'] - $mes['despesas_maximo'];
            $maximo += $mes['receitas'] - $mes['despesas_minimo'];
            $lista[] = $mes + array(
                'nome' => mysql2date('M/Y', "$chave-01"),
                'saldo' => $saldo,
                'saldo_minimo' => $minimo,
                'saldo_maximo' => $maximo
            );
        }
        
        return $lista;
    }
    
    // ==================== GRÁFICOS ====================
    
    const LARGURA = 720;
    const ALTURA = 260;
    
    /** Área do gráfico, com eixo de valores e nomes dos meses */
    private static function grafico($meses, $valores, $desenhar, $legenda) {
        $maximo = max(0, max($valores));
        $minimo = min(0, min($valores));
        $passo = self::passo(($maximo - $minimo) ?: 1);
        $maximo = max($passo, ceil($maximo / $passo) * $passo);
        $minimo = floor($minimo / $passo) * $passo;
        
        list($esquerda, $direita, $topo, $base) = array(78, self::LARGURA - 10, 34, self::ALTURA - 28);
        $y = function($valor) use ($minimo, $maximo, $topo, $base) {
            return round($base - ($valor - $minimo) / ($maximo - $minimo) * ($base - $topo), 1);
        };
        $faixa = ($direita - $esquerda) / count($meses);
        $x = function($i) use ($esquerda, $faixa) {
            return round($esquerda + $faixa * ($i + 0.5), 1);
        };
        
        $texto = 'font-family="freesans, sans-serif" font-size="11" fill="#50575e"';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . self::LARGURA . '" height="' . self::ALTURA . '" viewBox="0 0 ' . self::LARGURA . ' ' . self::ALTURA . '">';
        for ($valor = $minimo; $valor <= $maximo + $passo / 2; $valor += $passo) {
            $cor = abs($valor) < $passo / 2 ? '#787c82' : '#e2e4e7';
            $svg .= '<line x1="' . $esquerda . '" y1="' . $y($valor) . '" x2="' . $direita . '" y2="' . $y($valor) . '" stroke="' . $cor . '" stroke-width="1"/>';
            $svg .= '<text x="' . ($esquerda - 6) . '" y="' . ($y($valor) + 4) . '" text-anchor="end" ' . $texto . '>' . number_format($valor, 0, ',', '.') . '</text>';
        }
        
        $svg .= $desenhar($x, $y, $faixa);
        
        $pular = (int) ceil(count($meses) / 12);
        foreach ($meses as $i => $mes) {
            if ($i % $pular === 0) {
                $svg .= '<text x="' . $x($i) . '" y="' . ($base + 18) . '" text-anchor="middle" ' . $texto . '>' . esc_html($mes['nome']) . '</text>';
            }
        }
        
        $posicao = $esquerda;
        foreach ($legenda as $nome => $cor) {
            $svg .= '<rect x="' . $posicao . '" y="8" width="12" height="12" fill="' . $cor . '"/>';
            $svg .= '<text x="' . ($posicao + 17) . '" y="18" ' . $texto . '>' . esc_html($nome) . '</text>';
            $posicao += 35 + mb_strlen($nome) * 6;
        }
        
        return $svg . '</svg>';
    }
    
    /** Distância redonda entre as linhas do eixo: 1, 2 ou 5 vezes uma potência de dez */
    private static function passo($amplitude) {
        $ordem = pow(10, floor(log10($amplitude / 4)));
        foreach (array(1, 2, 5, 10) as $vezes) {
            if ($vezes * $ordem >= $amplitude / 5) {
                return $vezes * $ordem;
            }
        }
        return 10 * $ordem;
    }
    
    private static function grafico_barras($meses) {
        $valores = array_merge(array_column($meses, 'receitas'), array_column($meses, 'despesas'));
        return self::grafico($meses, $valores, function($x, $y, $faixa) use ($meses) {
            $largura = round(min(28, $faixa * 0.36), 1);
            $svg = '';
            foreach ($meses as $i => $mes) {
                foreach (array(array('receitas', '#1b7f4b', -$largura - 1), array('despesas', '#c2410c', 1)) as list($campo, $cor, $desvio)) {
                    $svg .= '<rect x="' . round($x($i) + $desvio, 1) . '" y="' . $y($mes[$campo]) . '" width="' . $largura . '" height="' . round($y(0) - $y($mes[$campo]), 1) . '" fill="' . $cor . '"/>';
                }
            }
            return $svg;
        }, array(__('Receitas', 'gestao-coletiva') => '#1b7f4b', __('Despesas', 'gestao-coletiva') => '#c2410c'));
    }
    
    /** Linha do saldo esperado sobre a área entre o pior e o melhor caso */
    private static function grafico_saldo($meses) {
        $varia = false;
        foreach ($meses as $mes) {
            $varia = $varia || round($mes['saldo_minimo'], 2) !== round($mes['saldo_maximo'], 2);
        }
        
        $legenda = array(__('Saldo esperado', 'gestao-coletiva') => '#0a5a8c');
        if ($varia) {
            $legenda[__('Entre o pior e o melhor caso', 'gestao-coletiva')] = '#bcd9ea';
        }
        
        $valores = array_merge(array_column($meses, 'saldo_minimo'), array_column($meses, 'saldo_maximo'));
        return self::grafico($meses, $valores, function($x, $y) use ($meses, $varia) {
            $linha = $cima = $baixo = array();
            $pontos = '';
            foreach ($meses as $i => $mes) {
                $linha[] = $x($i) . ',' . $y($mes['saldo']);
                $cima[] = $x($i) . ',' . $y($mes['saldo_maximo']);
                array_unshift($baixo, $x($i) . ',' . $y($mes['saldo_minimo']));
                $pontos .= '<circle cx="' . $x($i) . '" cy="' . $y($mes['saldo']) . '" r="3" fill="#0a5a8c"/>';
            }
            return ($varia ? '<polygon points="' . implode(' ', array_merge($cima, $baixo)) . '" fill="#bcd9ea"/>' : '')
                . '<polyline points="' . implode(' ', $linha) . '" fill="none" stroke="#0a5a8c" stroke-width="2"/>' . $pontos;
        }, $legenda);
    }
    
    // ==================== NA TELA ====================
    
    public static function html($relatorio) {
        ob_start();
        ?>
        <div class="gc-relatorio-elaborado">
            <div class="gc-rel-topo">
                <div>
                    <h3><?php echo esc_html($relatorio['titulo'] . ': ' . $relatorio['fundo']); ?></h3>
                    <p><?php echo esc_html(self::texto_periodo($relatorio)); ?></p>
                </div>
            </div>
            <?php echo self::html_blocos($relatorio['blocos']); ?>
        </div>
        <?php echo self::estilo(); ?>
        <?php
        return ob_get_clean();
    }
    
    /** Só os blocos, para usar também dentro de outras páginas */
    public static function html_blocos($blocos) {
        ob_start();
        ?>
        <?php foreach ($blocos as $bloco): ?>
            <?php if (!empty($bloco['titulo'])): ?><h4><?php echo esc_html($bloco['titulo']); ?></h4><?php endif; ?>
            
            <?php if ($bloco['tipo'] === 'resumo'): ?>
                <div class="gc-rel-resumo">
                    <?php foreach ($bloco['itens'] as $item): ?>
                    <div>
                        <span><?php echo esc_html($item[0]); ?></span>
                        <strong><?php echo esc_html(self::valor_do_resumo($item[1])); ?></strong>
                        <?php if (!empty($item[2])): ?><small><?php echo esc_html($item[2]); ?></small><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($bloco['tipo'] === 'aviso'): ?>
                <p class="gc-rel-aviso" role="note"><?php echo esc_html($bloco['texto']); ?></p>
            <?php elseif ($bloco['tipo'] === 'grafico'): ?>
                <div class="gc-rel-grafico" role="img" aria-label="<?php echo esc_attr($bloco['titulo']); ?>"><?php echo $bloco['svg']; // montado aqui, com textos escapados ?></div>
            <?php elseif (!$bloco['linhas']): ?>
                <p class="gc-rel-nota"><?php _e('Nada no período.', 'gestao-coletiva'); ?></p>
            <?php else: ?>
                <div class="gc-rel-rolagem">
                <table>
                    <thead><tr><?php foreach ($bloco['colunas'] as $coluna): ?><th scope="col" class="gc-rel-<?php echo $coluna[2]; ?>"><?php echo esc_html($coluna[0]); ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php foreach ($bloco['linhas'] as $linha): ?>
                        <tr><?php foreach ($linha as $i => $celula): ?><td class="gc-rel-<?php echo $bloco['colunas'][$i][2]; ?>"><?php echo esc_html($celula); ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    </tbody>
                    <?php if ($bloco['rodape']): ?>
                    <tfoot><tr><?php foreach ($bloco['rodape'] as $i => $celula): ?><td class="gc-rel-<?php echo $bloco['colunas'][$i][2]; ?>"><?php echo esc_html($celula); ?></td><?php endforeach; ?></tr></tfoot>
                    <?php endif; ?>
                </table>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($bloco['nota'])): ?><p class="gc-rel-nota"><?php echo esc_html($bloco['nota']); ?></p><?php endif; ?>
        <?php endforeach; ?>
        <?php
        return ob_get_clean();
    }
    
    public static function estilo() {
        ob_start();
        ?>
        <style>
        .gc-relatorio-elaborado { background: #fff; color: #1d2327; padding: 20px; margin: 20px 0; border: 1px solid #dcdcde; border-radius: 6px; }
        .gc-relatorio-elaborado h3 { margin: 0; font-size: 1.35em; color: #1d2327; }
        .gc-relatorio-elaborado h4 { margin: 28px 0 8px; font-size: 1.05em; color: #1d2327; }
        .gc-rel-topo p { margin: 4px 0 16px; color: #50575e; }
        .gc-rel-resumo { display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: 12px; }
        .gc-rel-resumo > div { padding: 12px 14px; background: #f6f7f7; border-radius: 6px; }
        .gc-rel-resumo span, .gc-rel-resumo small { display: block; color: #50575e; }
        .gc-rel-resumo strong { display: block; font-size: 1.3em; margin: 2px 0; }
        .gc-rel-aviso { padding: 12px 14px; margin: 16px 0 0; border-left: 4px solid #996800; background: #fcf9e8; }
        .gc-rel-grafico svg { width: 100%; max-width: 860px; height: auto; }
        .gc-rel-rolagem { overflow-x: auto; }
        .gc-relatorio-elaborado table { width: 100%; border-collapse: collapse; margin: 0; font-size: 13px; }
        .gc-relatorio-elaborado th, .gc-relatorio-elaborado td { padding: 7px 8px; border: 0; border-bottom: 1px solid #e2e4e7; background: none; color: #1d2327; }
        .gc-relatorio-elaborado th { font-weight: 600; background: #f6f7f7; }
        .gc-relatorio-elaborado tfoot td { font-weight: 600; border-top: 2px solid #8c8f94; }
        .gc-relatorio-elaborado .gc-rel-L { text-align: left; }
        .gc-relatorio-elaborado .gc-rel-R { text-align: right; white-space: nowrap; }
        .gc-rel-nota { color: #50575e; font-size: 13px; margin: 8px 0 0; }
        </style>
        <?php
        return ob_get_clean();
    }
    
    public static function texto_periodo($relatorio) {
        return sprintf(__('De %1$s a %2$s', 'gestao-coletiva'), mysql2date('d/m/Y', $relatorio['inicio']), mysql2date('d/m/Y', $relatorio['fim']));
    }
}
