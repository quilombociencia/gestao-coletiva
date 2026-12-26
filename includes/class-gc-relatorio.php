<?php

if (!defined('ABSPATH')) {
    exit;
}

class GC_Relatorio {
    
    public static function criar($dados, $arquivo) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_relatorios';
        
        $relatorio = array(
            'titulo' => sanitize_text_field($dados['titulo']),
            'tipo' => sanitize_text_field($dados['tipo']),
            'periodo' => sanitize_text_field($dados['periodo']),
            'arquivo' => sanitize_file_name($arquivo),
            'data_upload' => current_time('mysql'),
            'autor_id' => get_current_user_id(),
            'projeto_id' => GC_Permissao::fundo_do_pedido($dados)
        );
        
        $result = $wpdb->insert($table_name, $relatorio);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Erro ao salvar relatório');
        }
        
        return $wpdb->insert_id;
    }
    
    public static function obter($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_relatorios';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
    }
    
    public static function listar($tipo = null, $periodo = null, $projeto_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_relatorios';
        $where = array('1=1');
        $params = array();
        
        if ($tipo) {
            $where[] = 'tipo = %s';
            $params[] = $tipo;
        }
        
        if ($periodo) {
            $where[] = 'periodo = %s';
            $params[] = $periodo;
        }
        
        if ($projeto_id) {
            $where[] = 'r.projeto_id = %d';
            $params[] = $projeto_id;
        }
        
        $sql = "SELECT r.*, u.display_name as autor_nome 
                FROM $table_name r 
                LEFT JOIN {$wpdb->users} u ON r.autor_id = u.ID 
                WHERE " . implode(' AND ', $where) . " 
                ORDER BY r.data_upload DESC";
        
        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }
        
        return $wpdb->get_results($sql);
    }
    
    public static function excluir($id) {
        global $wpdb;
        
        $relatorio = self::obter($id);
        if (!$relatorio) {
            return false;
        }
        
        $upload_dir = wp_upload_dir();
        $arquivo_path = $upload_dir['basedir'] . '/gestao-coletiva/relatorios/' . $relatorio->arquivo;
        
        if (file_exists($arquivo_path)) {
            unlink($arquivo_path);
        }
        
        $table_name = $wpdb->prefix . 'gc_relatorios';
        return $wpdb->delete($table_name, array('id' => $id));
    }
    
    public static function upload_arquivo($arquivo, $tipo, $periodo) {
        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }
        
        $upload_overrides = array(
            'test_form' => false,
            'mimes' => array(
                'pdf' => 'application/pdf',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'xls' => 'application/vnd.ms-excel'
            )
        );
        
        $upload_dir = wp_upload_dir();
        $gc_upload_dir = $upload_dir['basedir'] . '/gestao-coletiva/relatorios/';
        
        if (!file_exists($gc_upload_dir)) {
            wp_mkdir_p($gc_upload_dir);
        }
        
        $nome_arquivo = $tipo . '_' . $periodo . '_' . date('Y-m-d_H-i-s') . '.' . pathinfo($arquivo['name'], PATHINFO_EXTENSION);
        $arquivo['name'] = $nome_arquivo;
        
        add_filter('upload_dir', function($dirs) {
            $dirs['path'] = $dirs['basedir'] . '/gestao-coletiva/relatorios';
            $dirs['url'] = $dirs['baseurl'] . '/gestao-coletiva/relatorios';
            return $dirs;
        });
        
        $movefile = wp_handle_upload($arquivo, $upload_overrides);
        
        remove_all_filters('upload_dir');
        
        if ($movefile && !isset($movefile['error'])) {
            return basename($movefile['file']);
        } else {
            return new WP_Error('upload_error', $movefile['error']);
        }
    }
    
    public static function get_arquivo_url($arquivo) {
        $upload_dir = wp_upload_dir();
        return $upload_dir['baseurl'] . '/gestao-coletiva/relatorios/' . $arquivo;
    }
    
    public static function gerar_relatorio_periodo($data_inicio, $data_fim, $projeto_id = null) {
        $projeto_id = GC_Permissao::fundo_do_pedido(array('projeto_id' => $projeto_id));
        $saldo_inicial = self::calcular_saldo_inicial($data_inicio, $projeto_id);
        $movimentacao = GC_Lancamento::calcular_saldo_periodo($data_inicio, $data_fim, false, $projeto_id);
        $lancamentos = GC_Lancamento::listar(array(
            'projeto_id' => $projeto_id,
            'data_inicio' => $data_inicio,
            'data_fim' => $data_fim,
            'order' => 'data_criacao ASC'
        ));
        
        $evolucao_diaria = self::calcular_evolucao_diaria($data_inicio, $data_fim, $projeto_id);
        
        return array(
            'periodo' => array(
                'inicio' => $data_inicio,
                'fim' => $data_fim
            ),
            'saldo_inicial' => $saldo_inicial,
            'movimentacao' => $movimentacao,
            'saldo_final' => $saldo_inicial + $movimentacao['saldo'],
            'lancamentos' => $lancamentos,
            'evolucao_diaria' => $evolucao_diaria
        );
    }
    
    private static function calcular_saldo_inicial($data_limite, $projeto_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Estados que representam valores efetivamente confirmados/realizados
        $estados_confirmados = "('efetivado', 'confirmado', 'aceito', 'retificado_comunidade')";
        
        $receitas = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(valor), 0) FROM $table_name 
             WHERE tipo = 'receita' 
             AND estado IN $estados_confirmados
             AND data_criacao < %s AND projeto_id = {$projeto_id}",
            $data_limite
        ));
        
        $despesas = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(valor), 0) FROM $table_name 
             WHERE tipo = 'despesa' 
             AND estado IN $estados_confirmados
             AND data_criacao < %s AND projeto_id = {$projeto_id}",
            $data_limite
        ));
        
        return floatval($receitas) - floatval($despesas);
    }
    
    private static function calcular_evolucao_diaria($data_inicio, $data_fim, $projeto_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $sql = $wpdb->prepare(
            "SELECT DATE(data_criacao) as data,
                    SUM(CASE WHEN tipo = 'receita' AND estado IN ('efetivado', 'confirmado', 'aceito', 'retificado_comunidade') THEN valor ELSE 0 END) as receitas,
                    SUM(CASE WHEN tipo = 'despesa' AND estado IN ('efetivado', 'confirmado', 'aceito', 'retificado_comunidade') THEN valor ELSE 0 END) as despesas
             FROM $table_name 
             WHERE data_criacao BETWEEN %s AND %s AND projeto_id = {$projeto_id}
             GROUP BY DATE(data_criacao)
             ORDER BY data_criacao ASC",
            $data_inicio,
            $data_fim
        );
        
        $resultados = $wpdb->get_results($sql);
        $evolucao = array();
        $saldo_acumulado = self::calcular_saldo_inicial($data_inicio, $projeto_id);
        
        foreach ($resultados as $dia) {
            $saldo_dia = floatval($dia->receitas) - floatval($dia->despesas);
            $saldo_acumulado += $saldo_dia;
            
            $evolucao[] = array(
                'data' => $dia->data,
                'receitas' => floatval($dia->receitas),
                'despesas' => floatval($dia->despesas),
                'saldo_dia' => $saldo_dia,
                'saldo_acumulado' => $saldo_acumulado
            );
        }
        
        return $evolucao;
    }
    
    public static function obter_periodos_disponiveis($tipo) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_relatorios';
        
        $periodos = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT periodo FROM $table_name WHERE tipo = %s ORDER BY periodo DESC",
            $tipo
        ));
        
        return $periodos;
    }
    
    /**
     * Gera relatório de previsão incluindo lançamentos futuros
     */
    public static function gerar_relatorio_previsao($data_inicio, $data_fim, $projeto_id = null) {
        $projeto_id = GC_Permissao::fundo_do_pedido(array('projeto_id' => $projeto_id));
        $saldo_inicial = self::calcular_saldo_inicial($data_inicio, $projeto_id);
        
        $lancamentos_realizados = self::obter_lancamentos_realizados($data_inicio, $data_fim, $projeto_id);
        $lancamentos_previstos = array_merge(
            self::obter_lancamentos_previstos($data_inicio, $data_fim, $projeto_id),
            GC_Lancamento::projetar_recorrencias($data_inicio, $data_fim, $projeto_id)
        );
        
        $movimentacao_realizada = self::calcular_movimentacao_realizada($data_inicio, $data_fim, $projeto_id);
        $movimentacao_prevista = self::somar_lancamentos($lancamentos_previstos);
        $evolucao_diaria = self::calcular_evolucao_com_previsao($data_inicio, $data_fim, $saldo_inicial, $lancamentos_realizados, $lancamentos_previstos);
        
        $saldo_realizado = $saldo_inicial + $movimentacao_realizada['saldo'];
        $saldo_previsto = $saldo_realizado + $movimentacao_prevista['saldo'];
        
        return array(
            'periodo' => array(
                'inicio' => $data_inicio,
                'fim' => $data_fim,
                'is_futuro' => strtotime($data_inicio) > time()
            ),
            'saldo_inicial' => $saldo_inicial,
            'movimentacao_realizada' => $movimentacao_realizada,
            'movimentacao_prevista' => $movimentacao_prevista,
            'saldo_realizado' => $saldo_realizado,
            'saldo_previsto' => $saldo_previsto,
            // Se as despesas estimadas chegarem ao máximo, ou ficarem no mínimo
            'saldo_previsto_minimo' => $saldo_realizado + $movimentacao_prevista['saldo_minimo'],
            'saldo_previsto_maximo' => $saldo_realizado + $movimentacao_prevista['saldo_maximo'],
            'lancamentos_realizados' => $lancamentos_realizados,
            'lancamentos_previstos' => $lancamentos_previstos,
            // Fora dos saldos: eram esperados e o prazo passou sem confirmação
            'nao_confirmados' => self::obter_nao_confirmados($data_inicio, $data_fim, $projeto_id),
            'evolucao_diaria' => $evolucao_diaria,
            'total_lancamentos' => count($lancamentos_realizados) + count($lancamentos_previstos)
        );
    }
    
    /**
     * Calcula movimentação de lançamentos já realizados
     */
    private static function calcular_movimentacao_realizada($data_inicio, $data_fim, $projeto_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Estados realizados/confirmados
        $estados_realizados = "('efetivado', 'confirmado', 'aceito', 'retificado_comunidade')";
        
        $receitas = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(valor), 0) FROM $table_name 
             WHERE tipo = 'receita' 
             AND estado IN $estados_realizados
             AND data_criacao BETWEEN %s AND %s AND projeto_id = {$projeto_id}",
            $data_inicio, $data_fim
        ));
        
        $despesas = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(valor), 0) FROM $table_name 
             WHERE tipo = 'despesa' 
             AND estado IN $estados_realizados
             AND data_criacao BETWEEN %s AND %s AND projeto_id = {$projeto_id}",
            $data_inicio, $data_fim
        ));
        
        return array(
            'receitas' => floatval($receitas),
            'despesas' => floatval($despesas),
            'saldo' => floatval($receitas) - floatval($despesas)
        );
    }
    
    /**
     * Totais dos previstos. As despesas têm também o mínimo e o máximo estimados
     */
    public static function somar_lancamentos($lancamentos) {
        $soma = array('receitas' => 0.0, 'despesas' => 0.0, 'despesas_minimo' => 0.0, 'despesas_maximo' => 0.0);
        foreach ($lancamentos as $lancamento) {
            if ($lancamento->tipo === 'receita') {
                $soma['receitas'] += (float) $lancamento->valor;
                continue;
            }
            list($minimo, $maximo) = GC_Lancamento::faixa($lancamento);
            $soma['despesas'] += (float) $lancamento->valor;
            $soma['despesas_minimo'] += $minimo;
            $soma['despesas_maximo'] += $maximo;
        }
        
        return $soma + array(
            'saldo' => $soma['receitas'] - $soma['despesas'],
            'saldo_minimo' => $soma['receitas'] - $soma['despesas_maximo'],
            'saldo_maximo' => $soma['receitas'] - $soma['despesas_minimo']
        );
    }
    
    /** "R$ 80,00 a R$ 120,00", ou vazio se não há variação */
    public static function texto_variacao($minimo, $maximo) {
        return round($minimo, 2) === round($maximo, 2) ? '' : gc_valor_em_reais($minimo) . ' a ' . gc_valor_em_reais($maximo);
    }
    
    /**
     * Obtém lançamentos realizados no período
     */
    private static function obter_lancamentos_realizados($data_inicio, $data_fim, $projeto_id) {
        return GC_Lancamento::listar(array(
            'projeto_id' => $projeto_id,
            'data_inicio' => $data_inicio,
            'data_fim' => $data_fim,
            'estados_realizados' => true,
            'order' => 'data_criacao ASC'
        ));
    }
    
    /**
     * Obtém lançamentos previstos no período
     */
    private static function obter_lancamentos_previstos($data_inicio, $data_fim, $projeto_id) {
        return GC_Lancamento::listar(array(
            'projeto_id' => $projeto_id,
            'data_inicio' => $data_inicio,
            'data_fim' => $data_fim,
            'estado' => 'previsto',
            'order' => 'data_criacao ASC'
        ));
    }
    
    /**
     * Previstos que expiraram no período. Versões antigas criavam cópias da mesma ocorrência de uma
     * série: cada ocorrência conta uma vez, e nenhuma se outra cópia foi confirmada ou ainda está prevista
     */
    private static function obter_nao_confirmados($data_inicio, $data_fim, $projeto_id) {
        global $wpdb;
        
        $expirados = GC_Lancamento::listar(array(
            'projeto_id' => $projeto_id,
            'data_inicio' => $data_inicio,
            'data_fim' => $data_fim,
            'estado' => 'expirado',
            'order' => 'data_criacao ASC, id ASC'
        ));
        if (!$expirados) {
            return array();
        }
        
        $vistas = array_fill_keys($wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT CONCAT(COALESCE(NULLIF(lancamento_pai_id, 0), id), '|', DATE(data_criacao))
             FROM {$wpdb->prefix}gc_lancamentos
             WHERE projeto_id = %d AND estado NOT IN ('expirado', 'cancelado')
             AND data_criacao BETWEEN %s AND %s",
            $projeto_id, substr($data_inicio, 0, 10) . ' 00:00:00', substr($data_fim, 0, 10) . ' 23:59:59'
        )), true);
        
        return array_values(array_filter($expirados, function($lancamento) use (&$vistas) {
            $chave = ($lancamento->lancamento_pai_id ?: $lancamento->id) . '|' . substr($lancamento->data_criacao, 0, 10);
            $repetido = isset($vistas[$chave]);
            $vistas[$chave] = true;
            return !$repetido;
        }));
    }
    
    /**
     * Saldo em cada dia com movimento, somando o realizado e o previsto até ali
     */
    private static function calcular_evolucao_com_previsao($data_inicio, $data_fim, $saldo_inicial, $realizados, $previstos) {
        $dias = array();
        foreach (array('realizadas' => $realizados, 'previstas' => $previstos) as $situacao => $lancamentos) {
            foreach ($lancamentos as $lancamento) {
                $dia = substr($lancamento->data_criacao, 0, 10);
                $dias[$dia] = ($dias[$dia] ?? array()) + array(
                    'receitas_realizadas' => 0.0,
                    'despesas_realizadas' => 0.0,
                    'receitas_previstas' => 0.0,
                    'despesas_previstas' => 0.0
                );
                $dias[$dia][($lancamento->tipo === 'receita' ? 'receitas_' : 'despesas_') . $situacao] += (float) $lancamento->valor;
            }
        }
        ksort($dias);
        
        $evolucao = array();
        $acumulado = $com_previsao = $saldo_inicial;
        foreach ($dias as $dia => $valores) {
            $realizado = $valores['receitas_realizadas'] - $valores['despesas_realizadas'];
            $acumulado += $realizado;
            $com_previsao += $realizado + $valores['receitas_previstas'] - $valores['despesas_previstas'];
            
            $evolucao[] = $valores + array(
                'data' => $dia,
                'data_completa' => $dia,
                'saldo_acumulado' => $acumulado,
                'saldo_com_previsao' => $com_previsao,
                'is_futuro' => $dia > current_time('Y-m-d')
            );
        }
        
        return $evolucao;
    }
}
