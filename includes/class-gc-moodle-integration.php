<?php

/**
 * Integração com Moodle (Escola de Projetos)
 * Permite sincronização de cursos, usuários e pagamentos
 * 
 * @package GestaoColetiva
 * @subpackage Integrations
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Moodle_Integration {
    
    /**
     * Base URL do Moodle
     */
    private $moodle_url;
    
    /**
     * Token da API do Moodle
     */
    private $api_token;
    
    /**
     * Prefixo para projetos vindos do Moodle
     */
    const PROJECT_PREFIX = 'moodle-course-';
    
    /**
     * Construtor
     */
    public function __construct() {
        $this->moodle_url = get_option('gc_moodle_url', home_url('/escola/'));
        $this->api_token = get_option('gc_moodle_api_token', '');
        
        // Hooks para sincronização
        add_action('init', [$this, 'init_moodle_integration']);
    }
    
    /**
     * Inicializar integração
     */
    public function init_moodle_integration() {
        // Apenas se a integração estiver configurada
        if (empty($this->api_token)) {
            return;
        }
        
        // Sync periódico (diário)
        if (!wp_next_scheduled('gc_moodle_sync')) {
            wp_schedule_event(time(), 'daily', 'gc_moodle_sync');
        }
        
        add_action('gc_moodle_sync', [$this, 'sync_all_courses']);
        
        // Endpoints da API
        add_action('rest_api_init', [$this, 'register_moodle_endpoints']);
    }
    
    /**
     * Registrar endpoints específicos do Moodle
     */
    public function register_moodle_endpoints() {
        // Sincronizar curso específico
        register_rest_route('gestao-coletiva/v1', '/moodle/sync-course/(?P<course_id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'api_sync_course'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // Listar cursos do Moodle
        register_rest_route('gestao-coletiva/v1', '/moodle/courses', [
            'methods' => 'GET',
            'callback' => [$this, 'api_get_moodle_courses'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // Status da integração
        register_rest_route('gestao-coletiva/v1', '/moodle/status', [
            'methods' => 'GET',
            'callback' => [$this, 'api_get_integration_status'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
    }
    
    /**
     * Fazer chamada para API do Moodle
     */
    private function call_moodle_api($function, $params = []) {
        if (empty($this->api_token)) {
            return new WP_Error('no_token', 'Token da API Moodle não configurado');
        }
        
        $url = trailingslashit($this->moodle_url) . 'webservice/rest/server.php';
        
        $request_params = array_merge([
            'wstoken' => $this->api_token,
            'wsfunction' => $function,
            'moodlewsrestformat' => 'json'
        ], $params);
        
        $response = wp_remote_post($url, [
            'body' => $request_params,
            'timeout' => 30,
            'headers' => [
                'User-Agent' => 'GestaoColetiva-Moodle-Integration/2.0'
            ]
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['exception']) || isset($data['errorcode'])) {
            return new WP_Error('moodle_api_error', $data['message'] ?? 'Erro na API do Moodle');
        }
        
        return $data;
    }
    
    /**
     * Obter lista de cursos do Moodle
     */
    public function get_moodle_courses() {
        return $this->call_moodle_api('core_course_get_courses');
    }
    
    /**
     * Obter detalhes de um curso
     */
    public function get_course_details($course_id) {
        $courses = $this->call_moodle_api('core_course_get_courses_by_field', [
            'field' => 'id',
            'value' => $course_id
        ]);
        
        return is_array($courses) && !empty($courses['courses']) ? $courses['courses'][0] : null;
    }
    
    /**
     * Obter inscrições de um curso
     */
    public function get_course_enrolments($course_id) {
        return $this->call_moodle_api('core_enrol_get_enrolled_users', [
            'courseid' => $course_id
        ]);
    }
    
    /**
     * Criar projeto a partir de curso do Moodle
     */
    public function create_project_from_course($course_data) {
        $course_id = $course_data['id'] ?? $course_data['courseid'];
        
        // Verificar se projeto já existe
        $existing_project = GC_Projeto::get_by_meta('moodle_course_id', $course_id);
        if ($existing_project) {
            return $this->update_project_from_course($course_data);
        }
        
        // Obter detalhes completos do curso se necessário
        if (!isset($course_data['fullname'])) {
            $course_details = $this->get_course_details($course_id);
            if (is_wp_error($course_details) || !$course_details) {
                throw new Exception('Não foi possível obter detalhes do curso Moodle');
            }
            $course_data = $course_details;
        }
        
        // Preparar dados do projeto
        $project_data = [
            'slug' => self::PROJECT_PREFIX . $course_id,
            'nome' => $course_data['fullname'],
            'descricao' => wp_strip_all_tags($course_data['summary'] ?? ''),
            'status' => $this->map_course_status($course_data),
            'visibilidade' => 'publico',
            'objetivo_financeiro' => $this->extract_course_budget($course_data),
            'data_inicio' => date('Y-m-d', $course_data['startdate'] ?? time()),
            'data_fim' => !empty($course_data['enddate']) ? date('Y-m-d', $course_data['enddate']) : null,
            'criador_id' => 1, // Admin por padrão
            'configuracoes_json' => wp_json_encode([
                'moodle_course_id' => $course_id,
                'moodle_shortname' => $course_data['shortname'] ?? '',
                'category_id' => $course_data['categoryid'] ?? 0,
                'sync_enabled' => true,
                'last_sync' => current_time('mysql')
            ])
        ];
        
        $projeto_id = GC_Projeto::create($project_data);
        
        if (is_wp_error($projeto_id)) {
            throw new Exception('Erro ao criar projeto: ' . $projeto_id->get_error_message());
        }
        
        // Processar inscrições existentes como doações
        $this->sync_course_enrolments($course_id, $projeto_id);
        
        // Disparar webhook
        do_action('gc_projeto_criado', 'projeto_criado', [
            'projeto_id' => $projeto_id,
            'source' => 'moodle',
            'moodle_course_id' => $course_id
        ]);
        
        error_log("GC Moodle: Projeto criado a partir do curso $course_id: $projeto_id");
        
        return $projeto_id;
    }
    
    /**
     * Atualizar projeto a partir de curso do Moodle
     */
    public function update_project_from_course($course_data) {
        $course_id = $course_data['id'] ?? $course_data['courseid'];
        
        $projeto = GC_Projeto::get_by_meta('moodle_course_id', $course_id);
        if (!$projeto) {
            return $this->create_project_from_course($course_data);
        }
        
        // Obter detalhes completos se necessário
        if (!isset($course_data['fullname'])) {
            $course_details = $this->get_course_details($course_id);
            if (is_wp_error($course_details) || !$course_details) {
                return false;
            }
            $course_data = $course_details;
        }
        
        // Atualizar dados
        $update_data = [
            'nome' => $course_data['fullname'],
            'descricao' => wp_strip_all_tags($course_data['summary'] ?? ''),
            'status' => $this->map_course_status($course_data),
            'objetivo_financeiro' => $this->extract_course_budget($course_data),
            'data_fim' => !empty($course_data['enddate']) ? date('Y-m-d', $course_data['enddate']) : null
        ];
        
        $result = GC_Projeto::update($projeto->id, $update_data);
        
        if ($result) {
            // Atualizar configurações
            $config = json_decode($projeto->configuracoes_json, true) ?: [];
            $config['last_sync'] = current_time('mysql');
            
            GC_Projeto::update_meta($projeto->id, 'configuracoes_json', wp_json_encode($config));
        }
        
        return $result;
    }
    
    /**
     * Processar inscrição em curso
     */
    public function process_course_enrolment($enrolment_data) {
        $course_id = $enrolment_data['courseid'];
        $user_id = $enrolment_data['userid'];
        
        // Buscar projeto correspondente
        $projeto = GC_Projeto::get_by_meta('moodle_course_id', $course_id);
        if (!$projeto) {
            error_log("GC Moodle: Projeto não encontrado para curso $course_id");
            return false;
        }
        
        // Buscar usuário WordPress correspondente
        $wp_user = $this->find_wp_user_by_moodle_id($user_id);
        if (!$wp_user) {
            error_log("GC Moodle: Usuário WordPress não encontrado para Moodle user $user_id");
            return false;
        }
        
        // Obter valor da inscrição (se configurado)
        $enrollment_fee = $this->get_course_enrollment_fee($course_id);
        
        if ($enrollment_fee > 0) {
            // Criar lançamento de receita
            $lancamento_data = [
                'projeto_id' => $projeto->id,
                'tipo' => 'receita',
                'descricao_curta' => 'Inscrição no curso: ' . $projeto->nome,
                'descricao_detalhada' => 'Inscrição automática via Moodle',
                'valor' => $enrollment_fee,
                'autor_id' => $wp_user->ID,
                'recorrencia' => 'unica',
                'estado' => 'efetivado', // Já pago no Moodle
                'data_efetivacao' => current_time('mysql')
            ];
            
            $lancamento_id = GC_Lancamento::create($lancamento_data);
            
            if (!is_wp_error($lancamento_id)) {
                // Adicionar metadados
                GC_Lancamento::add_meta($lancamento_id, 'moodle_enrolment_id', $enrolment_data['id'] ?? '');
                GC_Lancamento::add_meta($lancamento_id, 'source', 'moodle');
                
                error_log("GC Moodle: Lançamento criado para inscrição - Curso: $course_id, User: {$wp_user->ID}");
            }
        }
        
        return true;
    }
    
    /**
     * Sincronizar todas as inscrições de um curso
     */
    public function sync_course_enrolments($course_id, $projeto_id = null) {
        if (!$projeto_id) {
            $projeto = GC_Projeto::get_by_meta('moodle_course_id', $course_id);
            $projeto_id = $projeto ? $projeto->id : null;
        }
        
        if (!$projeto_id) {
            return false;
        }
        
        $enrolments = $this->get_course_enrolments($course_id);
        if (is_wp_error($enrolments) || empty($enrolments)) {
            return false;
        }
        
        $processed = 0;
        foreach ($enrolments as $enrolment) {
            // Verificar se já foi processado
            $existing = GC_Lancamento::get_by_meta('moodle_enrolment_id', $enrolment['id'] ?? '');
            if (!$existing) {
                $enrolment['courseid'] = $course_id;
                if ($this->process_course_enrolment($enrolment)) {
                    $processed++;
                }
            }
        }
        
        error_log("GC Moodle: $processed inscrições sincronizadas para curso $course_id");
        return $processed;
    }
    
    /**
     * Sincronizar todos os cursos
     */
    public function sync_all_courses() {
        $courses = $this->get_moodle_courses();
        
        if (is_wp_error($courses) || empty($courses)) {
            error_log('GC Moodle: Erro ao obter cursos - ' . ($courses ? $courses->get_error_message() : 'Lista vazia'));
            return false;
        }
        
        $synced = 0;
        foreach ($courses as $course) {
            // Pular curso principal (Site)
            if ($course['id'] == 1) {
                continue;
            }
            
            try {
                // Verificar se deve ser sincronizado (baseado em categoria ou custom field)
                if ($this->should_sync_course($course)) {
                    $projeto = GC_Projeto::get_by_meta('moodle_course_id', $course['id']);
                    
                    if ($projeto) {
                        $this->update_project_from_course($course);
                    } else {
                        $this->create_project_from_course($course);
                    }
                    
                    $synced++;
                }
            } catch (Exception $e) {
                error_log("GC Moodle: Erro ao sincronizar curso {$course['id']}: " . $e->getMessage());
            }
        }
        
        error_log("GC Moodle: $synced cursos sincronizados");
        update_option('gc_moodle_last_sync', current_time('mysql'));
        
        return $synced;
    }
    
    // ============ MÉTODOS AUXILIARES ============
    
    /**
     * Mapear status do curso para status do projeto
     */
    private function map_course_status($course_data) {
        if (!empty($course_data['enddate']) && $course_data['enddate'] < time()) {
            return 'finalizado';
        }
        
        if (!empty($course_data['visible']) && $course_data['visible'] == 0) {
            return 'arquivado';
        }
        
        return 'ativo';
    }
    
    /**
     * Extrair orçamento do curso (de custom fields)
     */
    private function extract_course_budget($course_data) {
        // Procurar em custom fields ou na descrição
        $summary = $course_data['summary'] ?? '';
        
        // Procurar padrão R$ XXX ou budget: XXX
        if (preg_match('/(?:budget|orçamento|meta):\s*R?\$?\s*(\d+(?:[\.,]\d{2})?)/i', $summary, $matches)) {
            return floatval(str_replace(',', '.', $matches[1]));
        }
        
        return 0.00;
    }
    
    /**
     * Obter taxa de inscrição do curso
     */
    private function get_course_enrollment_fee($course_id) {
        // Por enquanto, configuração global
        // TODO: Implementar por curso via custom fields
        return floatval(get_option('gc_moodle_default_fee', 0));
    }
    
    /**
     * Verificar se curso deve ser sincronizado
     */
    private function should_sync_course($course_data) {
        // Categoria específica para cursos pagos
        $sync_categories = get_option('gc_moodle_sync_categories', []);
        
        if (!empty($sync_categories) && !in_array($course_data['categoryid'], $sync_categories)) {
            return false;
        }
        
        // Verificar se tem budget configurado
        return $this->extract_course_budget($course_data) > 0;
    }
    
    /**
     * Encontrar usuário WordPress pelo ID do Moodle
     */
    private function find_wp_user_by_moodle_id($moodle_user_id) {
        // Buscar por meta_key 'moodle_user_id'
        $users = get_users([
            'meta_key' => 'moodle_user_id',
            'meta_value' => $moodle_user_id,
            'number' => 1
        ]);
        
        return !empty($users) ? $users[0] : null;
    }
    
    // ============ ENDPOINTS DA API ============
    
    /**
     * API: Sincronizar curso específico
     */
    public function api_sync_course($request) {
        $course_id = $request['course_id'];
        
        try {
            $course = $this->get_course_details($course_id);
            
            if (is_wp_error($course) || !$course) {
                return new WP_REST_Response([
                    'success' => false,
                    'message' => 'Curso não encontrado no Moodle'
                ], 404);
            }
            
            $projeto_id = $this->create_project_from_course($course);
            
            return new WP_REST_Response([
                'success' => true,
                'projeto_id' => $projeto_id,
                'message' => 'Curso sincronizado com sucesso'
            ], 200);
            
        } catch (Exception $e) {
            return new WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * API: Obter cursos do Moodle
     */
    public function api_get_moodle_courses($request) {
        $courses = $this->get_moodle_courses();
        
        if (is_wp_error($courses)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => $courses->get_error_message()
            ], 500);
        }
        
        return new WP_REST_Response([
            'success' => true,
            'courses' => $courses,
            'total' => count($courses)
        ], 200);
    }
    
    /**
     * API: Status da integração
     */
    public function api_get_integration_status($request) {
        $status = [
            'configured' => !empty($this->api_token),
            'moodle_url' => $this->moodle_url,
            'last_sync' => get_option('gc_moodle_last_sync'),
            'sync_scheduled' => wp_next_scheduled('gc_moodle_sync'),
            'synced_projects' => $this->count_moodle_projects()
        ];
        
        // Testar conectividade
        if ($status['configured']) {
            $test = $this->call_moodle_api('core_webservice_get_site_info');
            $status['connection'] = !is_wp_error($test);
            $status['site_info'] = !is_wp_error($test) ? $test : $test->get_error_message();
        }
        
        return new WP_REST_Response($status, 200);
    }
    
    /**
     * Contar projetos sincronizados do Moodle
     */
    private function count_moodle_projects() {
        global $wpdb;
        
        $table = $wpdb->prefix . 'gc_projetos';
        
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM $table WHERE configuracoes_json LIKE '%moodle_course_id%'"
        );
    }
}