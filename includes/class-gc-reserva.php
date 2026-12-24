<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Reservas e empréstimos: solicitada, aprovada por duas pessoas, em uso e devolvida.
 */
class GC_Reserva {
    
    /** Quantas pessoas diferentes precisam aprovar. Quem pede não é uma delas */
    const APROVACOES = 2;
    
    public static function estados() {
        return array(
            'solicitada' => __('Aguardando aprovação', 'gestao-coletiva'),
            'aprovada' => __('Aprovada', 'gestao-coletiva'),
            'em_uso' => __('Em uso', 'gestao-coletiva'),
            'devolvida' => __('Devolvida', 'gestao-coletiva'),
            'recusada' => __('Recusada', 'gestao-coletiva'),
            'cancelada' => __('Cancelada', 'gestao-coletiva')
        );
    }
    
    public static function atrasada($reserva) {
        return $reserva->estado === 'em_uso' && $reserva->fim < current_time('mysql');
    }
    
    // ==================== Leitura ====================
    
    /** @param array $filtros ids, recurso, donos, solicitante, tarefa, estados, inicio e fim (que tocam o período), limite */
    public static function listar($filtros = array()) {
        global $wpdb;
        
        $onde = array('1 = 1');
        foreach (array('id' => 'v.id', 'recurso' => 'v.recurso_id', 'solicitante' => 'v.solicitante_id', 'tarefa' => 'v.tarefa_id') as $chave => $coluna) {
            if (!empty($filtros[$chave])) {
                $onde[] = "$coluna = " . (int) $filtros[$chave];
            }
        }
        if (isset($filtros['donos'])) {
            $onde[] = 'r.dono_id IN (' . implode(',', array_map('intval', $filtros['donos']) ?: array(-1)) . ')';
        }
        if (!empty($filtros['estados'])) {
            $onde[] = "v.estado IN ('" . implode("','", array_map('esc_sql', $filtros['estados'])) . "')";
        }
        if (!empty($filtros['inicio'])) {
            $onde[] = $wpdb->prepare('LEAST(v.inicio, COALESCE(v.retirada_em, v.inicio)) <= %s AND COALESCE(v.devolvida_em, v.fim) >= %s', $filtros['fim'] . ' 23:59:59', $filtros['inicio'] . ' 00:00:00');
        }
        
        $tarefas = class_exists('QL_Work');
        return $wpdb->get_results(
            "SELECT v.*, r.codigo, r.nome, r.natureza, r.unidade, r.dono_id, r.estado AS estado_recurso, u.display_name AS solicitante,
                    (SELECT COUNT(*) FROM {$wpdb->prefix}gc_reserva_decisoes d WHERE d.reserva_id = v.id AND d.decisao = 'aprova') AS aprovacoes,
                    " . ($tarefas ? 't.title AS tarefa, p.name AS projeto' : 'NULL AS tarefa, NULL AS projeto') . "
             FROM {$wpdb->prefix}gc_reservas v
             JOIN {$wpdb->prefix}gc_recursos r ON r.id = v.recurso_id
             LEFT JOIN {$wpdb->users} u ON u.ID = v.solicitante_id
             " . ($tarefas ? "LEFT JOIN {$wpdb->prefix}ql_tasks t ON t.id = v.tarefa_id LEFT JOIN {$wpdb->prefix}ql_projects p ON p.id = v.projeto_id" : '') . '
             WHERE ' . implode(' AND ', $onde) . ' ORDER BY v.inicio DESC, v.id DESC LIMIT ' . (int) ($filtros['limite'] ?? 300)
        );
    }
    
    public static function obter($id) {
        return $id ? (self::listar(array('id' => $id))[0] ?? null) : null;
    }
    
    public static function decisoes($reserva_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT d.*, u.display_name AS pessoa FROM {$wpdb->prefix}gc_reserva_decisoes d
             LEFT JOIN {$wpdb->users} u ON u.ID = d.usuario_id WHERE d.reserva_id = %d ORDER BY d.id",
            $reserva_id
        ));
    }
    
    public static function abertas($recurso_id) {
        return self::listar(array('recurso' => $recurso_id, 'estados' => array('solicitada', 'aprovada', 'em_uso')));
    }
    
    /** Quem vê a finalidade, a pessoa e as decisões: quem pediu, quem cuida do objeto e quem participa do projeto */
    public static function pode_ver($reserva) {
        return (int) $reserva->solicitante_id === get_current_user_id() || GC_Recurso::pode_cuidar($reserva->dono_id)
            || ($reserva->projeto_id && class_exists('QL_Project') && QL_Project::current_user_is_member($reserva->projeto_id));
    }
    
    /**
     * Maior quantidade comprometida ao mesmo tempo no período, por reservas aprovadas ou em uso.
     * O que não foi devolvido segue ocupado, mesmo depois do prazo.
     */
    public static function pico($recurso, $inicio, $fim, $exceto = 0) {
        global $wpdb;
        $ocupacoes = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM (
                SELECT quantidade, LEAST(inicio, COALESCE(retirada_em, inicio)) AS de, IF(estado = 'em_uso', GREATEST(fim, %s), fim) AS ate
                FROM {$wpdb->prefix}gc_reservas WHERE recurso_id = %d AND id <> %d AND estado IN ('aprovada', 'em_uso')
             ) o WHERE de < %s AND ate > %s",
            // Um segundo a mais: agora também está ocupado
            current_datetime()->modify('+1 second')->format('Y-m-d H:i:s'), $recurso->id, $exceto, $fim, $inicio
        ));
        
        $pico = 0;
        foreach (array_merge(array($inicio), array_column($ocupacoes, 'de')) as $momento) {
            $momento = max($momento, $inicio);
            $soma = 0;
            foreach ($ocupacoes as $ocupacao) {
                $soma += $ocupacao->de <= $momento && $ocupacao->ate > $momento ? (float) $ocupacao->quantidade : 0;
            }
            $pico = max($pico, $soma);
        }
        return $pico;
    }
    
    /** Uma decisão por vez sobre o mesmo objeto, para duas reservas não ocuparem o mesmo horário */
    private static function com_trava($recurso_id, $fazer) {
        global $wpdb;
        $trava = DB_NAME . $wpdb->prefix . 'gc_recurso_' . (int) $recurso_id;
        $trava = strlen($trava) > 60 ? md5($trava) : $trava;
        if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $trava))) {
            return new WP_Error('busy', __('Outra pessoa está mudando este objeto. Tente de novo', 'gestao-coletiva'));
        }
        try {
            return $fazer();
        } finally {
            $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $trava));
        }
    }
    
    // ==================== Pedir ====================
    
    public static function custo($recurso, $inicio, $fim, $quantidade) {
        $segundos = strtotime($fim) - strtotime($inicio);
        $vezes = array('uso' => 1, 'hora' => $segundos / 3600, 'dia' => ceil($segundos / 86400), 'unidade' => $quantidade);
        return round($recurso->custo_uso * $vezes[$recurso->custo_base], 2);
    }
    
    /** @return string|false AAAA-MM-DD HH:MM:SS a partir do campo de data e hora */
    private static function momento($texto) {
        $data = DateTime::createFromFormat('!Y-m-d\TH:i', substr((string) $texto, 0, 16));
        return $data && $data->format('Y-m-d\TH:i') === substr((string) $texto, 0, 16) ? $data->format('Y-m-d H:i:s') : false;
    }
    
    /** @return int|WP_Error */
    public static function solicitar($dados) {
        $recurso = GC_Recurso::obter((int) ($dados['recurso_id'] ?? 0));
        if (!$recurso || !is_user_logged_in()) {
            return new WP_Error('not_found', __('Escolha o objeto', 'gestao-coletiva'));
        }
        if ($recurso->estado !== 'ativo' || !$recurso->emprestavel) {
            return new WP_Error('unavailable', __('Este objeto não está disponível para reserva', 'gestao-coletiva'));
        }
        
        $inicio = self::momento($dados['inicio'] ?? '');
        $fim = self::momento($dados['fim'] ?? '');
        if (!$inicio || !$fim || $fim <= $inicio || $fim <= current_time('mysql') || $inicio < current_time('Y-m-d 00:00:00')) {
            return new WP_Error('invalid_date', __('Confira as datas: a retirada é de hoje em diante, e a devolução vem depois dela', 'gestao-coletiva'));
        }
        $quantidade = $recurso->natureza === 'material' ? round((float) ($dados['quantidade'] ?? 0), 3) : 1.0;
        if ($quantidade <= 0) {
            return new WP_Error('invalid_quantity', __('Informe a quantidade', 'gestao-coletiva'));
        }
        $finalidade = sanitize_textarea_field($dados['finalidade'] ?? '');
        if ($finalidade === '') {
            return new WP_Error('no_purpose', __('Diga para que o objeto será usado', 'gestao-coletiva'));
        }
        
        $projeto_id = (int) ($dados['projeto'] ?? 0);
        $tarefa_id = (int) ($dados['tarefa_id'] ?? 0);
        if ($projeto_id || $tarefa_id) {
            $projetos = class_exists('QL_Work') ? QL_Work::get_projects() : array();
            if ($tarefa_id) {
                $tarefa = $projetos ? QL_Task::get_instance()->get_by_id($tarefa_id) : null;
                $projeto_id = $tarefa ? (int) $tarefa['project_id'] : 0;
            }
            if (!isset($projetos[$projeto_id])) {
                return new WP_Error('invalid_project', __('Escolha um projeto ou uma tarefa de que você participa', 'gestao-coletiva'));
            }
        }
        $custo = self::custo($recurso, $inicio, $fim, $quantidade);
        if ($custo > 0 && !$projeto_id && class_exists('QL_Work')) {
            return new WP_Error('no_project', sprintf(
                __('O uso custa %s. Escolha o projeto ou a tarefa que vai pagar', 'gestao-coletiva'), gc_valor_em_reais($custo)
            ));
        }
        
        $id = self::com_trava($recurso->id, function() use ($recurso, $inicio, $fim, $quantidade, $finalidade, $projeto_id, $tarefa_id, $custo) {
            global $wpdb;
            $livre = self::conferir_espaco($recurso, $inicio, $fim, $quantidade);
            if (is_wp_error($livre)) {
                return $livre;
            }
            return $wpdb->insert($wpdb->prefix . 'gc_reservas', array(
                'recurso_id' => $recurso->id, 'quantidade' => $quantidade, 'solicitante_id' => get_current_user_id(),
                'projeto_id' => $projeto_id ?: null, 'tarefa_id' => $tarefa_id ?: null, 'inicio' => $inicio, 'fim' => $fim,
                'finalidade' => $finalidade, 'estado' => 'solicitada', 'custo_previsto' => $custo, 'criado_em' => current_time('mysql')
            )) ? (int) $wpdb->insert_id : new WP_Error('db_error', __('Erro ao gravar a reserva', 'gestao-coletiva'));
        });
        if (!is_wp_error($id)) {
            self::avisar_responsaveis(self::obter($id));
        }
        return $id;
    }
    
    /** @return true|WP_Error */
    private static function conferir_espaco($recurso, $inicio, $fim, $quantidade, $exceto = 0) {
        $livre = $recurso->quantidade - self::pico($recurso, $inicio, $fim, $exceto);
        if ($quantidade <= $livre + 0.0005) {
            return true;
        }
        return new WP_Error('conflict', $recurso->natureza === 'material'
            ? sprintf(__('Nesse período há só %s', 'gestao-coletiva'), GC_Recurso::quantidade(max(0, $livre), $recurso->unidade))
            : __('Já existe uma reserva aprovada, ou o objeto não foi devolvido, nesse período', 'gestao-coletiva'));
    }
    
    // ==================== Decidir ====================
    
    /** @return true|WP_Error Se a pessoa conectada pode aprovar ou recusar agora */
    public static function pode_decidir($reserva) {
        $eu = get_current_user_id();
        if ($reserva->estado !== 'solicitada') {
            return new WP_Error('invalid_state', __('Esta reserva não está aguardando aprovação', 'gestao-coletiva'));
        }
        if ((int) $reserva->solicitante_id === $eu) {
            return new WP_Error('own_request', __('Quem pede não aprova a própria reserva', 'gestao-coletiva'));
        }
        if (!isset(GC_Recurso::responsaveis($reserva->dono_id)[$eu])) {
            return new WP_Error('permission_denied', __('A aprovação é das pessoas que respondem pelo patrimônio desta instância', 'gestao-coletiva'));
        }
        if (in_array($eu, array_map('intval', array_column(self::decisoes($reserva->id), 'usuario_id')), true)) {
            return new WP_Error('already_decided', __('Você já aprovou. Falta outra pessoa', 'gestao-coletiva'));
        }
        return true;
    }
    
    /** Quem ainda pode aprovar, sem quem pediu nem quem já decidiu */
    public static function quem_falta($reserva) {
        return array_diff_key(GC_Recurso::responsaveis($reserva->dono_id), array((int) $reserva->solicitante_id => 1),
            array_flip(array_column(self::decisoes($reserva->id), 'usuario_id')));
    }
    
    /**
     * Uma recusa encerra o pedido; a segunda aprovação confirma a reserva
     * @return string|WP_Error O estado da reserva depois da decisão
     */
    public static function decidir($id, $aprovar, $comentario = '') {
        $reserva = self::obter($id);
        if (!$reserva) {
            return new WP_Error('not_found', __('Reserva não encontrada', 'gestao-coletiva'));
        }
        $comentario = sanitize_textarea_field($comentario);
        if (!$aprovar && $comentario === '') {
            return new WP_Error('no_reason', __('Informe o motivo da recusa', 'gestao-coletiva'));
        }
        
        $estado = self::com_trava($reserva->recurso_id, function() use ($id, $aprovar, $comentario) {
            global $wpdb;
            $reserva = self::obter($id);
            $pode = self::pode_decidir($reserva);
            if (is_wp_error($pode)) {
                return $pode;
            }
            if ($aprovar) {
                $recurso = GC_Recurso::obter($reserva->recurso_id);
                if ($recurso->estado !== 'ativo' || $reserva->fim <= current_time('mysql')) {
                    return new WP_Error('unavailable', __('O período já passou, ou o objeto não está disponível', 'gestao-coletiva'));
                }
                $livre = self::conferir_espaco($recurso, $reserva->inicio, $reserva->fim, $reserva->quantidade, $reserva->id);
                if (is_wp_error($livre)) {
                    return $livre;
                }
            }
            
            $eu = get_current_user_id();
            if (!$wpdb->insert($wpdb->prefix . 'gc_reserva_decisoes', array(
                'reserva_id' => $id, 'usuario_id' => $eu, 'decisao' => $aprovar ? 'aprova' : 'recusa',
                'papeis' => implode(',', GC_Recurso::responsaveis($reserva->dono_id)[$eu]->roles),
                'comentario' => $comentario, 'data' => current_time('mysql')
            ))) {
                return new WP_Error('db_error', __('Erro ao gravar a decisão', 'gestao-coletiva'));
            }
            if (!$aprovar) {
                self::mudar($id, array('estado' => 'recusada', 'motivo' => $comentario));
                return 'recusada';
            }
            // Só conta a aprovação de quem ainda responde pelo patrimônio
            $valem = array_filter(self::decisoes($id), function($decisao) use ($reserva) {
                return $decisao->decisao === 'aprova' && isset(GC_Recurso::responsaveis($reserva->dono_id)[(int) $decisao->usuario_id]);
            });
            if (count($valem) < self::APROVACOES) {
                return 'solicitada';
            }
            self::mudar($id, array('estado' => 'aprovada'));
            return 'aprovada';
        });
        
        if ($estado === 'aprovada') {
            // Se quem aprova não pode lançar despesas nesse fundo, a tela da reserva pede a quem pode
            if ($reserva->custo_previsto > 0) {
                self::lancar_custo($id);
            }
            self::avisar_solicitante($reserva, __('Reserva aprovada', 'gestao-coletiva'), __('Sua reserva foi aprovada. Combine a retirada com quem cuida do objeto.', 'gestao-coletiva'));
        } elseif ($estado === 'recusada') {
            self::avisar_solicitante($reserva, __('Reserva recusada', 'gestao-coletiva'), sprintf(__('Sua reserva foi recusada. Motivo: %s', 'gestao-coletiva'), $comentario));
        }
        return $estado;
    }
    
    private static function mudar($id, $campos) {
        global $wpdb;
        $wpdb->update($wpdb->prefix . 'gc_reservas', $campos, array('id' => $id));
    }
    
    // ==================== Custo de uso ====================
    
    public static function lancamento($reserva_id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT l.* FROM {$wpdb->prefix}gc_recurso_custos c JOIN {$wpdb->prefix}gc_lancamentos l ON l.id = c.lancamento_id
             WHERE c.reserva_id = %d ORDER BY l.id DESC LIMIT 1",
            $reserva_id
        ));
    }
    
    /** Despesa prevista no fundo do projeto que usa. @return int|WP_Error */
    public static function lancar_custo($id) {
        $reserva = self::obter($id);
        if (!$reserva || !in_array($reserva->estado, array('aprovada', 'em_uso', 'devolvida'), true) || $reserva->custo_previsto <= 0) {
            return new WP_Error('invalid_state', __('Esta reserva não tem custo a lançar', 'gestao-coletiva'));
        }
        return self::com_trava($reserva->recurso_id, function() use ($reserva) {
            if (self::lancamento($reserva->id)) {
                return new WP_Error('exists', __('O custo desta reserva já está em Finanças', 'gestao-coletiva'));
            }
            return GC_Recurso::lancar_despesa(GC_Recurso::obter($reserva->recurso_id), 'uso', $reserva->custo_previsto,
                GC_Recurso::fundo_do_projeto((int) $reserva->projeto_id),
                sprintf(__('Uso: %1$s (reserva %2$d)', 'gestao-coletiva'), $reserva->nome, $reserva->id), substr($reserva->fim, 0, 10), $reserva->id);
        });
    }
    
    // ==================== Retirar, devolver e cancelar ====================
    
    private static function para_entregar($id, $estado) {
        $reserva = self::obter($id);
        if (!$reserva || $reserva->estado !== $estado) {
            return new WP_Error('invalid_state', __('A reserva mudou de estado. Atualize a página', 'gestao-coletiva'));
        }
        return GC_Recurso::pode_cuidar($reserva->dono_id) ? $reserva
            : new WP_Error('permission_denied', __('A entrega e a devolução são registradas por quem cuida do objeto', 'gestao-coletiva'));
    }
    
    public static function retirar($id) {
        $reserva = self::para_entregar($id, 'aprovada');
        if (is_wp_error($reserva)) {
            return $reserva;
        }
        return self::com_trava($reserva->recurso_id, function() use ($reserva) {
            $recurso = GC_Recurso::obter($reserva->recurso_id);
            $agora = current_time('mysql');
            if ($recurso->estado !== 'ativo' || $reserva->fim <= $agora) {
                return new WP_Error('unavailable', __('O período já passou, ou o objeto está em manutenção', 'gestao-coletiva'));
            }
            // Antes da hora, ou com o objeto ainda com outra pessoa, precisa caber também de agora em diante
            $livre = self::conferir_espaco($recurso, $agora, $reserva->fim, $reserva->quantidade, $reserva->id);
            if (is_wp_error($livre)) {
                return $livre;
            }
            self::mudar($reserva->id, array('estado' => 'em_uso', 'retirada_em' => $agora, 'retirada_por' => get_current_user_id()));
            return true;
        });
    }
    
    /** @param array $dados condicao, devolvida (nos materiais, o resto foi consumido) e observacoes */
    public static function devolver($id, $dados) {
        $reserva = self::para_entregar($id, 'em_uso');
        if (is_wp_error($reserva)) {
            return $reserva;
        }
        if ((int) $reserva->solicitante_id === get_current_user_id()) {
            return new WP_Error('own_request', __('A devolução é conferida por outra pessoa', 'gestao-coletiva'));
        }
        $condicao = sanitize_key($dados['condicao'] ?? '');
        if (!isset(GC_Recurso::condicoes()[$condicao])) {
            return new WP_Error('invalid_data', __('Informe a condição em que o objeto voltou', 'gestao-coletiva'));
        }
        $devolvida = $reserva->natureza === 'material' ? round((float) ($dados['devolvida'] ?? -1), 3) : (float) $reserva->quantidade;
        if ($devolvida < 0 || $devolvida > $reserva->quantidade) {
            return new WP_Error('invalid_quantity', __('A quantidade devolvida vai de zero ao que foi retirado', 'gestao-coletiva'));
        }
        $observacoes = sanitize_textarea_field($dados['observacoes'] ?? '');
        
        return self::com_trava($reserva->recurso_id, function() use ($reserva, $condicao, $devolvida, $observacoes) {
            // Pode ter sido registrada enquanto esperava a vez
            if (self::obter($reserva->id)->estado !== 'em_uso') {
                return new WP_Error('invalid_state', __('A reserva mudou de estado. Atualize a página', 'gestao-coletiva'));
            }
            self::mudar($reserva->id, array(
                'estado' => 'devolvida', 'devolvida_em' => current_time('mysql'), 'devolvida_por' => get_current_user_id(),
                'quantidade_devolvida' => $devolvida, 'condicao_devolucao' => $condicao, 'observacoes' => $observacoes
            ));
            GC_Recurso::receber(GC_Recurso::obter($reserva->recurso_id), $condicao, round($reserva->quantidade - $devolvida, 3),
                sprintf(__('Reserva %1$d: %2$s', 'gestao-coletiva'), $reserva->id, wp_html_excerpt($reserva->finalidade, 150, '…')));
            return true;
        });
    }
    
    public static function pode_cancelar($reserva) {
        return in_array($reserva->estado, array('solicitada', 'aprovada'), true)
            && ((int) $reserva->solicitante_id === get_current_user_id() || GC_Recurso::pode_cuidar($reserva->dono_id));
    }
    
    public static function cancelar($id, $motivo) {
        $reserva = self::obter($id);
        if (!$reserva || !self::pode_cancelar($reserva)) {
            return new WP_Error('permission_denied', __('Você não pode cancelar esta reserva', 'gestao-coletiva'));
        }
        $motivo = sanitize_textarea_field($motivo);
        if ($motivo === '') {
            return new WP_Error('no_reason', __('Informe o motivo do cancelamento', 'gestao-coletiva'));
        }
        self::encerrar($reserva, $motivo);
        if ((int) $reserva->solicitante_id !== get_current_user_id()) {
            self::avisar_solicitante($reserva, __('Reserva cancelada', 'gestao-coletiva'), sprintf(__('Sua reserva foi cancelada. Motivo: %s', 'gestao-coletiva'), $motivo));
        }
        return true;
    }
    
    /** Cancela também a despesa de uso, se ela ainda não foi efetivada */
    private static function encerrar($reserva, $motivo) {
        self::mudar($reserva->id, array('estado' => 'cancelada', 'motivo' => $motivo));
        $lancamento = self::lancamento($reserva->id);
        if ($lancamento && $lancamento->estado === 'previsto') {
            GC_Lancamento::atualizar_estado($lancamento->id, 'cancelado');
        }
    }
    
    // ==================== Avisos ====================
    
    /** Uma vez por hora, com as outras rotinas da Gestão Coletiva */
    public static function rotina() {
        $agora = current_time('mysql');
        $amanha = current_datetime()->modify('+24 hours')->format('Y-m-d H:i:s');
        foreach (self::listar(array('estados' => array('solicitada', 'aprovada', 'em_uso'), 'limite' => 5000)) as $reserva) {
            if ($reserva->estado !== 'em_uso') {
                if ($reserva->fim < $agora) {
                    $motivo = $reserva->estado === 'solicitada'
                        ? __('O período passou sem as duas aprovações', 'gestao-coletiva') : __('O período passou sem a retirada', 'gestao-coletiva');
                    self::encerrar($reserva, $motivo);
                    self::avisar_solicitante($reserva, __('Reserva cancelada', 'gestao-coletiva'), $motivo . '.');
                }
            } elseif ($reserva->fim < $agora && !$reserva->atraso_em) {
                self::mudar($reserva->id, array('atraso_em' => $agora));
                self::avisar_solicitante($reserva, __('Devolução em atraso', 'gestao-coletiva'), __('O prazo de devolução passou. Combine a devolução com quem cuida do objeto.', 'gestao-coletiva'));
                self::enviar(array_column(GC_Recurso::responsaveis($reserva->dono_id), 'email'), __('Devolução em atraso', 'gestao-coletiva'),
                    sprintf(__('%s ainda não devolveu este objeto.', 'gestao-coletiva'), $reserva->solicitante), $reserva);
            } elseif ($reserva->fim >= $agora && $reserva->fim < $amanha && !$reserva->lembrete_em) {
                self::mudar($reserva->id, array('lembrete_em' => $agora));
                // Reservas curtas não precisam de lembrete
                if (strtotime($reserva->fim) - strtotime($reserva->inicio) > DAY_IN_SECONDS) {
                    self::avisar_solicitante($reserva, __('Devolução amanhã', 'gestao-coletiva'), __('O prazo de devolução está chegando.', 'gestao-coletiva'));
                }
            }
        }
    }
    
    private static function avisar_responsaveis($reserva) {
        self::enviar(array_column(self::quem_falta($reserva), 'email'), __('Reserva para aprovar', 'gestao-coletiva'), sprintf(
            __("%1\$s pediu para usar um objeto pelo qual você responde. São necessárias duas aprovações.\n\nFinalidade: %2\$s", 'gestao-coletiva'),
            $reserva->solicitante, $reserva->finalidade
        ), $reserva);
    }
    
    private static function avisar_solicitante($reserva, $assunto, $texto) {
        $pessoa = get_userdata($reserva->solicitante_id);
        self::enviar($pessoa ? array($pessoa->user_email) : array(), $assunto, $texto, $reserva);
    }
    
    /** Uma mensagem para cada pessoa: ninguém recebe o endereço das outras */
    private static function enviar($emails, $assunto, $texto, $reserva) {
        $texto .= "\n\n" . sprintf(__("Objeto: %1\$s (%2\$s)\nDe %3\$s a %4\$s", 'gestao-coletiva'), $reserva->nome, $reserva->codigo,
            mysql2date('d/m/Y H:i', $reserva->inicio), mysql2date('d/m/Y H:i', $reserva->fim))
            . "\n" . GC_Recursos::url('gc-recursos-reservas', array('reserva' => $reserva->id));
        foreach (array_unique(array_filter($emails)) as $email) {
            wp_mail($email, preg_replace('/\s+/u', ' ', $assunto . ': ' . $reserva->nome), $texto);
        }
    }
}
