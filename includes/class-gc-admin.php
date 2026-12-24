<?php

if (!defined('ABSPATH')) {
    exit;
}

class GC_Admin {
    
    public function __construct() {
        // Only register admin menu hooks if in admin area
        if (is_admin()) {
            add_action('admin_menu', array($this, 'add_admin_menu'));
        }
        
        // Always register AJAX hooks (they work in both admin and frontend)
        add_action('wp_ajax_gc_criar_lancamento', array($this, 'ajax_criar_lancamento'));
        add_action('wp_ajax_gc_editar_lancamento', array($this, 'ajax_editar_lancamento'));
        add_action('wp_ajax_gc_atualizar_estado', array($this, 'ajax_atualizar_estado'));
        add_action('wp_ajax_gc_criar_contestacao', array($this, 'ajax_criar_contestacao'));
        add_action('wp_ajax_gc_responder_contestacao', array($this, 'ajax_responder_contestacao'));
        add_action('wp_ajax_gc_analisar_contestacao', array($this, 'ajax_analisar_contestacao'));
        add_action('wp_ajax_gc_upload_relatorio', array($this, 'ajax_upload_relatorio'));
        add_action('wp_ajax_gc_excluir_relatorio', array($this, 'ajax_excluir_relatorio'));
        add_action('wp_ajax_gc_salvar_configuracoes', array($this, 'ajax_salvar_configuracoes'));
        add_action('wp_ajax_gc_gerar_certificado', array($this, 'ajax_gerar_certificado'));
        add_action('wp_ajax_nopriv_gc_gerar_certificado', array($this, 'ajax_gerar_certificado'));
        add_action('wp_ajax_gc_verificar_certificado', array($this, 'ajax_verificar_certificado'));
        add_action('wp_ajax_nopriv_gc_verificar_certificado', array($this, 'ajax_verificar_certificado'));
        add_action('wp_ajax_gc_exportar_csv', array($this, 'exportar_csv'));
        add_action('wp_ajax_nopriv_gc_exportar_csv', array($this, 'exportar_csv'));
        
        add_action('wp_ajax_nopriv_gc_criar_lancamento', array($this, 'ajax_criar_lancamento'));
        add_action('wp_ajax_gc_buscar_lancamento', array($this, 'ajax_buscar_lancamento'));
        add_action('wp_ajax_nopriv_gc_buscar_lancamento', array($this, 'ajax_buscar_lancamento'));
        add_action('wp_ajax_gc_get_pix_info', array($this, 'ajax_get_pix_info'));
        add_action('wp_ajax_nopriv_gc_get_pix_info', array($this, 'ajax_get_pix_info'));
        add_action('wp_ajax_gc_gerar_relatorio', array($this, 'ajax_gerar_relatorio'));
        add_action('wp_ajax_gc_relatorio_pdf', array($this, 'relatorio_pdf'));
        GC_Colaboracao::get_instance();
        GC_Recursos::get_instance();
        add_action('wp_ajax_nopriv_gc_relatorio_pdf', array($this, 'relatorio_pdf'));
        add_action('wp_ajax_gc_certificado_pdf', array($this, 'certificado_pdf'));
        add_action('wp_ajax_gc_processar_vencimentos_manual', array($this, 'ajax_processar_vencimentos_manual'));
        add_action('wp_ajax_gc_limpar_periodo', array($this, 'ajax_limpar_periodo'));
        add_action('wp_ajax_gc_limpar_repetidos', array($this, 'ajax_limpar_repetidos'));
        add_action('wp_ajax_gc_limpar_tudo', array($this, 'ajax_limpar_tudo'));
        add_action('wp_ajax_gc_finalizar_disputa', array($this, 'ajax_finalizar_disputa'));
        add_action('wp_ajax_gc_registrar_resultado', array($this, 'ajax_registrar_resultado'));
        add_action('wp_ajax_gc_ver_contestacao', array($this, 'ajax_ver_contestacao'));
        add_action('wp_ajax_gc_cancelar_recorrencia', array($this, 'ajax_cancelar_recorrencia'));
        add_action('wp_ajax_gc_aceitar_lembretes', array($this, 'ajax_aceitar_lembretes'));
        add_action('wp_ajax_gc_obter_tipo_lancamento', array($this, 'ajax_obter_tipo_lancamento'));
        add_action('wp_ajax_nopriv_gc_obter_tipo_lancamento', array($this, 'ajax_obter_tipo_lancamento'));
        add_action('wp_ajax_gc_listar_contestacoes_lancamento', array($this, 'ajax_listar_contestacoes_lancamento'));
        add_action('wp_ajax_nopriv_gc_listar_contestacoes_lancamento', array($this, 'ajax_listar_contestacoes_lancamento'));
        add_action('wp_ajax_gc_verificar_limite_anonimo', array($this, 'ajax_verificar_limite_anonimo'));
        add_action('wp_ajax_nopriv_gc_verificar_limite_anonimo', array($this, 'ajax_verificar_limite_anonimo'));
        
        // AJAX handlers para projetos v2.0.0
        add_action('wp_ajax_gc_criar_projeto', array($this, 'ajax_criar_projeto'));
        add_action('wp_ajax_gc_editar_projeto', array($this, 'ajax_editar_projeto'));
        add_action('wp_ajax_gc_obter_projeto', array($this, 'ajax_obter_projeto'));
        add_action('wp_ajax_gc_gerenciar_membros', array($this, 'ajax_gerenciar_membros'));
        add_action('wp_ajax_gc_salvar_configuracoes_projeto', array($this, 'ajax_salvar_configuracoes_projeto'));
        
        if (!wp_next_scheduled('gc_processar_vencimentos')) {
            wp_schedule_event(time(), 'hourly', 'gc_processar_vencimentos');
        }
        
        add_action('gc_processar_vencimentos', array($this, 'processar_vencimentos_cron'));
    }
    
    public function add_admin_menu() {
        // Menu principal - Visão geral de toda a plataforma
        add_menu_page(
            __('Gestão Coletiva', 'gestao-coletiva'),
            __('Gestão Coletiva', 'gestao-coletiva'),
            'read',
            'gestao-coletiva',
            array($this, 'painel_page'),
            'dashicons-groups',
            30
        );
        
        // Painel - Visão consolidada de todos os projetos
        add_submenu_page(
            'gestao-coletiva',
            __('Painel Geral', 'gestao-coletiva'),
            __('🏠 Painel', 'gestao-coletiva'),
            'read',
            'gestao-coletiva',
            array($this, 'painel_page')
        );
        
        // === COLETIVO - QUILOMBO CIÊNCIA ===
        add_submenu_page(
            'gestao-coletiva',
            __('Coletivo', 'gestao-coletiva'),
            __('🏛️ Coletivo', 'gestao-coletiva'),
            'read',
            'gc-coletivo',
            array($this, 'coletivo_page')
        );
        
        add_submenu_page(
            'gestao-coletiva',
            __('Lançamentos - Coletivo', 'gestao-coletiva'),
            __('├── Lançamentos', 'gestao-coletiva'),
            'read',
            'gc-lancamentos',
            array($this, 'central_lancamentos_page')
        );
        
        add_submenu_page(
            'gestao-coletiva',
            __('Relatórios - Coletivo', 'gestao-coletiva'),
            __('├── Relatórios', 'gestao-coletiva'),
            'read',
            'gc-relatorios',
            array($this, 'central_relatorios_page')
        );
        
        add_submenu_page(
            'gestao-coletiva',
            __('Contestações - Coletivo', 'gestao-coletiva'),
            __('└── Contestações', 'gestao-coletiva'),
            'read',
            'gc-contestacoes',
            array($this, 'central_contestacoes_page')
        );
        
        // === PROJETOS ===
        add_submenu_page(
            'gestao-coletiva',
            __('Gerenciar Projetos', 'gestao-coletiva'),
            __('🌳 Projetos', 'gestao-coletiva'),
            'read',
            'gc-projetos',
            array($this, 'projetos_page')
        );
        
        // Recursos e Colaboração
        GC_Recursos::get_instance()->adicionar_menus();
        GC_Colaboracao::get_instance()->adicionar_menus();
        
        
        // === CONFIGURAÇÕES ===
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'gestao-coletiva',
                __('Configurações do Plugin', 'gestao-coletiva'),
                __('⚙️ Configurações Plugin', 'gestao-coletiva'),
                'manage_options',
                'gc-configuracoes-plugin',
                array($this, 'configuracoes_plugin_page')
            );
            
            // Configuração de trilha foi movida para o plugin Quilombo Laboratório
            // Menu removido conforme especificação do sistema
            
        }
    }
    
    // === PÁGINAS PRINCIPAIS ===
    public function painel_page() {
        include GC_PLUGIN_PATH . 'admin/views/painel.php';
    }
    
    // === COLETIVO ===
    public function coletivo_page() {
        $coletivo_id = GC_Permissao::fundo_do_pedido(array());
        if (GC_Projeto::get_by_id($coletivo_id) && !GC_Permissao::pode('ver', $coletivo_id)) {
            wp_die(esc_html__('Você não tem permissão para ver este fundo.', 'gestao-coletiva'));
        }
        $_GET['projeto_id'] = $coletivo_id;
        include GC_PLUGIN_PATH . 'admin/views/coletivo/coletivo.php';
    }
    
    /**
     * Fundo da tela: o escolhido, se a pessoa puder vê-lo; senão, o do coletivo ou o
     * primeiro que ela puder ver
     */
    private function definir_fundo() {
        $id = GC_Permissao::fundo_do_pedido($_GET);
        if (!GC_Permissao::pode('ver', $id)) {
            $id = GC_Permissao::fundo_do_pedido(array());
        }
        if (!GC_Permissao::pode('ver', $id)) {
            $visiveis = GC_Projeto::get_all();
            if (!$visiveis) {
                wp_die(esc_html__('Você não tem permissão para ver nenhum fundo.', 'gestao-coletiva'));
            }
            $id = (int) $visiveis[0]->id;
        }
        $_GET['projeto_id'] = $id;
    }
    
    public function central_lancamentos_page() {
        $this->definir_fundo();
        include GC_PLUGIN_PATH . 'admin/views/coletivo/lancamentos.php';
    }
    
    public function central_relatorios_page() {
        $this->definir_fundo();
        include GC_PLUGIN_PATH . 'admin/views/coletivo/relatorios.php';
    }
    
    public function central_contestacoes_page() {
        $this->definir_fundo();
        include GC_PLUGIN_PATH . 'admin/views/coletivo/contestacoes.php';
    }
    
    // === PROJETOS ===
    public function projetos_page() {
        include GC_PLUGIN_PATH . 'admin/views/trilhas/projetos.php';
    }
    
    
    // === CONFIGURAÇÕES ===
    
    public function configuracoes_plugin_page() {
        include GC_PLUGIN_PATH . 'admin/views/configuracoes/configuracoes-plugin.php';
    }
    
    // Método trilha_coletivo_page removido - funcionalidade movida para Quilombo Laboratório
    
    
    public function ajax_criar_lancamento() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!class_exists('GC_Lancamento')) {
            wp_send_json_error(__('Sistema indisponível. Contate o administrador.', 'gestao-coletiva'));
            return;
        }
        
        $tipo = sanitize_text_field(wp_unslash($_POST['tipo']));
        
        $dados = array(
            'tipo' => $tipo,
            'descricao_curta' => sanitize_text_field(wp_unslash($_POST['descricao_curta'])),
            'descricao_detalhada' => sanitize_textarea_field(wp_unslash($_POST['descricao_detalhada'])),
            'valor' => floatval($_POST['valor']),
            'recorrencia' => isset($_POST['recorrencia']) ? sanitize_text_field(wp_unslash($_POST['recorrencia'])) : 'unica',
            'projeto_id' => GC_Permissao::fundo_do_pedido($_POST),
            'doacao_anonima' => !empty($_POST['doacao_anonima']),
            'aceita_lembretes' => !empty($_POST['aceita_lembretes']),
            'data_receita' => $tipo === 'receita' ? sanitize_text_field(wp_unslash($_POST['data_receita'] ?? '')) : ''
        );
        
        $pagamento = 'unico';
        if ($tipo === 'despesa' && isset($_POST['pagamento'])) {
            $pagamento = sanitize_key($_POST['pagamento']);
            $intervalo = sanitize_key($_POST['intervalo'] ?? 'mensal');
            $dados['data_prevista'] = sanitize_text_field(wp_unslash($_POST['data_prevista'] ?? ''));
            $dados['aceita_data_passada'] = true;
            $dados['recorrencia'] = $pagamento === 'recorrente' ? $intervalo : 'unica';
            if ($pagamento === 'recorrente') {
                $dados['valor_minimo'] = $_POST['valor_minimo'] ?? null;
                $dados['valor_maximo'] = $_POST['valor_maximo'] ?? null;
            }
        }
        
        // Antes de receber qualquer arquivo
        $permissao = GC_Lancamento::verificar_criacao($dados);
        if (is_wp_error($permissao)) {
            wp_send_json_error($permissao->get_error_message());
            return;
        }
        
        // Visitante não envia arquivos e tem um limite de contribuições por hora
        if (!is_user_logged_in()) {
            unset($_FILES['anexos']);
            $chave = 'gc_visita_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
            $feitas = (int) get_transient($chave);
            if ($feitas >= 10) {
                wp_send_json_error(__('Muitas contribuições seguidas. Tente novamente mais tarde ou entre na sua conta.', 'gestao-coletiva'));
                return;
            }
            set_transient($chave, $feitas + 1, HOUR_IN_SECONDS);
        }
        
        $comprovantes = $this->receber_comprovantes('anexos');
        if (is_wp_error($comprovantes)) {
            wp_send_json_error($comprovantes->get_error_message());
            return;
        }
        
        // O que ainda vai ser pago não tem comprovante: ele é exigido para efetivar
        $futura = substr($dados['data_prevista'] ?? '', 0, 10) > current_time('Y-m-d');
        if ($tipo === 'despesa' && !$comprovantes && !$futura) {
            wp_send_json_error(__('Anexe o comprovante da despesa: PDF, JPG, PNG ou GIF.', 'gestao-coletiva'));
            return;
        }
        $dados['anexos'] = $comprovantes ? array_column($comprovantes, 'url') : null;
        
        try {
            $parcelas = intval($_POST['parcelas'] ?? 0);
            $resultado = $pagamento === 'parcelado'
                ? GC_Lancamento::criar_parcelas($dados, $parcelas, $intervalo)
                : GC_Lancamento::criar($dados);
            
            if (is_wp_error($resultado)) {
                $this->descartar_comprovantes($comprovantes);
                wp_send_json_error($resultado->get_error_message());
            } else {
                $lancamento = GC_Lancamento::obter($resultado);
                wp_send_json_success(array(
                    'id' => $resultado,
                    'numero_unico' => $lancamento ? $lancamento->numero_unico : '',
                    'message' => $pagamento === 'parcelado'
                        ? sprintf(__('%d parcelas registradas. Este é o número da primeira.', 'gestao-coletiva'), $parcelas)
                        : __('Lançamento criado com sucesso!', 'gestao-coletiva')
                ));
            }
        } catch (Error $e) {
            error_log('Gestão Coletiva - Erro ao criar lançamento: ' . $e->getMessage());
            wp_send_json_error(__('Erro ao criar lançamento', 'gestao-coletiva') . ': ' . $e->getMessage());
        } catch (Exception $e) {
            error_log('Gestão Coletiva - Exceção ao criar lançamento: ' . $e->getMessage());
            wp_send_json_error(__('Erro ao criar lançamento', 'gestao-coletiva') . ': ' . $e->getMessage());
        }
    }
    
    /**
     * Guarda os arquivos enviados. Se um for recusado, nenhum fica: a pessoa precisa saber
     * que o lançamento não foi salvo, em vez de descobrir depois que falta o comprovante
     *
     * @return array|WP_Error Lista com 'url' e 'file' de cada arquivo
     */
    private function receber_comprovantes($campo) {
        $guardados = array();
        if (!isset($_FILES[$campo]['name']) || !is_array($_FILES[$campo]['name'])) {
            return $guardados;
        }
        
        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }
        
        foreach ($_FILES[$campo]['name'] as $i => $nome) {
            if ((int) $_FILES[$campo]['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            
            $arquivo = array();
            foreach (array('name', 'type', 'tmp_name', 'error', 'size') as $parte) {
                $arquivo[$parte] = $_FILES[$campo][$parte][$i];
            }
            
            $upload = wp_handle_upload($arquivo, array(
                'test_form' => false,
                'mimes' => array(
                    'pdf' => 'application/pdf',
                    'jpg|jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'gif' => 'image/gif'
                ),
                'unique_filename_callback' => function($dir, $name, $ext) {
                    return 'gc_' . time() . '_' . wp_generate_uuid4() . $ext;
                }
            ));
            
            if (!$upload || isset($upload['error'])) {
                $this->descartar_comprovantes($guardados);
                return new WP_Error('invalid_file', sprintf(
                    __('O arquivo "%1$s" não foi aceito: %2$s Nada foi salvo.', 'gestao-coletiva'),
                    sanitize_file_name($nome),
                    $upload['error'] ?? ''
                ));
            }
            $guardados[] = $upload;
        }
        
        return $guardados;
    }
    
    private function descartar_comprovantes($comprovantes) {
        foreach ($comprovantes as $comprovante) {
            wp_delete_file($comprovante['file']);
        }
    }
    
    public function ajax_editar_lancamento() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        if (!class_exists('GC_Lancamento')) {
            wp_send_json_error(__('Sistema indisponível. Contate o administrador.', 'gestao-coletiva'));
            return;
        }
        
        $lancamento_id = intval($_POST['lancamento_id']);
        
        // Verificar se o lançamento existe
        $lancamento = GC_Lancamento::obter($lancamento_id);
        if (!$lancamento) {
            wp_send_json_error(__('Lançamento não encontrado.', 'gestao-coletiva'));
            return;
        }
        
        // Verificar permissões de edição
        if (!GC_Lancamento::pode_editar($lancamento_id)) {
            wp_send_json_error(__('Você não tem permissão para editar este lançamento.', 'gestao-coletiva'));
            return;
        }
        
        $dados_atualizacao = array(
            'tipo' => sanitize_text_field(wp_unslash($_POST['tipo'])),
            'descricao_curta' => sanitize_text_field(wp_unslash($_POST['descricao_curta'])),
            'descricao_detalhada' => sanitize_textarea_field(wp_unslash($_POST['descricao_detalhada'])),
            'valor' => floatval($_POST['valor']),
            'recorrencia' => isset($_POST['recorrencia']) ? sanitize_text_field(wp_unslash($_POST['recorrencia'])) : $lancamento->recorrencia,
            'aceita_lembretes' => !empty($_POST['aceita_lembretes'])
        );
        
        // Só quando o formulário mostrou estes campos
        if ($dados_atualizacao['tipo'] === 'despesa' && isset($_POST['valor_previsto']) && $_POST['valor_previsto'] !== '') {
            foreach (array('valor_previsto', 'valor_minimo', 'valor_maximo') as $campo) {
                $dados_atualizacao[$campo] = $_POST[$campo] ?? null;
            }
        }
        if ($dados_atualizacao['tipo'] === 'despesa' && !empty($_POST['data_prevista'])
            && $_POST['data_prevista'] !== substr($lancamento->data_criacao, 0, 10)) {
            $dados_atualizacao['data_prevista'] = sanitize_text_field(wp_unslash($_POST['data_prevista']));
            $dados_atualizacao['aceita_data_passada'] = true;
        }
        // A data de uma receita é corrigida por quem cuida do fundo
        if ($dados_atualizacao['tipo'] === 'receita' && !empty($_POST['data_receita'])
            && $_POST['data_receita'] !== substr($lancamento->data_criacao, 0, 10)
            && GC_Permissao::pode('administrar', $lancamento->projeto_id)) {
            $dados_atualizacao['data_prevista'] = sanitize_text_field(wp_unslash($_POST['data_receita']));
        }
        
        // Para receitas, verificar opção de doação anônima
        if ($dados_atualizacao['tipo'] === 'receita') {
            // Quem doou decide; outra pessoa que edite não muda essa escolha
            $doacao_anonima = (int) $lancamento->autor_id === get_current_user_id()
                ? !empty($_POST['doacao_anonima'])
                : (bool) $lancamento->doacao_anonima;
            // Sem cadastro não há nome a mostrar; com cadastro, vale o limite
            if ($doacao_anonima && $lancamento->autor_id
                && !gc_pode_doacao_anonima($dados_atualizacao['valor'], $lancamento->autor_id, $lancamento->projeto_id, $lancamento_id)) {
                $doacao_anonima = false;
            }
            $dados_atualizacao['doacao_anonima'] = $doacao_anonima;
        } else {
            $dados_atualizacao['doacao_anonima'] = false;
        }
        
        // Processar anexos existentes (remoções)
        $anexos_atuais = $lancamento->anexos ? (is_array($lancamento->anexos) ? $lancamento->anexos : json_decode($lancamento->anexos, true)) : array();
        $remover_anexos = isset($_POST['remover_anexos']) ? array_map('intval', $_POST['remover_anexos']) : array();
        
        // Remover anexos selecionados
        foreach ($remover_anexos as $indice) {
            if (isset($anexos_atuais[$indice])) {
                unset($anexos_atuais[$indice]);
            }
        }
        
        // Reindexar array
        $anexos_atuais = array_values($anexos_atuais);
        
        $comprovantes = $this->receber_comprovantes('novos_anexos');
        if (is_wp_error($comprovantes)) {
            wp_send_json_error($comprovantes->get_error_message());
            return;
        }
        $anexos_atuais = array_merge($anexos_atuais, array_column($comprovantes, 'url'));
        
        // A prevista pode estar sem comprovante, que é exigido para efetivar; mas não pode perder o que tem
        if ($dados_atualizacao['tipo'] === 'despesa' && !$anexos_atuais && !($lancamento->estado === 'previsto' && GC_Lancamento::falta_comprovante($lancamento))) {
            wp_send_json_error(__('A despesa precisa de pelo menos um comprovante. Nada foi salvo.', 'gestao-coletiva'));
            return;
        }
        
        // Atualizar anexos se houver
        if (!empty($anexos_atuais)) {
            $dados_atualizacao['anexos'] = $anexos_atuais;
        } else {
            $dados_atualizacao['anexos'] = null;
        }
        
        try {
            $resultado = GC_Lancamento::atualizar($lancamento_id, $dados_atualizacao);
            
            if (is_wp_error($resultado)) {
                $this->descartar_comprovantes($comprovantes);
                wp_send_json_error($resultado->get_error_message());
            } else {
                wp_send_json_success(array(
                    'id' => $lancamento_id,
                    'message' => __('Lançamento atualizado com sucesso!', 'gestao-coletiva')
                ));
            }
        } catch (Error $e) {
            error_log('Gestão Coletiva - Erro ao editar lançamento: ' . $e->getMessage());
            wp_send_json_error(__('Erro ao editar lançamento', 'gestao-coletiva') . ': ' . $e->getMessage());
        } catch (Exception $e) {
            error_log('Gestão Coletiva - Exceção ao editar lançamento: ' . $e->getMessage());
            wp_send_json_error(__('Erro ao editar lançamento', 'gestao-coletiva') . ': ' . $e->getMessage());
        }
    }
    
    public function ajax_atualizar_estado() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $resultado = GC_Lancamento::decidir(intval($_POST['id']), sanitize_text_field(wp_unslash($_POST['estado'])));
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        } else {
            wp_send_json_success(__('Estado atualizado com sucesso!', 'gestao-coletiva'));
        }
    }
    
    public function ajax_criar_contestacao() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Você precisa estar logado para criar uma contestação.', 'gestao-coletiva'));
            return;
        }
        
        if (!class_exists('GC_Contestacao')) {
            wp_send_json_error(__('Sistema indisponível. Contate o administrador.', 'gestao-coletiva'));
            return;
        }
        
        $lancamento_id = intval($_POST['lancamento_id']);
        
        // Verificar se ainda é possível contestar (limite de contestações)
        if (!GC_Lancamento::pode_contestar($lancamento_id)) {
            $limite = GC_Database::get_setting('limite_contestacoes_por_lancamento');
            $mensagem = $limite 
                ? sprintf(__('Este lançamento já atingiu o limite máximo de %d contestações.', 'gestao-coletiva'), $limite)
                : __('Este lançamento não pode mais ser contestado.', 'gestao-coletiva');
            wp_send_json_error($mensagem);
            return;
        }
        
        $dados = array(
            'lancamento_id' => $lancamento_id,
            'tipo' => sanitize_text_field(wp_unslash($_POST['tipo'])),
            'descricao' => sanitize_textarea_field(wp_unslash($_POST['descricao']))
        );
        
        if (isset($_FILES['comprovante']) && $_FILES['comprovante']['error'] === 0) {
            $upload = wp_handle_upload($_FILES['comprovante'], array(
                'test_form' => false,
                'mimes' => array('pdf' => 'application/pdf', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png')
            ));
            if ($upload && !isset($upload['error'])) {
                $dados['comprovante'] = $upload['url'];
            }
        }
        
        try {
            $resultado = GC_Contestacao::criar($dados);
            
            if (is_wp_error($resultado)) {
                wp_send_json_error($resultado->get_error_message());
            } else {
                wp_send_json_success(array(
                    'id' => $resultado,
                    'message' => __('Contestação criada com sucesso!', 'gestao-coletiva')
                ));
            }
        } catch (Error $e) {
            wp_send_json_error(__('Erro ao processar a solicitação. Contate o administrador.', 'gestao-coletiva'));
        }
    }
    
    public function ajax_responder_contestacao() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $contestacao_id = intval($_POST['contestacao_id']);
        
        if (!GC_Contestacao::pode_responder($contestacao_id)) {
            wp_die(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $resposta = sanitize_textarea_field(wp_unslash($_POST['resposta']));
        $novo_estado = sanitize_text_field(wp_unslash($_POST['novo_estado']));
        
        // Capturar correções se fornecidas
        $correcoes = array();
        if (isset($_POST['corrigir_valor']) && !empty($_POST['novo_valor'])) {
            $correcoes['valor'] = floatval($_POST['novo_valor']);
        }
        if (isset($_POST['corrigir_descricao']) && !empty($_POST['nova_descricao_curta'])) {
            $correcoes['descricao_curta'] = sanitize_text_field(wp_unslash($_POST['nova_descricao_curta']));
        }
        if (isset($_POST['corrigir_detalhes']) && !empty($_POST['nova_descricao_detalhada'])) {
            $correcoes['descricao_detalhada'] = sanitize_textarea_field(wp_unslash($_POST['nova_descricao_detalhada']));
        }
        
        $resultado = GC_Contestacao::responder($contestacao_id, $resposta, $novo_estado, $correcoes);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        } elseif ($resultado === false) {
            wp_send_json_error(__('Erro ao responder contestação', 'gestao-coletiva'));
        } else {
            wp_send_json_success(__('Contestação respondida com sucesso!', 'gestao-coletiva'));
        }
    }
    
    public function ajax_analisar_contestacao() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $contestacao_id = intval($_POST['contestacao_id']);
        
        if (!GC_Contestacao::pode_analisar($contestacao_id)) {
            wp_die(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $aceitar = filter_var($_POST['aceitar'], FILTER_VALIDATE_BOOLEAN);
        
        $resultado = GC_Contestacao::analisar($contestacao_id, $aceitar);
        
        if ($resultado === false) {
            wp_send_json_error(__('Erro ao analisar contestação', 'gestao-coletiva'));
        } else {
            wp_send_json_success(__('Contestação analisada com sucesso!', 'gestao-coletiva'));
        }
    }
    
    public function ajax_upload_relatorio() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $projeto_id = GC_Permissao::fundo_do_pedido($_POST);
        if (!GC_Permissao::pode('administrar', $projeto_id)) {
            wp_die(__('Acesso negado', 'gestao-coletiva'));
        }
        
        if (!isset($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== 0) {
            wp_send_json_error(__('Erro no upload do arquivo', 'gestao-coletiva'));
        }
        
        $dados = array(
            'titulo' => sanitize_text_field(wp_unslash($_POST['titulo'])),
            'tipo' => sanitize_text_field(wp_unslash($_POST['tipo'])),
            'periodo' => sanitize_text_field(wp_unslash($_POST['periodo'])),
            'projeto_id' => $projeto_id
        );
        
        $arquivo_nome = GC_Relatorio::upload_arquivo($_FILES['arquivo'], $dados['tipo'], $dados['periodo']);
        
        if (is_wp_error($arquivo_nome)) {
            wp_send_json_error($arquivo_nome->get_error_message());
        }
        
        $resultado = GC_Relatorio::criar($dados, $arquivo_nome);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        } else {
            wp_send_json_success(array(
                'id' => $resultado,
                'message' => __('Relatório enviado com sucesso!', 'gestao-coletiva')
            ));
        }
    }
    
    public function ajax_excluir_relatorio() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $relatorio = GC_Relatorio::obter(isset($_POST['id']) ? intval($_POST['id']) : 0);
        if (!$relatorio || !GC_Permissao::pode('administrar', $relatorio->projeto_id)) {
            wp_send_json_error(__('Relatório não encontrado', 'gestao-coletiva'));
        }
        
        if (!GC_Relatorio::excluir($relatorio->id)) {
            wp_send_json_error(__('Erro ao excluir o relatório', 'gestao-coletiva'));
        }
        
        wp_send_json_success(__('Relatório excluído.', 'gestao-coletiva'));
    }
    
    public function ajax_salvar_configuracoes() {
        // Verificar nonce manualmente (check_ajax_referer às vezes falha)
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        if (!class_exists('GC_Database')) {
            wp_send_json_error(__('Sistema indisponível. Contate o administrador.', 'gestao-coletiva'));
            return;
        }
        
        $configuracoes = array(
            'logo_url',
            'prazo_efetivacao_horas',
            'prazo_resposta_contestacao_horas',
            'prazo_analise_resposta_horas',
            'prazo_publicacao_disputa_horas',
            'prazo_resolucao_disputa_dias',
            'limite_contestacoes_por_lancamento',
            'valor_maximo_doacao_anonima',
            'texto_agradecimento_certificado',
            'chave_pix',
            'nome_beneficiario_pix',
            'aviso_pix_coletivo',
            'lembrete_dias',
            'instrucao_recorrencia_banco',
            'texto_aceite_lembrete',
            'lembrete_assunto',
            'lembrete_texto'
        );
        $textos_longos = array('aviso_pix_coletivo', 'texto_agradecimento_certificado', 'instrucao_recorrencia_banco', 'texto_aceite_lembrete', 'lembrete_texto');
        
        $dados = wp_unslash($_POST);
        
        if (isset($dados['lembrete_dias'])) {
            $dias = GC_Compromisso::ler_dias($dados['lembrete_dias']);
            if (is_wp_error($dias)) {
                wp_send_json_error($dias->get_error_message());
                return;
            }
            $dados['lembrete_dias'] = implode(', ', $dias);
        }
        
        foreach (array('prazo_efetivacao_horas', 'prazo_resposta_contestacao_horas', 'prazo_analise_resposta_horas', 'prazo_publicacao_disputa_horas', 'prazo_resolucao_disputa_dias', 'limite_contestacoes_por_lancamento') as $campo) {
            $ilimitado = $campo === 'limite_contestacoes_por_lancamento' && isset($dados[$campo]) && $dados[$campo] === '';
            if (isset($dados[$campo]) && !$ilimitado && (!ctype_digit((string) $dados[$campo]) || (int) $dados[$campo] < 1)) {
                wp_send_json_error(__('Os prazos e o limite de contestações precisam ser números inteiros a partir de 1. Nada foi salvo.', 'gestao-coletiva'));
                return;
            }
        }
        
        if (isset($dados[GC_Permissao::CHAVE_LIMITE])) {
            $limite = GC_Permissao::normalizar_limite($dados[GC_Permissao::CHAVE_LIMITE]);
            if (is_wp_error($limite)) {
                wp_send_json_error($limite->get_error_message());
                return;
            }
            $dados[GC_Permissao::CHAVE_LIMITE] = $limite;
        }
        
        if (isset($dados['limite_anonimo_modo'])) {
            GC_Database::update_setting(GC_Permissao::CHAVE_MODO, $dados['limite_anonimo_modo'] === 'unico' ? 'unico' : 'projeto');
        }
        
        // O coletivo também é um projeto, com as próprias configurações
        $coletivo_id = (int) get_option('gc_projeto_padrao_id', 1);
        if (isset($dados['limite_anonimo_coletivo']) && !GC_Permissao::limite_unico()) {
            $limite = GC_Permissao::definir_limite_do_projeto($coletivo_id, $dados['limite_anonimo_coletivo']);
            if (is_wp_error($limite)) {
                wp_send_json_error($limite->get_error_message());
                return;
            }
        }
        if (isset($dados['chave_pix_coletivo_especifica'])) {
            GC_Database::update_setting("projeto_{$coletivo_id}_chave_pix_projeto", sanitize_text_field($dados['chave_pix_coletivo_especifica']));
        }
        
        try {
            foreach ($configuracoes as $config) {
                if (isset($dados[$config])) {
                    $valor = in_array($config, $textos_longos, true) ? sanitize_textarea_field($dados[$config]) : sanitize_text_field($dados[$config]);
                    GC_Database::update_setting($config, $valor);
                }
            }
            
            wp_send_json_success(__('Configurações salvas com sucesso!', 'gestao-coletiva'));
        } catch (Error $e) {
            wp_send_json_error(__('Erro ao salvar configurações. Contate o administrador.', 'gestao-coletiva'));
        }
    }
    
    public function ajax_gerar_certificado() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_die(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $id = intval($_POST['id']);
        $lancamento = GC_Lancamento::obter($id);
        
        if (!$lancamento) {
            wp_send_json_error(__('Lançamento não encontrado', 'gestao-coletiva'));
        }
        
        // Verificar permissões: apenas autor da doação ou administradores
        $user_id = get_current_user_id();
        $pode_gerar = GC_Lancamento::eh_autor_ou_administra($lancamento);
        
        if (!$pode_gerar) {
            wp_send_json_error(__('Você não tem permissão para gerar este certificado', 'gestao-coletiva'));
        }
        
        $certificado = GC_Lancamento::gerar_certificado($id);
        
        if (!$certificado) {
            wp_send_json_error(__('Não foi possível gerar o certificado', 'gestao-coletiva'));
        }
        
        wp_send_json_success($certificado);
    }
    
    public function ajax_verificar_certificado() {
        if (!isset($_POST['numero_unico'])) {
            wp_send_json_error(__('Número do certificado não informado', 'gestao-coletiva'));
        }
        
        $numero_unico = sanitize_text_field(wp_unslash($_POST['numero_unico']));
        
        if (empty($numero_unico)) {
            wp_send_json_error(__('Número do certificado não informado', 'gestao-coletiva'));
        }
        
        // Buscar lançamento pelo número único
        $lancamento = GC_Lancamento::obter_por_numero($numero_unico);
        
        if (!$lancamento || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
            wp_send_json_error(__('Certificado não encontrado', 'gestao-coletiva'));
        }
        
        // Verificar se o lançamento permite gerar certificado
        $certificado = GC_Lancamento::gerar_certificado($lancamento->id);
        
        if (!$certificado) {
            wp_send_json_error(__('Certificado não disponível para este lançamento', 'gestao-coletiva'));
        }
        
        // Retornar dados do certificado para verificação
        $verificacao = array(
            'valido' => true,
            'numero_unico' => $certificado['numero_unico'],
            'autor' => $certificado['autor'],
            'valor' => $certificado['valor'],
            'data_efetivacao' => $certificado['data_efetivacao'],
            'tipo' => $certificado['tipo'],
            'descricao_curta' => $certificado['descricao_curta'],
            'recorrencia' => $certificado['recorrencia'],
            'recorrencia_ativa' => $certificado['recorrencia_ativa'],
            'organizacao' => $certificado['organizacao']
        );
        
        wp_send_json_success($verificacao);
    }
    
    /**
     * Baixar o livro-caixa de um projeto no período. Só leitura, com o que a página já mostra
     */
    public function exportar_csv() {
        $projeto = GC_Projeto::se_puder_ver(GC_Projeto::get_by_id(isset($_GET['projeto_id']) ? intval($_GET['projeto_id']) : 0));
        if (!$projeto) {
            wp_die(esc_html__('Projeto não encontrado.', 'gestao-coletiva'), '', array('response' => 404));
        }
        
        list($inicio, $fim) = gc_periodo_do_pedido('inicio', 'fim');
        $lancamentos = GC_Lancamento::listar(array(
            'projeto_id' => $projeto->id,
            'data_inicio' => $inicio . ' 00:00:00',
            'data_fim' => $fim . ' 23:59:59',
            'order' => 'data_criacao ASC'
        ));
        
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name("livro-caixa-{$projeto->slug}-{$inicio}-{$fim}.csv") . '"');
        
        // Um texto começado por estes sinais seria executado como fórmula pela planilha
        $texto = function($valor) {
            return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
        };
        
        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF");
        fputcsv($saida, array('Data', 'Número', 'Descrição', 'Tipo', 'Valor', 'Estado', 'Autor', 'Forma', 'Valor esperado', 'Estimativa mínima', 'Estimativa máxima'), ';', '"', '');
        foreach ($lancamentos as $lancamento) {
            $autor = gc_deve_mostrar_autoria_publica($lancamento) ? get_user_by('ID', $lancamento->autor_id) : null;
            fputcsv($saida, array(
                mysql2date('d/m/Y', $lancamento->data_criacao),
                $lancamento->numero_unico,
                $texto($lancamento->descricao_curta),
                $lancamento->tipo === 'receita' ? 'Receita' : 'Despesa',
                number_format($lancamento->valor, 2, ',', ''),
                gc_estado_para_texto($lancamento->estado),
                $texto($autor ? $autor->display_name : (gc_deve_mostrar_autoria_publica($lancamento) ? 'Usuário removido' : 'Anônimo')),
                GC_Lancamento::texto_recorrencia($lancamento),
                $lancamento->valor_previsto === null ? '' : number_format($lancamento->valor_previsto, 2, ',', ''),
                $lancamento->valor_minimo === null ? '' : number_format($lancamento->valor_minimo, 2, ',', ''),
                $lancamento->valor_maximo === null ? '' : number_format($lancamento->valor_maximo, 2, ',', '')
            ), ';', '"', '');
        }
        exit;
    }
    
    public function ajax_obter_tipo_lancamento() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        $id = intval($_POST['id']);
        
        if (empty($id)) {
            wp_send_json_error(__('ID do lançamento não informado', 'gestao-coletiva'));
            return;
        }
        
        $lancamento = GC_Lancamento::obter($id);
        
        if (!$lancamento || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
            wp_send_json_error(__('Lançamento não encontrado', 'gestao-coletiva'));
            return;
        }
        
        wp_send_json_success(array(
            'tipo' => $lancamento->tipo,
            'numero_unico' => $lancamento->numero_unico
        ));
    }
    
    public function ajax_buscar_lancamento() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        $numero = sanitize_text_field(wp_unslash($_POST['numero']));
        
        if (empty($numero)) {
            wp_send_json_error(__('Número do lançamento não informado', 'gestao-coletiva'));
            return;
        }
        
        if (!class_exists('GC_Lancamento')) {
            wp_send_json_error(__('Sistema indisponível. Contate o administrador.', 'gestao-coletiva'));
            return;
        }
        
        try {
            $lancamento = GC_Lancamento::obter_por_numero($numero);
            
            if (!$lancamento || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
                wp_send_json_error(__('Lançamento não encontrado', 'gestao-coletiva'));
                return;
            }
            
            // Decodificar anexos se existir
            if ($lancamento->anexos && is_string($lancamento->anexos)) {
                $lancamento->anexos = json_decode($lancamento->anexos, true);
            }
            if (!is_array($lancamento->anexos)) {
                $lancamento->anexos = array();
            }
            
            // Verificar permissões para ações
            $estados_certificado = array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade');
            $user_id = get_current_user_id();
            $pode_gerar_certificado = in_array($lancamento->estado, $estados_certificado) && 
                                    $lancamento->tipo === 'receita' && 
                                    GC_Lancamento::eh_autor_ou_administra($lancamento);
            
            $estados_contestaveis = array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade');
            $pode_contestar = is_user_logged_in() && in_array($lancamento->estado, $estados_contestaveis);
            
            // Dados estruturados para o JavaScript
            $dados = array(
                'id' => $lancamento->id,
                'numero_unico' => $lancamento->numero_unico,
                'tipo' => $lancamento->tipo,
                'estado' => $lancamento->estado,
                'valor' => $lancamento->valor,
                'descricao_curta' => $lancamento->descricao_curta,
                'descricao_detalhada' => $lancamento->descricao_detalhada,
                'data_criacao' => $lancamento->data_criacao,
                'data_efetivacao' => $lancamento->data_efetivacao,
                'anexos' => GC_Lancamento::anexos_visiveis($lancamento),
                'recorrencia' => $lancamento->recorrencia,
                'recorrencia_ativa' => $lancamento->recorrencia_ativa,
                'pode_gerar_certificado' => $pode_gerar_certificado,
                'pode_contestar' => $pode_contestar
            );
            
            wp_send_json_success($dados);
        } catch (Error $e) {
            wp_send_json_error(__('Erro ao buscar lançamento. Contate o administrador.', 'gestao-coletiva'));
        }
    }
    
    public function ajax_get_pix_info() {
        // Não precisa verificar nonce para informações PIX públicas
        
        try {
            $projeto_id = GC_Permissao::fundo_do_pedido($_POST);
            $chave_pix = GC_Database::get_setting_by_project('chave_pix', $projeto_id);
            $nome_beneficiario = GC_Database::get_setting_by_project('nome_beneficiario_pix', $projeto_id);
            
            $data = array(
                'chave_pix' => $chave_pix,
                'nome_beneficiario' => $nome_beneficiario,
                'aviso_coletivo' => GC_Projeto::aviso_pix_coletivo($projeto_id)
            );
            
            wp_send_json_success($data);
        } catch (Error $e) {
            wp_send_json_error(__('Erro ao buscar informações PIX.', 'gestao-coletiva'));
        }
    }
    
    /**
     * Relatório para mostrar na tela
     */
    public function ajax_gerar_relatorio() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $relatorio = $this->relatorio_do_pedido();
        if (is_wp_error($relatorio)) {
            wp_send_json_error($relatorio->get_error_message());
        }
        
        wp_send_json_success(array(
            'html' => GC_Relatorio_Elaborado::html($relatorio),
            'pdf_url' => GC_Relatorio_Elaborado::url_pdf($relatorio['tipo'], $relatorio['inicio'], $relatorio['fim'], GC_Permissao::fundo_do_pedido($_GET))
        ));
    }
    
    /**
     * O mesmo relatório em PDF. Só leitura, com o que a pessoa já pode ver nas páginas
     */
    public function relatorio_pdf() {
        $relatorio = $this->relatorio_do_pedido();
        if (is_wp_error($relatorio)) {
            wp_die(esc_html($relatorio->get_error_message()), '', array('response' => 404));
        }
        
        require_once GC_PLUGIN_PATH . 'includes/class-gc-pdf.php';
        GC_Pdf::relatorio($relatorio)->baixar("{$relatorio['tipo']}-{$relatorio['slug']}-{$relatorio['inicio']}-{$relatorio['fim']}.pdf");
    }
    
    private function relatorio_do_pedido() {
        list($inicio, $fim) = gc_periodo_do_pedido('inicio', 'fim');
        $tipo = isset($_GET['tipo']) && is_string($_GET['tipo']) ? sanitize_key($_GET['tipo']) : '';
        return GC_Relatorio_Elaborado::gerar($tipo, $inicio, $fim, GC_Permissao::fundo_do_pedido($_GET));
    }
    
    public function certificado_pdf() {
        $lancamento = GC_Lancamento::obter(isset($_GET['id']) ? intval($_GET['id']) : 0);
        $certificado = $lancamento && GC_Lancamento::eh_autor_ou_administra($lancamento)
            ? GC_Lancamento::gerar_certificado($lancamento->id)
            : false;
        if (!$certificado) {
            wp_die(esc_html__('Certificado não encontrado.', 'gestao-coletiva'), '', array('response' => 404));
        }
        
        require_once GC_PLUGIN_PATH . 'includes/class-gc-pdf.php';
        GC_Pdf::certificado($certificado)->baixar("certificado-{$certificado['numero_unico']}.pdf");
    }
    
    public function ajax_processar_vencimentos_manual() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $lancamentos_processados = GC_Lancamento::processar_vencimentos();
        $recorrencias_criadas = GC_Lancamento::processar_recorrencias();
        $contestacoes_processadas = GC_Contestacao::processar_vencimentos();
        $lembretes_enviados = GC_Compromisso::enviar_lembretes();
        
        $message = sprintf(
            __('Processamento concluído! %d lançamentos processados, %d recorrências criadas, %d contestações processadas e %d lembretes enviados.', 'gestao-coletiva'),
            $lancamentos_processados,
            $recorrencias_criadas,
            $contestacoes_processadas,
            $lembretes_enviados
        );
        
        wp_send_json_success($message);
    }
    
    public function processar_vencimentos_cron() {
        $lancamentos_processados = GC_Lancamento::processar_vencimentos();
        $recorrencias_criadas = GC_Lancamento::processar_recorrencias();
        $contestacoes_processadas = GC_Contestacao::processar_vencimentos();
        
        // Lembrete não chega de madrugada
        if ((int) current_time('G') >= 8) {
            GC_Compromisso::enviar_lembretes();
        }
        
        if ($lancamentos_processados > 0 || $recorrencias_criadas > 0 || $contestacoes_processadas > 0) {
            error_log("Gestão Coletiva: Processados {$lancamentos_processados} lançamentos, {$recorrencias_criadas} recorrências criadas e {$contestacoes_processadas} contestações vencidas.");
        }
    }
    
    public function ajax_limpar_repetidos() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $resultado = GC_Database::limpar_repetidos();
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        }
        
        wp_send_json_success(sprintf(__('%d lançamentos repetidos apagados. Uma cópia deles ficou guardada no banco de dados.', 'gestao-coletiva'), $resultado));
    }
    
    public function ajax_limpar_periodo() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $data_inicial = sanitize_text_field(wp_unslash($_POST['data_inicial']));
        $data_final = sanitize_text_field(wp_unslash($_POST['data_final']));
        
        if (empty($data_inicial) || empty($data_final)) {
            wp_send_json_error(__('Datas inicial e final são obrigatórias', 'gestao-coletiva'));
        }
        
        if (strtotime($data_inicial) > strtotime($data_final)) {
            wp_send_json_error(__('Data inicial não pode ser maior que data final', 'gestao-coletiva'));
        }
        
        $resultado = GC_Database::limpar_lancamentos_periodo($data_inicial, $data_final);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        }
        
        $message = sprintf(
            __('Limpeza concluída! %d lançamentos foram removidos do período selecionado.', 'gestao-coletiva'),
            $resultado['lancamentos_removidos']
        );
        
        wp_send_json_success($message);
    }
    
    public function ajax_limpar_tudo() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $confirmacao = sanitize_text_field(wp_unslash($_POST['confirmacao']));
        
        if ($confirmacao !== 'confirmar') {
            wp_send_json_error(__('Confirmação necessária para prosseguir com a limpeza completa', 'gestao-coletiva'));
        }
        
        $resultado = GC_Database::limpar_todos_dados();
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        }
        
        $message = sprintf(
            __('Limpeza realizada! %d registros foram removidos de %d tabelas e as configurações voltaram ao padrão. Os projetos e os membros foram mantidos.', 'gestao-coletiva'),
            $resultado['registros_removidos'],
            $resultado['tabelas_limpas']
        );
        
        wp_send_json_success($message);
    }
    
    public function ajax_finalizar_disputa() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $contestacao_id = intval($_POST['contestacao_id']);
        
        if (!GC_Contestacao::pode_administrar($contestacao_id)) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
        }
        $link_postagem = sanitize_url(wp_unslash($_POST['link_postagem']));
        $link_votacao = sanitize_url(wp_unslash($_POST['link_votacao']));
        
        if (empty($contestacao_id)) {
            wp_send_json_error(__('ID da contestação é obrigatório', 'gestao-coletiva'));
        }
        
        if (empty($link_postagem)) {
            wp_send_json_error(__('Link da postagem no blog é obrigatório', 'gestao-coletiva'));
        }
        
        if (empty($link_votacao)) {
            wp_send_json_error(__('Link do formulário de votação é obrigatório', 'gestao-coletiva'));
        }
        
        // Validar URLs
        if (!filter_var($link_postagem, FILTER_VALIDATE_URL)) {
            wp_send_json_error(__('Link da postagem deve ser uma URL válida', 'gestao-coletiva'));
        }
        
        if (!filter_var($link_votacao, FILTER_VALIDATE_URL)) {
            wp_send_json_error(__('Link do formulário deve ser uma URL válida', 'gestao-coletiva'));
        }
        
        $resultado = GC_Contestacao::finalizar_disputa($contestacao_id, $link_postagem, $link_votacao);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        }
        
        wp_send_json_success($resultado['message']);
    }
    
    public function ajax_registrar_resultado() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $contestacao_id = intval($_POST['contestacao_id']);
        
        if (!GC_Contestacao::pode_administrar($contestacao_id)) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
        }
        $resultado_votacao = sanitize_text_field(wp_unslash($_POST['resultado_votacao']));
        $observacoes = sanitize_textarea_field(wp_unslash($_POST['observacoes']));
        
        if (empty($contestacao_id)) {
            wp_send_json_error(__('ID da contestação é obrigatório', 'gestao-coletiva'));
        }
        
        if (empty($resultado_votacao)) {
            wp_send_json_error(__('Resultado da votação é obrigatório', 'gestao-coletiva'));
        }
        
        if (!in_array($resultado_votacao, ['contestacao_procedente', 'contestacao_improcedente'])) {
            wp_send_json_error(__('Resultado da votação é inválido', 'gestao-coletiva'));
        }
        
        $resultado = GC_Contestacao::registrar_resultado_votacao($contestacao_id, $resultado_votacao, $observacoes);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        }
        
        wp_send_json_success($resultado['message']);
    }
    
    public function ajax_ver_contestacao() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!current_user_can('read')) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
        }
        
        $contestacao_id = intval($_POST['contestacao_id']);
        
        if (empty($contestacao_id)) {
            wp_send_json_error(__('ID da contestação é obrigatório', 'gestao-coletiva'));
        }
        
        $contestacao = GC_Contestacao::obter($contestacao_id);
        
        if (!$contestacao) {
            wp_send_json_error(__('Contestação não encontrada', 'gestao-coletiva'));
        }
        
        // Buscar dados do lançamento
        $lancamento = GC_Lancamento::obter($contestacao->lancamento_id);
        if (!$lancamento || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
            wp_send_json_error(__('Lançamento não encontrado', 'gestao-coletiva'));
        }
        
        // Buscar dados do autor da contestação
        $autor_contestacao = get_user_by('ID', $contestacao->autor_id);
        
        // Montar dados para resposta
        $dados = array(
            'contestacao' => array(
                'id' => $contestacao->id,
                'tipo' => $contestacao->tipo,
                'tipo_nome' => gc_obter_nome_tipo_contestacao($contestacao->tipo),
                'descricao' => $contestacao->descricao,
                'comprovante' => $contestacao->comprovante,
                'estado' => $contestacao->estado,
                'data_criacao' => $contestacao->data_criacao,
                'data_resposta' => $contestacao->data_resposta,
                'data_analise' => $contestacao->data_analise,
                'data_finalizacao_disputa' => $contestacao->data_finalizacao_disputa,
                'data_resolucao_final' => $contestacao->data_resolucao_final,
                'resposta' => $contestacao->resposta,
                'link_postagem_blog' => $contestacao->link_postagem_blog,
                'link_formulario_votacao' => $contestacao->link_formulario_votacao,
                'resultado_votacao' => $contestacao->resultado_votacao,
                'observacoes_finais' => $contestacao->observacoes_finais,
                'autor_nome' => $autor_contestacao ? $autor_contestacao->display_name : 'Usuário removido'
            ),
            'lancamento' => array(
                'numero_unico' => $lancamento->numero_unico,
                'tipo' => $lancamento->tipo,
                'descricao_curta' => $lancamento->descricao_curta,
                'valor' => $lancamento->valor,
                'estado' => $lancamento->estado,
                'data_criacao' => $lancamento->data_criacao,
                'autor_nome' => GC_Lancamento::nome_do_autor($lancamento)
            ),
            'pode_responder' => GC_Contestacao::pode_responder($contestacao_id),
            'pode_analisar' => GC_Contestacao::pode_analisar($contestacao_id),
            'pode_finalizar' => GC_Contestacao::pode_administrar($contestacao_id) && $contestacao->estado === 'em_disputa',
            'pode_registrar_resultado' => GC_Contestacao::pode_administrar($contestacao_id) && $contestacao->estado === 'votacao_aberta'
        );
        
        wp_send_json_success($dados);
    }
    
    public function ajax_aceitar_lembretes() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $resultado = GC_Compromisso::aceitar(intval($_POST['id'] ?? 0));
        if (is_wp_error($resultado) || !$resultado) {
            wp_send_json_error(is_wp_error($resultado) ? $resultado->get_error_message() : __('Erro ao salvar', 'gestao-coletiva'));
        }
        
        wp_send_json_success(__('Lembretes ativados', 'gestao-coletiva'));
    }
    
    public function ajax_cancelar_recorrencia() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        $lancamento_id = intval($_POST['id']);
        
        if (!$lancamento_id) {
            wp_send_json_error(__('ID do lançamento não fornecido', 'gestao-coletiva'));
            return;
        }
        
        $lancamento = GC_Lancamento::obter($lancamento_id);
        if (!$lancamento) {
            wp_send_json_error(__('Lançamento não encontrado', 'gestao-coletiva'));
            return;
        }
        
        // Verificar permissões: autor do lançamento ou administrador
        if (!GC_Lancamento::eh_autor_ou_administra($lancamento)) {
            wp_send_json_error(__('Você não tem permissão para cancelar esta recorrência', 'gestao-coletiva'));
            return;
        }
        
        if ($lancamento->parcelas > 1) {
            $canceladas = GC_Lancamento::cancelar_parcelas($lancamento);
            wp_send_json_success(sprintf(
                _n('%d parcela cancelada', '%d parcelas canceladas', $canceladas, 'gestao-coletiva'), $canceladas
            ));
        }
        
        if ($lancamento->recorrencia === 'unica') {
            wp_send_json_error(__('Este lançamento não é recorrente', 'gestao-coletiva'));
            return;
        }
        
        $resultado = GC_Lancamento::cancelar_recorrencia($lancamento_id);
        
        if ($resultado) {
            wp_send_json_success(__('Recorrência cancelada com sucesso', 'gestao-coletiva'));
        } else {
            wp_send_json_error(__('Erro ao cancelar recorrência', 'gestao-coletiva'));
        }
    }
    
    public function ajax_listar_contestacoes_lancamento() {
        check_ajax_referer('gc_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        $lancamento_id = intval($_POST['lancamento_id']);
        
        if (!$lancamento_id) {
            wp_send_json_error(__('ID do lançamento não informado', 'gestao-coletiva'));
            return;
        }
        
        $lancamento = GC_Lancamento::obter($lancamento_id);
        if (!$lancamento || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
            wp_send_json_error(__('Lançamento não encontrado', 'gestao-coletiva'));
            return;
        }
        
        $contestacoes = GC_Contestacao::listar(array('lancamento_id' => $lancamento_id));
        
        // Adicionar nome do autor para cada contestação
        foreach ($contestacoes as $contestacao) {
            $autor = get_user_by('ID', $contestacao->autor_id);
            $contestacao->autor_nome = $autor ? $autor->display_name : __('Usuário removido', 'gestao-coletiva');
        }
        
        // Só o que a tela mostra: o lançamento completo revelaria quem doou como anônimo
        $dados = array(
            'lancamento' => array(
                'id' => $lancamento->id,
                'numero_unico' => $lancamento->numero_unico
            ),
            'contestacoes' => $contestacoes
        );
        
        wp_send_json_success($dados);
    }
    
    public function ajax_verificar_limite_anonimo() {
        $valor = floatval($_POST['valor']);
        $autor_id = get_current_user_id();
        $projeto_id = GC_Projeto::fundo_da_contribuicao(GC_Permissao::fundo_do_pedido($_POST));
        $ignorar_id = 0;
        
        // Ao editar, o próprio lançamento não conta no total do mês
        $lancamento = !empty($_POST['lancamento_id']) ? GC_Lancamento::obter(intval($_POST['lancamento_id'])) : null;
        if ($lancamento && $autor_id && (int) $lancamento->autor_id === $autor_id) {
            $projeto_id = (int) $lancamento->projeto_id;
            $ignorar_id = (int) $lancamento->id;
        }
        
        $pode_anonimo = gc_pode_doacao_anonima($valor, $autor_id, $projeto_id, $ignorar_id);
        $valor_maximo = GC_Permissao::limite_sem_identificacao($projeto_id);
        $total_mes = gc_obter_total_doacoes_anonimas_mes($autor_id, $projeto_id, $ignorar_id);
        $limite_restante = $valor_maximo - $total_mes;
        
        $dados = array(
            'pode_anonimo' => $pode_anonimo,
            'valor_maximo' => $valor_maximo,
            'total_mes' => $total_mes,
            'limite_restante' => max(0, $limite_restante),
            'excede_limite_valor' => $valor > floatval($valor_maximo),
            'excede_limite_mensal' => ($total_mes + $valor) > floatval($valor_maximo)
        );
        
        wp_send_json_success($dados);
    }
    
    // ==================== FUNÇÕES AJAX PARA PROJETOS v2.0.0 ====================
    
    /**
     * Dados do projeto que vieram no formulário, já conferidos
     */
    private function dados_do_projeto($projeto_id = 0) {
        $recebido = wp_unslash($_POST) + array('nome' => '', 'slug' => '', 'descricao' => '', 'objetivo_financeiro' => '', 'status' => '', 'visibilidade' => '');
        $atual = $projeto_id ? GC_Projeto::get_by_id($projeto_id) : null;
        
        $dados = array(
            'nome' => sanitize_text_field($recebido['nome']),
            'descricao' => sanitize_textarea_field($recebido['descricao']),
            'status' => $recebido['status'],
            'visibilidade' => $recebido['visibilidade'],
        );
        $dados['slug'] = sanitize_title($recebido['slug'] ?: $dados['nome']);
        
        // A janela do coletivo não tem este campo: sem ele, a meta fica como está
        if (isset($_POST['objetivo_financeiro'])) {
            $dados['objetivo_financeiro'] = $recebido['objetivo_financeiro'] !== '' ? max(0, floatval($recebido['objetivo_financeiro'])) : null;
        }
        
        if ($dados['nome'] === '' || $dados['slug'] === '') {
            return new WP_Error('missing_name', __('Nome do projeto é obrigatório', 'gestao-coletiva'));
        }
        
        // O estado que o projeto já tem continua aceito
        if (!in_array($dados['status'], GC_Projeto::STATUS, true) && (!$atual || $dados['status'] !== $atual->status)) {
            return new WP_Error('invalid_status', __('Status inválido', 'gestao-coletiva'));
        }
        
        if (!in_array($dados['visibilidade'], GC_Projeto::VISIBILIDADES, true)) {
            return new WP_Error('invalid_visibility', __('Visibilidade inválida', 'gestao-coletiva'));
        }
        
        $outro = GC_Projeto::get_by_slug($dados['slug']);
        if ($outro && (int) $outro->id !== (int) $projeto_id) {
            return new WP_Error('slug_exists', __('Já existe um projeto com esse endereço (slug)', 'gestao-coletiva'));
        }
        
        return $dados;
    }
    
    /**
     * Criar novo projeto via AJAX
     */
    public function ajax_criar_projeto() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        // Verificar permissões para criar projeto
        if (!current_user_can('manage_options') && !current_user_can('publish_posts')) {
            wp_send_json_error(__('Você não tem permissão para criar projetos', 'gestao-coletiva'));
            return;
        }
        
        $dados = $this->dados_do_projeto();
        if (is_wp_error($dados)) {
            wp_send_json_error($dados->get_error_message());
            return;
        }
        
        $resultado = GC_Projeto::create($dados);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        } else {
            wp_send_json_success([
                'message' => __('Projeto criado com sucesso!', 'gestao-coletiva'),
                'projeto_id' => $resultado
            ]);
        }
    }
    
    /**
     * Editar projeto via AJAX
     */
    public function ajax_editar_projeto() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        $projeto_id = intval($_POST['projeto_id']);
        
        // Verificar permissões para editar projeto
        if (!current_user_can('manage_options') && !GC_Projeto::user_can('admin', $projeto_id)) {
            wp_send_json_error(__('Você não tem permissão para editar este projeto', 'gestao-coletiva'));
            return;
        }
        
        $dados = $this->dados_do_projeto($projeto_id);
        if (is_wp_error($dados)) {
            wp_send_json_error($dados->get_error_message());
            return;
        }
        
        $resultado = GC_Projeto::update($projeto_id, $dados);
        
        if (is_wp_error($resultado)) {
            wp_send_json_error($resultado->get_error_message());
        } else {
            wp_send_json_success([
                'message' => __('Projeto atualizado com sucesso!', 'gestao-coletiva')
            ]);
        }
    }
    
    /**
     * Obter dados de um projeto via AJAX
     */
    public function ajax_obter_projeto() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        $projeto_id = intval($_POST['projeto_id']);
        $projeto = GC_Projeto::get_by_id($projeto_id);
        
        if (!$projeto) {
            wp_send_json_error(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        // Verificar permissões para visualizar projeto
        if (!current_user_can('manage_options') && !GC_Projeto::user_can('view', $projeto_id)) {
            wp_send_json_error(__('Você não tem permissão para visualizar este projeto', 'gestao-coletiva'));
            return;
        }
        
        wp_send_json_success([
            'projeto' => $projeto,
            'configuracoes' => GC_Permissao::pode('administrar', $projeto_id) ? GC_Projeto::get_configurations($projeto_id) : null,
            'resumo' => GC_Projeto::get_financial_summary($projeto_id)
        ]);
    }
    
    /**
     * Gerenciar membros do projeto via AJAX
     */
    public function ajax_gerenciar_membros() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Acesso negado', 'gestao-coletiva'));
            return;
        }
        
        $projeto_id = intval($_POST['projeto_id']);
        $acao = sanitize_text_field(wp_unslash($_POST['acao']));
        
        // Verificar permissões para gerenciar membros
        if (!current_user_can('manage_options') && !GC_Projeto::user_can('manage_members', $projeto_id)) {
            wp_send_json_error(__('Você não tem permissão para gerenciar membros deste projeto', 'gestao-coletiva'));
            return;
        }
        
        $projeto = GC_Projeto::get_by_id($projeto_id);
        if (!$projeto) {
            wp_send_json_error(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        $pelo_lab = !empty($projeto->ql_project_id) && has_filter('gc_permissao_no_fundo');
        if ($acao !== 'listar' && $pelo_lab) {
            wp_send_json_error(__('Este fundo pertence a um projeto do Laboratório. As pessoas e os papéis são definidos no quadro do projeto.', 'gestao-coletiva'));
            return;
        }
        
        switch ($acao) {
            case 'listar':
                $membros = GC_Projeto::get_members($projeto_id);
                wp_send_json_success(['membros' => $membros, 'papeis' => GC_Projeto::PAPEIS_DE_MEMBRO, 'pelo_lab' => $pelo_lab]);
                break;
                
            case 'adicionar':
                $quem = trim(sanitize_text_field(wp_unslash($_POST['usuario'] ?? '')));
                $usuario = $quem ? (get_user_by('email', $quem) ?: get_user_by('login', $quem)) : false;
                $usuario_id = $usuario ? $usuario->ID : 0;
                $role = sanitize_text_field(wp_unslash($_POST['role']));
                
                $resultado = GC_Projeto::add_member($projeto_id, $usuario_id, $role);
                
                if ($resultado === false) {
                    wp_send_json_error($usuario_id ? __('Papel inválido', 'gestao-coletiva') : __('Nenhuma conta com esse e-mail ou nome de usuário', 'gestao-coletiva'));
                } else {
                    wp_send_json_success([
                        'message' => __('Membro adicionado com sucesso!', 'gestao-coletiva')
                    ]);
                }
                break;
                
            case 'remover':
                $usuario_id = intval($_POST['usuario_id']);
                
                $resultado = GC_Projeto::remove_member($projeto_id, $usuario_id);
                
                if ($resultado === false) {
                    wp_send_json_error(__('Erro ao remover membro', 'gestao-coletiva'));
                } else {
                    wp_send_json_success([
                        'message' => __('Membro removido com sucesso!', 'gestao-coletiva')
                    ]);
                }
                break;
                
            default:
                wp_send_json_error(__('Ação inválida', 'gestao-coletiva'));
                break;
        }
    }
    
    public function ajax_salvar_configuracoes_projeto() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gc_nonce')) {
            wp_send_json_error(__('Nonce inválido', 'gestao-coletiva'));
            return;
        }
        
        if (!GC_Permissao::pode('administrar', intval($_POST['projeto_id']))) {
            wp_send_json_error(__('Você não tem permissão para acessar esta função', 'gestao-coletiva'));
            return;
        }
        
        $projeto_id = intval($_POST['projeto_id']);
        if (!$projeto_id) {
            wp_send_json_error(__('ID do projeto inválido', 'gestao-coletiva'));
            return;
        }
        
        $projeto = GC_Projeto::get_by_id($projeto_id);
        if (!$projeto) {
            wp_send_json_error(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        $dados = wp_unslash($_POST);
        
        if (isset($dados['limite_sem_cadastro_projeto'])) {
            $limite = GC_Permissao::definir_limite_do_projeto($projeto_id, $dados['limite_sem_cadastro_projeto']);
            if (is_wp_error($limite)) {
                wp_send_json_error($limite->get_error_message());
                return;
            }
        }
        
        // Só o que veio no pedido: o que a tela não mostra fica como está
        $campos = array(
            'chave_pix_projeto' => 'sanitize_text_field',
            'nome_beneficiario_pix_projeto' => 'sanitize_text_field',
            'limite_despesa_maxima_projeto' => 'floatval',
            'instrucoes_contribuicao_projeto' => 'sanitize_textarea_field'
        );
        $configuracoes = array();
        foreach ($campos as $campo => $limpar) {
            if (isset($dados[$campo])) {
                $configuracoes[$campo] = $limpar($dados[$campo]);
            }
        }
        
        // Salvar configurações na tabela gc_configuracoes com prefixo do projeto
        foreach ($configuracoes as $key => $value) {
            // Zero linhas alteradas é valor igual, não falha
            if (GC_Database::update_setting("projeto_{$projeto_id}_{$key}", empty($value) ? '' : $value) === false) {
                wp_send_json_error(__('Erro ao salvar configurações do projeto', 'gestao-coletiva'));
                return;
            }
        }
        
        wp_send_json_success(__('Configurações do projeto salvas com sucesso!', 'gestao-coletiva'));
    }
}