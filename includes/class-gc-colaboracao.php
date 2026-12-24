<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Colaboração: o trabalho nas tarefas e as horas dedicadas a elas.
 *
 * As tarefas, as horas e as regras são do Quilombo Lab (QL_Work). Aqui ficam as páginas, o relatório e as
 * exportações, que cruzam o trabalho com o dinheiro do fundo.
 */
class GC_Colaboracao {
    
    const PAGINAS = array('gc-colaboracao', 'gc-tarefas', 'gc-horas', 'gc-relatorio-horas');
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_filter('ql_suite_sections', array($this, 'secoes'));
        add_action('wp_ajax_gc_horas_csv', array($this, 'csv'));
        add_action('wp_ajax_gc_horas_pdf', array($this, 'pdf'));
    }
    
    public static function disponivel() {
        return class_exists('QL_Work');
    }
    
    /**
     * As três áreas da Gestão Coletiva, para as abas da suíte. O que não está aqui é Finanças
     */
    public function secoes($secoes) {
        $secoes['gestao-coletiva'] = array(
            array('label' => __('💰 Finanças', 'gestao-coletiva'), 'pages' => array()),
            array('label' => __('🧰 Recursos', 'gestao-coletiva'), 'pages' => array('gc-recursos')),
            array('label' => __('🤝 Colaboração', 'gestao-coletiva'), 'pages' => self::PAGINAS)
        );
        return $secoes;
    }
    
    public function adicionar_menus() {
        $paginas = array(
            'gc-recursos' => array(__('Recursos', 'gestao-coletiva'), __('🧰 Recursos', 'gestao-coletiva')),
            'gc-colaboracao' => array(__('Colaboração', 'gestao-coletiva'), __('🤝 Colaboração', 'gestao-coletiva')),
            'gc-tarefas' => array(__('Tarefas', 'gestao-coletiva'), __('├── Tarefas', 'gestao-coletiva')),
            'gc-horas' => array(__('Horas', 'gestao-coletiva'), __('├── Horas', 'gestao-coletiva')),
            'gc-relatorio-horas' => array(__('Relatório de horas', 'gestao-coletiva'), __('└── Relatório de horas', 'gestao-coletiva'))
        );
        foreach ($paginas as $pagina => $nomes) {
            add_submenu_page('gestao-coletiva', $nomes[0], $nomes[1], 'read', $pagina, array($this, 'pagina'));
        }
    }
    
    public function pagina() {
        $pagina = sanitize_key($_GET['page']);
        if ($pagina === 'gc-recursos') {
            include GC_PLUGIN_PATH . 'admin/views/recursos/recursos.php';
            return;
        }
        if (!self::disponivel()) {
            echo '<div class="wrap"><h1>' . esc_html__('Colaboração', 'gestao-coletiva') . '</h1><div class="notice notice-warning inline"><p>'
                . esc_html__('A Colaboração usa os projetos e as tarefas do Quilombo Laboratório. Instale ou ative a versão 1.9.0 ou mais nova desse plugin.', 'gestao-coletiva')
                . '</p></div></div>';
            return;
        }
        
        $projetos = QL_Work::get_projects();
        $projeto_id = self::projeto_do_pedido($projetos);
        // Sem escolher um projeto, valem todos de que a pessoa participa
        $ids = $projeto_id ? array($projeto_id) : array_keys($projetos);
        
        if ($pagina === 'gc-tarefas' && !empty($_GET['tarefa'])) {
            include GC_PLUGIN_PATH . 'admin/views/colaboracao/tarefa.php';
            return;
        }
        $telas = array('gc-colaboracao' => 'painel', 'gc-tarefas' => 'tarefas', 'gc-horas' => 'horas', 'gc-relatorio-horas' => 'relatorio');
        include GC_PLUGIN_PATH . 'admin/views/colaboracao/' . $telas[$pagina] . '.php';
    }
    
    /** Projeto do Laboratório pedido na tela, se a pessoa participa dele; 0 para todos */
    private static function projeto_do_pedido($projetos) {
        $id = isset($_GET['projeto']) ? intval($_GET['projeto']) : 0;
        return isset($projetos[$id]) ? $id : 0;
    }
    
    public static function seletor_projeto($projetos, $projeto_id) {
        echo '<label>' . esc_html__('Projeto', 'gestao-coletiva') . ' <select name="projeto"><option value="0">'
            . esc_html__('Todos os meus projetos', 'gestao-coletiva') . '</option>';
        foreach ($projetos as $id => $projeto) {
            echo '<option value="' . (int) $id . '"' . selected($projeto_id, $id, false) . '>' . esc_html($projeto->name) . '</option>';
        }
        echo '</select></label>';
    }
    
    public static function url($pagina, $argumentos = array()) {
        return add_query_arg(array('page' => $pagina) + $argumentos, admin_url('admin.php'));
    }
    
    /** Horas decimais da tarefa, como 1h30 */
    public static function horas($horas) {
        return QL_Work::format_time($horas * 3600);
    }
    
    /** Iniciar, continuar ou pausar. A página recarrega porque outra tarefa pode ter sido pausada */
    public static function botoes_cronometro($tarefa_id, $aberto, $concluida) {
        ob_start();
        ?>
        <div class="ql-work gc-cronometro" data-task-id="<?php echo (int) $tarefa_id; ?>" data-work-reload>
            <?php if ($aberto): echo QL_Work::render_clock($aberto); endif; ?>
            <?php if ($aberto && $aberto->status === 'running'): ?>
            <button type="button" class="button button-small" data-work="pause"><?php _e('⏸ Pausar', 'gestao-coletiva'); ?></button>
            <?php elseif (!$concluida): ?>
            <button type="button" class="button button-small" data-work="start"><?php $aberto ? _e('▶ Continuar', 'gestao-coletiva') : _e('▶ Iniciar', 'gestao-coletiva'); ?></button>
            <?php endif; ?>
            <?php if ($aberto): ?>
            <a class="button button-small" href="<?php echo esc_url(self::url('gc-tarefas', array('tarefa' => $tarefa_id))); ?>"><?php _e('⏹ Parar e registrar', 'gestao-coletiva'); ?></a>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /** Fundo do projeto, se a pessoa pode ver as finanças dele */
    private static function fundo_visivel($projeto_id) {
        global $wpdb;
        $fundo_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}gc_projetos WHERE ql_project_id = %d", $projeto_id));
        return $fundo_id && GC_Permissao::pode('ver', $fundo_id) ? (int) $fundo_id : 0;
    }
    
    // ==================== Relatório de horas ====================
    
    /**
     * Nos mesmos blocos dos relatórios de finanças: serve para a tela e para o PDF
     */
    public static function relatorio($inicio, $fim, $projetos, $projeto_id) {
        $filtros = array('projects' => $projeto_id ? array($projeto_id) : array_keys($projetos), 'from' => $inicio, 'to' => $fim);
        $por_pessoa = QL_Work::get_totals('user', $filtros);
        $por_projeto = QL_Work::get_totals('project', $filtros);
        $por_tarefa = QL_Work::get_totals('task', $filtros);
        
        $soma = function($grupo, $tipo) {
            return array_sum(array_column($grupo, $tipo));
        };
        $tempo = function($segundos) {
            return $segundos ? QL_Work::format_time($segundos) : '';
        };
        $total = $soma($por_pessoa, 'total');
        
        $itens = array(array(__('Horas registradas', 'gestao-coletiva'), QL_Work::format_time($total),
            sprintf(_n('%d pessoa', '%d pessoas', count($por_pessoa), 'gestao-coletiva'), count($por_pessoa))));
        foreach (array(
            'voluntary' => __('Voluntárias', 'gestao-coletiva'),
            'indirect' => __('Remuneradas por fora', 'gestao-coletiva'),
            'direct' => __('Remuneradas pelo projeto', 'gestao-coletiva')
        ) as $tipo => $nome) {
            $segundos = $soma($por_pessoa, $tipo);
            $itens[] = array($nome, QL_Work::format_time($segundos), $total ? round($segundos / $total * 100) . '%' : '');
        }
        $blocos = array(array('tipo' => 'resumo', 'itens' => $itens));
        
        $sem_tipo = $soma($por_pessoa, '');
        if ($sem_tipo) {
            $blocos[] = array('tipo' => 'aviso', 'texto' => sprintf(
                __('%s estão sem o tipo de trabalho informado. Corrija os registros para que entrem na divisão acima.', 'gestao-coletiva'), QL_Work::format_time($sem_tipo)
            ));
        }
        
        $grupo = function($titulo, $primeira, $linhas) use ($tempo, $soma) {
            return GC_Relatorio_Elaborado::tabela($titulo, array(
                array($primeira, 40, 'L'),
                array(__('Voluntárias', 'gestao-coletiva'), 15, 'R'),
                array(__('Por fora', 'gestao-coletiva'), 15, 'R'),
                array(__('Pelo projeto', 'gestao-coletiva'), 15, 'R'),
                array(__('Total', 'gestao-coletiva'), 15, 'R')
            ), array_values(array_map(function($linha) use ($tempo) {
                return array($linha['name'] !== '' ? $linha['name'] : __('Conta ou item removido', 'gestao-coletiva'),
                    $tempo($linha['voluntary']), $tempo($linha['indirect']), $tempo($linha['direct']), $tempo($linha['total']));
            }, $linhas)), array(__('Total', 'gestao-coletiva'), $tempo($soma($linhas, 'voluntary')), $tempo($soma($linhas, 'indirect')),
                $tempo($soma($linhas, 'direct')), $tempo($soma($linhas, 'total'))));
        };
        if (!$projeto_id && count($por_projeto) > 1) {
            $blocos[] = $grupo(__('Por projeto', 'gestao-coletiva'), __('Projeto', 'gestao-coletiva'), $por_projeto);
        }
        $blocos[] = $grupo(__('Por pessoa', 'gestao-coletiva'), __('Pessoa', 'gestao-coletiva'), $por_pessoa);
        
        // O estimado vale para a tarefa toda, então se compara com todas as horas dela
        $tarefas = array_filter(QL_Work::get_tasks(array('projects' => $filtros['projects'], 'limit' => 5000)), function($tarefa) use ($por_tarefa) {
            return isset($por_tarefa[$tarefa->id]);
        });
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Tarefas trabalhadas', 'gestao-coletiva'), array(
            array(__('Tarefa', 'gestao-coletiva'), 40, 'L'),
            array(__('Estado', 'gestao-coletiva'), 15, 'L'),
            array(__('No período', 'gestao-coletiva'), 15, 'R'),
            array(__('Efetivo', 'gestao-coletiva'), 15, 'R'),
            array(__('Estimado', 'gestao-coletiva'), 15, 'R')
        ), array_values(array_map(function($tarefa) use ($por_tarefa, $tempo) {
            return array(
                ($tarefa->parent_title ? $tarefa->parent_title . ' / ' : '') . $tarefa->title,
                QL_Work::get_status_label($tarefa->status),
                $tempo($por_tarefa[$tarefa->id]['total']),
                self::horas($tarefa->actual_hours),
                $tarefa->estimated_hours > 0 ? self::horas($tarefa->estimated_hours) : '—'
            );
        }, $tarefas)), null, __('Efetivo e estimado são da tarefa toda, sem contar as subtarefas, que têm a própria linha.', 'gestao-coletiva'));
        
        if ($projeto_id && self::fundo_visivel($projeto_id)) {
            $custos = array_filter(QL_Work::get_labor_costs($projeto_id), 'array_sum');
            if ($custos) {
                $nomes = array_column(QL_Work::get_tasks(array('projects' => array($projeto_id), 'limit' => 5000)), 'title', 'id');
                $linhas = array();
                foreach ($custos as $tarefa_id => $valores) {
                    $linhas[] = array($nomes[$tarefa_id] ?? "#$tarefa_id", gc_valor_em_reais($valores[0]), gc_valor_em_reais($valores[1]));
                }
                $blocos[] = GC_Relatorio_Elaborado::tabela(__('Trabalho remunerado pelo projeto', 'gestao-coletiva'), array(
                    array(__('Tarefa', 'gestao-coletiva'), 60, 'L'),
                    array(__('Ainda previsto', 'gestao-coletiva'), 20, 'R'),
                    array(__('Já pago', 'gestao-coletiva'), 20, 'R')
                ), $linhas, array(__('Total', 'gestao-coletiva'), gc_valor_em_reais(array_sum(array_column($custos, 0))), gc_valor_em_reais(array_sum(array_column($custos, 1)))),
                    __('Valores de todo o projeto, e não só do período. Vêm dos lançamentos de Finanças.', 'gestao-coletiva'));
            }
        }
        
        $registros = QL_Work::get_entries($filtros + array('limit' => 20000));
        $blocos[] = GC_Relatorio_Elaborado::tabela(__('Ações realizadas', 'gestao-coletiva'), array(
            array(__('Dia', 'gestao-coletiva'), 11, 'L'),
            array(__('Pessoa', 'gestao-coletiva'), 17, 'L'),
            array(__('Tarefa', 'gestao-coletiva'), 24, 'L'),
            array(__('O que foi feito', 'gestao-coletiva'), 38, 'L'),
            array(__('Tempo', 'gestao-coletiva'), 10, 'R')
        ), array_map(function($registro) {
            return array(mysql2date('d/m/Y', $registro->work_date), (string) $registro->user_name, (string) $registro->task_title,
                (string) $registro->description, QL_Work::format_time($registro->seconds));
        }, $registros));
        
        return array(
            'tipo' => 'horas',
            'titulo' => __('Horas de trabalho', 'gestao-coletiva'),
            'inicio' => $inicio,
            'fim' => $fim,
            'fundo' => $projeto_id ? $projetos[$projeto_id]->name : __('Todos os meus projetos', 'gestao-coletiva'),
            'slug' => $projeto_id ? sanitize_title($projetos[$projeto_id]->name) : 'projetos',
            'blocos' => $blocos
        );
    }
    
    public static function url_exportar($formato, $inicio, $fim, $projeto_id, $extra = array()) {
        return wp_nonce_url(add_query_arg(array('action' => 'gc_horas_' . $formato, 'inicio' => $inicio, 'fim' => $fim, 'projeto' => (int) $projeto_id) + $extra,
            admin_url('admin-ajax.php')), 'gc_horas');
    }
    
    private function conferir_exportacao() {
        check_ajax_referer('gc_horas');
        if (!self::disponivel() || !current_user_can('read')) {
            wp_die(esc_html__('Relatório não encontrado.', 'gestao-coletiva'), '', array('response' => 404));
        }
        $projetos = QL_Work::get_projects();
        $projeto_id = self::projeto_do_pedido($projetos);
        if (!empty($_GET['projeto']) && !$projeto_id) {
            wp_die(esc_html__('Projeto não encontrado.', 'gestao-coletiva'), '', array('response' => 404));
        }
        list($inicio, $fim) = gc_periodo_do_pedido('inicio', 'fim');
        return array($inicio, $fim, $projetos, $projeto_id);
    }
    
    public function pdf() {
        $relatorio = self::relatorio(...$this->conferir_exportacao());
        require_once GC_PLUGIN_PATH . 'includes/class-gc-pdf.php';
        GC_Pdf::relatorio($relatorio)->baixar("horas-{$relatorio['slug']}-{$relatorio['inicio']}-{$relatorio['fim']}.pdf");
    }
    
    public function csv() {
        list($inicio, $fim, $projetos, $projeto_id) = $this->conferir_exportacao();
        
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . "horas-{$inicio}-{$fim}.csv" . '"');
        
        // Um texto começado por estes sinais seria executado como fórmula pela planilha
        $texto = function($valor) {
            $valor = (string) $valor;
            return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
        };
        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF");
        fputcsv($saida, array('Dia', 'Pessoa', 'Projeto', 'Tarefa', 'Ações realizadas', 'Tipo de trabalho', 'Horas', 'Origem'), ';', '"', '');
        foreach (QL_Work::get_entries(array(
            'projects' => $projeto_id ? array($projeto_id) : array_keys($projetos),
            'from' => $inicio, 'to' => $fim, 'user' => isset($_GET['pessoa']) ? intval($_GET['pessoa']) : 0, 'limit' => 100000
        )) as $registro) {
            fputcsv($saida, array(
                mysql2date('d/m/Y', $registro->work_date),
                $texto($registro->user_name),
                $texto($registro->project_name),
                $texto($registro->task_title),
                $texto($registro->description),
                QL_Work::get_type_label($registro->work_type),
                number_format($registro->seconds / 3600, 2, ',', ''),
                $registro->source === 'timer' ? 'Cronômetro' : 'Lançamento direto'
            ), ';', '"', '');
        }
        fclose($saida);
        exit;
    }
}
