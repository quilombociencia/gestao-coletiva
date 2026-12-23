<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe para gerenciar trilhas do Quilombo Ciência
 * 
 * Trilhas são criadas pelo plugin Quilombo Laboratório
 * com correspondência financeira na Gestão Coletiva
 */
class GC_Trilha {
    
    /**
     * Criar nova trilha
     */
    public static function criar($dados) {
        global $wpdb;
        
        // Validações
        if (empty($dados['nome'])) {
            throw new Exception(__('Nome da trilha é obrigatório', 'gestao-coletiva'));
        }
        
        if (empty($dados['tipo']) || !in_array($dados['tipo'], ['aprendizagem', 'pesquisa', 'criacao'])) {
            throw new Exception(__('Tipo de trilha inválido', 'gestao-coletiva'));
        }
        
        // Gerar slug único
        $slug = sanitize_title($dados['nome']);
        $slug_original = $slug;
        $counter = 1;
        
        while (self::slug_existe($slug)) {
            $slug = $slug_original . '-' . $counter;
            $counter++;
        }
        
        $trilha_data = [
            'nome' => sanitize_text_field($dados['nome']),
            'slug' => $slug,
            'descricao' => isset($dados['descricao']) ? wp_kses_post($dados['descricao']) : '',
            'tipo' => $dados['tipo'],
            'status' => isset($dados['status']) ? $dados['status'] : 'ativo',
            'facilitador_id' => isset($dados['facilitador_id']) ? intval($dados['facilitador_id']) : get_current_user_id(),
            'meta_participantes' => isset($dados['meta_participantes']) ? intval($dados['meta_participantes']) : null,
            'data_criacao' => current_time('mysql'),
            'configuracoes_json' => isset($dados['configuracoes']) ? json_encode($dados['configuracoes']) : null
        ];
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        $result = $wpdb->insert($table_name, $trilha_data);
        
        if ($result === false) {
            throw new Exception(__('Erro ao criar trilha no banco de dados', 'gestao-coletiva'));
        }
        
        $trilha_id = $wpdb->insert_id;
        
        // Criar projeto correspondente automaticamente
        try {
            $projeto_id = self::criar_projeto_para_trilha($trilha_id, $dados);
            error_log("Gestão Coletiva: Trilha {$trilha_id} criada com projeto {$projeto_id}");
        } catch (Exception $e) {
            error_log("Gestão Coletiva: Erro ao criar projeto para trilha {$trilha_id}: " . $e->getMessage());
        }
        
        return $trilha_id;
    }
    
    /**
     * Criar projeto correspondente para uma trilha
     */
    public static function criar_projeto_para_trilha($trilha_id, $dados_trilha = null) {
        if (!$dados_trilha) {
            $trilha = self::get_by_id($trilha_id);
            if (!$trilha) {
                throw new Exception(__('Trilha não encontrada', 'gestao-coletiva'));
            }
        } else {
            $trilha = (object) $dados_trilha;
            $trilha->id = $trilha_id;
        }
        
        // Verificar se esta trilha é a do coletivo
        $trilha_coletivo = self::get_trilha_coletivo();
        if ($trilha_coletivo && $trilha_coletivo->id == $trilha_id) {
            // Se é trilha do coletivo, não criar projeto novo - usar o existente
            $projeto_coletivo = GC_Projeto::get_coletivo();
            if ($projeto_coletivo) {
                error_log("Gestão Coletiva: Trilha {$trilha_id} é do coletivo, vinculando ao projeto existente {$projeto_coletivo->id}");
                return $projeto_coletivo->id;
            }
        }
        
        // Verificar se já existe projeto para esta trilha
        $projeto_existente = GC_Projeto::get_by_trilha($trilha_id);
        if ($projeto_existente) {
            return $projeto_existente->id;
        }
        
        // Criar projeto usando a classe GC_Projeto
        $projeto_data = [
            'trilha_id' => $trilha_id,
            'nome' => $trilha->nome,
            'slug' => $trilha->slug . '-projeto',
            'descricao' => isset($trilha->descricao) ? $trilha->descricao : '',
            'tipo' => 'trilha',
            'criador_id' => isset($trilha->facilitador_id) ? $trilha->facilitador_id : get_current_user_id(),
            'status' => 'ativo',
            'visibilidade' => 'publico'
        ];
        
        return GC_Projeto::create($projeto_data);
    }
    
    /**
     * Atualizar trilha
     */
    public static function atualizar($trilha_id, $dados) {
        global $wpdb;
        
        $trilha_id = intval($trilha_id);
        
        // Verificar se trilha existe
        $trilha_existente = self::get_by_id($trilha_id);
        if (!$trilha_existente) {
            throw new Exception(__('Trilha não encontrada', 'gestao-coletiva'));
        }
        
        // Preparar dados para atualização
        $trilha_data = [];
        
        if (isset($dados['nome'])) {
            $trilha_data['nome'] = sanitize_text_field($dados['nome']);
        }
        
        if (isset($dados['descricao'])) {
            $trilha_data['descricao'] = wp_kses_post($dados['descricao']);
        }
        
        if (isset($dados['tipo']) && in_array($dados['tipo'], ['aprendizagem', 'pesquisa', 'criacao'])) {
            $trilha_data['tipo'] = $dados['tipo'];
        }
        
        if (isset($dados['status'])) {
            $trilha_data['status'] = $dados['status'];
        }
        
        if (isset($dados['facilitador_id'])) {
            $trilha_data['facilitador_id'] = intval($dados['facilitador_id']);
        }
        
        if (isset($dados['meta_participantes'])) {
            $trilha_data['meta_participantes'] = intval($dados['meta_participantes']);
        }
        
        if (isset($dados['configuracoes'])) {
            $trilha_data['configuracoes_json'] = json_encode($dados['configuracoes']);
        }
        
        $trilha_data['data_atualizacao'] = current_time('mysql');
        
        if (empty($trilha_data)) {
            throw new Exception(__('Nenhum dado válido para atualização', 'gestao-coletiva'));
        }
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        $result = $wpdb->update($table_name, $trilha_data, ['id' => $trilha_id]);
        
        if ($result === false) {
            throw new Exception(__('Erro ao atualizar trilha no banco de dados', 'gestao-coletiva'));
        }
        
        return $trilha_id;
    }
    
    /**
     * Verificar se slug já existe
     */
    private static function slug_existe($slug) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE slug = %s",
            $slug
        ));
        
        return $count > 0;
    }
    
    /**
     * Configurar trilha como trilha do coletivo
     */
    public static function configurar_trilha_coletivo($trilha_id) {
        global $wpdb;
        
        // Verificar se já existe um projeto coletivo e vinculá-lo
        $projeto_coletivo = GC_Projeto::get_coletivo();
        if (!$projeto_coletivo) {
            // Se não existe, criar um projeto coletivo
            $projeto_coletivo = GC_Projeto::get_or_create_coletivo();
        }
        
        // Atualizar configuração da trilha do coletivo
        $coletivo_table = $wpdb->prefix . 'gc_coletivo';
        $result = $wpdb->replace($coletivo_table, [
            'trilha_id' => $trilha_id,
            'projeto_id' => $projeto_coletivo->id,
            'configurado_em' => current_time('mysql'),
            'configurado_por' => get_current_user_id()
        ]);
        
        if ($result === false) {
            throw new Exception(__('Erro ao configurar trilha do coletivo', 'gestao-coletiva'));
        }
        
        // Log da operação
        error_log("Gestão Coletiva: Trilha {$trilha_id} configurada como trilha do coletivo");
        
        return true;
    }
    
    /**
     * Obter trilha do coletivo
     */
    public static function get_trilha_coletivo() {
        global $wpdb;
        
        $coletivo_table = $wpdb->prefix . 'gc_coletivo';
        $trilhas_table = $wpdb->prefix . 'gc_trilhas';
        
        return $wpdb->get_row("
            SELECT t.*, c.projeto_id
            FROM $trilhas_table t
            INNER JOIN $coletivo_table c ON t.id = c.trilha_id
            WHERE t.status = 'ativo'
            LIMIT 1
        ");
    }
    
    /**
     * Remover configuração de trilha do coletivo
     */
    public static function remover_trilha_coletivo($trilha_id) {
        global $wpdb;
        
        $coletivo_table = $wpdb->prefix . 'gc_coletivo';
        $result = $wpdb->delete($coletivo_table, ['trilha_id' => $trilha_id]);
        
        // Se esta trilha estava vinculada ao projeto coletivo, desvincular
        $projeto_coletivo = GC_Projeto::get_coletivo();
        if ($projeto_coletivo && $projeto_coletivo->trilha_id == $trilha_id) {
            GC_Projeto::update($projeto_coletivo->id, ['trilha_id' => null]);
        }
        
        return $result !== false;
    }
    
    /**
     * Obter trilha por ID
     */
    public static function get_by_id($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Obter trilha por slug
     */
    public static function get_by_slug($slug) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE slug = %s",
            $slug
        ));
    }
    
    /**
     * Listar trilhas com filtros
     */
    public static function listar($filtros = []) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        $where_clauses = [];
        $where_values = [];
        
        if (!empty($filtros['tipo'])) {
            $where_clauses[] = "tipo = %s";
            $where_values[] = $filtros['tipo'];
        }
        
        if (!empty($filtros['status'])) {
            $where_clauses[] = "status = %s";
            $where_values[] = $filtros['status'];
        }
        
        if (!empty($filtros['facilitador_id'])) {
            $where_clauses[] = "facilitador_id = %d";
            $where_values[] = $filtros['facilitador_id'];
        }
        
        $where_sql = '';
        if (!empty($where_clauses)) {
            $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
        }
        
        $order_by = isset($filtros['order_by']) ? $filtros['order_by'] : 'data_criacao DESC';
        $limit = isset($filtros['limit']) ? intval($filtros['limit']) : '';
        $limit_sql = $limit ? "LIMIT $limit" : '';
        
        $sql = "SELECT * FROM $table_name $where_sql ORDER BY $order_by $limit_sql";
        
        if (!empty($where_values)) {
            return $wpdb->get_results($wpdb->prepare($sql, $where_values));
        } else {
            return $wpdb->get_results($sql);
        }
    }
    
    /**
     * Obter estatísticas das trilhas
     */
    public static function get_stats() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_trilhas';
        $stats = [];
        
        // Por tipo
        $stats['por_tipo'] = $wpdb->get_results("
            SELECT tipo, COUNT(*) as total 
            FROM $table_name 
            GROUP BY tipo
        ", OBJECT_K);
        
        // Por status
        $stats['por_status'] = $wpdb->get_results("
            SELECT status, COUNT(*) as total 
            FROM $table_name 
            GROUP BY status
        ", OBJECT_K);
        
        // Total geral
        $stats['total'] = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        
        return $stats;
    }
    
    // ============ MÉTODOS DE SINCRONIZAÇÃO COM QUILOMBO LABORATÓRIO ============
    
    /**
     * Sincronizar trilha do coletivo vinda do Quilombo Laboratório
     */
    public static function sincronizar_trilha_coletivo($trilha_data) {
        global $wpdb;
        
        try {
            // Extrair dados da trilha
            $dados_trilha = [
                'nome' => $trilha_data['nome'] ?? 'Projeto Principal Quilombo Ciência',
                'tipo' => $trilha_data['categoria'] ?? 'aprendizagem',
                'descricao' => $trilha_data['descricao'] ?? 'Projeto principal de gestão coletiva do Quilombo Ciência',
                'status' => 'ativo'
            ];
            
            // Verificar se já existe trilha do coletivo
            $trilha_coletivo_atual = self::get_trilha_coletivo();
            
            if ($trilha_coletivo_atual) {
                // Atualizar trilha existente
                $trilha_id = self::atualizar($trilha_coletivo_atual->id, $dados_trilha);
                error_log("Gestão Coletiva: Trilha do coletivo {$trilha_id} atualizada via Quilombo Laboratório");
            } else {
                // Criar nova trilha
                $trilha_id = self::criar($dados_trilha);
                
                // Marcar como trilha do coletivo
                self::configurar_trilha_coletivo($trilha_id);
                
                error_log("Gestão Coletiva: Nova trilha do coletivo {$trilha_id} criada via Quilombo Laboratório");
            }
            
            return $trilha_id;
            
        } catch (Exception $e) {
            error_log("Gestão Coletiva: Erro ao sincronizar trilha do coletivo: " . $e->getMessage());
            throw $e;
        }
    }
    
    // ============ MÉTODOS DEPRECATED - FUNCIONALIDADE MOVIDA PARA QUILOMBO LABORATÓRIO ============
    
    /**
     * @deprecated Integração com Moodle movida para plugin Quilombo Laboratório
     */
    public static function sincronizar_com_moodle($moodle_course_id, $dados_curso) {
        error_log('GC_Trilha::sincronizar_com_moodle() deprecated - use Quilombo Laboratório plugin');
        throw new Exception('Integração com Moodle movida para plugin Quilombo Laboratório');
    }
    
    /**
     * @deprecated Integração com Moodle movida para plugin Quilombo Laboratório
     */
    public static function webhook_moodle($dados) {
        error_log('GC_Trilha::webhook_moodle() deprecated - use Quilombo Laboratório plugin');
        return ['success' => false, 'message' => 'Funcionalidade movida para Quilombo Laboratório'];
    }
    
    /**
     * @deprecated Integração com Moodle movida para plugin Quilombo Laboratório
     */
    public static function get_by_moodle_course_id($moodle_course_id) {
        error_log('GC_Trilha::get_by_moodle_course_id() deprecated - use Quilombo Laboratório plugin');
        return null;
    }
    
    /**
     * @deprecated Integração com Moodle movida para plugin Quilombo Laboratório
     */
    public static function auto_detectar_trilha_coletivo($cursos_moodle = []) {
        error_log('GC_Trilha::auto_detectar_trilha_coletivo() deprecated - use Quilombo Laboratório plugin');
        return false;
    }
}