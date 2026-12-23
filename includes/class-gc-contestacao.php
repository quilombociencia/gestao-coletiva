<?php

if (!defined('ABSPATH')) {
    exit;
}

class GC_Contestacao {
    
    public static function criar($dados) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        $lancamento = GC_Lancamento::obter(intval($dados['lancamento_id']));
        if (!is_user_logged_in() || !$lancamento || !GC_Lancamento::pode_contestar($lancamento->id)) {
            return new WP_Error('invalid_state', 'Este lançamento não pode ser contestado');
        }
        
        $contestacao = array(
            'lancamento_id' => $lancamento->id,
            'projeto_id' => $lancamento->projeto_id,
            'autor_id' => get_current_user_id(),
            'tipo' => sanitize_text_field($dados['tipo']),
            'descricao' => sanitize_textarea_field($dados['descricao']),
            'comprovante' => isset($dados['comprovante']) ? sanitize_text_field($dados['comprovante']) : null,
            'estado' => 'pendente',
            'data_criacao' => current_time('mysql')
        );
        
        $result = $wpdb->insert($table_name, $contestacao);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Erro ao criar contestação');
        }
        
        GC_Lancamento::atualizar_estado($dados['lancamento_id'], 'em_contestacao');
        
        return $wpdb->insert_id;
    }
    
    public static function obter($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
    }
    
    public static function listar($filtros = array()) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        $where = array('1=1');
        $params = array();
        
        if (isset($filtros['estado'])) {
            $where[] = 'c.estado = %s';
            $params[] = $filtros['estado'];
        }
        
        if (isset($filtros['lancamento_id'])) {
            $where[] = 'lancamento_id = %d';
            $params[] = $filtros['lancamento_id'];
        }
        
        if (isset($filtros['autor_id'])) {
            $where[] = 'c.autor_id = %d';
            $params[] = $filtros['autor_id'];
        }
        
        if (isset($filtros['projeto_id'])) {
            $where[] = 'l.projeto_id = %d';
            $params[] = $filtros['projeto_id'];
        }
        
        $order = isset($filtros['order']) ? $filtros['order'] : 'c.data_criacao DESC';
        $limit = isset($filtros['limit']) ? intval($filtros['limit']) : null;
        
        $sql = "SELECT c.*, l.numero_unico, l.descricao_curta as lancamento_descricao, l.valor as lancamento_valor 
                FROM $table_name c 
                JOIN {$wpdb->prefix}gc_lancamentos l ON c.lancamento_id = l.id 
                WHERE " . implode(' AND ', $where) . " 
                ORDER BY $order";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
        }
        
        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }
        
        return $wpdb->get_results($sql);
    }
    
    public static function responder($id, $resposta, $novo_estado, $correcoes = array()) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        $pendente = self::obter($id);
        if (!$pendente || $pendente->estado !== 'pendente') {
            return new WP_Error('invalid_state', 'Esta contestação já foi respondida');
        }
        
        if (!in_array($novo_estado, array('procedente', 'improcedente'), true)) {
            return new WP_Error('invalid_state', 'Escolha se a contestação é procedente ou improcedente');
        }
        
        if (trim($resposta) === '') {
            return new WP_Error('missing_answer', 'Escreva a resposta');
        }
        
        // Primeiro a correção: se ela não puder ser feita, nada muda
        if ($novo_estado === 'procedente' && $correcoes) {
            $corrigido = GC_Lancamento::atualizar($pendente->lancamento_id, $correcoes, 'contestacao_admin', $id);
            if (is_wp_error($corrigido)) {
                return $corrigido;
            }
        }
        
        $update_data = array(
            'resposta' => sanitize_textarea_field($resposta),
            'estado' => 'respondida',
            'data_resposta' => current_time('mysql')
        );
        
        $result = $wpdb->update(
            $table_name,
            $update_data,
            array('id' => $id)
        );
        
        if ($result !== false) {
            GC_Lancamento::atualizar_estado($pendente->lancamento_id, $novo_estado === 'procedente' ? 'contestado' : 'confirmado');
        }
        
        return $result;
    }
    
    /**
     * A resposta a esta contestação corrigiu o lançamento?
     */
    private static function foi_corrigida($id) {
        global $wpdb;
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}gc_historico_edicoes WHERE contestacao_id = %d AND motivo = 'contestacao_admin' LIMIT 1",
            $id
        ));
    }
    
    public static function analisar($id, $aceitar) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        $contestacao = self::obter($id);
        
        if (!$contestacao || $contestacao->estado !== 'respondida') {
            return false;
        }
        
        $novo_estado = $aceitar ? 'aceita' : 'em_disputa';
        
        $update_data = array(
            'estado' => $novo_estado,
            'data_analise' => current_time('mysql')
        );
        
        $result = $wpdb->update(
            $table_name,
            $update_data,
            array('id' => $id)
        );
        
        if ($result !== false) {
            if ($aceitar) {
                // Improcedente e aceita: o lançamento estava certo. Procedente com correção
                // aceita: vale com os dados novos. Procedente sem correção: segue contestado
                $lancamento = GC_Lancamento::obter($contestacao->lancamento_id);
                if ($lancamento->estado === 'confirmado' || ($lancamento->estado === 'contestado' && self::foi_corrigida($id))) {
                    GC_Lancamento::atualizar_estado($lancamento->id, 'aceito');
                }
            } else {
                GC_Lancamento::atualizar_estado($contestacao->lancamento_id, 'em_disputa');
            }
        }
        
        return $result;
    }
    
    public static function finalizar_disputa($id, $link_postagem, $link_votacao) {
        global $wpdb;
        
        if (!self::pode_administrar($id)) {
            return new WP_Error('permission_denied', 'Permissão negada');
        }
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        $contestacao = self::obter($id);
        
        if (!$contestacao || $contestacao->estado !== 'em_disputa') {
            return new WP_Error('invalid_state', 'Contestação deve estar em disputa para ser finalizada');
        }
        
        $update_data = array(
            'estado' => 'votacao_aberta',
            'link_postagem_blog' => esc_url_raw($link_postagem),
            'link_formulario_votacao' => esc_url_raw($link_votacao),
            'data_finalizacao_disputa' => current_time('mysql')
        );
        
        $result = $wpdb->update(
            $table_name,
            $update_data,
            array('id' => $id)
        );
        
        if ($result !== false) {
            // Não alteramos o estado do lançamento aqui - será determinado pela votação
            // O lançamento permanece em 'em_disputa' até resultado da votação
            return array(
                'success' => true,
                'message' => 'Disputa publicada com sucesso. Votação está aberta para a comunidade.'
            );
        }
        
        return new WP_Error('db_error', 'Erro ao finalizar disputa');
    }
    
    public static function obter_disputas_pendentes($projeto_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        $sql = "SELECT c.*, l.numero_unico, l.descricao_curta as lancamento_descricao, l.valor as lancamento_valor
                FROM $table_name c
                JOIN {$wpdb->prefix}gc_lancamentos l ON c.lancamento_id = l.id
                WHERE c.estado = 'em_disputa'
                " . ($projeto_id ? ' AND l.projeto_id = ' . intval($projeto_id) : '') . "
                ORDER BY c.data_analise ASC";
        
        return $wpdb->get_results($sql);
    }
    
    public static function obter_disputas_finalizadas($projeto_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        $sql = "SELECT c.*, l.numero_unico, l.descricao_curta as lancamento_descricao, l.valor as lancamento_valor
                FROM $table_name c
                JOIN {$wpdb->prefix}gc_lancamentos l ON c.lancamento_id = l.id
                WHERE c.estado = 'votacao_aberta'
                " . ($projeto_id ? ' AND l.projeto_id = ' . intval($projeto_id) : '') . "
                ORDER BY c.data_finalizacao_disputa ASC";
        
        return $wpdb->get_results($sql);
    }
    
    public static function registrar_resultado_votacao($id, $resultado_votacao, $observacoes = '') {
        global $wpdb;
        
        if (!self::pode_administrar($id)) {
            return new WP_Error('permission_denied', 'Permissão negada');
        }
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        $contestacao = self::obter($id);
        
        if (!$contestacao || $contestacao->estado !== 'votacao_aberta') {
            return new WP_Error('invalid_state', 'Contestação deve estar com votação aberta para registrar resultado');
        }
        
        if (!in_array($resultado_votacao, ['contestacao_procedente', 'contestacao_improcedente'])) {
            return new WP_Error('invalid_result', 'Resultado de votação inválido');
        }
        
        // Verificar se os campos existem na tabela antes de tentar atualizar
        $columns = $wpdb->get_results("DESCRIBE $table_name");
        $column_names = array_column($columns, 'Field');
        
        $update_data = array(
            'estado' => 'disputa_finalizada'
        );
        
        // Só adicionar campos que existem na tabela
        if (in_array('resultado_votacao', $column_names)) {
            $update_data['resultado_votacao'] = $resultado_votacao;
        }
        
        if (in_array('observacoes_finais', $column_names)) {
            $update_data['observacoes_finais'] = sanitize_textarea_field($observacoes);
        }
        
        if (in_array('data_resolucao_final', $column_names)) {
            $update_data['data_resolucao_final'] = current_time('mysql');
        }
        
        $result = $wpdb->update(
            $table_name,
            $update_data,
            array('id' => $id)
        );
        
        if ($result !== false) {
            // Atualizar estado do lançamento baseado no resultado da votação
            if ($resultado_votacao === 'contestacao_procedente') {
                // Comunidade decidiu que a contestação é procedente - lançamento deve ser contestado
                GC_Lancamento::atualizar_estado($contestacao->lancamento_id, 'contestado_comunidade');
            } else {
                // Comunidade decidiu que a contestação é improcedente - lançamento é confirmado
                GC_Lancamento::atualizar_estado($contestacao->lancamento_id, 'retificado_comunidade');
            }
            
            return array(
                'success' => true,
                'message' => 'Resultado da votação registrado com sucesso. Disputa foi resolvida definitivamente.'
            );
        }
        
        error_log('Gestão Coletiva - Erro no update: ' . $wpdb->last_error);
        
        return new WP_Error('db_error', 'Erro ao registrar resultado da votação: ' . $wpdb->last_error);
    }
    
    /**
     * Administra o fundo do lançamento contestado
     */
    public static function pode_administrar($contestacao_id, $user_id = null) {
        $contestacao = self::obter($contestacao_id);
        $lancamento = $contestacao ? GC_Lancamento::obter($contestacao->lancamento_id) : null;
        
        return $lancamento && GC_Permissao::pode('administrar', $lancamento->projeto_id, $user_id);
    }
    
    public static function pode_responder($contestacao_id, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $contestacao = self::obter($contestacao_id);
        $lancamento = $contestacao ? GC_Lancamento::obter($contestacao->lancamento_id) : null;
        
        // Quem contesta não responde à própria contestação
        if (!$user_id || !$lancamento || (int) $contestacao->autor_id === (int) $user_id) {
            return false;
        }
        
        return GC_Permissao::pode('administrar', $lancamento->projeto_id, $user_id)
            || ($lancamento->tipo === 'despesa' && (int) $lancamento->autor_id === (int) $user_id);
    }
    
    public static function pode_analisar($contestacao_id, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $contestacao = self::obter($contestacao_id);
        if (!$contestacao) {
            return false;
        }
        
        return $user_id && $contestacao->autor_id == $user_id;
    }
    
    public static function obter_pendentes_por_usuario($user_id = null, $projeto_id = null) {
        global $wpdb;
        
        $user_id = $user_id ?: get_current_user_id();
        $filtro = $projeto_id ? ' AND l.projeto_id = ' . intval($projeto_id) : '';
        
        $pendentes = $wpdb->get_results(
            "SELECT c.*, l.numero_unico, l.descricao_curta as lancamento_descricao, l.valor as lancamento_valor
             FROM {$wpdb->prefix}gc_contestacoes c
             JOIN {$wpdb->prefix}gc_lancamentos l ON c.lancamento_id = l.id
             WHERE c.estado = 'pendente'{$filtro}
             ORDER BY c.data_criacao ASC"
        );
        
        return array_values(array_filter($pendentes, function($contestacao) use ($user_id) {
            return self::pode_responder($contestacao->id, $user_id);
        }));
    }
    
    public static function processar_vencimentos() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        $lancamentos_table = $wpdb->prefix . 'gc_lancamentos';
        
        $prazo_resposta = intval(GC_Database::get_setting('prazo_resposta_contestacao_horas'));
        $prazo_analise = intval(GC_Database::get_setting('prazo_analise_resposta_horas'));
        $prazo_resolucao_disputa = intval(GC_Database::get_setting('prazo_resolucao_disputa_dias'));
        
        $agora = current_time('mysql');
        $prazo_resposta_limite = GC_Database::daqui_a("-{$prazo_resposta} hours");
        $prazo_analise_limite = GC_Database::daqui_a("-{$prazo_analise} hours");
        $prazo_votacao_limite = GC_Database::daqui_a("-{$prazo_resolucao_disputa} days");
        
        $total_processadas = 0;
        
        $pendentes_vencidas = $wpdb->get_results($wpdb->prepare(
            "SELECT c.id, c.lancamento_id FROM $table_name c
             WHERE c.estado = 'pendente' AND c.data_criacao < %s",
            $prazo_resposta_limite
        ));
        
        foreach ($pendentes_vencidas as $contestacao) {
            $wpdb->update(
                $table_name,
                array('estado' => 'expirada', 'data_analise' => $agora),
                array('id' => $contestacao->id)
            );
            
            // Contestação sem resposta expira, lançamento volta ao estado anterior (efetivado)
            GC_Lancamento::atualizar_estado($contestacao->lancamento_id, 'efetivado');
            $total_processadas++;
        }
        
        $respondidas_vencidas = $wpdb->get_results($wpdb->prepare(
            "SELECT c.id, c.lancamento_id FROM $table_name c
             WHERE c.estado = 'respondida' AND c.data_resposta < %s",
            $prazo_analise_limite
        ));
        
        foreach ($respondidas_vencidas as $contestacao) {
            $wpdb->update(
                $table_name,
                array('estado' => 'aceita', 'data_analise' => $agora),
                array('id' => $contestacao->id)
            );
            
            // Verificar estado atual do lançamento para determinar se a resposta foi procedente/improcedente
            $lancamento_atual = GC_Lancamento::obter($contestacao->lancamento_id);
            
            if ($lancamento_atual->estado === 'contestado') {
                // Admin marcou como procedente, mantém contestado
                // Não altera estado do lançamento
            } elseif ($lancamento_atual->estado === 'confirmado') {
                // Admin marcou como improcedente, por vencimento aceita = aceito
                GC_Lancamento::atualizar_estado($contestacao->lancamento_id, 'aceito');
            }
            
            $total_processadas++;
        }
        
        $votacao_vencidas = $wpdb->get_results($wpdb->prepare(
            "SELECT c.id, c.lancamento_id FROM $table_name c
             WHERE c.estado = 'votacao_aberta' 
             AND c.data_finalizacao_disputa IS NOT NULL 
             AND c.data_finalizacao_disputa < %s",
            $prazo_votacao_limite
        ));
        
        foreach ($votacao_vencidas as $contestacao) {
            $wpdb->update(
                $table_name,
                array(
                    'estado' => 'expirada',
                    'data_resolucao_final' => $agora,
                    'observacoes_finais' => 'Disputa expirada automaticamente por falta de resolução no prazo.'
                ),
                array('id' => $contestacao->id)
            );
            
            GC_Lancamento::atualizar_estado($contestacao->lancamento_id, 'retificado_comunidade');
            $total_processadas++;
        }
        
        return $total_processadas;
    }
}