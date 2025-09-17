<?php

/**
 * Integração com Kanboard (Laboratório de Projetos)
 * Permite sincronização de projetos, tarefas e orçamentos
 * 
 * @package GestaoColetiva
 * @subpackage Integrations
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Kanboard_Integration {
    
    /**
     * Base URL do Kanboard
     */
    private $kanboard_url;
    
    /**
     * Token da API do Kanboard
     */
    private $api_token;
    
    /**
     * Username da API
     */
    private $api_username;
    
    /**
     * Prefixo para projetos vindos do Kanboard
     */
    const PROJECT_PREFIX = 'kanboard-project-';
    
    /**
     * Construtor
     */
    public function __construct() {
        $this->kanboard_url = get_option('gc_kanboard_url', home_url('/lab/'));
        $this->api_token = get_option('gc_kanboard_api_token', '');
        $this->api_username = get_option('gc_kanboard_api_username', 'jsonrpc');
        
        // Hooks para sincronização
        add_action('init', [$this, 'init_kanboard_integration']);
    }
    
    /**
     * Inicializar integração
     */
    public function init_kanboard_integration() {
        // Apenas se a integração estiver configurada
        if (empty($this->api_token)) {
            return;
        }
        
        // Sync periódico (a cada 6 horas)
        if (!wp_next_scheduled('gc_kanboard_sync')) {
            wp_schedule_event(time(), 'twicedaily', 'gc_kanboard_sync');
        }
        
        add_action('gc_kanboard_sync', [$this, 'sync_all_projects']);
        
        // Endpoints da API
        add_action('rest_api_init', [$this, 'register_kanboard_endpoints']);
    }
    
    /**
     * Registrar endpoints específicos do Kanboard
     */
    public function register_kanboard_endpoints() {
        // Sincronizar projeto específico
        register_rest_route('gestao-coletiva/v1', '/kanboard/sync-project/(?P<project_id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'api_sync_project'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // Listar projetos do Kanboard
        register_rest_route('gestao-coletiva/v1', '/kanboard/projects', [
            'methods' => 'GET',
            'callback' => [$this, 'api_get_kanboard_projects'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // Sincronizar despesas de tarefas
        register_rest_route('gestao-coletiva/v1', '/kanboard/sync-expenses/(?P<project_id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'api_sync_project_expenses'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // Status da integração
        register_rest_route('gestao-coletiva/v1', '/kanboard/status', [
            'methods' => 'GET',
            'callback' => [$this, 'api_get_integration_status'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
    }
    
    /**
     * Fazer chamada para API do Kanboard
     */
    private function call_kanboard_api($method, $params = []) {
        if (empty($this->api_token)) {
            return new WP_Error('no_token', 'Token da API Kanboard não configurado');
        }
        
        $url = trailingslashit($this->kanboard_url) . 'jsonrpc.php';
        
        $payload = [
            'jsonrpc' => '2.0',
            'method' => $method,
            'id' => uniqid(),
            'params' => $params
        ];
        
        $response = wp_remote_post($url, [
            'body' => wp_json_encode($payload),
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Basic ' . base64_encode($this->api_username . ':' . $this->api_token),
                'User-Agent' => 'GestaoColetiva-Kanboard-Integration/2.0'
            ],
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            return new WP_Error('kanboard_api_error', $data['error']['message'] ?? 'Erro na API do Kanboard');
        }
        
        return $data['result'] ?? null;
    }
    
    /**
     * Obter lista de projetos do Kanboard
     */
    public function get_kanboard_projects() {
        return $this->call_kanboard_api('getAllProjects');
    }
    
    /**
     * Obter detalhes de um projeto
     */
    public function get_project_details($project_id) {
        return $this->call_kanboard_api('getProjectById', ['project_id' => $project_id]);
    }
    
    /**
     * Obter tarefas de um projeto
     */
    public function get_project_tasks($project_id, $status = null) {
        $method = $status === 'closed' ? 'getClosedTasks' : 'getAllTasks';
        return $this->call_kanboard_api($method, ['project_id' => $project_id]);
    }
    
    /**
     * Obter orçamento do projeto
     */
    public function get_project_budget($project_id) {
        // Kanboard não tem campo budget nativo, procurar em metadata ou custom fields
        $project = $this->get_project_details($project_id);
        
        if (!$project) {
            return 0.00;
        }
        
        // Procurar padrão de budget na descrição
        $description = $project['description'] ?? '';
        
        if (preg_match('/(?:budget|orçamento|meta):\s*R?\$?\s*(\d+(?:[\.,]\d{2})?)/i', $description, $matches)) {
            return floatval(str_replace(',', '.', $matches[1]));
        }
        
        return 0.00;
    }
    
    /**
     * Criar projeto a partir do Kanboard
     */
    public function create_project_from_kanboard($project_data) {
        $kanboard_id = $project_data['id'] ?? $project_data['project_id'];
        
        // Verificar se projeto já existe
        $existing_project = GC_Projeto::get_by_meta('kanboard_project_id', $kanboard_id);
        if ($existing_project) {
            return $this->update_project_from_kanboard($project_data);
        }
        
        // Obter detalhes completos do projeto se necessário
        if (!isset($project_data['name'])) {
            $project_details = $this->get_project_details($kanboard_id);
            if (is_wp_error($project_details) || !$project_details) {
                throw new Exception('Não foi possível obter detalhes do projeto Kanboard');
            }
            $project_data = $project_details;
        }
        
        // Preparar dados do projeto
        $project_gc_data = [
            'slug' => self::PROJECT_PREFIX . $kanboard_id,
            'nome' => $project_data['name'],
            'descricao' => wp_strip_all_tags($project_data['description'] ?? ''),
            'status' => $this->map_kanboard_status($project_data),
            'visibilidade' => $this->map_kanboard_visibility($project_data),
            'objetivo_financeiro' => $this->get_project_budget($kanboard_id),
            'data_inicio' => !empty($project_data['start_date']) ? date('Y-m-d', strtotime($project_data['start_date'])) : date('Y-m-d'),
            'data_fim' => !empty($project_data['end_date']) ? date('Y-m-d', strtotime($project_data['end_date'])) : null,
            'criador_id' => $this->get_wp_user_from_kanboard_owner($project_data['owner_id'] ?? 0),
            'configuracoes_json' => wp_json_encode([
                'kanboard_project_id' => $kanboard_id,
                'kanboard_identifier' => $project_data['identifier'] ?? '',
                'kanboard_is_active' => $project_data['is_active'] ?? 1,
                'sync_enabled' => true,
                'sync_expenses' => true,
                'last_sync' => current_time('mysql')
            ])
        ];
        
        $projeto_id = GC_Projeto::create($project_gc_data);
        
        if (is_wp_error($projeto_id)) {
            throw new Exception('Erro ao criar projeto: ' . $projeto_id->get_error_message());
        }
        
        // Sincronizar tarefas como despesas
        $this->sync_project_tasks($kanboard_id, $projeto_id);
        
        // Disparar webhook
        do_action('gc_projeto_criado', 'projeto_criado', [
            'projeto_id' => $projeto_id,
            'source' => 'kanboard',
            'kanboard_project_id' => $kanboard_id
        ]);
        
        error_log("GC Kanboard: Projeto criado a partir do Kanboard $kanboard_id: $projeto_id");
        
        return $projeto_id;
    }
    
    /**
     * Atualizar projeto a partir do Kanboard
     */
    public function update_project_from_kanboard($project_data) {
        $kanboard_id = $project_data['id'] ?? $project_data['project_id'];
        
        $projeto = GC_Projeto::get_by_meta('kanboard_project_id', $kanboard_id);
        if (!$projeto) {
            return $this->create_project_from_kanboard($project_data);
        }
        
        // Obter detalhes completos se necessário
        if (!isset($project_data['name'])) {
            $project_details = $this->get_project_details($kanboard_id);
            if (is_wp_error($project_details) || !$project_details) {
                return false;
            }
            $project_data = $project_details;
        }
        
        // Atualizar dados
        $update_data = [
            'nome' => $project_data['name'],
            'descricao' => wp_strip_all_tags($project_data['description'] ?? ''),
            'status' => $this->map_kanboard_status($project_data),
            'objetivo_financeiro' => $this->get_project_budget($kanboard_id),
            'data_fim' => !empty($project_data['end_date']) ? date('Y-m-d', strtotime($project_data['end_date'])) : null
        ];
        
        $result = GC_Projeto::update($projeto->id, $update_data);
        
        if ($result) {
            // Atualizar configurações
            $config = json_decode($projeto->configuracoes_json, true) ?: [];
            $config['last_sync'] = current_time('mysql');
            $config['kanboard_is_active'] = $project_data['is_active'] ?? 1;
            
            GC_Projeto::update_meta($projeto->id, 'configuracoes_json', wp_json_encode($config));
        }
        
        return $result;
    }
    
    /**
     * Criar despesa a partir de tarefa
     */
    public function create_expense_from_task($task_data) {
        $kanboard_project_id = $task_data['project_id'];
        
        // Buscar projeto correspondente
        $projeto = GC_Projeto::get_by_meta('kanboard_project_id', $kanboard_project_id);
        if (!$projeto) {
            error_log("GC Kanboard: Projeto não encontrado para Kanboard project $kanboard_project_id");
            return false;
        }
        
        // Verificar se despesa já existe
        $existing = GC_Lancamento::get_by_meta('kanboard_task_id', $task_data['id']);
        if ($existing) {
            return $this->update_expense_from_task($task_data);
        }
        
        // Calcular custo da tarefa
        $task_cost = $this->calculate_task_cost($task_data);
        
        if ($task_cost <= 0) {
            return false; // Não criar despesa se não há custo
        }
        
        // Obter usuário responsável
        $wp_user_id = $this->get_wp_user_from_kanboard_user($task_data['owner_id'] ?? 0);
        
        // Criar lançamento de despesa
        $lancamento_data = [
            'projeto_id' => $projeto->id,
            'tipo' => 'despesa',
            'descricao_curta' => 'Tarefa: ' . $task_data['title'],
            'descricao_detalhada' => $this->build_task_description($task_data),
            'valor' => $task_cost,
            'autor_id' => $wp_user_id,
            'recorrencia' => 'unica',
            'estado' => $this->map_task_status_to_expense_state($task_data)
        ];
        
        $lancamento_id = GC_Lancamento::create($lancamento_data);
        
        if (!is_wp_error($lancamento_id)) {
            // Adicionar metadados
            GC_Lancamento::add_meta($lancamento_id, 'kanboard_task_id', $task_data['id']);
            GC_Lancamento::add_meta($lancamento_id, 'kanboard_project_id', $kanboard_project_id);
            GC_Lancamento::add_meta($lancamento_id, 'source', 'kanboard');
            GC_Lancamento::add_meta($lancamento_id, 'task_url', $this->get_task_url($kanboard_project_id, $task_data['id']));
            
            error_log("GC Kanboard: Despesa criada para tarefa {$task_data['id']} - Valor: $task_cost");
            
            return $lancamento_id;
        }
        
        return false;
    }
    
    /**
     * Atualizar despesa a partir de tarefa
     */
    public function update_expense_from_task($task_data) {
        $lancamento = GC_Lancamento::get_by_meta('kanboard_task_id', $task_data['id']);
        if (!$lancamento) {
            return $this->create_expense_from_task($task_data);
        }
        
        // Recalcular custo
        $new_cost = $this->calculate_task_cost($task_data);
        $new_state = $this->map_task_status_to_expense_state($task_data);
        
        // Atualizar apenas se houver mudanças significativas
        if ($new_cost != $lancamento->valor || $new_state != $lancamento->estado) {
            $update_data = [
                'valor' => $new_cost,
                'estado' => $new_state,
                'descricao_detalhada' => $this->build_task_description($task_data)
            ];
            
            // Se tarefa foi concluída, efetivar despesa
            if ($new_state === 'efetivado' && $lancamento->estado !== 'efetivado') {
                $update_data['data_efetivacao'] = current_time('mysql');
            }
            
            return GC_Lancamento::update($lancamento->id, $update_data);
        }
        
        return true;
    }
    
    /**
     * Finalizar despesa quando tarefa é concluída
     */
    public function finalize_task_expense($task_data) {
        $lancamento = GC_Lancamento::get_by_meta('kanboard_task_id', $task_data['id']);
        if (!$lancamento) {
            return false;
        }
        
        // Efetivar despesa se ainda não foi
        if ($lancamento->estado !== 'efetivado') {
            GC_Lancamento::update($lancamento->id, [
                'estado' => 'efetivado',
                'data_efetivacao' => current_time('mysql')
            ]);
            
            error_log("GC Kanboard: Despesa efetivada para tarefa concluída {$task_data['id']}");
        }
        
        return true;
    }
    
    /**
     * Sincronizar todas as tarefas de um projeto
     */
    public function sync_project_tasks($kanboard_project_id, $gc_project_id = null) {
        if (!$gc_project_id) {
            $projeto = GC_Projeto::get_by_meta('kanboard_project_id', $kanboard_project_id);
            $gc_project_id = $projeto ? $projeto->id : null;
        }
        
        if (!$gc_project_id) {
            return false;
        }
        
        // Sincronizar tanto tarefas abertas quanto fechadas
        $all_tasks = [];
        $open_tasks = $this->get_project_tasks($kanboard_project_id);
        $closed_tasks = $this->get_project_tasks($kanboard_project_id, 'closed');
        
        if (!is_wp_error($open_tasks) && is_array($open_tasks)) {
            $all_tasks = array_merge($all_tasks, $open_tasks);
        }
        
        if (!is_wp_error($closed_tasks) && is_array($closed_tasks)) {
            $all_tasks = array_merge($all_tasks, $closed_tasks);
        }
        
        if (empty($all_tasks)) {
            return 0;
        }
        
        $processed = 0;
        foreach ($all_tasks as $task) {
            try {
                // Verificar se tem custo configurado
                if ($this->calculate_task_cost($task) > 0) {
                    $existing = GC_Lancamento::get_by_meta('kanboard_task_id', $task['id']);
                    
                    if ($existing) {
                        $this->update_expense_from_task($task);
                    } else {
                        $this->create_expense_from_task($task);
                    }
                    
                    $processed++;
                }
            } catch (Exception $e) {
                error_log("GC Kanboard: Erro ao processar tarefa {$task['id']}: " . $e->getMessage());
            }
        }
        
        error_log("GC Kanboard: $processed tarefas sincronizadas para projeto $kanboard_project_id");
        return $processed;
    }
    
    /**
     * Sincronizar todos os projetos
     */
    public function sync_all_projects() {
        $projects = $this->get_kanboard_projects();
        
        if (is_wp_error($projects) || empty($projects)) {
            error_log('GC Kanboard: Erro ao obter projetos - ' . ($projects ? $projects->get_error_message() : 'Lista vazia'));
            return false;
        }
        
        $synced = 0;
        foreach ($projects as $project) {
            try {
                // Verificar se deve ser sincronizado
                if ($this->should_sync_project($project)) {
                    $gc_project = GC_Projeto::get_by_meta('kanboard_project_id', $project['id']);
                    
                    if ($gc_project) {
                        $this->update_project_from_kanboard($project);
                        
                        // Sincronizar tarefas se habilitado
                        $config = json_decode($gc_project->configuracoes_json, true) ?: [];
                        if ($config['sync_expenses'] ?? true) {
                            $this->sync_project_tasks($project['id'], $gc_project->id);
                        }
                    } else {
                        $this->create_project_from_kanboard($project);
                    }
                    
                    $synced++;
                }
            } catch (Exception $e) {
                error_log("GC Kanboard: Erro ao sincronizar projeto {$project['id']}: " . $e->getMessage());
            }
        }
        
        error_log("GC Kanboard: $synced projetos sincronizados");
        update_option('gc_kanboard_last_sync', current_time('mysql'));
        
        return $synced;
    }
    
    // ============ MÉTODOS AUXILIARES ============
    
    /**
     * Mapear status do Kanboard para status do projeto
     */
    private function map_kanboard_status($project_data) {
        if (empty($project_data['is_active'])) {
            return 'arquivado';
        }
        
        return 'ativo';
    }
    
    /**
     * Mapear visibilidade do Kanboard
     */
    private function map_kanboard_visibility($project_data) {
        // Kanboard não tem conceito de visibilidade pública
        // Por padrão, projetos são listados (visíveis mas não públicos)
        return 'listado';
    }
    
    /**
     * Mapear status da tarefa para estado da despesa
     */
    private function map_task_status_to_expense_state($task_data) {
        if (!empty($task_data['date_completed'])) {
            return 'efetivado';
        }
        
        if (!empty($task_data['date_started'])) {
            return 'previsto';
        }
        
        return 'previsto';
    }
    
    /**
     * Calcular custo da tarefa
     */
    private function calculate_task_cost($task_data) {
        $cost = 0.00;
        
        // Método 1: Campo time_estimated * valor por hora
        if (!empty($task_data['time_estimated'])) {
            $hourly_rate = get_option('gc_kanboard_hourly_rate', 50.00);
            $cost = floatval($task_data['time_estimated']) * floatval($hourly_rate);
        }
        
        // Método 2: Procurar custo na descrição
        if ($cost == 0 && !empty($task_data['description'])) {
            if (preg_match('/(?:cost|custo|valor):\s*R?\$?\s*(\d+(?:[\.,]\d{2})?)/i', $task_data['description'], $matches)) {
                $cost = floatval(str_replace(',', '.', $matches[1]));
            }
        }
        
        // Método 3: Score/complexidade * taxa base
        if ($cost == 0 && !empty($task_data['score'])) {
            $base_rate = get_option('gc_kanboard_score_rate', 25.00);
            $cost = floatval($task_data['score']) * floatval($base_rate);
        }
        
        return $cost;
    }
    
    /**
     * Construir descrição detalhada da tarefa
     */
    private function build_task_description($task_data) {
        $parts = [];
        
        if (!empty($task_data['description'])) {
            $parts[] = wp_strip_all_tags($task_data['description']);
        }
        
        if (!empty($task_data['time_estimated'])) {
            $parts[] = "Tempo estimado: {$task_data['time_estimated']}h";
        }
        
        if (!empty($task_data['score'])) {
            $parts[] = "Complexidade: {$task_data['score']}";
        }
        
        if (!empty($task_data['date_due'])) {
            $due_date = date('d/m/Y', $task_data['date_due']);
            $parts[] = "Data limite: $due_date";
        }
        
        $parts[] = "Tarefa sincronizada do Kanboard";
        
        return implode("\n", $parts);
    }
    
    /**
     * Obter URL da tarefa no Kanboard
     */
    private function get_task_url($project_id, $task_id) {
        return trailingslashit($this->kanboard_url) . "?controller=TaskViewController&action=show&project_id=$project_id&task_id=$task_id";
    }
    
    /**
     * Verificar se projeto deve ser sincronizado
     */
    private function should_sync_project($project_data) {
        // Não sincronizar projetos inativos por padrão
        if (empty($project_data['is_active'])) {
            return false;
        }
        
        // Verificar se tem orçamento
        return $this->get_project_budget($project_data['id']) > 0;
    }
    
    /**
     * Obter usuário WordPress a partir do owner do Kanboard
     */
    private function get_wp_user_from_kanboard_owner($owner_id) {
        if (empty($owner_id)) {
            return 1; // Admin por padrão
        }
        
        return $this->get_wp_user_from_kanboard_user($owner_id);
    }
    
    /**
     * Obter usuário WordPress a partir do usuário do Kanboard
     */
    private function get_wp_user_from_kanboard_user($kanboard_user_id) {
        if (empty($kanboard_user_id)) {
            return 1;
        }
        
        // Buscar por meta_key 'kanboard_user_id'
        $users = get_users([
            'meta_key' => 'kanboard_user_id',
            'meta_value' => $kanboard_user_id,
            'number' => 1
        ]);
        
        return !empty($users) ? $users[0]->ID : 1;
    }
    
    // ============ ENDPOINTS DA API ============
    
    /**
     * API: Sincronizar projeto específico
     */
    public function api_sync_project($request) {
        $project_id = $request['project_id'];
        
        try {
            $project = $this->get_project_details($project_id);
            
            if (is_wp_error($project) || !$project) {
                return new WP_REST_Response([
                    'success' => false,
                    'message' => 'Projeto não encontrado no Kanboard'
                ], 404);
            }
            
            $gc_project_id = $this->create_project_from_kanboard($project);
            
            return new WP_REST_Response([
                'success' => true,
                'projeto_id' => $gc_project_id,
                'message' => 'Projeto sincronizado com sucesso'
            ], 200);
            
        } catch (Exception $e) {
            return new WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * API: Obter projetos do Kanboard
     */
    public function api_get_kanboard_projects($request) {
        $projects = $this->get_kanboard_projects();
        
        if (is_wp_error($projects)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => $projects->get_error_message()
            ], 500);
        }
        
        return new WP_REST_Response([
            'success' => true,
            'projects' => $projects,
            'total' => count($projects)
        ], 200);
    }
    
    /**
     * API: Sincronizar despesas de um projeto
     */
    public function api_sync_project_expenses($request) {
        $project_id = $request['project_id'];
        
        try {
            $synced = $this->sync_project_tasks($project_id);
            
            return new WP_REST_Response([
                'success' => true,
                'synced_tasks' => $synced,
                'message' => 'Despesas sincronizadas com sucesso'
            ], 200);
            
        } catch (Exception $e) {
            return new WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * API: Status da integração
     */
    public function api_get_integration_status($request) {
        $status = [
            'configured' => !empty($this->api_token),
            'kanboard_url' => $this->kanboard_url,
            'last_sync' => get_option('gc_kanboard_last_sync'),
            'sync_scheduled' => wp_next_scheduled('gc_kanboard_sync'),
            'synced_projects' => $this->count_kanboard_projects(),
            'hourly_rate' => get_option('gc_kanboard_hourly_rate', 50.00),
            'score_rate' => get_option('gc_kanboard_score_rate', 25.00)
        ];
        
        // Testar conectividade
        if ($status['configured']) {
            $test = $this->call_kanboard_api('getVersion');
            $status['connection'] = !is_wp_error($test);
            $status['version'] = !is_wp_error($test) ? $test : $test->get_error_message();
        }
        
        return new WP_REST_Response($status, 200);
    }
    
    /**
     * Contar projetos sincronizados do Kanboard
     */
    private function count_kanboard_projects() {
        global $wpdb;
        
        $table = $wpdb->prefix . 'gc_projetos';
        
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM $table WHERE configuracoes_json LIKE '%kanboard_project_id%'"
        );
    }
}