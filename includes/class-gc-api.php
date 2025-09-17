<?php

/**
 * API REST para o plugin Gestão Coletiva
 * Permite integrações externas com os dados dos projetos
 *
 * @package GestaoColetiva
 * @subpackage API
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_API {
    
    /**
     * Namespace da API
     */
    const API_NAMESPACE = 'gestao-coletiva/v1';
    
    /**
     * Instância única da classe
     */
    private static $instance = null;
    
    /**
     * Versão da API
     */
    const API_VERSION = '1.0';
    
    /**
     * Obter instância única
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Construtor
     */
    private function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action('init', array($this, 'add_cors_support'));
    }
    
    /**
     * Adicionar suporte CORS para API
     */
    public function add_cors_support() {
        $enable_cors = apply_filters('gc_api_enable_cors', true);
        
        if ($enable_cors) {
            add_action('rest_api_init', function() {
                remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
                add_filter('rest_pre_serve_request', array($this, 'add_cors_headers'));
            });
        }
    }
    
    /**
     * Adicionar headers CORS
     */
    public function add_cors_headers($value) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-WP-Nonce');
        header('Access-Control-Allow-Credentials: true');
        
        return $value;
    }
    
    /**
     * Registrar rotas da API
     */
    public function register_routes() {
        
        // Rota de informações da API
        register_rest_route(self::API_NAMESPACE, '/info', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_api_info'),
            'permission_callback' => '__return_true'
        ));
        
        // Rotas de projetos
        register_rest_route(self::API_NAMESPACE, '/projetos', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_projetos'),
            'permission_callback' => array($this, 'check_public_permission'),
            'args' => $this->get_projetos_args()
        ));
        
        register_rest_route(self::API_NAMESPACE, '/projetos/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_projeto'),
            'permission_callback' => array($this, 'check_public_permission'),
            'args' => array(
                'id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                )
            )
        ));
        
        register_rest_route(self::API_NAMESPACE, '/projetos/(?P<slug>[a-zA-Z0-9-_]+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_projeto_by_slug'),
            'permission_callback' => array($this, 'check_public_permission'),
            'args' => array(
                'slug' => array(
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
        
        // Rota para resumo financeiro de projeto
        register_rest_route(self::API_NAMESPACE, '/projetos/(?P<id>\d+)/financeiro', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_projeto_financeiro'),
            'permission_callback' => array($this, 'check_public_permission')
        ));
        
        // Rota para lançamentos de projeto
        register_rest_route(self::API_NAMESPACE, '/projetos/(?P<id>\d+)/lancamentos', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_projeto_lancamentos'),
            'permission_callback' => array($this, 'check_projeto_permission'),
            'args' => array(
                'page' => array('type' => 'integer', 'default' => 1),
                'per_page' => array('type' => 'integer', 'default' => 20, 'maximum' => 100),
                'tipo' => array('type' => 'string', 'enum' => array('receita', 'despesa')),
                'data_inicio' => array('type' => 'string', 'format' => 'date'),
                'data_fim' => array('type' => 'string', 'format' => 'date')
            )
        ));
        
        // Rotas para estatísticas
        register_rest_route(self::API_NAMESPACE, '/estatisticas', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_estatisticas'),
            'permission_callback' => array($this, 'check_public_permission')
        ));
        
        // Rotas administrativas (requerem autenticação)
        register_rest_route(self::API_NAMESPACE, '/projetos', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_projeto'),
            'permission_callback' => array($this, 'check_admin_permission'),
            'args' => $this->get_projeto_create_args()
        ));
        
        register_rest_route(self::API_NAMESPACE, '/projetos/(?P<id>\d+)', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_projeto'),
            'permission_callback' => array($this, 'check_projeto_admin_permission'),
            'args' => $this->get_projeto_update_args()
        ));
        
        register_rest_route(self::API_NAMESPACE, '/projetos/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'delete_projeto'),
            'permission_callback' => array($this, 'check_projeto_admin_permission')
        ));
    }
    
    /**
     * Argumentos para endpoint de projetos
     */
    private function get_projetos_args() {
        return array(
            'status' => array(
                'type' => 'string',
                'enum' => array('ativo', 'rascunho', 'pausado', 'finalizado'),
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'visibilidade' => array(
                'type' => 'string',
                'enum' => array('publico', 'privado'),
                'default' => 'publico',
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'page' => array(
                'type' => 'integer',
                'default' => 1,
                'minimum' => 1,
                'sanitize_callback' => 'absint'
            ),
            'per_page' => array(
                'type' => 'integer',
                'default' => 10,
                'minimum' => 1,
                'maximum' => 100,
                'sanitize_callback' => 'absint'
            ),
            'orderby' => array(
                'type' => 'string',
                'enum' => array('nome', 'data_criacao', 'arrecadacao'),
                'default' => 'data_criacao',
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'order' => array(
                'type' => 'string',
                'enum' => array('asc', 'desc'),
                'default' => 'desc',
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'search' => array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            )
        );
    }
    
    /**
     * Argumentos para criar projeto
     */
    private function get_projeto_create_args() {
        return array(
            'nome' => array(
                'required' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'descricao' => array(
                'type' => 'string',
                'sanitize_callback' => 'wp_kses_post'
            ),
            'objetivo_financeiro' => array(
                'type' => 'number',
                'sanitize_callback' => 'floatval'
            ),
            'status' => array(
                'type' => 'string',
                'enum' => array('ativo', 'rascunho', 'pausado', 'finalizado'),
                'default' => 'rascunho',
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'visibilidade' => array(
                'type' => 'string',
                'enum' => array('publico', 'privado'),
                'default' => 'privado',
                'sanitize_callback' => 'sanitize_text_field'
            )
        );
    }
    
    /**
     * Argumentos para atualizar projeto
     */
    private function get_projeto_update_args() {
        $args = $this->get_projeto_create_args();
        // Remover required do nome
        $args['nome']['required'] = false;
        return $args;
    }
    
    // === CALLBACKS DE ENDPOINTS ===
    
    /**
     * Informações da API
     */
    public function get_api_info($request) {
        return rest_ensure_response(array(
            'name' => 'Gestão Coletiva API',
            'version' => self::API_VERSION,
            'namespace' => self::API_NAMESPACE,
            'plugin_version' => GC_VERSION,
            'wordpress_version' => get_bloginfo('version'),
            'endpoints' => array(
                'projetos' => array(
                    'GET /projetos' => 'Lista projetos públicos',
                    'GET /projetos/{id}' => 'Dados de um projeto',
                    'GET /projetos/{slug}' => 'Dados de projeto por slug',
                    'GET /projetos/{id}/financeiro' => 'Resumo financeiro',
                    'GET /projetos/{id}/lancamentos' => 'Lançamentos do projeto'
                ),
                'estatisticas' => array(
                    'GET /estatisticas' => 'Estatísticas gerais'
                ),
                'admin' => array(
                    'POST /projetos' => 'Criar projeto (admin)',
                    'PUT /projetos/{id}' => 'Editar projeto (admin)',
                    'DELETE /projetos/{id}' => 'Deletar projeto (admin)'
                )
            ),
            'authentication' => array(
                'public_endpoints' => 'Nenhuma autenticação necessária',
                'admin_endpoints' => 'WordPress Authentication (cookie, nonce, application password)'
            )
        ));
    }
    
    /**
     * Lista projetos
     */
    public function get_projetos($request) {
        $params = $request->get_params();
        
        try {
            $filtros = array();
            
            if (!empty($params['status'])) {
                $filtros['status'] = $params['status'];
            }
            
            if (!empty($params['visibilidade'])) {
                $filtros['visibilidade'] = $params['visibilidade'];
            }
            
            if (!empty($params['search'])) {
                $filtros['search'] = $params['search'];
            }
            
            // Obter projetos
            $projetos = GC_Projeto::get_all($filtros);
            
            // Aplicar ordenação
            if (!empty($params['orderby'])) {
                $projetos = $this->sort_projetos($projetos, $params['orderby'], $params['order']);
            }
            
            // Aplicar paginação
            $total = count($projetos);
            $per_page = $params['per_page'];
            $page = $params['page'];
            $offset = ($page - 1) * $per_page;
            $projetos = array_slice($projetos, $offset, $per_page);
            
            // Formatar dados para API
            $projetos_formatted = array_map(array($this, 'format_projeto_for_api'), $projetos);
            
            $response = rest_ensure_response($projetos_formatted);
            
            // Headers de paginação
            $response->header('X-Total-Count', $total);
            $response->header('X-Total-Pages', ceil($total / $per_page));
            $response->header('X-Current-Page', $page);
            $response->header('X-Per-Page', $per_page);
            
            return $response;
            
        } catch (Exception $e) {
            return new WP_Error('api_error', 'Erro ao buscar projetos: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Obter projeto individual
     */
    public function get_projeto($request) {
        $projeto_id = $request->get_param('id');
        
        try {
            $projeto = GC_Projeto::get_by_id($projeto_id);
            
            if (!$projeto || ($projeto->visibilidade === 'privado' && !current_user_can('manage_options'))) {
                return new WP_Error('not_found', 'Projeto não encontrado', array('status' => 404));
            }
            
            return rest_ensure_response($this->format_projeto_for_api($projeto, true));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', 'Erro ao buscar projeto: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Obter projeto por slug
     */
    public function get_projeto_by_slug($request) {
        $slug = $request->get_param('slug');
        
        try {
            $projetos = GC_Projeto::get_all(array('slug' => $slug));
            
            if (empty($projetos)) {
                return new WP_Error('not_found', 'Projeto não encontrado', array('status' => 404));
            }
            
            $projeto = $projetos[0];
            
            if ($projeto->visibilidade === 'privado' && !current_user_can('manage_options')) {
                return new WP_Error('not_found', 'Projeto não encontrado', array('status' => 404));
            }
            
            return rest_ensure_response($this->format_projeto_for_api($projeto, true));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', 'Erro ao buscar projeto: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Obter resumo financeiro do projeto
     */
    public function get_projeto_financeiro($request) {
        $projeto_id = $request->get_param('id');
        
        try {
            $projeto = GC_Projeto::get_by_id($projeto_id);
            
            if (!$projeto || ($projeto->visibilidade === 'privado' && !current_user_can('manage_options'))) {
                return new WP_Error('not_found', 'Projeto não encontrado', array('status' => 404));
            }
            
            $resumo = GC_Projeto::get_financial_summary($projeto_id);
            
            return rest_ensure_response(array(
                'projeto_id' => $projeto_id,
                'projeto_nome' => $projeto->nome,
                'resumo_financeiro' => array(
                    'total_receitas' => floatval($resumo->total_receitas),
                    'total_despesas' => floatval($resumo->total_despesas),
                    'saldo_atual' => floatval($resumo->saldo_atual),
                    'objetivo_financeiro' => floatval($projeto->objetivo_financeiro),
                    'percentual_atingido' => $projeto->objetivo_financeiro > 0 ? 
                        round(($resumo->total_receitas / $projeto->objetivo_financeiro) * 100, 2) : 0
                ),
                'data_consulta' => current_time('mysql')
            ));
            
        } catch (Exception $e) {
            return new WP_Error('api_error', 'Erro ao buscar resumo financeiro: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Obter estatísticas gerais
     */
    public function get_estatisticas($request) {
        try {
            global $wpdb;
            
            $stats = array();
            
            // Projetos por status
            $projetos_por_status = $wpdb->get_results("
                SELECT status, COUNT(*) as total 
                FROM {$wpdb->prefix}gc_projetos 
                WHERE visibilidade = 'publico'
                GROUP BY status
            ");
            
            $stats['projetos_por_status'] = array();
            foreach ($projetos_por_status as $status) {
                $stats['projetos_por_status'][$status->status] = intval($status->total);
            }
            
            // Totais gerais
            $projetos_publicos = GC_Projeto::get_all(array('visibilidade' => 'publico'));
            $total_arrecadado = 0;
            
            foreach ($projetos_publicos as $projeto) {
                $resumo = GC_Projeto::get_financial_summary($projeto->id);
                $total_arrecadado += $resumo->total_receitas;
            }
            
            $stats['totais'] = array(
                'projetos_total' => count($projetos_publicos),
                'projetos_ativos' => count(array_filter($projetos_publicos, function($p) { return $p->status === 'ativo'; })),
                'total_arrecadado' => floatval($total_arrecadado),
                'media_arrecadacao' => count($projetos_publicos) > 0 ? floatval($total_arrecadado / count($projetos_publicos)) : 0
            );
            
            $stats['data_consulta'] = current_time('mysql');
            
            return rest_ensure_response($stats);
            
        } catch (Exception $e) {
            return new WP_Error('api_error', 'Erro ao buscar estatísticas: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    // === CALLBACKS ADMINISTRATIVOS ===
    
    /**
     * Criar projeto
     */
    public function create_projeto($request) {
        $params = $request->get_params();
        
        try {
            $projeto_id = GC_Projeto::create($params);
            
            if (!$projeto_id) {
                return new WP_Error('creation_failed', 'Falha ao criar projeto', array('status' => 500));
            }
            
            $projeto = GC_Projeto::get_by_id($projeto_id);
            
            return rest_ensure_response(array(
                'id' => $projeto_id,
                'projeto' => $this->format_projeto_for_api($projeto, true),
                'message' => 'Projeto criado com sucesso'
            ));
            
        } catch (Exception $e) {
            return new WP_Error('creation_error', 'Erro ao criar projeto: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Atualizar projeto
     */
    public function update_projeto($request) {
        $projeto_id = $request->get_param('id');
        $params = $request->get_params();
        unset($params['id']); // Remover ID dos parâmetros
        
        try {
            $sucesso = GC_Projeto::update($projeto_id, $params);
            
            if (!$sucesso) {
                return new WP_Error('update_failed', 'Falha ao atualizar projeto', array('status' => 500));
            }
            
            $projeto = GC_Projeto::get_by_id($projeto_id);
            
            return rest_ensure_response(array(
                'id' => $projeto_id,
                'projeto' => $this->format_projeto_for_api($projeto, true),
                'message' => 'Projeto atualizado com sucesso'
            ));
            
        } catch (Exception $e) {
            return new WP_Error('update_error', 'Erro ao atualizar projeto: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    /**
     * Deletar projeto
     */
    public function delete_projeto($request) {
        $projeto_id = $request->get_param('id');
        
        try {
            $sucesso = GC_Projeto::delete($projeto_id);
            
            if (!$sucesso) {
                return new WP_Error('deletion_failed', 'Falha ao deletar projeto', array('status' => 500));
            }
            
            return rest_ensure_response(array(
                'id' => $projeto_id,
                'message' => 'Projeto deletado com sucesso'
            ));
            
        } catch (Exception $e) {
            return new WP_Error('deletion_error', 'Erro ao deletar projeto: ' . $e->getMessage(), array('status' => 500));
        }
    }
    
    // === FUNÇÕES DE FORMATAÇÃO ===
    
    /**
     * Formatar projeto para API
     */
    private function format_projeto_for_api($projeto, $incluir_detalhes = false) {
        $formatted = array(
            'id' => intval($projeto->id),
            'nome' => $projeto->nome,
            'slug' => $projeto->slug,
            'status' => $projeto->status,
            'visibilidade' => $projeto->visibilidade,
            'data_criacao' => $projeto->data_criacao,
            'objetivo_financeiro' => floatval($projeto->objetivo_financeiro)
        );
        
        if ($incluir_detalhes) {
            $resumo = GC_Projeto::get_financial_summary($projeto->id);
            
            $formatted['descricao'] = $projeto->descricao;
            $formatted['resumo_financeiro'] = array(
                'total_receitas' => floatval($resumo->total_receitas),
                'total_despesas' => floatval($resumo->total_despesas),
                'saldo_atual' => floatval($resumo->saldo_atual),
                'percentual_atingido' => $projeto->objetivo_financeiro > 0 ? 
                    round(($resumo->total_receitas / $projeto->objetivo_financeiro) * 100, 2) : 0
            );
            
            $formatted['configuracoes'] = GC_Projeto::get_configurations($projeto->id);
            $formatted['membros_count'] = GC_Projeto::get_members_count($projeto->id);
            $formatted['url_publica'] = home_url("/projeto/{$projeto->slug}/");
        }
        
        return $formatted;
    }
    
    /**
     * Ordenar projetos
     */
    private function sort_projetos($projetos, $orderby, $order = 'desc') {
        usort($projetos, function($a, $b) use ($orderby, $order) {
            $val_a = null;
            $val_b = null;
            
            switch ($orderby) {
                case 'nome':
                    $val_a = $a->nome;
                    $val_b = $b->nome;
                    $result = strcasecmp($val_a, $val_b);
                    break;
                    
                case 'data_criacao':
                    $val_a = strtotime($a->data_criacao);
                    $val_b = strtotime($b->data_criacao);
                    $result = $val_a - $val_b;
                    break;
                    
                case 'arrecadacao':
                    $resumo_a = GC_Projeto::get_financial_summary($a->id);
                    $resumo_b = GC_Projeto::get_financial_summary($b->id);
                    $val_a = floatval($resumo_a->total_receitas);
                    $val_b = floatval($resumo_b->total_receitas);
                    $result = $val_a - $val_b;
                    break;
                    
                default:
                    $result = 0;
            }
            
            return $order === 'desc' ? -$result : $result;
        });
        
        return $projetos;
    }
    
    // === CALLBACKS DE PERMISSÕES ===
    
    /**
     * Verificar permissão pública
     */
    public function check_public_permission($request) {
        return true;
    }
    
    /**
     * Verificar permissão de projeto
     */
    public function check_projeto_permission($request) {
        $projeto_id = $request->get_param('id');
        
        if (!$projeto_id) {
            return false;
        }
        
        $projeto = GC_Projeto::get_by_id($projeto_id);
        
        if (!$projeto) {
            return false;
        }
        
        // Se é público, todos podem acessar
        if ($projeto->visibilidade === 'publico') {
            return true;
        }
        
        // Se é privado, só admin ou membro do projeto
        if (current_user_can('manage_options')) {
            return true;
        }
        
        return GC_Projeto::user_can('read', $projeto_id);
    }
    
    /**
     * Verificar permissão de admin
     */
    public function check_admin_permission($request) {
        return current_user_can('manage_options');
    }
    
    /**
     * Verificar permissão de admin do projeto
     */
    public function check_projeto_admin_permission($request) {
        $projeto_id = $request->get_param('id');
        
        if (!$projeto_id) {
            return false;
        }
        
        if (current_user_can('manage_options')) {
            return true;
        }
        
        return GC_Projeto::user_can('manage', $projeto_id);
    }
}

// Inicializar API
GC_API::get_instance();