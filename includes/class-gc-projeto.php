<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe para gerenciamento de projetos/fundos
 * Versão 2.0.0 - Sistema Multi-Projetos
 * 
 * IMPORTANTE: Mudança conceitual do sistema:
 * - "Projetos" no plugin Gestão Coletiva agora correspondem a "Fundos"
 * - Mapeamento: Trilha Moodle → Projeto Laboratório → Fundo Gestão Coletiva → Categoria WordPress
 * - Escolha da trilha principal é feita no plugin Quilombo Laboratório
 * - Este plugin sincroniza com o Laboratório para gestão dos fundos
 * 
 * Fundos podem ser:
 * - Fundo do Coletivo (único, principal - escolhido no Quilombo Laboratório)
 * - Fundos de Trilhas (criados automaticamente pelo Quilombo Laboratório)
 */
class GC_Projeto {
    
    const STATUS = array('rascunho', 'ativo', 'pausado', 'finalizado', 'arquivado');
    const VISIBILIDADES = array('publico', 'listado', 'privado');
    const PAPEIS_DE_MEMBRO = array(
        'visualizador' => 'Visualizador',
        'colaborador' => 'Colaborador',
        'gestor' => 'Gestor',
        'admin' => 'Administrador'
    );
    
    /**
     * Obter todos os projetos
     */
    public static function get_all($filters = []) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_projetos';
        $where_conditions = ['1=1'];
        $where_values = [];
        
        // Filtros
        if (!empty($filters['status'])) {
            $where_conditions[] = 'status = %s';
            $where_values[] = $filters['status'];
        }
        
        if (!empty($filters['visibilidade'])) {
            $where_conditions[] = 'visibilidade = %s';
            $where_values[] = $filters['visibilidade'];
        }
        
        if (!empty($filters['criador_id'])) {
            $where_conditions[] = 'criador_id = %d';
            $where_values[] = $filters['criador_id'];
        }
        
        // Verificar permissões de visibilidade
        if (!current_user_can('manage_options')) {
            // Usuários não-admin só veem projetos públicos e listados, ou onde são membros
            $user_id = get_current_user_id();
            if ($user_id > 0) {
                $ids = implode(',', GC_Permissao::fundos_da_pessoa($user_id) ?: array(0));
                $where_conditions[] = "(visibilidade IN ('publico', 'listado') OR id IN ($ids))";
            } else {
                $where_conditions[] = "visibilidade = 'publico'";
            }
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $query = "SELECT * FROM $table_name WHERE $where_clause ORDER BY data_criacao DESC";
        
        if (!empty($where_values)) {
            return $wpdb->get_results($wpdb->prepare($query, ...$where_values));
        } else {
            return $wpdb->get_results($query);
        }
    }
    
    /**
     * Obter projeto por ID
     */
    public static function get_by_id($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_projetos';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Descrição sem marcação: a que vem do Moodle traz HTML
     */
    public static function descricao_em_texto($projeto) {
        $texto = preg_replace('#<br\s*/?>|</(p|div|li|h[1-6])>#i', "\n", (string) $projeto->descricao);
        $texto = html_entity_decode(wp_strip_all_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace(['/[^\S\n]+/u', '/ ?\n\s*/u'], [' ', "\n"], $texto);
        return trim($texto);
    }
    
    /**
     * O próprio projeto, ou null se a pessoa atual não puder vê-lo
     */
    public static function se_puder_ver($projeto) {
        return $projeto && GC_Permissao::pode('ver', $projeto->id) ? $projeto : null;
    }
    
    /**
     * Obter projeto por slug
     */
    public static function get_by_slug($slug) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_projetos';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE slug = %s",
            $slug
        ));
    }
    
    /**
     * Verificar se projeto é do coletivo
     */
    public static function is_coletivo($projeto_id) {
        $projeto = self::get_by_id($projeto_id);
        return $projeto && $projeto->tipo === 'coletivo';
    }
    
    /**
     * O projeto indicou a própria chave PIX, sem contar a geral
     */
    public static function tem_pix_proprio($projeto_id) {
        $projeto_id = (int) $projeto_id;
        return (string) GC_Database::get_setting("projeto_{$projeto_id}_chave_pix_projeto") !== ''
            || (string) GC_Database::get_project_setting('chave_pix', $projeto_id) !== '';
    }
    
    /**
     * Fundo que recebe as contribuições feitas a um projeto: o dele, se indicou a
     * própria chave PIX; senão o do coletivo, que é quem recebe o dinheiro
     */
    public static function fundo_da_contribuicao($projeto_id) {
        $projeto = self::get_by_id($projeto_id);
        $coletivo = self::get_default_project();
        
        if (!$projeto || !$coletivo || $projeto->tipo === 'coletivo' || self::tem_pix_proprio($projeto->id)) {
            return (int) $projeto_id;
        }
        
        return (int) $coletivo->id;
    }
    
    /**
     * Sem PIX próprio, a contribuição sustenta o coletivo e todos os projetos:
     * quem contribui precisa saber. Vazio quando não há o que avisar
     */
    public static function aviso_pix_coletivo($projeto_id) {
        $fundo_id = self::fundo_da_contribuicao($projeto_id);
        if ($fundo_id === (int) $projeto_id) {
            return '';
        }
        
        $projeto = self::get_by_id($projeto_id);
        $coletivo = self::get_by_id($fundo_id);
        return strtr(GC_Compromisso::config('aviso_pix_coletivo'), array(
            '{projeto}' => $projeto->nome,
            '{coletivo}' => $coletivo->nome
        ));
    }
    
    public static function mostrar_aviso_pix_coletivo($projeto_id) {
        $aviso = self::aviso_pix_coletivo($projeto_id);
        if ($aviso !== '') {
            echo '<p class="gc-aviso-coletivo" role="note" style="margin: 0 0 20px; padding: 15px 20px; border-left: 4px solid #996800; background: #fcf9e8; color: #1d2327; border-radius: 4px; text-align: left;">' . nl2br(esc_html($aviso)) . '</p>';
        }
    }
    
    /**
     * Criar novo projeto
     */
    public static function create($data) {
        global $wpdb;
        
        // Validações básicas
        if (empty($data['nome'])) {
            return new WP_Error('missing_name', 'Nome do projeto é obrigatório');
        }
        
        if (empty($data['slug'])) {
            $data['slug'] = sanitize_title($data['nome']);
        }
        
        // Verificar se slug já existe
        if (self::get_by_slug($data['slug'])) {
            return new WP_Error('slug_exists', 'Slug do projeto já existe');
        }
        
        // Definir valores padrão
        $defaults = [
            'status' => 'rascunho',
            'visibilidade' => 'publico',
            'criador_id' => get_current_user_id(),
            'data_inicio' => current_time('mysql'),
            'data_criacao' => current_time('mysql'),
            'data_atualizacao' => current_time('mysql')
        ];
        
        $data = wp_parse_args($data, $defaults);
        
        $table_name = $wpdb->prefix . 'gc_projetos';
        $result = $wpdb->insert($table_name, $data);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Erro ao criar projeto: ' . $wpdb->last_error);
        }
        
        $projeto_id = $wpdb->insert_id;
        
        // Adicionar criador como admin do projeto
        self::add_member($projeto_id, $data['criador_id'], 'admin');
        
        // Criar configurações padrão do projeto
        self::create_default_settings($projeto_id);
        
        return $projeto_id;
    }
    
    /**
     * Atualizar projeto
     */
    public static function update($id, $data) {
        global $wpdb;
        
        // Verificar se projeto existe
        $projeto = self::get_by_id($id);
        if (!$projeto) {
            return new WP_Error('not_found', 'Projeto não encontrado');
        }
        
        // Verificar permissões
        if (!self::user_can('admin', $id)) {
            return new WP_Error('permission_denied', 'Permissão negada');
        }
        
        // Nome, estado e visibilidade de um fundo ligado a um projeto vêm do Quilombo Lab
        if (!empty($projeto->ql_project_id) && !$projeto->is_coletivo_principal) {
            $data = array_diff_key($data, array_flip(['nome', 'slug', 'descricao', 'status', 'visibilidade', 'ql_project_id']));
        }
        
        $data['data_atualizacao'] = current_time('mysql');
        
        $table_name = $wpdb->prefix . 'gc_projetos';
        $result = $wpdb->update($table_name, $data, ['id' => $id]);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Erro ao atualizar projeto: ' . $wpdb->last_error);
        }
        
        return true;
    }
    
    /**
     * Adicionar membro ao projeto
     */
    public static function add_member($projeto_id, $usuario_id, $role = 'visualizador') {
        global $wpdb;
        
        if (!isset(self::PAPEIS_DE_MEMBRO[$role]) || !get_user_by('ID', $usuario_id)) {
            return false;
        }
        
        $table_name = $wpdb->prefix . 'gc_projeto_membros';
        
        // Verificar se já é membro
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE projeto_id = %d AND usuario_id = %d",
            $projeto_id,
            $usuario_id
        ));
        
        if ($exists) {
            // Atualizar role se já é membro
            return $wpdb->update(
                $table_name,
                ['role' => $role, 'ativo' => true],
                ['projeto_id' => $projeto_id, 'usuario_id' => $usuario_id]
            );
        }
        
        // Adicionar como novo membro
        return $wpdb->insert($table_name, [
            'projeto_id' => $projeto_id,
            'usuario_id' => $usuario_id,
            'role' => $role,
            'data_entrada' => current_time('mysql'),
            'ativo' => true,
            'convidado_por' => get_current_user_id()
        ]);
    }
    
    /**
     * Remover membro do projeto
     */
    public static function remove_member($projeto_id, $usuario_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_projeto_membros';
        
        return $wpdb->update(
            $table_name,
            [
                'ativo' => false,
                'data_saida' => current_time('mysql')
            ],
            [
                'projeto_id' => $projeto_id,
                'usuario_id' => $usuario_id
            ]
        );
    }
    
    /**
     * Obter membros do projeto
     */
    public static function get_members($projeto_id, $active_only = true) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_projeto_membros';
        $users_table = $wpdb->prefix . 'users';
        
        $where_clause = $active_only ? 'AND m.ativo = 1' : '';
        
        return $wpdb->get_results($wpdb->prepare("
            SELECT m.*, u.display_name, u.user_email, u.user_login
            FROM $table_name m
            JOIN $users_table u ON m.usuario_id = u.ID
            WHERE m.projeto_id = %d $where_clause
            ORDER BY m.data_entrada ASC
        ", $projeto_id));
    }
    
    /**
     * Verificar se usuário pode executar ação no projeto
     */
public static function user_can($capability, $projeto_id, $user_id = null) {
        $acoes = [
            'view' => 'ver',
            'read' => 'ver',
            'create' => 'lancar_receita',
            'approve' => 'efetivar'
        ];
        
        return GC_Permissao::pode($acoes[$capability] ?? 'administrar', $projeto_id, $user_id);
    }
    
    /**
     * Obter resumo financeiro do projeto
     */
    public static function get_financial_summary($projeto_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Estados que contam como efetivados
        $estados_validos = "'efetivado', 'confirmado', 'aceito', 'retificado_comunidade'";
        
        $summary = $wpdb->get_row($wpdb->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN tipo = 'receita' AND estado IN ($estados_validos) THEN valor ELSE 0 END), 0) as total_receitas,
                COALESCE(SUM(CASE WHEN tipo = 'despesa' AND estado IN ($estados_validos) THEN valor ELSE 0 END), 0) as total_despesas,
                COUNT(CASE WHEN estado = 'previsto' THEN 1 END) as lancamentos_pendentes,
                COUNT(CASE WHEN estado = 'em_contestacao' THEN 1 END) as contestacoes_ativas
            FROM $table_name 
            WHERE projeto_id = %d
        ", $projeto_id));
        
        $summary->saldo_atual = $summary->total_receitas - $summary->total_despesas;
        
        return $summary;
    }
    
    /**
     * Criar configurações padrão para um projeto
     */
    private static function create_default_settings($projeto_id) {
        $default_settings = [
            'prazo_efetivacao_horas' => '72',
            'prazo_resposta_contestacao_horas' => '48',
            'prazo_analise_resposta_horas' => '24',
            'prazo_publicacao_disputa_horas' => '24',
            'prazo_resolucao_disputa_dias' => '7',
            'texto_agradecimento_certificado' => 'Agradecemos sua contribuição para o projeto!',
            'chave_pix' => '',
            'nome_beneficiario_pix' => '',
            'valor_maximo_doacao_anonima' => ''
        ];
        
        foreach ($default_settings as $chave => $valor) {
            GC_Database::update_setting_by_project($chave, $valor, $projeto_id);
        }
    }
    
    /**
     * Obter projeto padrão (para compatibilidade)
     */
    public static function get_default_project() {
        $projeto_id = get_option('gc_projeto_padrao_id', 1);
        return self::get_by_id($projeto_id);
    }
    
    /**
     * Verificar se é o projeto padrão
     */
    public static function is_default_project($projeto_id) {
        $default_id = get_option('gc_projeto_padrao_id', 1);
        return $projeto_id == $default_id;
    }
    
    /**
     * Obter projetos onde o usuário é membro
     */
    public static function get_user_projects($user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        global $wpdb;
        $projetos_table = $wpdb->prefix . 'gc_projetos';
        $membros_table = $wpdb->prefix . 'gc_projeto_membros';
        
        $ids = implode(',', GC_Permissao::fundos_da_pessoa($user_id) ?: array(0));
        
        return $wpdb->get_results($wpdb->prepare("
            SELECT p.*, m.role, m.data_entrada
            FROM $projetos_table p
            LEFT JOIN $membros_table m ON p.id = m.projeto_id AND m.usuario_id = %d AND m.ativo = 1
            WHERE p.id IN ($ids)
            ORDER BY p.nome ASC
        ", $user_id));
    }
    
    /**
     * Obter configurações do projeto
     */
    public static function get_configurations($projeto_id) {
        // Definir configurações padrão específicas de projeto
        $default_configs = array(
            'chave_pix_projeto' => '',
            'nome_beneficiario_pix_projeto' => '',
            'limite_despesa_maxima_projeto' => '',
            'instrucoes_contribuicao_projeto' => ''
        );
        
        $result = array();
        
        // Buscar configurações específicas deste projeto
        foreach ($default_configs as $key => $default_value) {
            $value = GC_Database::get_setting("projeto_{$projeto_id}_{$key}");
            
            if ($value !== null && $value !== '') {
                $result[$key] = $value;
            } else {
                $result[$key] = $default_value;
            }
        }
        
        $result['limite_sem_cadastro_projeto'] = GC_Permissao::limite_do_projeto($projeto_id);
        
        return $result;
    }
    
    /**
     * Obter contagem de membros do projeto
     */
    public static function get_members_count($projeto_id) {
        global $wpdb;
        
        $membros_table = $wpdb->prefix . 'gc_projeto_membros';
        return intval($wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) 
            FROM $membros_table 
            WHERE projeto_id = %d AND ativo = 1
        ", $projeto_id)));
    }
}