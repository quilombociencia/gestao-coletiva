<?php

/**
 * Sistema de Webhooks para integrações do ecossistema
 * Permite comunicação entre WordPress e Moodle (Kanboard substituído pelo Quilombo Laboratório)
 * 
 * @package GestaoColetiva
 * @subpackage Webhooks
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Webhooks {
    
    /**
     * Tipos de eventos suportados
     */
    const EVENT_TYPES = [
        'projeto_criado',
        'projeto_atualizado',
        'projeto_arquivado',
        'lancamento_criado',
        'lancamento_efetivado',
        'usuario_cadastrado',
        'curso_inscricao',
        'task_criada',
        'task_concluida'
    ];
    
    /**
     * URLs dos webhooks registrados
     */
    private static $webhook_urls = [];
    
    /**
     * Inicializar hooks
     */
    public static function init() {
        // Hooks do WordPress
        add_action('gc_projeto_criado', [__CLASS__, 'trigger_webhook'], 10, 2);
        add_action('gc_projeto_atualizado', [__CLASS__, 'trigger_webhook'], 10, 2);
        add_action('gc_lancamento_criado', [__CLASS__, 'trigger_webhook'], 10, 2);
        add_action('gc_lancamento_efetivado', [__CLASS__, 'trigger_webhook'], 10, 2);
        
        // Endpoint para receber webhooks
        add_action('rest_api_init', [__CLASS__, 'register_webhook_endpoints']);
        
        // Carregar URLs de webhook das configurações
        self::load_webhook_urls();
    }
    
    /**
     * Carregar URLs de webhook das configurações
     */
    private static function load_webhook_urls() {
        self::$webhook_urls = get_option('gc_webhook_urls', [
            'moodle' => get_option('gc_moodle_webhook_url', '')
        ]);
    }
    
    /**
     * Registrar endpoints da API para webhooks
     */
    public static function register_webhook_endpoints() {
        // Endpoint para receber webhooks do Moodle
        register_rest_route('gestao-coletiva/v1', '/webhooks/moodle', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_moodle_webhook'],
            'permission_callback' => [__CLASS__, 'verify_webhook_signature'],
            'args' => [
                'event' => [
                    'required' => true,
                    'type' => 'string'
                ],
                'data' => [
                    'required' => true,
                    'type' => 'object'
                ]
            ]
        ]);
        
        // Kanboard webhooks removed - functionality moved to Quilombo Laboratorio plugin
        
        // Endpoint para configurar webhooks
        register_rest_route('gestao-coletiva/v1', '/webhooks/configure', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'configure_webhooks'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
    }
    
    /**
     * Verificar assinatura do webhook
     */
    public static function verify_webhook_signature($request) {
        $signature = $request->get_header('X-GC-Signature');
        $payload = $request->get_body();
        
        // Se não há assinatura configurada, permitir (desenvolvimento)
        $webhook_secret = get_option('gc_webhook_secret');
        if (empty($webhook_secret)) {
            return true;
        }
        
        // Verificar HMAC
        $expected_signature = hash_hmac('sha256', $payload, $webhook_secret);
        
        return hash_equals('sha256=' . $expected_signature, $signature);
    }
    
    /**
     * Disparar webhook para sistemas externos
     */
    public static function trigger_webhook($event_type, $data) {
        if (!in_array($event_type, self::EVENT_TYPES)) {
            return;
        }
        
        $payload = [
            'event' => $event_type,
            'timestamp' => current_time('timestamp'),
            'site_url' => home_url(),
            'data' => $data
        ];
        
        // Enviar para todos os webhooks configurados
        foreach (self::$webhook_urls as $system => $url) {
            if (!empty($url)) {
                self::send_webhook($url, $payload, $system);
            }
        }
        
        // Log do evento
        error_log("GC Webhook: Evento '$event_type' disparado para " . count(array_filter(self::$webhook_urls)) . " sistemas");
    }
    
    /**
     * Enviar webhook HTTP
     */
    private static function send_webhook($url, $payload, $system = '') {
        $args = [
            'body' => wp_json_encode($payload),
            'headers' => [
                'Content-Type' => 'application/json',
                'User-Agent' => 'GestaoColetiva-Webhook/2.0',
                'X-GC-Event' => $payload['event']
            ],
            'timeout' => 30,
            'blocking' => false // Não bloquear a execução
        ];
        
        // Adicionar assinatura se configurada
        $webhook_secret = get_option('gc_webhook_secret');
        if (!empty($webhook_secret)) {
            $signature = hash_hmac('sha256', $args['body'], $webhook_secret);
            $args['headers']['X-GC-Signature'] = 'sha256=' . $signature;
        }
        
        $response = wp_remote_post($url, $args);
        
        if (is_wp_error($response)) {
            error_log("GC Webhook Error ($system): " . $response->get_error_message());
        }
    }
    
    /**
     * Processar webhook do Moodle
     */
    public static function handle_moodle_webhook($request) {
        $event = $request->get_param('event');
        $data = $request->get_param('data');
        
        try {
            // Moodle events are now handled by Quilombo Laboratorio plugin
            error_log("GC Webhook: Evento Moodle '$event' redirecionado para Quilombo Laboratório");
            
            // Return success but don't process - let Quilombo Laboratorio handle it
            return new WP_REST_Response([
                'success' => true,
                'message' => 'Evento Moodle deve ser processado pelo Quilombo Laboratório',
                'redirected' => true
            ], 200);
            
        } catch (Exception $e) {
            error_log("GC Webhook Moodle Error: " . $e->getMessage());
            
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Erro ao processar webhook: ' . $e->getMessage()
            ], 500);
        }
    }
    
    
    /**
     * Configurar URLs de webhook
     */
    public static function configure_webhooks($request) {
        $moodle_url = sanitize_url($request->get_param('moodle_webhook_url'));
        $webhook_secret = sanitize_text_field($request->get_param('webhook_secret'));
        
        // Salvar configurações
        update_option('gc_moodle_webhook_url', $moodle_url);
        
        if (!empty($webhook_secret)) {
            update_option('gc_webhook_secret', $webhook_secret);
        }
        
        // Recarregar URLs
        self::load_webhook_urls();
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Configurações de webhook atualizadas',
            'configured_webhooks' => [
                'moodle' => !empty($moodle_url),
                'secret_configured' => !empty(get_option('gc_webhook_secret'))
            ]
        ], 200);
    }
    
    // ============ PROCESSADORES DE EVENTOS ============
    
    // Moodle integration methods removed - functionality moved to Quilombo Laboratorio plugin
    
    // Kanboard integration methods removed - functionality moved to Quilombo Laboratorio plugin
    
    /**
     * Obter status dos webhooks
     */
    public static function get_webhook_status() {
        return [
            'enabled' => !empty(array_filter(self::$webhook_urls)),
            'configured_systems' => array_keys(array_filter(self::$webhook_urls)),
            'secret_configured' => !empty(get_option('gc_webhook_secret')),
            'supported_events' => self::EVENT_TYPES,
            'webhook_urls' => self::$webhook_urls
        ];
    }
    
    /**
     * Testar webhook
     */
    public static function test_webhook($system, $test_data = null) {
        if (!isset(self::$webhook_urls[$system]) || empty(self::$webhook_urls[$system])) {
            return new WP_Error('no_webhook', 'Webhook não configurado para ' . $system);
        }
        
        $test_payload = [
            'event' => 'test_connection',
            'timestamp' => current_time('timestamp'),
            'site_url' => home_url(),
            'data' => $test_data ?: ['message' => 'Teste de conectividade']
        ];
        
        self::send_webhook(self::$webhook_urls[$system], $test_payload, $system);
        
        return ['success' => true, 'message' => 'Webhook de teste enviado'];
    }
}

// Inicializar webhooks
GC_Webhooks::init();