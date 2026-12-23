<?php
/**
 * Plugin Name: Gestão Coletiva
 * Plugin URI: https://github.com/quilombociencia/gestao-coletiva
 * Description: Plugin para gestão coletiva de recursos do projeto, permite a arrecadação, gestão e prestação de contas em tempo real. Desenvolvido com auxílio de IA Claude (Anthropic) como ferramenta de desenvolvimento.
 * Version: 2.0.2-beta
 * Author: Quilombo Ciência
 * License: GPL/GNU 3.0
 * Text Domain: gestao-coletiva
 * Domain Path: /languages/
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('GC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('GC_VERSION', '2.0.1-beta');

// Main plugin class
class GestaoColetiva {
    
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        register_uninstall_hook(__FILE__, array('GestaoColetiva', 'uninstall'));
    }
    
    public function init() {
        // Load text domain
        load_plugin_textdomain('gestao-coletiva', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Only load if no fatal errors
        if ($this->check_requirements()) {
            // Verificar se as tabelas existem, caso contrário criar
            $this->maybe_create_tables();
            
            $this->load_dependencies();
            $this->setup_hooks();
        }
    }
    
    private function check_requirements() {
        global $wp_version;
        
        // Check WordPress version
        if (version_compare($wp_version, '5.0', '<')) {
            add_action('admin_notices', array($this, 'wp_version_notice'));
            return false;
        }
        
        // Check PHP version
        if (version_compare(PHP_VERSION, '7.4', '<')) {
            add_action('admin_notices', array($this, 'php_version_notice'));
            return false;
        }
        
        return true;
    }
    
    private function maybe_create_tables() {
        // Verificar se as tabelas já foram criadas
        $installed = get_option('gc_installed', false);
        if ($installed) {
            return; // Tabelas já criadas
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gc_configuracoes';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        
        if (!$table_exists) {
            // Carregar e executar criação das tabelas
            $database_file = GC_PLUGIN_PATH . 'includes/class-gc-database.php';
            if (file_exists($database_file)) {
                require_once $database_file;
                
                if (class_exists('GC_Database')) {
                    try {
                        GC_Database::create_tables();
                        GC_Database::insert_default_settings();
                        
                        // Marcar como instalado
                        add_option('gc_installed', true);
                        add_option('gc_db_version', GC_VERSION);
                        
                        error_log('Gestão Coletiva: Tabelas criadas automaticamente');
                    } catch (Exception $e) {
                        error_log('Gestão Coletiva: Erro ao criar tabelas automaticamente: ' . $e->getMessage());
                    }
                }
            }
        } else {
            // Tabelas existem, marcar como instalado
            add_option('gc_installed', true);
        }
    }
    
    private function load_dependencies() {
        // Load classes individually, don't fail if one is missing
        $class_files = array(
            'includes/class-gc-database.php',
            'includes/class-gc-trilha.php',
            'includes/class-gc-projeto.php',
            'includes/class-gc-lancamento.php',
            'includes/class-gc-contestacao.php',
            'includes/class-gc-relatorio.php',
            'includes/class-gc-api.php',
            'includes/class-gc-webhooks.php',
            'includes/class-gc-laboratorio-sync.php'
        );
        
        $loaded_classes = array();
        foreach ($class_files as $file) {
            $file_path = GC_PLUGIN_PATH . $file;
            if (file_exists($file_path)) {
                try {
                    require_once $file_path;
                    $loaded_classes[] = $file;
                } catch (Exception $e) {
                    error_log('Gestão Coletiva: Erro ao carregar ' . $file . ': ' . $e->getMessage());
                } catch (Error $e) {
                    error_log('Gestão Coletiva: Erro fatal ao carregar ' . $file . ': ' . $e->getMessage());
                }
            } else {
                error_log('Gestão Coletiva: Arquivo não encontrado: ' . $file_path);
            }
        }
        
        // Load admin class (always load for AJAX, but hooks only in admin)
        $admin_file = GC_PLUGIN_PATH . 'includes/class-gc-admin.php';
        if (file_exists($admin_file)) {
            try {
                require_once $admin_file;
                
                // Only instantiate if we have the database class
                if (class_exists('GC_Database')) {
                    new GC_Admin();
                    error_log('Gestão Coletiva: GC_Admin carregada com sucesso');
                } else {
                    error_log('Gestão Coletiva: GC_Database não carregada, não iniciando GC_Admin');
                }
            } catch (Exception $e) {
                error_log('Gestão Coletiva: Erro ao carregar GC_Admin: ' . $e->getMessage());
            } catch (Error $e) {
                error_log('Gestão Coletiva: Erro fatal ao carregar GC_Admin: ' . $e->getMessage());
            }
        }
        
        // Initialize integrations
        $this->init_integrations();
    }
    
    /**
     * Inicializar integrações com sistemas externos
     */
    private function init_integrations() {
        try {
            // Inicializar webhooks
            if (class_exists('GC_Webhooks')) {
                GC_Webhooks::init();
                error_log('Gestão Coletiva: Sistema de webhooks inicializado');
            }
            
            // Inicializar sincronização com Quilombo Laboratório
            if (class_exists('GC_Laboratorio_Sync')) {
                GC_Laboratorio_Sync::get_instance();
                error_log('Gestão Coletiva: Sincronização com Laboratório inicializada');
            }
            
        } catch (Exception $e) {
            error_log('Gestão Coletiva: Erro ao inicializar integrações: ' . $e->getMessage());
        }
    }
    
    private function setup_hooks() {
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Register shortcodes
        add_action('init', array($this, 'register_shortcodes'));
        
        // Setup AJAX handlers
        add_action('wp_ajax_gc_laboratorio_sync_action', array($this, 'handle_laboratorio_sync_ajax'));
        
        // Setup rewrite rules for multi-projects URLs
        add_action('init', array($this, 'setup_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'handle_project_urls'));
    }
    
    public function activate() {
        try {
            // Carregar apenas a classe Database para ativação
            $database_file = GC_PLUGIN_PATH . 'includes/class-gc-database.php';
            if (file_exists($database_file)) {
                require_once $database_file;
            }
            
            if (class_exists('GC_Database')) {
                GC_Database::create_tables();
                GC_Database::insert_default_settings();
                
                // Executar migrações de estrutura
                $alteracoes_lancamentos = GC_Database::atualizar_estrutura_lancamentos();
                $alteracoes_contestacoes = GC_Database::atualizar_estrutura_contestacoes();
                
                if (!empty($alteracoes_lancamentos) || !empty($alteracoes_contestacoes)) {
                    error_log('Gestão Coletiva: Estrutura atualizada - Lançamentos: ' . implode(', ', $alteracoes_lancamentos) . ' | Contestações: ' . implode(', ', $alteracoes_contestacoes));
                }
                
                // Marcar que a instalação foi bem-sucedida
                add_option('gc_db_version', GC_VERSION);
                add_option('gc_installed', true);
                
                error_log('Gestão Coletiva: Tabelas criadas com sucesso');
            } else {
                throw new Exception('Classe GC_Database não encontrada');
            }
            
            // Configurar regras de rewrite
            $this->setup_rewrite_rules();
            flush_rewrite_rules();
            
        } catch (Exception $e) {
            // Log error instead of showing fatal error
            error_log('Gestão Coletiva Activation Error: ' . $e->getMessage());
            
            // Show admin notice instead of fatal error
            add_option('gc_activation_error', $e->getMessage());
            add_action('admin_notices', array($this, 'activation_error_notice'));
        } catch (Error $e) {
            // Log error instead of showing fatal error
            error_log('Gestão Coletiva Fatal Error: ' . $e->getMessage());
            
            // Show admin notice instead of fatal error
            add_option('gc_activation_error', 'Erro fatal: ' . $e->getMessage());
            add_action('admin_notices', array($this, 'activation_error_notice'));
        }
    }
    
    public function deactivate() {
        flush_rewrite_rules();
        
        // Clear scheduled events
        wp_clear_scheduled_hook('gc_processar_vencimentos');
    }
    
    public function enqueue_public_scripts() {
        if (file_exists(GC_PLUGIN_PATH . 'assets/css/public.css')) {
            wp_enqueue_style('gc-public-css', GC_PLUGIN_URL . 'assets/css/public.css', array(), GC_VERSION);
        }
        
        if (file_exists(GC_PLUGIN_PATH . 'assets/js/public.js')) {
            wp_enqueue_script('gc-public-js', GC_PLUGIN_URL . 'assets/js/public.js', array('jquery'), GC_VERSION, true);
            
            wp_localize_script('gc-public-js', 'gc_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('gc_nonce'),
                'is_logged_in' => is_user_logged_in(),
            ));
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        // Carregar scripts em todas as páginas do plugin
        $plugin_pages = array('gestao-coletiva', 'gc-coletivo', 'gc-projetos', 'gc-lancamentos', 'gc-contestacoes', 'gc-relatorios', 'gc-configuracoes', 'gc-moodle', 'gc-trilhas');
        
        $is_plugin_page = false;
        foreach ($plugin_pages as $page) {
            if (strpos($hook, $page) !== false) {
                $is_plugin_page = true;
                break;
            }
        }
        
        if (!$is_plugin_page) {
            return;
        }
        
        if (file_exists(GC_PLUGIN_PATH . 'assets/css/admin.css')) {
            wp_enqueue_style('gc-admin-css', GC_PLUGIN_URL . 'assets/css/admin.css', array(), GC_VERSION);
        }
        
        if (file_exists(GC_PLUGIN_PATH . 'assets/js/admin.js')) {
            wp_enqueue_script('gc-admin-js', GC_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), GC_VERSION, true);
            
            wp_localize_script('gc-admin-js', 'gc_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('gc_nonce'),
            ));
        }
        
        // Enqueue media scripts para seleção de logo
        if ($hook === 'toplevel_page_gestao-coletiva' || strpos($hook, 'gc-configuracoes') !== false) {
            wp_enqueue_media();
        }
    }
    
    public function register_shortcodes() {
        add_shortcode('gc_painel', array($this, 'painel_shortcode'));
        add_shortcode('gc_lancamentos', array($this, 'lancamentos_shortcode'));
        add_shortcode('gc_livro_caixa', array($this, 'livro_caixa_shortcode'));
        add_shortcode('gc_verificar_certificado', array($this, 'verificar_certificado_shortcode'));
        
        // Novos shortcodes multi-projetos v2.0.0
        add_shortcode('gc_projetos_lista', array($this, 'projetos_lista_shortcode'));
        add_shortcode('gc_projeto_painel', array($this, 'projeto_painel_shortcode'));
        add_shortcode('gc_projeto_lancamentos', array($this, 'projeto_lancamentos_shortcode'));
        add_shortcode('gc_projeto_livro_caixa', array($this, 'projeto_livro_caixa_shortcode'));
    }
    
    public function painel_shortcode($atts) {
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Relatorio')) {
            $this->load_dependencies();
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/painel.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    public function lancamentos_shortcode($atts) {
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Lancamento')) {
            $this->load_dependencies();
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/lancamentos.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    public function livro_caixa_shortcode($atts) {
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Relatorio')) {
            $this->load_dependencies();
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/livro-caixa.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    public function verificar_certificado_shortcode($atts) {
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Lancamento')) {
            $this->load_dependencies();
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/verificar-certificado.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    // ==================== NOVOS SHORTCODES MULTI-PROJETOS v2.0.0 ====================
    
    /**
     * Shortcode para listar todos os projetos públicos
     * Uso: [gc_projetos_lista tipo="cards" mostrar="6"]
     */
    public function projetos_lista_shortcode($atts) {
        $atts = shortcode_atts([
            'tipo' => 'cards', // cards, lista, grid
            'mostrar' => '12',
            'status' => 'ativo',
            'categoria' => ''
        ], $atts, 'gc_projetos_lista');
        
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Projeto')) {
            $this->load_dependencies();
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/projetos-lista.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    /**
     * Shortcode para painel específico de um projeto
     * Uso: [gc_projeto_painel projeto="nome-projeto"] ou [gc_projeto_painel id="1"]
     */
    public function projeto_painel_shortcode($atts) {
        $atts = shortcode_atts([
            'projeto' => '',
            'id' => '',
            'mostrar_meta' => 'true'
        ], $atts, 'gc_projeto_painel');
        
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Projeto')) {
            $this->load_dependencies();
        }
        
        // Determinar projeto
        $projeto = null;
        if (!empty($atts['id'])) {
            $projeto = GC_Projeto::get_by_id(intval($atts['id']));
        } elseif (!empty($atts['projeto'])) {
            $projeto = GC_Projeto::get_by_slug($atts['projeto']);
        }
        
        if (!$projeto) {
            return '<p>' . __('Projeto não encontrado.', 'gestao-coletiva') . '</p>';
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/projeto-painel.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    /**
     * Shortcode para lançamentos específicos de um projeto
     * Uso: [gc_projeto_lancamentos projeto="nome-projeto"]
     */
    public function projeto_lancamentos_shortcode($atts) {
        $atts = shortcode_atts([
            'projeto' => '',
            'id' => ''
        ], $atts, 'gc_projeto_lancamentos');
        
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Projeto')) {
            $this->load_dependencies();
        }
        
        // Determinar projeto
        $projeto = null;
        if (!empty($atts['id'])) {
            $projeto = GC_Projeto::get_by_id(intval($atts['id']));
        } elseif (!empty($atts['projeto'])) {
            $projeto = GC_Projeto::get_by_slug($atts['projeto']);
        }
        
        if (!$projeto) {
            return '<p>' . __('Projeto não encontrado.', 'gestao-coletiva') . '</p>';
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/projeto-lancamentos.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    /**
     * Shortcode para livro-caixa específico de um projeto
     * Uso: [gc_projeto_livro_caixa projeto="nome-projeto"]
     */
    public function projeto_livro_caixa_shortcode($atts) {
        $atts = shortcode_atts([
            'projeto' => '',
            'id' => ''
        ], $atts, 'gc_projeto_livro_caixa');
        
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Projeto')) {
            $this->load_dependencies();
        }
        
        // Determinar projeto
        $projeto = null;
        if (!empty($atts['id'])) {
            $projeto = GC_Projeto::get_by_id(intval($atts['id']));
        } elseif (!empty($atts['projeto'])) {
            $projeto = GC_Projeto::get_by_slug($atts['projeto']);
        }
        
        if (!$projeto) {
            return '<p>' . __('Projeto não encontrado.', 'gestao-coletiva') . '</p>';
        }
        
        $file = GC_PLUGIN_PATH . 'public/views/projeto-livro-caixa.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<p>' . __('Erro: arquivo de template não encontrado.', 'gestao-coletiva') . '</p>';
    }
    
    // ==================== SISTEMA DE URLs AMIGÁVEIS v2.0.0 ====================
    
    /**
     * Configurar regras de rewrite para URLs de projetos
     */
    public function setup_rewrite_rules() {
        // URLs para projetos individuais
        add_rewrite_rule(
            '^projetos/?$',
            'index.php?gc_page=projetos_lista',
            'top'
        );
        
        add_rewrite_rule(
            '^projeto/([^/]+)/?$',
            'index.php?gc_page=projeto_painel&gc_projeto_slug=$matches[1]',
            'top'
        );
        
        add_rewrite_rule(
            '^projeto/([^/]+)/livro-caixa/?$',
            'index.php?gc_page=projeto_livro_caixa&gc_projeto_slug=$matches[1]',
            'top'
        );
        
        add_rewrite_rule(
            '^projeto/([^/]+)/lancamentos/?$',
            'index.php?gc_page=projeto_lancamentos&gc_projeto_slug=$matches[1]',
            'top'
        );
        
        add_rewrite_rule(
            '^projeto/([^/]+)/doar/?$',
            'index.php?gc_page=projeto_doar&gc_projeto_slug=$matches[1]',
            'top'
        );
        
        // Verificar se as regras precisam ser atualizadas
        $rules = get_option('rewrite_rules');
        if (!isset($rules['^projetos/?$'])) {
            flush_rewrite_rules();
        }
    }
    
    /**
     * Adicionar variáveis de query personalizadas
     */
    public function add_query_vars($vars) {
        $vars[] = 'gc_page';
        $vars[] = 'gc_projeto_slug';
        $vars[] = 'gc_projeto_id';
        return $vars;
    }
    
    /**
     * Manipular URLs de projetos e renderizar conteúdo apropriado
     */
    public function handle_project_urls() {
        $gc_page = get_query_var('gc_page');
        
        if (!$gc_page) {
            return;
        }
        
        // Garantir que as classes necessárias estejam carregadas
        if (!class_exists('GC_Projeto')) {
            $this->load_dependencies();
        }
        
        // Determinar página e renderizar
        switch ($gc_page) {
            case 'projetos_lista':
                $this->render_projetos_lista_page();
                break;
                
            case 'projeto_painel':
                $this->render_projeto_painel_page();
                break;
                
            case 'projeto_livro_caixa':
                $this->render_projeto_livro_caixa_page();
                break;
                
            case 'projeto_lancamentos':
                $this->render_projeto_lancamentos_page();
                break;
                
            case 'projeto_doar':
                $this->render_projeto_doar_page();
                break;
        }
    }
    
    /**
     * Renderizar página de lista de projetos
     */
    private function render_projetos_lista_page() {
        // Definir título da página
        add_filter('document_title_parts', function($title_parts) {
            $title_parts['title'] = __('Projetos', 'gestao-coletiva');
            return $title_parts;
        });
        
        // Renderizar template
        $this->render_project_template('projetos-lista', [
            'projetos' => GC_Projeto::get_all(['visibilidade' => 'publico']),
            'page_title' => __('Todos os Projetos', 'gestao-coletiva')
        ]);
    }
    
    /**
     * Renderizar página de painel do projeto
     */
    private function render_projeto_painel_page() {
        $projeto_slug = get_query_var('gc_projeto_slug');
        $projeto = GC_Projeto::get_by_slug($projeto_slug);
        
        if (!$projeto) {
            $this->render_404_page(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        // Definir título da página
        add_filter('document_title_parts', function($title_parts) use ($projeto) {
            $title_parts['title'] = $projeto->nome;
            return $title_parts;
        });
        
        // Renderizar template
        $this->render_project_template('projeto-painel', [
            'projeto' => $projeto,
            'resumo' => GC_Projeto::get_financial_summary($projeto->id)
        ]);
    }
    
    /**
     * Renderizar página de livro-caixa do projeto
     */
    private function render_projeto_livro_caixa_page() {
        $projeto_slug = get_query_var('gc_projeto_slug');
        $projeto = GC_Projeto::get_by_slug($projeto_slug);
        
        if (!$projeto) {
            $this->render_404_page(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        add_filter('document_title_parts', function($title_parts) use ($projeto) {
            $title_parts['title'] = $projeto->nome . ' - ' . __('Livro-Caixa', 'gestao-coletiva');
            return $title_parts;
        });
        
        $this->render_project_template('projeto-livro-caixa', [
            'projeto' => $projeto
        ]);
    }
    
    /**
     * Renderizar página de lançamentos do projeto
     */
    private function render_projeto_lancamentos_page() {
        $projeto_slug = get_query_var('gc_projeto_slug');
        $projeto = GC_Projeto::get_by_slug($projeto_slug);
        
        if (!$projeto) {
            $this->render_404_page(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        add_filter('document_title_parts', function($title_parts) use ($projeto) {
            $title_parts['title'] = $projeto->nome . ' - ' . __('Lançamentos', 'gestao-coletiva');
            return $title_parts;
        });
        
        $this->render_project_template('projeto-lancamentos', [
            'projeto' => $projeto
        ]);
    }
    
    /**
     * Renderizar página de doação do projeto
     */
    private function render_projeto_doar_page() {
        $projeto_slug = get_query_var('gc_projeto_slug');
        $projeto = GC_Projeto::get_by_slug($projeto_slug);
        
        if (!$projeto) {
            $this->render_404_page(__('Projeto não encontrado', 'gestao-coletiva'));
            return;
        }
        
        add_filter('document_title_parts', function($title_parts) use ($projeto) {
            $title_parts['title'] = __('Doar para', 'gestao-coletiva') . ' ' . $projeto->nome;
            return $title_parts;
        });
        
        $this->render_project_template('projeto-doar', [
            'projeto' => $projeto
        ]);
    }
    
    /**
     * Renderizar template de projeto com layout do tema
     */
    private function render_project_template($template_name, $vars = []) {
        // Extrair variáveis para o escopo do template
        extract($vars);
        
        // Definir que estamos numa página especial
        global $wp_query;
        $wp_query->is_404 = false;
        $wp_query->is_singular = true;
        $wp_query->is_page = true;
        
        // Obter header do tema
        get_header();
        
        // Container principal
        echo '<div class="gc-project-page-container">';
        echo '<div class="gc-container">';
        
        // Incluir template específico
        $template_file = GC_PLUGIN_PATH . 'public/views/' . $template_name . '.php';
        if (file_exists($template_file)) {
            include $template_file;
        } else {
            echo '<h1>' . __('Erro', 'gestao-coletiva') . '</h1>';
            echo '<p>' . __('Template não encontrado.', 'gestao-coletiva') . '</p>';
        }
        
        echo '</div>';
        echo '</div>';
        
        // CSS básico para integração com tema
        $this->output_project_page_styles();
        
        // Obter footer do tema
        get_footer();
        
        exit;
    }
    
    /**
     * Renderizar página 404 personalizada
     */
    private function render_404_page($message = '') {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        
        get_header();
        
        echo '<div class="gc-project-page-container">';
        echo '<div class="gc-container">';
        echo '<h1>' . __('Página não encontrada', 'gestao-coletiva') . '</h1>';
        if ($message) {
            echo '<p>' . esc_html($message) . '</p>';
        }
        echo '<p><a href="' . home_url() . '">' . __('Voltar ao início', 'gestao-coletiva') . '</a></p>';
        echo '</div>';
        echo '</div>';
        
        $this->output_project_page_styles();
        
        get_footer();
        exit;
    }
    
    /**
     * CSS básico para integração com temas
     */
    private function output_project_page_styles() {
        ?>
        <style>
        .gc-project-page-container {
            padding: 40px 0;
            min-height: 400px;
        }
        
        .gc-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .gc-project-page-container h1 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .gc-project-page-container p {
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        /* Breadcrumb simples */
        .gc-breadcrumb {
            margin-bottom: 30px;
            font-size: 0.9em;
            color: #666;
        }
        
        .gc-breadcrumb a {
            color: #0073aa;
            text-decoration: none;
        }
        
        .gc-breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .gc-breadcrumb .separator {
            margin: 0 8px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .gc-project-page-container {
                padding: 20px 0;
            }
            
            .gc-container {
                padding: 0 15px;
            }
        }
        </style>
        <?php
    }
    
    /**
     * Gerar breadcrumb para páginas de projeto
     */
    private function render_breadcrumb($projeto = null, $page_name = '') {
        $breadcrumb = [];
        $breadcrumb[] = '<a href="' . home_url() . '">' . __('Início', 'gestao-coletiva') . '</a>';
        $breadcrumb[] = '<a href="' . home_url('/projetos/') . '">' . __('Projetos', 'gestao-coletiva') . '</a>';
        
        if ($projeto) {
            $breadcrumb[] = '<a href="' . home_url('/projeto/' . $projeto->slug . '/') . '">' . esc_html($projeto->nome) . '</a>';
        }
        
        if ($page_name) {
            $breadcrumb[] = '<span class="current">' . esc_html($page_name) . '</span>';
        }
        
        echo '<nav class="gc-breadcrumb">';
        echo implode(' <span class="separator">›</span> ', $breadcrumb);
        echo '</nav>';
    }
    
    /**
     * Handler AJAX para ações de sincronização com Laboratório
     */
    public function handle_laboratorio_sync_ajax() {
        if (!wp_verify_nonce($_POST['nonce'], 'gc_lab_sync_nonce') || !current_user_can('manage_options')) {
            wp_die('Acesso negado');
        }
        
        $action = sanitize_text_field($_POST['sync_action']);
        
        if (!class_exists('GC_Laboratorio_Sync')) {
            wp_send_json_error('Classe de sincronização não encontrada');
            return;
        }
        
        $sync = GC_Laboratorio_Sync::get_instance();
        
        try {
            switch ($action) {
                case 'reset':
                    global $wpdb;
                    $wpdb->query("DELETE FROM {$wpdb->prefix}gc_lab_sync_mappings");
                    delete_option('gc_lab_initial_sync_done');
                    delete_option('gc_lab_last_sync');
                    
                    wp_send_json_success([
                        'message' => 'Mapeamentos de sincronização resetados com sucesso. A sincronização automática continuará funcionando.'
                    ]);
                    break;
                    
                default:
                    wp_send_json_error('Ação não disponível: Sincronização agora é automática via Quilombo Laboratório');
            }
            
        } catch (Exception $e) {
            wp_send_json_error('Erro na sincronização: ' . $e->getMessage());
        }
    }
}

// Função helper para obter nome dos tipos de contestação
function gc_obter_nome_tipo_contestacao($tipo) {
    $tipos = array(
        'doacao_nao_contabilizada' => __('Doação não contabilizada', 'gestao-coletiva'),
        'valor_incorreto_receita' => __('Valor incorreto (receita)', 'gestao-coletiva'),
        'data_incorreta_receita' => __('Data incorreta (receita)', 'gestao-coletiva'),
        'doacao_inexistente' => __('Doação inexistente', 'gestao-coletiva'),
        'doador_incorreto' => __('Doador incorreto', 'gestao-coletiva'),
        'despesa_nao_verificada' => __('Despesa não verificada', 'gestao-coletiva'),
        'valor_incorreto_despesa' => __('Valor incorreto (despesa)', 'gestao-coletiva'),
        'finalidade_questionavel' => __('Finalidade questionável', 'gestao-coletiva'),
        'documentacao_insuficiente' => __('Documentação insuficiente', 'gestao-coletiva'),
        'despesa_desnecessaria' => __('Despesa desnecessária', 'gestao-coletiva')
    );
    
    return isset($tipos[$tipo]) ? $tipos[$tipo] : $tipo;
}

// Instanciar plugin
if (class_exists('GestaoColetiva')) {
    new GestaoColetiva();
} else {
    add_action('admin_notices', 'gc_wp_version_notice');
}

function gc_wp_version_notice() {
    echo '<div class="notice notice-error"><p>';
    echo __('Gestão Coletiva requer WordPress 5.0 ou superior.', 'gestao-coletiva');
    echo '</p></div>';
}

/**
 * Converte estados internos em texto amigável para exibição
 */
function gc_estado_para_texto($estado) {
    $mapeamento = array(
        'previsto' => 'Previsto',
        'efetivado' => 'Efetivado', 
        'cancelado' => 'Cancelado',
        'expirado' => 'Expirado',
        'em_contestacao' => 'Em Contestação',
        'contestado' => 'Contestado',
        'confirmado' => 'Confirmado',
        'aceito' => 'Aceito',
        'em_disputa' => 'Em Disputa',
        'retificado_comunidade' => 'Confirmado pela Comunidade',
        'contestado_comunidade' => 'Contestado pela Comunidade'
    );
    
    return isset($mapeamento[$estado]) ? $mapeamento[$estado] : ucfirst(str_replace('_', ' ', $estado));
}

function gc_deve_mostrar_autoria_publica($lancamento) {
    // Despesas sempre mostram autoria
    if ($lancamento->tipo === 'despesa') {
        return true;
    }
    
    // Para receitas, verificar se foi marcada como anônima
    if (isset($lancamento->doacao_anonima) && $lancamento->doacao_anonima) {
        return false;
    }
    
    // Se não foi marcada como anônima, sempre mostrar autoria
    return true;
}

function gc_pode_doacao_anonima($valor_proposto, $autor_id = null, $projeto_id = null) {
    if (!$autor_id) {
        $autor_id = get_current_user_id();
    }
    
    if ($projeto_id === null) {
        $projeto_id = get_option('gc_projeto_padrao_id', 1);
    }
    
    $valor_maximo_anonimo = GC_Database::get_setting_by_project('valor_maximo_doacao_anonima', $projeto_id);
    
    // Se não há limite configurado, todas as doações podem ser anônimas
    if (empty($valor_maximo_anonimo)) {
        return true;
    }
    
    $limite = floatval($valor_maximo_anonimo);
    
    // Se o valor proposto já é maior que o limite, não pode ser anônimo
    if ($valor_proposto > $limite) {
        return false;
    }
    
    // Verificar total de doações anônimas no mês atual
    global $wpdb;
    $inicio_mes = date('Y-m-01 00:00:00');
    $fim_mes = date('Y-m-t 23:59:59');
    
    $table_name = $wpdb->prefix . 'gc_lancamentos';
    
    $total_anonimo_mes = $wpdb->get_var($wpdb->prepare(
        "SELECT COALESCE(SUM(valor), 0) 
         FROM $table_name 
         WHERE autor_id = %d 
         AND projeto_id = %d
         AND tipo = 'receita' 
         AND valor <= %f
         AND data_criacao BETWEEN %s AND %s
         AND estado != 'cancelado'",
        $autor_id,
        $projeto_id,
        $limite,
        $inicio_mes,
        $fim_mes
    ));
    
    // Se somar o valor proposto não exceder o limite mensal, pode ser anônimo
    return ($total_anonimo_mes + $valor_proposto) <= $limite;
}

function gc_obter_total_doacoes_anonimas_mes($autor_id = null, $projeto_id = null) {
    if (!$autor_id) {
        $autor_id = get_current_user_id();
    }
    
    if ($projeto_id === null) {
        $projeto_id = get_option('gc_projeto_padrao_id', 1);
    }
    
    $valor_maximo_anonimo = GC_Database::get_setting_by_project('valor_maximo_doacao_anonima', $projeto_id);
    
    if (empty($valor_maximo_anonimo)) {
        return 0;
    }
    
    global $wpdb;
    $inicio_mes = date('Y-m-01 00:00:00');
    $fim_mes = date('Y-m-t 23:59:59');
    $limite = floatval($valor_maximo_anonimo);
    
    $table_name = $wpdb->prefix . 'gc_lancamentos';
    
    return $wpdb->get_var($wpdb->prepare(
        "SELECT COALESCE(SUM(valor), 0) 
         FROM $table_name 
         WHERE autor_id = %d 
         AND projeto_id = %d
         AND tipo = 'receita' 
         AND valor <= %f
         AND data_criacao BETWEEN %s AND %s
         AND estado != 'cancelado'",
        $autor_id,
        $projeto_id,
        $limite,
        $inicio_mes,
        $fim_mes
    ));
}