<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Seção Recursos: páginas, formulários, etiquetas e relatórios do patrimônio.
 * As regras estão em GC_Recurso e GC_Reserva.
 */
class GC_Recursos {
    
    const PAGINAS = array('gc-recursos', 'gc-recursos-patrimonio', 'gc-recursos-reservas', 'gc-recursos-relatorio');
    
    private static $instance = null;
    
    /** O que foi digitado em um formulário recusado, para não se perder */
    private static $digitado = array();
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_post_gc_recursos', array($this, 'receber_formulario'));
        add_action('wp_ajax_gc_recursos_etiquetas', array($this, 'etiquetas'));
        add_action('wp_ajax_gc_recursos_pdf', array($this, 'pdf'));
        add_action('wp_ajax_gc_recursos_csv', array($this, 'csv'));
        add_action('gc_processar_vencimentos', array('GC_Reserva', 'rotina'));
        add_action('ql_task_panel_end', array($this, 'na_tarefa'), 10, 2);
    }
    
    public function adicionar_menus() {
        $paginas = array(
            'gc-recursos' => array(__('Recursos', 'gestao-coletiva'), __('🧰 Recursos', 'gestao-coletiva')),
            'gc-recursos-patrimonio' => array(__('Patrimônio', 'gestao-coletiva'), __('├── Patrimônio', 'gestao-coletiva')),
            'gc-recursos-reservas' => array(__('Reservas', 'gestao-coletiva'), __('├── Reservas', 'gestao-coletiva')),
            'gc-recursos-relatorio' => array(__('Relatório de patrimônio', 'gestao-coletiva'), __('└── Relatório de patrimônio', 'gestao-coletiva'))
        );
        foreach ($paginas as $pagina => $nomes) {
            add_submenu_page('gestao-coletiva', $nomes[0], $nomes[1], 'read', $pagina, array($this, 'pagina'));
        }
    }
    
    public static function url($pagina, $argumentos = array()) {
        return add_query_arg(array('page' => $pagina) + $argumentos, admin_url('admin.php'));
    }
    
    public function pagina() {
        $pagina = sanitize_key($_GET['page']);
        $telas = array('gc-recursos' => 'painel', 'gc-recursos-patrimonio' => 'patrimonio', 'gc-recursos-reservas' => 'reservas', 'gc-recursos-relatorio' => 'relatorio');
        $tela = $telas[$pagina];
        $recurso = $reserva = null;
        
        if ($tela === 'patrimonio' && !empty($_GET['recurso'])) {
            $recurso = GC_Recurso::obter((int) $_GET['recurso']);
            $tela = !$recurso ? 'nao-encontrado' : (isset($_GET['editar']) && GC_Recurso::pode_cuidar($recurso->dono_id) && $recurso->estado !== 'baixado' ? 'formulario' : 'recurso');
        } elseif ($tela === 'patrimonio' && isset($_GET['novo'])) {
            $tela = 'formulario';
        } elseif ($tela === 'reservas' && !empty($_GET['reserva'])) {
            $reserva = GC_Reserva::obter((int) $_GET['reserva']);
            $tela = $reserva && GC_Reserva::pode_ver($reserva) ? 'reserva' : 'nao-encontrado';
        } elseif ($tela === 'reservas' && !empty($_GET['reservar'])) {
            $recurso = GC_Recurso::obter((int) $_GET['reservar']);
            $tela = $recurso ? 'reservar' : 'nao-encontrado';
        }
        
        echo '<div class="wrap gc-colaboracao gc-recursos">';
        $this->mostrar_resultado();
        include GC_PLUGIN_PATH . 'admin/views/recursos/' . $tela . '.php';
        echo '</div>';
    }
    
    // ==================== Formulários ====================
    
    private function mostrar_resultado() {
        $chave = 'gc_recursos_' . get_current_user_id();
        $resultado = get_transient($chave);
        if ($resultado) {
            delete_transient($chave);
            self::$digitado = $resultado['digitado'];
            echo '<div class="notice notice-' . esc_attr($resultado['tipo']) . '"><p>' . esc_html($resultado['texto']) . '</p></div>';
        }
    }
    
    /** Valor de um campo: o que foi digitado antes do erro ou o gravado */
    public static function campo($nome, $gravado = '') {
        return self::$digitado ? (self::$digitado[$nome] ?? '') : $gravado;
    }
    
    public static function abrir_formulario($op, $campos = array(), $classe = 'gc-recursos-form') {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="' . esc_attr($classe) . '">'
            . '<input type="hidden" name="action" value="gc_recursos"><input type="hidden" name="op" value="' . esc_attr($op) . '">';
        foreach ($campos as $nome => $valor) {
            echo '<input type="hidden" name="' . esc_attr($nome) . '" value="' . esc_attr($valor) . '">';
        }
        wp_nonce_field('gc_recursos');
    }
    
    public static function opcoes($lista, $atual, $vazio = null) {
        if ($vazio !== null) {
            echo '<option value="">' . esc_html($vazio) . '</option>';
        }
        foreach ($lista as $valor => $nome) {
            echo '<option value="' . esc_attr($valor) . '"' . selected((string) $atual, (string) $valor, false) . '>' . esc_html($nome) . '</option>';
        }
    }
    
    public function receber_formulario() {
        check_admin_referer('gc_recursos');
        $dados = wp_unslash($_POST);
        $op = sanitize_key($dados['op'] ?? '');
        $id = (int) ($dados['id'] ?? 0);
        $do_recurso = self::url('gc-recursos-patrimonio', array('recurso' => $id));
        $da_reserva = self::url('gc-recursos-reservas', array('reserva' => $id));
        $voltar = $em_erro = $do_recurso;
        $motivo = is_string($dados['motivo'] ?? '') ? ($dados['motivo'] ?? '') : '';
        
        switch ($op) {
            case 'criar':
                $resultado = GC_Recurso::criar($dados);
                $em_erro = self::url('gc-recursos-patrimonio', array('novo' => 1));
                $texto = __('Objeto cadastrado.', 'gestao-coletiva');
                if (is_array($resultado)) {
                    $voltar = self::url('gc-recursos-patrimonio', array('recurso' => $resultado[0]));
                    if (count($resultado) > 1) {
                        $voltar = self::url('gc-recursos-patrimonio');
                        $texto = sprintf(__('%d objetos cadastrados, cada um com o próprio código.', 'gestao-coletiva'), count($resultado));
                    }
                }
                break;
            case 'atualizar':
                $resultado = GC_Recurso::atualizar($id, $dados);
                $em_erro = add_query_arg('editar', 1, $do_recurso);
                $texto = __('Alterações salvas.', 'gestao-coletiva');
                break;
            case 'transferir':
                $resultado = is_numeric($dados['dono_id'] ?? '') ? GC_Recurso::transferir($id, $dados['dono_id'], $motivo)
                    : new WP_Error('invalid_data', __('Escolha para quem vai o objeto', 'gestao-coletiva'));
                $texto = __('Objeto transferido.', 'gestao-coletiva');
                break;
            case 'baixa':
                $resultado = GC_Recurso::dar_baixa($id, sanitize_key($dados['causa'] ?? ''), $motivo);
                $texto = __('Baixa registrada.', 'gestao-coletiva');
                break;
            case 'manutencao':
                $resultado = GC_Recurso::mudar_manutencao($id, $motivo);
                $texto = __('Manutenção registrada.', 'gestao-coletiva');
                break;
            case 'custo':
                $resultado = GC_Recurso::registrar_custo($id, $dados);
                $texto = __('Despesa ligada a este objeto.', 'gestao-coletiva');
                break;
            case 'solicitar':
                $resultado = GC_Reserva::solicitar($dados);
                $em_erro = self::url('gc-recursos-reservas', array('reservar' => (int) ($dados['recurso_id'] ?? 0)));
                $voltar = is_wp_error($resultado) ? $em_erro : self::url('gc-recursos-reservas', array('reserva' => $resultado));
                $texto = __('Pedido enviado. A reserva vale depois de duas aprovações.', 'gestao-coletiva');
                break;
            case 'aprovar':
            case 'recusar':
                $resultado = GC_Reserva::decidir($id, $op === 'aprovar', $dados['comentario'] ?? '');
                $voltar = $em_erro = $da_reserva;
                $textos = array('solicitada' => __('Aprovação registrada. Falta mais uma pessoa.', 'gestao-coletiva'),
                    'aprovada' => __('Reserva aprovada.', 'gestao-coletiva'), 'recusada' => __('Reserva recusada.', 'gestao-coletiva'));
                $texto = is_string($resultado) ? $textos[$resultado] : '';
                break;
            case 'retirar':
                $resultado = GC_Reserva::retirar($id);
                $voltar = $em_erro = $da_reserva;
                $texto = __('Retirada registrada.', 'gestao-coletiva');
                break;
            case 'devolver':
                $resultado = GC_Reserva::devolver($id, $dados);
                $voltar = $em_erro = $da_reserva;
                $texto = __('Devolução registrada.', 'gestao-coletiva');
                break;
            case 'cancelar':
                $resultado = GC_Reserva::cancelar($id, $motivo);
                $voltar = $em_erro = $da_reserva;
                $texto = __('Reserva cancelada.', 'gestao-coletiva');
                break;
            case 'lancar_custo':
                $resultado = GC_Reserva::lancar_custo($id);
                $voltar = $em_erro = $da_reserva;
                $texto = __('Despesa prevista criada em Finanças.', 'gestao-coletiva');
                break;
            default:
                $resultado = new WP_Error('invalid', __('Ação desconhecida', 'gestao-coletiva'));
        }
        
        $erro = is_wp_error($resultado);
        $guardar = $erro && in_array($op, array('criar', 'atualizar', 'solicitar'), true);
        set_transient('gc_recursos_' . get_current_user_id(), array(
            'tipo' => $erro ? 'error' : 'success',
            'texto' => $erro ? $resultado->get_error_message() : $texto,
            'digitado' => $guardar ? array_diff_key($dados, array('_wpnonce' => 1, '_wp_http_referer' => 1)) : array()
        ), 120);
        wp_safe_redirect($erro ? $em_erro : $voltar);
        exit;
    }
    
    // ==================== Código e QR Code ====================
    
    /** Endereço do QR Code: quem tem conta vai para a página do objeto; quem não tem vê de quem ele é */
    public static function url_codigo($recurso) {
        return add_query_arg('patrimonio', $recurso->codigo, home_url('/'));
    }
    
    public static function qr_svg($texto) {
        require_once GC_PLUGIN_PATH . 'includes/lib/class-gc-qrcode.php';
        $qr = (new GC_QRcode($texto, 'M'))->getBarcodeArray();
        if (empty($qr['bcode'])) {
            return '';
        }
        $tracos = '';
        foreach ($qr['bcode'] as $y => $linha) {
            foreach ($linha as $x => $escuro) {
                $tracos .= $escuro ? "M$x,{$y}h1v1h-1z" : '';
            }
        }
        $lado = $qr['num_cols'] + 8;
        return '<svg class="gc-qr" viewBox="-4 -4 ' . $lado . ' ' . $lado . '" role="img" aria-label="' . esc_attr__('QR Code do objeto', 'gestao-coletiva')
            . '" shape-rendering="crispEdges"><path fill="#fff" d="M-4,-4h' . $lado . 'v' . $lado . 'h-' . $lado . 'z"/><path d="' . $tracos . '"/></svg>';
    }
    
    public static function url_etiquetas($ids = array()) {
        return wp_nonce_url(add_query_arg(array('action' => 'gc_recursos_etiquetas') + ($ids ? array('ids' => implode(',', $ids)) : array()), admin_url('admin-ajax.php')), 'gc_recursos_exportar');
    }
    
    public function etiquetas() {
        check_ajax_referer('gc_recursos_exportar');
        $ids = $_GET['ids'] ?? array();
        $ids = array_filter(array_map('intval', is_array($ids) ? $ids : explode(',', $ids)));
        $recursos = $ids && current_user_can('read') ? GC_Recurso::listar(array('ids' => array_slice($ids, 0, 500))) : array();
        if (!$recursos) {
            wp_die(esc_html__('Marque na lista os objetos que vão receber etiqueta.', 'gestao-coletiva'), '', array('response' => 400, 'back_link' => true));
        }
        require_once GC_PLUGIN_PATH . 'includes/class-gc-pdf.php';
        GC_Pdf::etiquetas($recursos)->baixar('etiquetas-' . current_time('Y-m-d') . '.pdf');
    }
    
    // ==================== Na tarefa ====================
    
    /** Reservas ligadas à tarefa, no painel que o Quilombo Lab mostra */
    public function na_tarefa($tarefa, $pode_trabalhar) {
        $reservas = GC_Reserva::listar(array('tarefa' => $tarefa->id));
        include GC_PLUGIN_PATH . 'admin/views/recursos/na-tarefa.php';
    }
    
    // ==================== Relatório ====================
    
    /** Donos cujos valores a pessoa pode ver */
    public static function donos_visiveis() {
        return array_filter(GC_Recurso::donos(), array('GC_Recurso', 'pode_ver_valor'), ARRAY_FILTER_USE_KEY);
    }
    
    private static function soma($donos, $coluna, $ate, $grupo = 'm.dono_id') {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT $grupo AS grupo, SUM(m.$coluna) AS total FROM {$wpdb->prefix}gc_recurso_movimentos m
             JOIN {$wpdb->prefix}gc_recursos r ON r.id = m.recurso_id
             WHERE m.dono_id IN (" . implode(',', array_map('intval', $donos) ?: array(-1)) . ") AND m.data <= %s GROUP BY $grupo",
            $ate
        ), OBJECT_K);
    }
    
    /**
     * Valor no início, o que entrou, o que mudou de valor, o que saiu e valor no fim, por dono.
     * @return array|null A tabela, ou nada se nunca houve patrimônio
     */
    public static function evolucao($donos, $inicio, $fim) {
        global $wpdb;
        
        $antes = self::soma($donos, 'valor', wp_date('Y-m-d', strtotime($inicio . ' 12:00:00 UTC') - DAY_IN_SECONDS, new DateTimeZone('UTC')) . ' 23:59:59');
        $periodo = $wpdb->get_results($wpdb->prepare(
            "SELECT dono_id, SUM(IF(tipo <> 'reavaliacao' AND valor > 0, valor, 0)) AS entrou, SUM(IF(tipo = 'reavaliacao', valor, 0)) AS reavaliou,
                    SUM(IF(tipo <> 'reavaliacao' AND valor < 0, valor, 0)) AS saiu
             FROM {$wpdb->prefix}gc_recurso_movimentos
             WHERE dono_id IN (" . implode(',', array_map('intval', $donos) ?: array(-1)) . ") AND data BETWEEN %s AND %s GROUP BY dono_id",
            "$inicio 00:00:00", "$fim 23:59:59"
        ), OBJECT_K);
        
        $linhas = array();
        $total = array(0.0, 0.0, 0.0, 0.0, 0.0);
        foreach ($donos as $dono) {
            if (!isset($antes[$dono]) && !isset($periodo[$dono])) {
                continue;
            }
            $valores = array((float) ($antes[$dono]->total ?? 0), (float) ($periodo[$dono]->entrou ?? 0), (float) ($periodo[$dono]->reavaliou ?? 0), (float) ($periodo[$dono]->saiu ?? 0));
            $valores[] = array_sum($valores);
            foreach ($valores as $i => $valor) {
                $total[$i] += $valor;
            }
            $linhas[] = array_merge(array(GC_Recurso::nome_do_dono($dono)), array_map('gc_valor_em_reais', $valores));
        }
        if (!$linhas) {
            return null;
        }
        
        $tabela = GC_Relatorio_Elaborado::tabela(__('Patrimônio', 'gestao-coletiva'), array(
            array(__('De quem é', 'gestao-coletiva'), 30, 'L'),
            array(__('No início', 'gestao-coletiva'), 14, 'R'),
            array(__('Entradas', 'gestao-coletiva'), 14, 'R'),
            array(__('Reavaliações', 'gestao-coletiva'), 14, 'R'),
            array(__('Saídas', 'gestao-coletiva'), 14, 'R'),
            array(__('No fim', 'gestao-coletiva'), 14, 'R')
        ), $linhas, count($linhas) > 1 ? array_merge(array(__('Total', 'gestao-coletiva')), array_map('gc_valor_em_reais', $total)) : null,
            __('Valores estimados dos espaços, equipamentos e materiais. Não entram no saldo do dinheiro. Transferências entre donos contam como saída de um e entrada de outro.', 'gestao-coletiva'));
        return $tabela + array('totais' => $total);
    }
    
    /** @return array Blocos, como os dos relatórios de finanças */
    public static function blocos($donos, $inicio, $fim) {
        global $wpdb;
        
        $evolucao = self::evolucao($donos, $inicio, $fim);
        $totais = $evolucao ? $evolucao['totais'] : array(0, 0, 0, 0, 0);
        $quantidades = self::soma($donos, 'quantidade', "$fim 23:59:59", 'm.recurso_id');
        $valores = self::soma($donos, 'valor', "$fim 23:59:59", 'm.recurso_id');
        // Transferido para fora do conjunto, consumido ou baixado até o fim do período não é mais patrimônio
        $presentes = array_filter($quantidades, function($linha) {
            return $linha->total > 0;
        });
        $recursos = GC_Recurso::listar(array('ids' => array_keys($presentes), 'estado' => 'todos', 'limite' => 20000));
        
        $blocos = array(array('tipo' => 'resumo', 'itens' => array(
            array(__('Valor estimado no fim', 'gestao-coletiva'), $totais[4], sprintf(_n('%d objeto', '%d objetos', count($recursos), 'gestao-coletiva'), count($recursos))),
            array(__('No início', 'gestao-coletiva'), $totais[0]),
            array(__('Entradas e reavaliações', 'gestao-coletiva'), $totais[1] + $totais[2]),
            array(__('Saídas', 'gestao-coletiva'), $totais[3])
        )));
        
        $reservas = GC_Reserva::listar(array('donos' => $donos, 'inicio' => $inicio, 'fim' => $fim, 'limite' => 20000));
        $atrasadas = GC_Reserva::listar(array('donos' => $donos, 'estados' => array('em_uso'), 'limite' => 20000));
        $atrasadas = array_filter($atrasadas, array('GC_Reserva', 'atrasada'));
        if ($atrasadas) {
            $blocos[] = array('tipo' => 'aviso', 'texto' => __('Devolução em atraso hoje:', 'gestao-coletiva') . ' ' . implode('; ', array_map(function($reserva) {
                return sprintf(__('%1$s, com %2$s desde %3$s', 'gestao-coletiva'), "$reserva->nome ($reserva->codigo)", $reserva->solicitante, mysql2date('d/m/Y', $reserva->retirada_em));
            }, $atrasadas)));
        }
        if ($evolucao) {
            $blocos[] = $evolucao;
        }
        
        $grupos = array();
        foreach ($recursos as $recurso) {
            $grupos[$recurso->natureza][] = (float) ($valores[$recurso->id]->total ?? 0);
        }
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Por natureza', 'gestao-coletiva'), array(
            array(__('Natureza', 'gestao-coletiva'), 50, 'L'), array(__('Objetos', 'gestao-coletiva'), 25, 'R'), array(__('Valor estimado', 'gestao-coletiva'), 25, 'R')
        ), array_map(function($natureza) use ($grupos) {
            return array(GC_Recurso::naturezas()[$natureza], (string) count($grupos[$natureza]), gc_valor_em_reais(array_sum($grupos[$natureza])));
        }, array_values(array_intersect(array_keys(GC_Recurso::naturezas()), array_keys($grupos)))));
        
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Inventário', 'gestao-coletiva'), array(
            array(__('Código', 'gestao-coletiva'), 13, 'L'),
            array(__('Objeto', 'gestao-coletiva'), 29, 'L'),
            array(__('De quem é', 'gestao-coletiva'), 20, 'L'),
            array(__('Condição', 'gestao-coletiva'), 12, 'L'),
            array(__('Quantidade', 'gestao-coletiva'), 12, 'R'),
            array(__('Valor', 'gestao-coletiva'), 14, 'R')
        ), array_map(function($recurso) use ($quantidades, $valores) {
            return array($recurso->codigo, $recurso->nome . ($recurso->categoria !== '' ? " ($recurso->categoria)" : ''), GC_Recurso::nome_do_dono($recurso->dono_id),
                GC_Recurso::condicoes()[$recurso->condicao] ?? '', GC_Recurso::quantidade($quantidades[$recurso->id]->total, $recurso->unidade), gc_valor_em_reais($valores[$recurso->id]->total ?? 0));
        }, $recursos), $recursos ? array(__('Total', 'gestao-coletiva'), '', '', '', '', gc_valor_em_reais($totais[4])) : null,
            __('Quantidades e valores do último dia do período. Nome, dono e condição são os de hoje.', 'gestao-coletiva'));
        
        $movimentos = $wpdb->get_results($wpdb->prepare(
            "SELECT m.*, r.codigo, r.nome, r.unidade, u.display_name AS pessoa FROM {$wpdb->prefix}gc_recurso_movimentos m
             JOIN {$wpdb->prefix}gc_recursos r ON r.id = m.recurso_id LEFT JOIN {$wpdb->users} u ON u.ID = m.usuario_id
             WHERE m.dono_id IN (" . implode(',', array_map('intval', $donos) ?: array(-1)) . ") AND m.data BETWEEN %s AND %s ORDER BY m.data, m.id",
            "$inicio 00:00:00", "$fim 23:59:59"
        ));
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Movimentações', 'gestao-coletiva'), array(
            array(__('Data', 'gestao-coletiva'), 11, 'L'),
            array(__('Objeto', 'gestao-coletiva'), 23, 'L'),
            array(__('Movimento', 'gestao-coletiva'), 14, 'L'),
            array(__('Descrição', 'gestao-coletiva'), 25, 'L'),
            array(__('Quem registrou', 'gestao-coletiva'), 14, 'L'),
            array(__('Valor', 'gestao-coletiva'), 13, 'R')
        ), array_map(function($movimento) {
            return array(mysql2date('d/m/Y', $movimento->data), "$movimento->nome ($movimento->codigo)", GC_Recurso::movimentos()[$movimento->tipo] ?? $movimento->tipo,
                $movimento->descricao, (string) $movimento->pessoa, $movimento->valor != 0 ? gc_valor_em_reais($movimento->valor) : '');
        }, $movimentos));
        
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Reservas e empréstimos', 'gestao-coletiva'), array(
            array(__('Objeto', 'gestao-coletiva'), 28, 'L'),
            array(__('Quem usa', 'gestao-coletiva'), 20, 'L'),
            array(__('De', 'gestao-coletiva'), 13, 'L'),
            array(__('Até', 'gestao-coletiva'), 13, 'L'),
            array(__('Devolução', 'gestao-coletiva'), 13, 'L'),
            array(__('Estado', 'gestao-coletiva'), 13, 'L')
        ), array_map(function($reserva) {
            return array("$reserva->nome ($reserva->codigo)", $reserva->solicitante . ($reserva->projeto ? ", $reserva->projeto" : ''), mysql2date('d/m/Y', $reserva->inicio), mysql2date('d/m/Y', $reserva->fim),
                $reserva->devolvida_em ? mysql2date('d/m/Y', $reserva->devolvida_em) : '', GC_Reserva::atrasada($reserva) ? __('Em atraso', 'gestao-coletiva') : GC_Reserva::estados()[$reserva->estado]);
        }, array_reverse($reservas)));
        
        $custos = GC_Recurso::custos(array('donos' => $donos, 'inicio' => $inicio, 'fim' => $fim));
        $vivos = array_filter($custos, function($custo) {
            return $custo->estado === 'previsto' || in_array($custo->estado, GC_Lancamento::REALIZADOS, true);
        });
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Despesas ligadas ao patrimônio', 'gestao-coletiva'), array(
            array(__('Data', 'gestao-coletiva'), 11, 'L'),
            array(__('Objeto', 'gestao-coletiva'), 30, 'L'),
            array(__('Custo de', 'gestao-coletiva'), 14, 'L'),
            array(__('Lançamento', 'gestao-coletiva'), 17, 'L'),
            array(__('Estado', 'gestao-coletiva'), 14, 'L'),
            array(__('Valor', 'gestao-coletiva'), 14, 'R')
        ), array_map(function($custo) {
            return array(mysql2date('d/m/Y', $custo->data_criacao), "$custo->nome ($custo->codigo)", GC_Recurso::tipos_de_custo()[$custo->tipo_custo] ?? '',
                $custo->numero_unico, gc_estado_para_texto($custo->estado), gc_valor_em_reais($custo->valor));
        }, $custos), $custos ? array(__('Total', 'gestao-coletiva'), '', '', '', '', gc_valor_em_reais(array_sum(array_column($vivos, 'valor', 'id')))) : null,
            __('Lançamentos de Finanças dos fundos que você pode ver. O total conta os previstos e os realizados, uma vez cada, mesmo se ligados a mais de um objeto.', 'gestao-coletiva'));
        
        return $blocos;
    }
    
    /** Dono pedido na tela, se a pessoa pode ver os valores dele; '' para todos */
    private static function dono_do_pedido() {
        $dono = $_GET['dono'] ?? '';
        return is_numeric($dono) && isset(self::donos_visiveis()[(int) $dono]) ? (int) $dono : '';
    }
    
    public static function relatorio($inicio, $fim, $dono) {
        $donos = $dono === '' ? array_keys(self::donos_visiveis()) : array($dono);
        return array(
            'tipo' => 'patrimonio', 'titulo' => __('Patrimônio', 'gestao-coletiva'), 'inicio' => $inicio, 'fim' => $fim,
            'fundo' => $dono === '' ? __('Coletivo e instâncias', 'gestao-coletiva') : GC_Recurso::nome_do_dono($dono),
            'slug' => $dono === '' ? 'todos' : sanitize_title(GC_Recurso::nome_do_dono($dono)),
            'blocos' => self::blocos($donos, $inicio, $fim)
        );
    }
    
    public static function url_exportar($formato, $argumentos) {
        return wp_nonce_url(add_query_arg(array('action' => 'gc_recursos_' . $formato) + $argumentos, admin_url('admin-ajax.php')), 'gc_recursos_exportar');
    }
    
    private function conferir_exportacao() {
        check_ajax_referer('gc_recursos_exportar');
        $dono = self::dono_do_pedido();
        if (!current_user_can('read') || (($_GET['dono'] ?? '') !== '' && $dono === '')) {
            wp_die(esc_html__('Relatório não encontrado.', 'gestao-coletiva'), '', array('response' => 404));
        }
        list($inicio, $fim) = gc_periodo_do_pedido('inicio', 'fim');
        return array($inicio, $fim, $dono);
    }
    
    public function pdf() {
        $relatorio = self::relatorio(...$this->conferir_exportacao());
        require_once GC_PLUGIN_PATH . 'includes/class-gc-pdf.php';
        GC_Pdf::relatorio($relatorio)->baixar("patrimonio-{$relatorio['slug']}-{$relatorio['inicio']}-{$relatorio['fim']}.pdf");
    }
    
    /** O inventário de hoje, com descrições e parâmetros, ou as reservas do período */
    public function csv() {
        list($inicio, $fim, $dono) = $this->conferir_exportacao();
        $donos = $dono === '' ? array_keys(self::donos_visiveis()) : array($dono);
        $reservas = ($_GET['lista'] ?? '') === 'reservas';
        
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . ($reservas ? "reservas-{$inicio}-{$fim}" : 'inventario-' . current_time('Y-m-d')) . '.csv"');
        
        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF");
        $escrever = function($linha) use ($saida) {
            // Um texto começado por estes sinais seria executado como fórmula pela planilha
            fputcsv($saida, array_map(function($valor) {
                $valor = (string) $valor;
                return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
            }, $linha), ';', '"', '');
        };
        $numero = function($valor, $casas = 2) {
            return number_format((float) $valor, $casas, ',', '');
        };
        
        if ($reservas) {
            $escrever(array('Reserva', 'Código', 'Objeto', 'De quem é', 'Quem usa', 'Projeto', 'Tarefa', 'Quantidade', 'De', 'Até', 'Retirada', 'Devolução', 'Quantidade devolvida', 'Estado', 'Custo previsto', 'Finalidade'));
            foreach (GC_Reserva::listar(array('donos' => $donos, 'inicio' => $inicio, 'fim' => $fim, 'limite' => 100000)) as $r) {
                $escrever(array($r->id, $r->codigo, $r->nome, GC_Recurso::nome_do_dono($r->dono_id), $r->solicitante, $r->projeto, $r->tarefa, $numero($r->quantidade, 3),
                    $r->inicio, $r->fim, $r->retirada_em, $r->devolvida_em, $r->quantidade_devolvida === null ? '' : $numero($r->quantidade_devolvida, 3), GC_Reserva::estados()[$r->estado], $numero($r->custo_previsto), $r->finalidade));
            }
        } else {
            $escrever(array('Código', 'Natureza', 'Nome', 'Categoria', 'De quem é', 'Descrição resumida', 'Descrição detalhada', 'Estado', 'Condição', 'Onde fica', 'Quantidade', 'Unidade', 'Valor estimado de cada unidade', 'Valor estimado total', 'Aquisição', 'Data da aquisição', 'Parâmetros'));
            foreach ($donos as $id) {
                foreach (GC_Recurso::listar(array('dono' => $id, 'limite' => 100000)) as $r) {
                    $escrever(array($r->codigo, GC_Recurso::naturezas()[$r->natureza], $r->nome, $r->categoria, GC_Recurso::nome_do_dono($r->dono_id), $r->descricao_curta, $r->descricao_detalhada,
                        GC_Recurso::estados()[$r->estado], GC_Recurso::condicoes()[$r->condicao] ?? '', $r->localizacao, $numero($r->quantidade, 3), $r->unidade, $numero($r->valor_unitario), $numero($r->quantidade * $r->valor_unitario),
                        GC_Recurso::aquisicoes()[$r->aquisicao_forma] ?? '', $r->aquisicao_data, implode('; ', array_map(function($p) { return "$p[0]: $p[1]"; }, self::parametros_em_texto($r)))));
                }
            }
        }
        fclose($saida);
        exit;
    }
    
    /** @return array [[nome, valor]] */
    public static function parametros_em_texto($recurso) {
        $lista = array();
        foreach (GC_Recurso::parametros($recurso->natureza) as $chave => $parametro) {
            $valor = $recurso->parametros[$chave] ?? '';
            if ($valor !== '') {
                $lista[] = array($parametro[0], $parametro[1] === 'date' ? mysql2date('d/m/Y', $valor) : ($parametro[1] === 'number' ? GC_Recurso::quantidade($valor) : $valor));
            }
        }
        // "Nome: valor", um por linha
        foreach (preg_split('/\R/', $recurso->parametros['outros'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $linha) {
            $partes = array_map('trim', explode(':', $linha, 2));
            $lista[] = count($partes) === 2 ? $partes : array(__('Outro', 'gestao-coletiva'), $partes[0]);
        }
        return $lista;
    }
}
