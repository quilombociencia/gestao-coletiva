<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe para sincronização entre Gestão Coletiva e Quilombo Lab
 * 
 * Esta classe garante que:
 * - Gestão Coletiva use dados do Lab como fonte principal
 * - Projetos sejam sincronizados bidirecionalmente
 * - Eliminação de duplicatas e dados de teste
 */
class GC_Laboratorio_Sync {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', [$this, 'init']);
        add_action('gc_laboratorio_sync', [$this, 'scheduled_sync']);
        
        // Hooks para sincronização automática (nova arquitetura)
        add_action('ql_project_created', [$this, 'on_lab_project_created'], 10, 4);
        add_action('ql_collective_project_configured', [$this, 'on_collective_project_configured'], 10, 2);
        add_action('ql_project_updated', [$this, 'on_lab_project_updated'], 10, 2);
        add_action('ql_project_deleted', [$this, 'on_lab_project_deleted']);
        
        // AJAX para configurações
        add_action('wp_ajax_gc_laboratorio_sync_action', [$this, 'ajax_sync_action']);
    }
    
    public function init() {
        // Registrar cron job se não existir
        if (!wp_next_scheduled('gc_laboratorio_sync')) {
            wp_schedule_event(time(), 'hourly', 'gc_laboratorio_sync');
        }
        
        // Adicionar menu admin
        add_action('admin_menu', [$this, 'add_admin_menu'], 25);
        
        // Sincronização inicial se necessário
        add_action('admin_init', [$this, 'maybe_initial_sync']);
    }
    
    /**
     * Adicionar submenu para sincronização
     */
    public function add_admin_menu() {
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'gestao-coletiva',
                __('Sincronização Laboratório', 'gestao-coletiva'),
                __('🔄 Laboratório', 'gestao-coletiva'),
                'manage_options',
                'gestao-coletiva-laboratorio-sync',
                [$this, 'sync_admin_page']
            );
        }
    }
    
    /**
     * Página administrativa de sincronização
     */
    public function sync_admin_page() {
        $lab_available = $this->is_laboratorio_available();
        $sync_status = $this->get_sync_status();
        
        ?>
        <div class="wrap">
            <h1><?php _e('Sincronização com Quilombo Laboratório', 'gestao-coletiva'); ?></h1>
            
            <div class="gc-lab-sync-status">
                <h2><?php _e('Status da Integração', 'gestao-coletiva'); ?></h2>
                
                <?php if ($lab_available): ?>
                    <div class="notice notice-success">
                        <p>✅ <strong><?php _e('Quilombo Laboratório detectado e ativo', 'gestao-coletiva'); ?></strong></p>
                        <p><?php printf(__('Projetos no Laboratório: %d', 'gestao-coletiva'), $sync_status['lab_projects']); ?></p>
                        <p><?php printf(__('Projetos sincronizados na GC: %d', 'gestao-coletiva'), $sync_status['gc_projects']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="notice notice-error">
                        <p>❌ <strong><?php _e('Quilombo Laboratório não está ativo', 'gestao-coletiva'); ?></strong></p>
                        <p><?php _e('Ative o plugin Quilombo Laboratório para usar a sincronização.', 'gestao-coletiva'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($lab_available): ?>
                <div class="gc-lab-sync-actions">
                    <h2><?php _e('Ações de Sincronização', 'gestao-coletiva'); ?></h2>
                    
                    <div class="notice notice-info">
                        <p><strong><?php _e('ℹ️ Modo de Integração Automática', 'gestao-coletiva'); ?></strong></p>
                        <p><?php _e('A Gestão Coletiva recebe projetos automaticamente do Quilombo Laboratório e cria fundos correspondentes.', 'gestao-coletiva'); ?></p>
                        <p><?php _e('Fundos são criados inativos por padrão e precisam ser ativados manualmente para arrecadação.', 'gestao-coletiva'); ?></p>
                    </div>
                    
                    <!-- Configurações de Integração -->
                    <div class="gc-integration-settings">
                        <h3><?php _e('Configurações de Integração', 'gestao-coletiva'); ?></h3>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Integração Ativa', 'gestao-coletiva'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="gc_integration_enabled" 
                                               <?php checked($this->is_integration_enabled()); ?> />
                                        <?php _e('Criar fundos automaticamente para novos projetos do QL', 'gestao-coletiva'); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Status Inicial dos Fundos', 'gestao-coletiva'); ?></th>
                                <td>
                                    <select id="gc_integration_initial_fund_status">
                                        <option value="inativo" <?php selected($this->get_initial_fund_status(), 'inativo'); ?>>
                                            <?php _e('Inativo (recomendado)', 'gestao-coletiva'); ?>
                                        </option>
                                        <option value="ativo" <?php selected($this->get_initial_fund_status(), 'ativo'); ?>>
                                            <?php _e('Ativo', 'gestao-coletiva'); ?>
                                        </option>
                                    </select>
                                    <p class="description">
                                        <?php _e('Status que novos fundos receberão ao serem criados automaticamente.', 'gestao-coletiva'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        
                        <button id="gc-save-settings" class="button button-primary">
                            <?php _e('💾 Salvar Configurações', 'gestao-coletiva'); ?>
                        </button>
                    </div>
                    
                    <div class="gc-sync-buttons" style="opacity: 0.5; pointer-events: none;">
                        <button id="gc-sync-from-lab" class="button" disabled>
                            <?php _e('📥 Sincronização Automática Ativa', 'gestao-coletiva'); ?>
                        </button>
                        
                        <button id="gc-reset-sync" class="button button-secondary" style="margin-left: 20px; opacity: 1; pointer-events: auto;">
                            <?php _e('🗑️ Resetar Mapeamentos', 'gestao-coletiva'); ?>
                        </button>
                    </div>
                    
                    <div id="gc-sync-results" style="margin-top: 20px;"></div>
                </div>
                
                <div class="gc-lab-projects-comparison">
                    <h2><?php _e('Comparação de Projetos', 'gestao-coletiva'); ?></h2>
                    <?php $this->display_projects_comparison(); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <style>
        .gc-sync-buttons {
            margin: 20px 0;
        }
        
        .gc-sync-buttons .button {
            margin-right: 10px;
            margin-bottom: 10px;
        }
        
        #gc-sync-results {
            background: #f1f1f1;
            border-left: 4px solid #0073aa;
            padding: 15px;
            display: none;
        }
        
        #gc-sync-results.success {
            border-left-color: #00a32a;
            background: #f0fff4;
        }
        
        #gc-sync-results.error {
            border-left-color: #d63638;
            background: #ffeaed;
        }
        
        .gc-project-comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 15px;
        }
        
        .gc-project-list {
            border: 1px solid #c3c4c7;
            border-radius: 4px;
            padding: 15px;
        }
        
        .gc-project-list h3 {
            margin-top: 0;
        }
        
        .gc-project-item {
            padding: 10px;
            border-bottom: 1px solid #f0f0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .gc-project-item:last-child {
            border-bottom: none;
        }
        
        .gc-project-status {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .gc-status-synced { background: #d1ecf1; color: #0c5460; }
        .gc-status-lab-only { background: #fff3cd; color: #856404; }
        .gc-status-gc-only { background: #f8d7da; color: #721c24; }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Salvar configurações
            $('#gc-save-settings').on('click', function() {
                var $btn = $(this);
                var $results = $('#gc-sync-results');
                
                var settings = {
                    integration_enabled: $('#gc_integration_enabled').is(':checked'),
                    initial_fund_status: $('#gc_integration_initial_fund_status').val()
                };
                
                $btn.prop('disabled', true).text('Salvando...');
                $results.removeClass('success error').show().html('Salvando configurações...');
                
                $.post(ajaxurl, {
                    action: 'gc_laboratorio_sync_action',
                    sync_action: 'save_settings',
                    settings: settings,
                    nonce: '<?php echo wp_create_nonce('gc_lab_sync_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        $results.addClass('success').html('<strong>✅ Configurações salvas!</strong><br>' + response.data.message);
                    } else {
                        $results.addClass('error').html('<strong>❌ Erro:</strong> ' + response.data);
                    }
                }).always(function() {
                    $btn.prop('disabled', false).text('💾 Salvar Configurações');
                });
            });
            
            // Reset de mapeamentos
            $('#gc-reset-sync').on('click', function() {
                if (confirm('ATENÇÃO: Isso removerá todos os mapeamentos de sincronização. Os projetos permanecerão, mas a relação entre QL e GC será perdida. Confirma?')) {
                    executeSyncAction('reset', 'Resetando mapeamentos de sincronização...');
                }
            });
            
            function executeSyncAction(action, message) {
                var $results = $('#gc-sync-results');
                var $resetButton = $('#gc-reset-sync');
                
                $resetButton.prop('disabled', true);
                $results.removeClass('success error').show().html(message);
                
                $.post(ajaxurl, {
                    action: 'gc_laboratorio_sync_action',
                    sync_action: action,
                    nonce: '<?php echo wp_create_nonce('gc_lab_sync_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        $results.addClass('success').html('<strong>✅ Sucesso!</strong><br>' + response.data.message);
                        // Recarregar página após 2 segundos para mostrar novos dados
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        $results.addClass('error').html('<strong>❌ Erro:</strong> ' + response.data);
                    }
                }).always(function() {
                    $resetButton.prop('disabled', false);
                });
            }
        });
        </script>
        <?php
    }
    
    /**
     * Exibir comparação de projetos
     */
    private function display_projects_comparison() {
        $lab_projects = $this->get_laboratorio_projects();
        $gc_projects = $this->get_gc_projects();
        $mappings = $this->get_sync_mappings();
        
        ?>
        <div class="gc-project-comparison">
            <div class="gc-project-list">
                <h3><?php _e('Projetos no Laboratório', 'gestao-coletiva'); ?></h3>
                
                <?php if (empty($lab_projects)): ?>
                    <p><em><?php _e('Nenhum projeto encontrado no Laboratório.', 'gestao-coletiva'); ?></em></p>
                <?php else: ?>
                    <?php foreach ($lab_projects as $project): ?>
                        <div class="gc-project-item">
                            <div>
                                <strong><?php echo esc_html($project['name']); ?></strong>
                                <br><small><?php echo esc_html($project['description']); ?></small>
                            </div>
                            <div>
                                <?php 
                                $mapping = $this->find_mapping_by_lab_id($mappings, $project['id']);
                                if ($mapping): ?>
                                    <span class="gc-project-status gc-status-synced"><?php _e('Sincronizado', 'gestao-coletiva'); ?></span>
                                <?php else: ?>
                                    <span class="gc-project-status gc-status-lab-only"><?php _e('Só no Lab', 'gestao-coletiva'); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="gc-project-list">
                <h3><?php _e('Projetos na Gestão Coletiva', 'gestao-coletiva'); ?></h3>
                
                <?php if (empty($gc_projects)): ?>
                    <p><em><?php _e('Nenhum projeto encontrado na Gestão Coletiva.', 'gestao-coletiva'); ?></em></p>
                <?php else: ?>
                    <?php foreach ($gc_projects as $project): ?>
                        <div class="gc-project-item">
                            <div>
                                <strong><?php echo esc_html($project['nome']); ?></strong>
                                <br><small><?php echo esc_html($project['descricao']); ?></small>
                            </div>
                            <div>
                                <?php 
                                $mapping = $this->find_mapping_by_gc_id($mappings, $project['id']);
                                if ($mapping): ?>
                                    <span class="gc-project-status gc-status-synced"><?php _e('Sincronizado', 'gestao-coletiva'); ?></span>
                                <?php else: ?>
                                    <span class="gc-project-status gc-status-gc-only"><?php _e('Só na GC', 'gestao-coletiva'); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Verificar se Laboratório está disponível
     */
    private function is_laboratorio_available() {
        return class_exists('QuilomboLab') && is_plugin_active('quilombo-lab/quilombo-lab.php');
    }
    
    /**
     * Obter status de sincronização
     */
    private function get_sync_status() {
        $lab_projects = $this->get_laboratorio_projects();
        $gc_projects = $this->get_gc_projects();
        
        return [
            'lab_projects' => count($lab_projects),
            'gc_projects' => count($gc_projects),
            'last_sync' => get_option('gc_lab_last_sync', 'Nunca')
        ];
    }
    
    /**
     * Obter projetos do Laboratório
     */
    private function get_laboratorio_projects() {
        if (!$this->is_laboratorio_available()) {
            return [];
        }
        
        global $wpdb;
        
        return $wpdb->get_results(
            "SELECT id, name, description, status, created_at 
             FROM {$wpdb->prefix}ql_projects 
             ORDER BY name ASC",
            ARRAY_A
        );
    }
    
    /**
     * Obter projetos da Gestão Coletiva
     */
    private function get_gc_projects() {
        global $wpdb;
        
        return $wpdb->get_results(
            "SELECT id, nome, descricao, status, data_criacao 
             FROM {$wpdb->prefix}gc_projetos 
             ORDER BY nome ASC",
            ARRAY_A
        );
    }
    
    /**
     * Obter mapeamentos de sincronização
     */
    private function get_sync_mappings() {
        global $wpdb;
        
        $this->ensure_mappings_table();
        
        return $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}gc_lab_sync_mappings ORDER BY last_sync DESC",
            ARRAY_A
        );
    }
    
    /**
     * Encontrar mapeamento por ID do Laboratório
     */
    private function find_mapping_by_lab_id($mappings, $lab_id) {
        foreach ($mappings as $mapping) {
            if ($mapping['ql_project_id'] == $lab_id) {
                return $mapping;
            }
        }
        return null;
    }
    
    /**
     * Encontrar mapeamento por ID da GC
     */
    private function find_mapping_by_gc_id($mappings, $gc_id) {
        foreach ($mappings as $mapping) {
            if ($mapping['gc_project_id'] == $gc_id) {
                return $mapping;
            }
        }
        return null;
    }
    
    /**
     * Garantir que tabela de mapeamentos existe
     */
    private function ensure_mappings_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lab_sync_mappings';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            gc_project_id bigint(20) NOT NULL,
            ql_project_id bigint(20) NOT NULL,
            sync_direction varchar(20) DEFAULT 'bidirectional',
            last_sync datetime DEFAULT CURRENT_TIMESTAMP,
            sync_status varchar(20) DEFAULT 'active',
            PRIMARY KEY (id),
            UNIQUE KEY sync_pair (gc_project_id, ql_project_id),
            KEY gc_project_id (gc_project_id),
            KEY ql_project_id (ql_project_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Sincronização inicial se necessário
     * DESABILITADO: GC não executa mais sincronização inicial
     */
    public function maybe_initial_sync() {
        // Não executar sincronização inicial - o Laboratório é responsável
        error_log('GC Laboratorio Sync: Sincronização inicial desabilitada - Laboratório é fonte única');
    }
    
    /**
     * Sincronizar projetos do Laboratório para GC
     * DESABILITADO: GC não deve mais criar projetos, apenas ser receptora
     */
    public function sync_from_laboratorio() {
        throw new Exception('Sincronização desabilitada: Gestão Coletiva não deve mais criar projetos. O Quilombo Laboratório é a fonte única de dados.');
    }
    
    /**
     * Criar projeto GC baseado no projeto do Laboratório
     */
    private function create_gc_project_from_lab($lab_project) {
        global $wpdb;
        
        $gc_data = [
            'nome' => $lab_project['name'],
            'slug' => sanitize_title($lab_project['name']),
            'descricao' => $lab_project['description'],
            'status' => $this->convert_lab_status_to_gc($lab_project['status']),
            'visibilidade' => 'publico', // Projetos do Laboratório são públicos por padrão
            'objetivo_financeiro' => 0,
            'criador_id' => 1, // Admin por padrão
            'data_criacao' => $lab_project['created_at'] ?: current_time('mysql'),
            'data_atualizacao' => current_time('mysql'),
            'ql_project_id' => $lab_project['id'] // Guardar referência
        ];
        
        $result = $wpdb->insert($wpdb->prefix . 'gc_projetos', $gc_data);
        
        if ($result === false) {
            throw new Exception('Erro ao criar projeto GC: ' . $wpdb->last_error);
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Atualizar projeto GC baseado no projeto do Laboratório
     */
    private function update_gc_project_from_lab($lab_project, $gc_project_id) {
        global $wpdb;
        
        $update_data = [
            'nome' => $lab_project['name'],
            'descricao' => $lab_project['description'],
            'status' => $this->convert_lab_status_to_gc($lab_project['status']),
            'data_atualizacao' => current_time('mysql')
        ];
        
        $result = $wpdb->update(
            $wpdb->prefix . 'gc_projetos',
            $update_data,
            ['id' => $gc_project_id],
            ['%s', '%s', '%s', '%s'],
            ['%d']
        );
        
        if ($result === false) {
            throw new Exception('Erro ao atualizar projeto GC: ' . $wpdb->last_error);
        }
        
        return true;
    }
    
    /**
     * Criar fundo GC baseado em projeto QL
     */
    private function create_gc_fund_from_ql_project($project_data, $course = null, $trilha_type = null) {
        global $wpdb;
        
        // Verificar se já existe fundo com o mesmo slug
        $fund_slug = $this->generate_fund_slug($project_data['name']);
        $existing_fund = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}gc_projetos WHERE slug = %s",
            $fund_slug
        ));
        
        if ($existing_fund) {
            error_log("GC Lab Sync: Fundo já existe com slug '{$fund_slug}', usando existente: {$existing_fund}");
            return $existing_fund;
        }
        
        // Preparar dados do fundo
        $settings = json_decode($project_data['settings'] ?? '{}', true);
        $is_collective = $settings['is_collective_project'] ?? false;
        $moodle_course_id = $settings['moodle_course_id'] ?? null;
        
        $fund_name = $is_collective ? 
            'Fundo do Coletivo - ' . $project_data['name'] : 
            'Fundo - ' . $project_data['name'];
        
        $fund_description = $this->generate_fund_description($project_data, $course, $trilha_type, $is_collective);
        
        // Status inicial: inativo por configuração
        $initial_status = $this->get_initial_fund_status();
        
        $fund_data = [
            'nome' => $fund_name,
            'slug' => $fund_slug,
            'descricao' => $fund_description,
            'status' => $initial_status,
            'visibilidade' => 'publico',
            'objetivo_financeiro' => 0,
            'data_inicio' => date('Y-m-d'),
            'criador_id' => 1, // Admin por padrão
            'tipo' => 'trilha',
            'configuracoes_json' => json_encode([
                'origem' => 'ql_project',
                'ql_project_id' => $project_data['id'] ?? null,
                'moodle_course_id' => $moodle_course_id,
                'trilha_type' => $trilha_type ?: ($settings['trilha_type'] ?? 'aprendizagem'),
                'auto_created' => true,
                'is_collective_fund' => $is_collective,
                'integration_version' => '2.0'
            ]),
            'data_criacao' => current_time('mysql'),
            'data_atualizacao' => current_time('mysql')
        ];
        
        $result = $wpdb->insert($wpdb->prefix . 'gc_projetos', $fund_data);
        
        if ($result === false) {
            throw new Exception('Erro ao criar fundo GC: ' . $wpdb->last_error);
        }
        
        $gc_fund_id = $wpdb->insert_id;
        
        error_log("GC Lab Sync: Fundo criado - ID: {$gc_fund_id}, Nome: {$fund_name}, Status: {$initial_status}");
        
        return $gc_fund_id;
    }
    
    
    /**
     * Obter status inicial dos fundos (configurável)
     */
    private function get_initial_fund_status() {
        // Por padrão, fundos são criados inativos até serem aprovados
        return get_option('gc_integration_initial_fund_status', 'inativo');
    }
    
    /**
     * Verificar se a integração está habilitada
     */
    private function is_integration_enabled() {
        return get_option('gc_integration_enabled', true);
    }
    
    /**
     * Criar mapeamento de sincronização
     */
    private function create_sync_mapping($gc_project_id, $ql_project_id) {
        global $wpdb;
        
        $this->ensure_mappings_table();
        
        $mapping_data = [
            'gc_project_id' => $gc_project_id,
            'ql_project_id' => $ql_project_id,
            'sync_direction' => 'ql_to_gc', // Agora é unidirecional: QL → GC
            'last_sync' => current_time('mysql'),
            'sync_status' => 'active'
        ];
        
        $wpdb->insert($wpdb->prefix . 'gc_lab_sync_mappings', $mapping_data);
    }
    
    /**
     * Converter status do Laboratório para GC
     */
    private function convert_lab_status_to_gc($lab_status) {
        $map = [
            'active' => 'ativo',
            'on_hold' => 'pausado',
            'completed' => 'finalizado',
            'archived' => 'arquivado'
        ];
        
        return $map[$lab_status] ?? 'ativo';
    }
    
    /**
     * Hooks para sincronização automática
     * NOVO PADRÃO: Criar fundos GC automaticamente baseados em projetos QL
     */
    public function on_lab_project_created($project_id, $project_data, $course = null, $trilha_type = null) {
        try {
            error_log("GC Lab Sync: Projeto QL criado - ID:{$project_id}, iniciando criação de fundo");
            
            // Verificar se integração está habilitada
            if (!$this->is_integration_enabled()) {
                error_log("GC Lab Sync: Integração desabilitada, pulando criação de fundo");
                return;
            }
            
            // Verificar se já existe mapeamento
            $existing_mapping = $this->find_mapping_by_lab_id($this->get_sync_mappings(), $project_id);
            
            if ($existing_mapping) {
                error_log("GC Lab Sync: Fundo já existe para projeto QL:{$project_id}");
                return;
            }
            
            // Criar fundo GC baseado no projeto QL
            $gc_project_id = $this->create_gc_fund_from_ql_project($project_data, $course, $trilha_type);
            
            if ($gc_project_id) {
                // Criar mapeamento
                $this->create_sync_mapping($gc_project_id, $project_id);
                error_log("GC Lab Sync: Fundo criado automaticamente - QL:{$project_id} ↔ GC:{$gc_project_id}");
                
                // Disparar hook para notificar criação do fundo
                do_action('gc_fund_created_from_ql', $gc_project_id, $project_id, $project_data);
            }
            
        } catch (Exception $e) {
            error_log("GC Lab Sync: Erro ao criar fundo automático: " . $e->getMessage());
        }
    }
    
    /**
     * Hook para quando projeto coletivo é configurado
     */
    public function on_collective_project_configured($project_id, $course) {
        try {
            error_log("GC Lab Sync: Projeto coletivo configurado - ID:{$project_id}");
            
            // Verificar se integração está habilitada
            if (!$this->is_integration_enabled()) {
                return;
            }
            
            // Buscar dados do projeto QL
            global $wpdb;
            $project_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ql_projects WHERE id = %d",
                $project_id
            ), ARRAY_A);
            
            if ($project_data) {
                // Configurar como fundo coletivo prioritário
                $this->on_lab_project_created($project_id, $project_data, $course, 'aprendizagem');
            }
            
        } catch (Exception $e) {
            error_log("GC Lab Sync: Erro ao configurar projeto coletivo: " . $e->getMessage());
        }
    }
    
    public function on_lab_project_updated($project_id, $project_data) {
        try {
            // Atualizar mapeamento se necessário
            $mappings = $this->get_sync_mappings();
            $mapping = $this->find_mapping_by_lab_id($mappings, $project_id);
            
            if ($mapping) {
                global $wpdb;
                $wpdb->update(
                    $wpdb->prefix . 'gc_lab_sync_mappings',
                    ['last_sync' => current_time('mysql')],
                    ['id' => $mapping['id']],
                    ['%s'],
                    ['%d']
                );
                error_log("GC Lab Sync: Mapeamento atualizado para projeto QL:{$project_id}");
            }
        } catch (Exception $e) {
            error_log("GC Lab Sync: Erro ao atualizar mapeamento: " . $e->getMessage());
        }
    }
    
    public function on_lab_project_deleted($project_id) {
        $mappings = $this->get_sync_mappings();
        $mapping = $this->find_mapping_by_lab_id($mappings, $project_id);
        
        if ($mapping) {
            // Por segurança, não excluir automaticamente da GC
            // Apenas marcar como inativo na sincronização
            global $wpdb;
            
            $wpdb->update(
                $wpdb->prefix . 'gc_lab_sync_mappings',
                ['sync_status' => 'lab_deleted'],
                ['id' => $mapping['id']],
                ['%s'],
                ['%d']
            );
            
            error_log("GC Lab Sync: Projeto deletado no Lab (ID: {$project_id}), mapeamento marcado como inativo");
        }
    }
    
    /**
     * Sincronização agendada (DESABILITADA)
     */
    public function scheduled_sync() {
        // Sincronização agendada desabilitada - apenas hooks automáticos
        error_log('GC Lab Sync: Sincronização agendada pulada - usando apenas hooks automáticos');
    }
    
    /**
     * Processar ações AJAX
     */
    public function ajax_sync_action() {
        if (!wp_verify_nonce($_POST['nonce'], 'gc_lab_sync_nonce') || !current_user_can('manage_options')) {
            wp_die('Acesso negado');
        }
        
        $action = sanitize_text_field($_POST['sync_action']);
        
        try {
            switch ($action) {
                case 'save_settings':
                    $this->save_integration_settings($_POST['settings']);
                    wp_send_json_success([
                        'message' => 'Configurações de integração atualizadas com sucesso!'
                    ]);
                    break;
                    
                case 'reset':
                    $this->reset_sync_mappings();
                    wp_send_json_success([
                        'message' => 'Mapeamentos de sincronização resetados com sucesso!'
                    ]);
                    break;
                    
                default:
                    wp_send_json_error('Ação não reconhecida');
            }
            
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * Salvar configurações de integração
     */
    private function save_integration_settings($settings) {
        $integration_enabled = filter_var($settings['integration_enabled'], FILTER_VALIDATE_BOOLEAN);
        $initial_fund_status = in_array($settings['initial_fund_status'], ['ativo', 'inativo']) ? 
            $settings['initial_fund_status'] : 'inativo';
        
        update_option('gc_integration_enabled', $integration_enabled);
        update_option('gc_integration_initial_fund_status', $initial_fund_status);
        
        error_log("GC Lab Sync: Configurações atualizadas - Integração: " . 
                 ($integration_enabled ? 'habilitada' : 'desabilitada') . 
                 ", Status inicial: {$initial_fund_status}");
    }
    
    /**
     * Resetar mapeamentos de sincronização
     */
    private function reset_sync_mappings() {
        global $wpdb;
        
        $this->ensure_mappings_table();
        
        $result = $wpdb->query("DELETE FROM {$wpdb->prefix}gc_lab_sync_mappings");
        
        error_log("GC Lab Sync: Resetados {$result} mapeamentos de sincronização");
        
        return $result;
    }
    
    /**
     * Métodos públicos para importação em lote
     */
    
    /**
     * Importar todos os projetos QL existentes
     */
    public function import_all_ql_projects() {
        if (!$this->is_laboratorio_available()) {
            throw new Exception('Quilombo Laboratório não está disponível');
        }
        
        global $wpdb;
        
        // Buscar todos os projetos QL
        $ql_projects = $wpdb->get_results("
            SELECT id, name, slug, description, status, visibility, owner_id, 
                   moodle_course_id, start_date, end_date, priority, color, 
                   settings, created_at, updated_at 
            FROM {$wpdb->prefix}ql_projects 
            ORDER BY created_at ASC
        ");
        
        $results = [
            'total_projects' => count($ql_projects),
            'imported' => 0,
            'errors' => [],
            'collective_fund_id' => null
        ];
        
        foreach ($ql_projects as $project) {
            try {
                $settings = json_decode($project->settings, true);
                $is_collective = $settings['is_collective_project'] ?? false;
                $trilha_type = $settings['trilha_type'] ?? 'aprendizagem';
                $moodle_course_id = $settings['moodle_course_id'] ?? null;
                
                // Preparar dados do curso Moodle (se disponível)
                $course_data = null;
                if ($moodle_course_id) {
                    $course_data = [
                        'id' => $moodle_course_id,
                        'fullname' => $project->name,
                        'summary' => $project->description
                    ];
                }
                
                // Criar fundo GC
                $gc_fund_id = $this->create_gc_fund_from_ql_project_import($project, $course_data, $trilha_type);
                
                if ($gc_fund_id) {
                    // Criar mapeamento
                    $this->create_sync_mapping($gc_fund_id, $project->id);
                    $results['imported']++;
                    
                    if ($is_collective) {
                        $results['collective_fund_id'] = $gc_fund_id;
                        update_option('gc_collective_fund_id', $gc_fund_id);
                    }
                }
                
            } catch (Exception $e) {
                $results['errors'][] = "Projeto {$project->name}: " . $e->getMessage();
            }
        }
        
        return $results;
    }
    
    /**
     * Zerar dados GC para reimportação
     */
    public function reset_gc_data() {
        global $wpdb;
        
        // Contar dados antes da remoção
        $gc_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gc_projetos");
        $mappings_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gc_lab_sync_mappings");
        
        // Remover dados
        $wpdb->query("DELETE FROM {$wpdb->prefix}gc_lab_sync_mappings");
        $wpdb->query("DELETE FROM {$wpdb->prefix}gc_projetos");
        
        // Reset auto-increment
        $wpdb->query("ALTER TABLE {$wpdb->prefix}gc_projetos AUTO_INCREMENT = 1");
        $wpdb->query("ALTER TABLE {$wpdb->prefix}gc_lab_sync_mappings AUTO_INCREMENT = 1");
        
        // Remover configuração do fundo coletivo
        delete_option('gc_collective_fund_id');
        
        return [
            'projects_removed' => $gc_count,
            'mappings_removed' => $mappings_count
        ];
    }
    
    /**
     * Criar fundo GC baseado em projeto QL (versão para importação)
     */
    public function create_gc_fund_from_ql_project_import($project, $course = null, $trilha_type = null) {
        global $wpdb;
        
        $settings = json_decode($project->settings, true);
        $is_collective = $settings['is_collective_project'] ?? false;
        $moodle_course_id = $settings['moodle_course_id'] ?? null;
        
        // Gerar slug único
        $fund_slug = $this->generate_fund_slug($project->name);
        
        $fund_name = $is_collective ? 
            'Fundo do Coletivo - ' . $project->name : 
            'Fundo - ' . $project->name;
        
        $fund_description = $this->generate_fund_description(
            (array)$project, 
            $course, 
            $trilha_type, 
            $is_collective
        );
        
        // Status especial para projeto coletivo (ativo por padrão)
        $fund_status = $is_collective ? 'ativo' : $this->get_initial_fund_status();
        
        $fund_data = [
            'nome' => $fund_name,
            'slug' => $fund_slug,
            'descricao' => $fund_description,
            'status' => $fund_status,
            'visibilidade' => 'publico',
            'objetivo_financeiro' => 0,
            'data_inicio' => $project->start_date ?: date('Y-m-d'),
            'criador_id' => $project->owner_id ?: 1,
            'tipo' => $is_collective ? 'coletivo' : 'trilha',
            'configuracoes_json' => json_encode([
                'origem' => 'ql_project_import',
                'ql_project_id' => $project->id,
                'moodle_course_id' => $moodle_course_id,
                'trilha_type' => $trilha_type ?: ($settings['trilha_type'] ?? 'aprendizagem'),
                'auto_created' => true,
                'is_collective_fund' => $is_collective,
                'import_version' => '2.0',
                'original_ql_data' => [
                    'slug' => $project->slug,
                    'visibility' => $project->visibility,
                    'priority' => $project->priority,
                    'color' => $project->color
                ]
            ]),
            'data_criacao' => $project->created_at,
            'data_atualizacao' => current_time('mysql')
        ];
        
        $result = $wpdb->insert($wpdb->prefix . 'gc_projetos', $fund_data);
        
        if ($result === false) {
            throw new Exception('Erro ao criar fundo: ' . $wpdb->last_error);
        }
        
        $gc_fund_id = $wpdb->insert_id;
        
        error_log("GC Import: Fundo criado - ID: {$gc_fund_id}, Nome: {$fund_name}, Status: {$fund_status}" . 
                 ($is_collective ? " [COLETIVO]" : ""));
        
        return $gc_fund_id;
    }
    
    /**
     * Métodos auxiliares públicos para importação
     */
    public function generate_fund_slug($project_name) {
        $base_slug = sanitize_title('fundo-' . $project_name);
        
        global $wpdb;
        $counter = 0;
        $slug = $base_slug;
        
        while ($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}gc_projetos WHERE slug = %s",
            $slug
        )) > 0) {
            $counter++;
            $slug = $base_slug . '-' . $counter;
        }
        
        return $slug;
    }
    
    public function generate_fund_description($project_data, $course, $trilha_type, $is_collective) {
        $description = $is_collective ? 
            'Fundo principal do coletivo criado automaticamente a partir do projeto: ' . $project_data['name'] :
            'Fundo criado automaticamente para o projeto: ' . $project_data['name'];
        
        if (!empty($project_data['description'])) {
            $description .= "\n\nDescrição do projeto: " . strip_tags($project_data['description']);
        }
        
        if ($course && !empty($course['summary'])) {
            $description .= "\n\nDescrição da trilha Moodle: " . strip_tags($course['summary']);
        }
        
        if ($trilha_type) {
            $description .= "\n\nTipo de trilha: " . ucfirst($trilha_type);
        }
        
        $description .= "\n\n🔄 Este fundo foi criado automaticamente pela integração com o Quilombo Laboratório.";
        
        return $description;
    }
}