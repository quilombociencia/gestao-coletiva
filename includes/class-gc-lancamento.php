<?php

if (!defined('ABSPATH')) {
    exit;
}

class GC_Lancamento {
    
    const RECORRENCIAS = array('unica', 'mensal', 'trimestral', 'anual');
    
    /**
     * Quem pode lançar: receitas, qualquer pessoa, com identificação acima do limite;
     * despesas, quem tem papel para isso no fundo
     */
    public static function verificar_criacao($dados) {
        $projeto_id = GC_Permissao::fundo_do_pedido($dados);
        $tipo = isset($dados['tipo']) ? sanitize_text_field($dados['tipo']) : '';
        $valor = isset($dados['valor']) ? floatval($dados['valor']) : 0;
        
        if (!in_array($tipo, array('receita', 'despesa'), true)) {
            return new WP_Error('invalid_type', 'Tipo de lançamento inválido');
        }
        
        if (!is_finite($valor) || $valor < 0.01) {
            return new WP_Error('invalid_value', 'O valor precisa ser maior que zero');
        }
        
        $texto = self::verificar_textos($dados + array('descricao_curta' => ''));
        if (is_wp_error($texto)) {
            return $texto;
        }
        
        if ($tipo === 'despesa') {
            return GC_Permissao::pode('lancar_despesa', $projeto_id)
                ? true
                : new WP_Error('permission_denied', 'Você não tem permissão para lançar despesas neste fundo');
        }
        
        if (!GC_Permissao::pode('lancar_receita', $projeto_id)) {
            return new WP_Error('permission_denied', 'Este fundo não está aberto a contribuições');
        }
        
        $limite = GC_Permissao::limite_sem_identificacao(GC_Projeto::fundo_da_contribuicao($projeto_id));
        if (!is_user_logged_in() && $valor > $limite) {
            return new WP_Error('identification_required', $limite > 0
                ? sprintf(
                    'Contribuições acima de R$ %s precisam de identificação. Entre na sua conta ou cadastre-se para continuar.',
                    number_format($limite, 2, ',', '.')
                )
                : 'As contribuições a este projeto precisam de identificação. Entre na sua conta ou cadastre-se para continuar.'
            );
        }
        
        if (!apply_filters('gc_pode_criar_lancamento', true, get_current_user_id(), $tipo, $projeto_id)) {
            return new WP_Error('permission_denied', 'Você não tem permissão para criar lançamentos');
        }
        
        return true;
    }
    
    /**
     * Descrição e recorrência, quando vierem nos dados
     */
    private static function verificar_textos($dados) {
        if (isset($dados['descricao_curta']) && trim($dados['descricao_curta']) === '') {
            return new WP_Error('invalid_description', 'Informe a descrição do lançamento');
        }
        
        if (isset($dados['descricao_curta']) && mb_strlen($dados['descricao_curta']) > 255) {
            return new WP_Error('invalid_description', 'A descrição pode ter até 255 caracteres');
        }
        
        if (isset($dados['recorrencia']) && !in_array($dados['recorrencia'], self::RECORRENCIAS, true)) {
            return new WP_Error('invalid_recurrence', 'Recorrência inválida');
        }
        
        return true;
    }
    
    public static function criar($dados) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $permissao = self::verificar_criacao($dados);
        if (is_wp_error($permissao)) {
            return $permissao;
        }
        
        $projeto_id = GC_Permissao::fundo_do_pedido($dados);
        $tipo = sanitize_text_field($dados['tipo']);
        
        // O registro acompanha o dinheiro: sem PIX próprio, a contribuição entra no fundo do coletivo
        $projeto_origem_id = null;
        if ($tipo === 'receita') {
            $fundo_id = GC_Projeto::fundo_da_contribuicao($projeto_id);
            if ($fundo_id !== $projeto_id) {
                $projeto_origem_id = $projeto_id;
                $projeto_id = $fundo_id;
            }
        }
        
        // Sem conta não há como cancelar depois: a contribuição é única
        if (!is_user_logged_in()) {
            $dados['recorrencia'] = 'unica';
        }
        
        $numero_unico = GC_Database::generate_unique_number();
        
        $prazo_efetivacao = intval(GC_Database::get_setting_by_project('prazo_efetivacao_horas', $projeto_id));
        $data_expiracao = GC_Database::daqui_a("+{$prazo_efetivacao} hours");
        $data_criacao = current_time('mysql');
        
        // Pagamento previsto para outro dia: entra na previsão naquela data, e o prazo conta a partir dela
        if (!empty($dados['data_prevista'])) {
            list($data_criacao, $data_expiracao) = self::datas_da_previsao($dados['data_prevista'], $projeto_id);
        }
        
        $recorrencia = isset($dados['recorrencia']) ? sanitize_text_field($dados['recorrencia']) : 'unica';
        $data_proxima_recorrencia = null;
        
        // Calcular próxima recorrência se não for única
        if ($recorrencia !== 'unica') {
            $data_proxima_recorrencia = self::calcular_proxima_recorrencia(current_time('mysql'), $recorrencia);
        }
        
        // Assumir um compromisso inclui aceitar os lembretes
        $precisa_aceite = GC_Compromisso::precisa_aceite($tipo, $recorrencia);
        if ($precisa_aceite && empty($dados['aceita_lembretes'])) {
            return self::erro_sem_aceite();
        }
        
        // Verificar se deve ser forçadamente público (receita acima do limite ou que excede limite mensal)
        $autor_id = get_current_user_id();
        $valor = floatval($dados['valor']);
        $doacao_anonima = false;
        
        // Para receitas, verificar se pode ser anônima
        if ($tipo === 'receita') {
            $doacao_anonima = !$autor_id || isset($dados['doacao_anonima']) && $dados['doacao_anonima'] && gc_pode_doacao_anonima($valor, $autor_id, $projeto_id);
        }
        
        $lancamento = array(
            'numero_unico' => $numero_unico,
            'projeto_id' => $projeto_id,
            'projeto_origem_id' => $projeto_origem_id,
            'tipo' => $tipo,
            'descricao_curta' => sanitize_text_field($dados['descricao_curta']),
            'descricao_detalhada' => sanitize_textarea_field($dados['descricao_detalhada']),
            'valor' => $valor,
            'recorrencia' => $recorrencia,
            'lancamento_pai_id' => isset($dados['lancamento_pai_id']) ? intval($dados['lancamento_pai_id']) : null,
            'data_proxima_recorrencia' => $data_proxima_recorrencia,
            'recorrencia_ativa' => ($recorrencia !== 'unica') ? 1 : 0,
            'lembretes_aceitos_em' => $precisa_aceite ? current_time('mysql') : null,
            'estado' => 'previsto',
            'autor_id' => $autor_id,
            'doacao_anonima' => $doacao_anonima ? 1 : 0,
            'data_criacao' => $data_criacao,
            'data_expiracao' => $data_expiracao,
            'prazo_atual' => $data_expiracao,
            'tipo_prazo' => 'efetivacao',
            'anexos' => isset($dados['anexos']) ? json_encode($dados['anexos']) : null
        );
        
        $result = $wpdb->insert($table_name, $lancamento);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Erro ao criar lançamento');
        }
        
        $id = $wpdb->insert_id;
        if ($precisa_aceite) {
            GC_Compromisso::enviar_confirmacao($id);
        }
        
        return $id;
    }
    
    /**
     * Data do lançamento e fim do prazo para efetivar. Vazia ou passada, vale agora
     */
    private static function datas_da_previsao($data_prevista, $projeto_id) {
        $dia = substr((string) $data_prevista, 0, 10);
        $data = $dia > current_time('Y-m-d') && DateTime::createFromFormat('!Y-m-d', $dia) ? "$dia 12:00:00" : current_time('mysql');
        $prazo = intval(GC_Database::get_setting_by_project('prazo_efetivacao_horas', $projeto_id));
        
        return array($data, (new DateTime($data))->modify("+{$prazo} hours")->format('Y-m-d H:i:s'));
    }
    
    private static function erro_sem_aceite() {
        return new WP_Error('reminders_not_accepted', 'Para assumir uma contribuição recorrente, é preciso concordar em receber os lembretes');
    }
    
    /**
     * Por qual projeto a contribuição ao coletivo chegou, se quem vê a página pode ver esse projeto
     */
    public static function texto_origem($lancamento) {
        if (empty($lancamento->projeto_origem_id) || !GC_Permissao::pode('ver', $lancamento->projeto_origem_id)) {
            return '';
        }
        
        return sprintf(
            __('Contribuição ao coletivo feita pela página de %s.', 'gestao-coletiva'),
            GC_Projeto::get_by_id($lancamento->projeto_origem_id)->nome
        );
    }
    
    public static function obter($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $lancamento = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
        
        if ($lancamento && $lancamento->anexos) {
            $lancamento->anexos = json_decode($lancamento->anexos, true);
        }
        
        return $lancamento;
    }
    
    public static function obter_por_numero($numero_unico) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $lancamento = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE numero_unico = %s",
            $numero_unico
        ));
        
        if ($lancamento && $lancamento->anexos) {
            $lancamento->anexos = json_decode($lancamento->anexos, true);
        }
        
        return $lancamento;
    }
    
    public static function listar($filtros = array()) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        $where = array('1=1');
        $params = array();
        
        if (isset($filtros['tipo'])) {
            $where[] = 'tipo = %s';
            $params[] = $filtros['tipo'];
        }
        
        if (isset($filtros['estado'])) {
            $where[] = 'estado = %s';
            $params[] = $filtros['estado'];
        }
        
        if (isset($filtros['data_inicio']) && isset($filtros['data_fim'])) {
            $where[] = 'data_criacao BETWEEN %s AND %s';
            $params[] = $filtros['data_inicio'];
            $params[] = $filtros['data_fim'];
        }
        
        if (isset($filtros['autor_id'])) {
            $where[] = 'autor_id = %d';
            $params[] = $filtros['autor_id'];
        }
        
        // Procurar pelo nome de alguém não pode revelar as doações anônimas dessa pessoa
        if (!empty($filtros['sem_anonimas'])) {
            $where[] = "(tipo = 'despesa' OR doacao_anonima = 0)";
        }
        
        if (isset($filtros['serie'])) {
            $where[] = '(id = %d OR lancamento_pai_id = %d)';
            $params[] = $filtros['serie'];
            $params[] = $filtros['serie'];
        }
        
        // Filtro por projeto (padrão: projeto padrão para compatibilidade)
        if (isset($filtros['projetos'])) {
            $where[] = 'projeto_id IN (' . (implode(',', array_map('intval', $filtros['projetos'])) ?: '0') . ')';
        } elseif (isset($filtros['projeto_id'])) {
            $where[] = 'projeto_id = %d';
            $params[] = $filtros['projeto_id'];
        } elseif (!isset($filtros['todos_projetos']) || !$filtros['todos_projetos']) {
            // Por padrão, mostrar apenas do projeto padrão (compatibilidade)
            $projeto_padrao = get_option('gc_projeto_padrao_id', 1);
            $where[] = 'projeto_id = %d';
            $params[] = $projeto_padrao;
        }
        
        if (isset($filtros['recorrencia_ativa'])) {
            $where[] = 'recorrencia_ativa = %d';
            $params[] = $filtros['recorrencia_ativa'];
        }
        
        if (isset($filtros['estados_realizados']) && $filtros['estados_realizados']) {
            $where[] = "estado IN ('efetivado', 'confirmado', 'aceito', 'retificado_comunidade')";
        }
        
        $order = isset($filtros['order']) ? $filtros['order'] : 'data_criacao DESC';
        $limit = isset($filtros['limit']) ? intval($filtros['limit']) : null;
        
        $sql = "SELECT * FROM $table_name WHERE " . implode(' AND ', $where) . " ORDER BY $order";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
        }
        
        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }
        
        $lancamentos = $wpdb->get_results($sql);
        
        foreach ($lancamentos as $lancamento) {
            if ($lancamento->anexos) {
                $lancamento->anexos = json_decode($lancamento->anexos, true);
            }
        }
        
        return $lancamentos;
    }
    
    public static function atualizar_estado($id, $novo_estado, $dados_extras = array()) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $update_data = array('estado' => $novo_estado);
        
        switch ($novo_estado) {
            case 'efetivado':
                $update_data['data_efetivacao'] = current_time('mysql');
                break;
                
            case 'em_contestacao':
                $prazo_resposta = intval(GC_Database::get_setting('prazo_resposta_contestacao_horas'));
                $update_data['prazo_atual'] = GC_Database::daqui_a("+{$prazo_resposta} hours");
                $update_data['tipo_prazo'] = 'resposta_contestacao';
                break;
                
            case 'confirmado':
                $prazo_analise = intval(GC_Database::get_setting('prazo_analise_resposta_horas'));
                $update_data['prazo_atual'] = GC_Database::daqui_a("+{$prazo_analise} hours");
                $update_data['tipo_prazo'] = 'analise_resposta';
                break;
                
            case 'em_disputa':
                $prazo_publicacao = intval(GC_Database::get_setting('prazo_publicacao_disputa_horas'));
                $update_data['prazo_atual'] = GC_Database::daqui_a("+{$prazo_publicacao} hours");
                $update_data['tipo_prazo'] = 'publicacao_disputa';
                break;
        }
        
        if (!empty($dados_extras)) {
            $update_data = array_merge($update_data, $dados_extras);
        }
        
        return $wpdb->update(
            $table_name,
            $update_data,
            array('id' => $id)
        );
    }
    
    /**
     * Decisão de uma pessoa sobre um lançamento previsto: efetivar ou cancelar.
     * Quem lançou, ou mudou o valor, não efetiva: precisa ser outra pessoa.
     */
    public static function decidir($id, $novo_estado) {
        global $wpdb;
        
        $lancamento = self::obter($id);
        $user_id = get_current_user_id();
        
        if (!$lancamento || !in_array($novo_estado, array('efetivado', 'cancelado'), true)) {
            return new WP_Error('invalid_state', 'Lançamento ou estado inválido');
        }
        
        if (!GC_Permissao::pode($novo_estado === 'efetivado' ? 'efetivar' : 'administrar', $lancamento->projeto_id)) {
            return new WP_Error('permission_denied', 'Você não tem permissão para isso neste fundo');
        }
        
        if ($novo_estado === 'efetivado' && self::participou_do_lancamento($lancamento, $user_id)) {
            return new WP_Error('same_person', 'Quem lançou ou alterou o valor não pode efetivar. Outra pessoa precisa fazer isso.');
        }
        
        $dados = array('estado' => $novo_estado);
        if ($novo_estado === 'efetivado' && self::falta_comprovante($lancamento)) {
            return new WP_Error('receipt_required', 'Esta despesa não tem comprovante. Edite o lançamento e anexe um antes de efetivar.');
        }
        
        if ($novo_estado === 'efetivado') {
            $dados['data_efetivacao'] = current_time('mysql');
            // Pago antes do dia previsto: o que já aconteceu não fica no futuro
            if ($lancamento->data_criacao > $dados['data_efetivacao']) {
                $dados['data_criacao'] = $dados['data_efetivacao'];
            }
            $dados['efetivado_por'] = $user_id;
        }
        
        // Só muda se ainda estiver previsto, com o valor que a pessoa viu
        $alterados = $wpdb->update(
            $wpdb->prefix . 'gc_lancamentos',
            $dados,
            array('id' => $lancamento->id, 'estado' => 'previsto', 'valor' => $lancamento->valor)
        );
        
        if (!$alterados) {
            return new WP_Error('invalid_state', 'Só um lançamento previsto pode ser efetivado ou cancelado');
        }
        
        if ($novo_estado === 'efetivado') {
            do_action('gc_lancamento_efetivado', (int) $lancamento->id, (array) $lancamento);
        }
        
        return true;
    }
    
    public static function participou_do_lancamento($lancamento, $user_id) {
        global $wpdb;
        
        return (int) $lancamento->autor_id === (int) $user_id || (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}gc_historico_edicoes
             WHERE lancamento_id = %d AND usuario_id = %d AND campo_alterado IN ('valor', 'tipo') LIMIT 1",
            $lancamento->id,
            $user_id
        ));
    }
    
    /**
     * Toda despesa precisa de comprovante. A que o Laboratório prevê ao concluir uma tarefa e as
     * ocorrências de uma série nascem sem ele: ficam previstas até alguém anexar
     */
    public static function falta_comprovante($lancamento) {
        return $lancamento->tipo === 'despesa' && empty($lancamento->anexos);
    }
    
    /**
     * Pode efetivar agora: para mostrar o botão
     */
    public static function pode_efetivar($lancamento) {
        return $lancamento->estado === 'previsto'
            && !self::falta_comprovante($lancamento)
            && GC_Permissao::pode('efetivar', $lancamento->projeto_id)
            && !self::participou_do_lancamento($lancamento, get_current_user_id());
    }
    
    /**
     * Quem lançou (com conta) ou quem administra o fundo
     */
    public static function eh_autor_ou_administra($lancamento, $user_id = null) {
        $user_id = $user_id === null ? get_current_user_id() : (int) $user_id;
        return $user_id && ((int) $lancamento->autor_id === $user_id || GC_Permissao::pode('administrar', $lancamento->projeto_id, $user_id));
    }
    
    /**
     * Comprovantes que a pessoa conectada pode abrir. Os de despesas são parte da prestação de contas;
     * os de receitas trazem nome e banco de quem pagou, e ficam com quem lançou e quem cuida do fundo
     */
    public static function anexos_visiveis($lancamento) {
        $anexos = is_array($lancamento->anexos) ? $lancamento->anexos : array();
        
        if ($lancamento->tipo === 'despesa' || self::eh_autor_ou_administra($lancamento)
            || GC_Permissao::pode('efetivar', $lancamento->projeto_id)) {
            return $anexos;
        }
        
        return array();
    }
    
    /**
     * Nome de quem lançou, como a pessoa conectada pode ver: a doação anônima só mostra
     * o nome a quem doou e a quem administra o fundo
     */
    public static function nome_do_autor($lancamento) {
        if (!gc_deve_mostrar_autoria_publica($lancamento) && (!$lancamento->autor_id || !self::eh_autor_ou_administra($lancamento))) {
            return __('Anônimo', 'gestao-coletiva');
        }
        
        $autor = get_user_by('ID', $lancamento->autor_id);
        return $autor ? $autor->display_name : __('Usuário removido', 'gestao-coletiva');
    }
    
    /**
     * Já existem outros lançamentos na mesma série de recorrência?
     */
    public static function tem_serie($lancamento) {
        global $wpdb;
        
        return $lancamento->lancamento_pai_id || $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}gc_lancamentos WHERE lancamento_pai_id = %d LIMIT 1",
            $lancamento->id
        ));
    }
    
    public static function pode_editar($id, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $lancamento = self::obter($id);
        
        if (!$lancamento) {
            return false;
        }
        
        // Estados irreversíveis - não podem ser editados por ninguém
        $estados_irreversiveis = array(
            'efetivado',                 // Lançamento efetivado
            'contestado',                // Lançamento contestado
            'aceito',                    // Contestação aceita pelo contestante
            'retificado_comunidade',     // Confirmado pela comunidade
            'contestado_comunidade'      // Contestado pela comunidade
        );
        
        if (in_array($lancamento->estado, $estados_irreversiveis)) {
            return false;
        }
        
        // Estados que apenas admins podem editar
        $estados_admin_apenas = array(
            'confirmado', 'em_contestacao', 'em_disputa'
        );
        
        if (in_array($lancamento->estado, $estados_admin_apenas)) {
            return GC_Permissao::pode('administrar', $lancamento->projeto_id, $user_id);
        }
        
        // Estados editáveis por admins e autor
        if (GC_Permissao::pode('administrar', $lancamento->projeto_id, $user_id)) {
            return true;
        }
        
        if (!$user_id || $lancamento->autor_id != $user_id) {
            return false;
        }
        
        // Usuários comuns só podem editar lançamentos previstos
        return in_array($lancamento->estado, array('previsto'));
    }
    
    /**
     * $motivo e $contestacao_id vão para o histórico. Em 'anexos' vem a lista completa,
     * já sem os removidos
     */
    public static function atualizar($id, $dados, $motivo = 'edicao_direta', $contestacao_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Verificar se o lançamento existe
        $lancamento = self::obter($id);
        if (!$lancamento) {
            return new WP_Error('not_found', 'Lançamento não encontrado');
        }
        
        // Verificar permissões
        if (!self::pode_editar($id)) {
            return new WP_Error('permission_denied', 'Você não tem permissão para editar este lançamento');
        }
        
        // Mudar o tipo ou o valor passa pelas mesmas regras de um lançamento novo
        if (isset($dados['tipo']) && $dados['tipo'] !== $lancamento->tipo && (
            !in_array($dados['tipo'], array('receita', 'despesa'), true)
            || !GC_Permissao::pode('lancar_' . $dados['tipo'], $lancamento->projeto_id)
        )) {
            return new WP_Error('permission_denied', 'Você não tem permissão para mudar o tipo deste lançamento');
        }
        
        if (isset($dados['tipo']) && $dados['tipo'] === 'receita' && $lancamento->tipo !== 'receita'
            && GC_Projeto::fundo_da_contribuicao($lancamento->projeto_id) !== (int) $lancamento->projeto_id) {
            return new WP_Error('collective_income', 'Este projeto não tem PIX próprio: registre a contribuição em um lançamento novo, que entra no fundo do coletivo');
        }
        
        if (isset($dados['valor']) && (!is_finite(floatval($dados['valor'])) || floatval($dados['valor']) < 0.01)) {
            return new WP_Error('invalid_value', 'O valor precisa ser maior que zero');
        }
        
        $texto = self::verificar_textos($dados);
        if (is_wp_error($texto)) {
            return $texto;
        }
        
        $muda_recorrencia = isset($dados['recorrencia']) && $dados['recorrencia'] !== $lancamento->recorrencia;
        if ($muda_recorrencia && self::tem_serie($lancamento)) {
            return new WP_Error('series_exists', 'A recorrência não muda depois que a série começou. Cancele a recorrência e crie outro lançamento.');
        }
        
        // O compromisso é de quem contribui: outra pessoa não o assume em seu nome
        $precisa_aceite = $muda_recorrencia && GC_Compromisso::precisa_aceite($dados['tipo'] ?? $lancamento->tipo, $dados['recorrencia']);
        if ($precisa_aceite && (int) $lancamento->autor_id !== get_current_user_id()) {
            return new WP_Error('not_the_donor', 'Só quem contribui pode tornar a contribuição recorrente');
        }
        if ($precisa_aceite && empty($dados['aceita_lembretes'])) {
            return self::erro_sem_aceite();
        }
        
        // Preparar dados para atualização
        $update_data = array();
        
        if (isset($dados['tipo'])) {
            $update_data['tipo'] = sanitize_text_field($dados['tipo']);
        }
        
        if (isset($dados['descricao_curta'])) {
            $update_data['descricao_curta'] = sanitize_text_field($dados['descricao_curta']);
        }
        
        if (isset($dados['descricao_detalhada'])) {
            $update_data['descricao_detalhada'] = sanitize_textarea_field($dados['descricao_detalhada']);
        }
        
        if (isset($dados['valor'])) {
            $update_data['valor'] = floatval($dados['valor']);
        }
        
        if (isset($dados['recorrencia'])) {
            $update_data['recorrencia'] = sanitize_text_field($dados['recorrencia']);
        }
        
        if ($muda_recorrencia) {
            $proxima = self::calcular_proxima_recorrencia($lancamento->data_criacao, $dados['recorrencia']);
            while ($proxima && $proxima <= current_time('mysql')) {
                $proxima = self::calcular_proxima_recorrencia($proxima, $dados['recorrencia']);
            }
            $update_data['recorrencia_ativa'] = $proxima ? 1 : 0;
            $update_data['data_proxima_recorrencia'] = $proxima;
            $update_data['lembretes_aceitos_em'] = $precisa_aceite ? current_time('mysql') : null;
        }
        
        if (isset($dados['doacao_anonima'])) {
            $update_data['doacao_anonima'] = $dados['doacao_anonima'] ? 1 : 0;
        }
        
        if (array_key_exists('data_prevista', $dados) && $lancamento->estado === 'previsto' && !self::tem_serie($lancamento)) {
            list($update_data['data_criacao'], $update_data['data_expiracao']) = self::datas_da_previsao($dados['data_prevista'], $lancamento->projeto_id);
            $update_data['prazo_atual'] = $update_data['data_expiracao'];
        }
        
        if (array_key_exists('anexos', $dados)) {
            $update_data['anexos'] = $dados['anexos'] ? json_encode(array_values($dados['anexos'])) : null;
        }
        
        // Se não há dados para atualizar, retornar erro
        if (empty($update_data)) {
            return new WP_Error('no_data', 'Nenhum dado fornecido para atualização');
        }
        
        $result = $wpdb->update($table_name, $update_data, array('id' => $id));
        
        if ($result === false) {
            return new WP_Error('db_error', 'Erro ao atualizar lançamento no banco de dados');
        }
        
        if ($precisa_aceite) {
            GC_Compromisso::enviar_confirmacao($id);
        }
        
        // Só entra no histórico o que foi gravado
        foreach (array('tipo', 'valor', 'descricao_curta', 'descricao_detalhada') as $campo) {
            if (isset($update_data[$campo]) && $lancamento->$campo != $update_data[$campo]) {
                self::registrar_alteracao($id, $campo, $lancamento->$campo, $update_data[$campo], $motivo, $contestacao_id);
            }
        }
        
        return true;
    }
    
    public static function calcular_saldo_periodo($data_inicio, $data_fim, $incluir_previstos = false, $projeto_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Estados que representam valores efetivamente confirmados/realizados
        $estados = array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade');
        
        if ($incluir_previstos) {
            $estados[] = 'previsto';
        }
        
        $estados_str = "'" . implode("','", $estados) . "'";
        
        // Adicionar filtro por projeto se especificado, senão usa projeto padrão
        $projeto_filter = '';
        $projeto_params = [];
        if ($projeto_id !== null) {
            $projeto_filter = ' AND projeto_id = %d';
            $projeto_params = [$projeto_id];
        } else {
            $projeto_padrao = get_option('gc_projeto_padrao_id', 1);
            $projeto_filter = ' AND projeto_id = %d';
            $projeto_params = [$projeto_padrao];
        }
        
        $receitas = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(valor), 0) FROM $table_name 
             WHERE tipo = 'receita' 
             AND estado IN ($estados_str)
             AND data_criacao BETWEEN %s AND %s" . $projeto_filter,
            array_merge([$data_inicio, $data_fim], $projeto_params)
        ));
        
        $despesas = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(valor), 0) FROM $table_name 
             WHERE tipo = 'despesa' 
             AND estado IN ($estados_str)
             AND data_criacao BETWEEN %s AND %s" . $projeto_filter,
            array_merge([$data_inicio, $data_fim], $projeto_params)
        ));
        
        return array(
            'receitas' => floatval($receitas),
            'despesas' => floatval($despesas),
            'saldo' => floatval($receitas) - floatval($despesas)
        );
    }
    
    public static function gerar_certificado($id) {
        $lancamento = self::obter($id);
        
        // Estados que permitem gerar certificado (valores confirmados/realizados)
        $estados_validos = array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade');
        
        if (!$lancamento || $lancamento->tipo !== 'receita' || !in_array($lancamento->estado, $estados_validos)) {
            return false;
        }
        
        // O certificado pode ser verificado por qualquer pessoa: quem doou como anônimo segue anônimo
        $autor = gc_deve_mostrar_autoria_publica($lancamento) ? get_user_by('ID', $lancamento->autor_id) : null;
        $texto_agradecimento = GC_Database::get_setting('texto_agradecimento_certificado');
        $logo_url = GC_Database::get_setting('logo_url');
        
        $verificacao_url = add_query_arg('verificar_certificado', $lancamento->numero_unico, home_url('/verificar-certificado/'));
        
        $certificado = array(
            'numero_unico' => $lancamento->numero_unico,
            'tipo' => $lancamento->tipo,
            'autor' => $autor
                ? $autor->display_name
                : (gc_deve_mostrar_autoria_publica($lancamento) ? __('Usuário removido', 'gestao-coletiva') : __('Anônimo', 'gestao-coletiva')),
            'descricao_curta' => $lancamento->descricao_curta,
            'descricao_detalhada' => $lancamento->descricao_detalhada,
            'valor' => $lancamento->valor,
            'recorrencia' => $lancamento->recorrencia,
            'recorrencia_ativa' => $lancamento->recorrencia_ativa,
            'data_efetivacao' => $lancamento->data_efetivacao,
            'data_criacao' => $lancamento->data_criacao,
            'texto_agradecimento' => $texto_agradecimento,
            'logo_url' => $logo_url,
            'qr_code_url' => self::qr_code($verificacao_url),
            'verificacao_url' => $verificacao_url,
            'organizacao' => get_bloginfo('name'),
            'site_url' => home_url()
        );
        
        return $certificado;
    }
    
    /**
     * QR Code como imagem SVG embutida, gerada aqui mesmo: nenhum serviço externo recebe o endereço
     */
    private static function qr_code($texto) {
        require_once GC_PLUGIN_PATH . 'includes/lib/class-gc-qrcode.php';
        
        $qr = (new GC_QRcode($texto, 'M'))->getBarcodeArray();
        if (empty($qr['bcode'])) {
            return '';
        }
        
        $caminho = '';
        foreach ($qr['bcode'] as $y => $linha) {
            foreach ($linha as $x => $escuro) {
                if ($escuro) {
                    $caminho .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }
        
        $lado = $qr['num_cols'] + 8;
        return 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="150" viewBox="0 0 ' . $lado . ' ' . $lado . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#fff"/><path d="' . $caminho . '"/></svg>'
        );
    }
    
    public static function processar_vencimentos() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        $agora = current_time('mysql');
        
        $vencidos = $wpdb->get_results($wpdb->prepare(
            "SELECT id, estado, tipo_prazo FROM $table_name 
             WHERE prazo_atual < %s 
             AND estado IN ('previsto', 'em_contestacao', 'confirmado', 'em_disputa')",
            $agora
        ));
        
        foreach ($vencidos as $lancamento) {
            switch ($lancamento->estado) {
                case 'previsto':
                    // O Laboratório mantém a despesa prevista enquanto a tarefa dela existir
                    if (apply_filters('gc_lancamento_expira', true, (int) $lancamento->id)) {
                        self::atualizar_estado($lancamento->id, 'expirado');
                    }
                    break;
                    
                case 'em_contestacao':
                    if ($lancamento->tipo_prazo === 'resposta_contestacao') {
                        self::atualizar_estado($lancamento->id, 'contestado');
                    }
                    break;
                    
                case 'confirmado':
                    if ($lancamento->tipo_prazo === 'analise_resposta') {
                        // Contestação improcedente vencida = aceito
                        // (Lançamento já está em 'confirmado' que indica improcedente)
                        self::atualizar_estado($lancamento->id, 'aceito');
                    }
                    break;
                    
                case 'em_disputa':
                    break;
            }
        }
        
        return count($vencidos);
    }
    
    /**
     * Calcula a próxima data de recorrência
     */
    public static function calcular_proxima_recorrencia($data_base, $tipo_recorrencia) {
        $data = new DateTime($data_base);
        
        switch ($tipo_recorrencia) {
            case 'mensal':
                $data->add(new DateInterval('P1M'));
                break;
            case 'trimestral':
                $data->add(new DateInterval('P3M'));
                break;
            case 'anual':
                $data->add(new DateInterval('P1Y'));
                break;
            default:
                return null;
        }
        
        return $data->format('Y-m-d H:i:s');
    }
    
    /**
     * Processa lançamentos recorrentes que estão na data
     */
    public static function processar_recorrencias() {
        return self::processar_recorrencias_ate_data(current_time('mysql'));
    }
    
    /**
     * Cria as ocorrências vencidas até a data, uma por série e período. Grava no banco:
     * para mostrar o futuro numa página, use projetar_recorrencias
     */
    public static function processar_recorrencias_ate_data($data_limite) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Buscar lançamentos recorrentes que precisam gerar ocorrências até a data limite
        $recorrentes = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name 
             WHERE recorrencia != 'unica' 
             AND recorrencia_ativa = 1 
             AND data_proxima_recorrencia <= %s 
             AND data_proxima_recorrencia IS NOT NULL
             ORDER BY data_proxima_recorrencia ASC",
            $data_limite
        ));
        
        $lancamentos_criados = 0;
        
        foreach ($recorrentes as $lancamento_original) {
            $contador_seguranca = 0;
            $max_iteracoes = 100; // Limite de segurança
            
            // Continuar criando até a data limite ou atingir o máximo
            while ($lancamento_original->data_proxima_recorrencia <= $data_limite && 
                   $contador_seguranca < $max_iteracoes) {
                
                // Verificar se já existe um lançamento para esta data
                $ja_existe = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM $table_name 
                     WHERE lancamento_pai_id = %d 
                     AND DATE(data_criacao) = %s",
                    $lancamento_original->lancamento_pai_id ?: $lancamento_original->id,
                    date('Y-m-d', strtotime($lancamento_original->data_proxima_recorrencia))
                ));
                
                if (!$ja_existe) {
                    // Determinar se este é o lançamento pai ou um filho
                    $lancamento_pai_id = $lancamento_original->lancamento_pai_id ?: $lancamento_original->id;
                    
                    // Criar novo lançamento recorrente
                    $novo_lancamento_id = self::criar_recorrencia($lancamento_original, $lancamento_pai_id);
                    
                    if ($novo_lancamento_id) {
                        $lancamentos_criados++;
                    }
                }
                
                // Calcular próxima recorrência
                $proxima_recorrencia = self::calcular_proxima_recorrencia(
                    $lancamento_original->data_proxima_recorrencia, 
                    $lancamento_original->recorrencia
                );
                
                // Atualizar data para continuar o loop
                $lancamento_original->data_proxima_recorrencia = $proxima_recorrencia;
                $contador_seguranca++;
            }
            
            // Atualizar a data no banco apenas se criamos algum lançamento
            if ($contador_seguranca > 0) {
                $wpdb->update(
                    $table_name,
                    array('data_proxima_recorrencia' => $lancamento_original->data_proxima_recorrencia),
                    array('id' => $lancamento_original->id),
                    array('%s'),
                    array('%d')
                );
            }
        }
        
        return $lancamentos_criados;
    }
    
    /**
     * Ocorrências futuras das doações e despesas recorrentes de um fundo, só para exibir:
     * nada é gravado. As que já existem no banco ficam de fora.
     */
    public static function projetar_recorrencias($data_inicio, $data_fim, $projeto_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $recorrentes = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name
             WHERE projeto_id = %d AND recorrencia != 'unica' AND recorrencia_ativa = 1
             AND data_proxima_recorrencia IS NOT NULL AND data_proxima_recorrencia <= %s
             ORDER BY data_proxima_recorrencia ASC",
            $projeto_id,
            $data_fim
        ));
        
        $vistas = array();
        foreach ($wpdb->get_results($wpdb->prepare(
            "SELECT lancamento_pai_id AS pai, DATE(data_criacao) AS dia FROM $table_name
             WHERE projeto_id = %d AND lancamento_pai_id IS NOT NULL",
            $projeto_id
        )) as $existente) {
            $vistas[$existente->pai . '|' . $existente->dia] = true;
        }
        
        $projetados = array();
        foreach ($recorrentes as $recorrente) {
            $pai = $recorrente->lancamento_pai_id ?: $recorrente->id;
            $data = $recorrente->data_proxima_recorrencia;
            
            for ($i = 0; $data && $data <= $data_fim && $i < 100; $i++) {
                $chave = $pai . '|' . substr($data, 0, 10);
                if (!isset($vistas[$chave]) && $data >= $data_inicio) {
                    $projetado = clone $recorrente;
                    $projetado->id = 0;
                    $projetado->lancamento_pai_id = $pai;
                    $projetado->estado = 'previsto';
                    $projetado->data_criacao = $data;
                    $projetado->data_efetivacao = null;
                    $projetado->anexos = array();
                    $projetados[] = $projetado;
                }
                $vistas[$chave] = true;
                $data = self::calcular_proxima_recorrencia($data, $recorrente->recorrencia);
            }
        }
        
        return $projetados;
    }
    
    /**
     * Cria um novo lançamento baseado em uma recorrência
     */
    private static function criar_recorrencia($lancamento_original, $lancamento_pai_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $numero_unico = GC_Database::generate_unique_number();
        
        $prazo_efetivacao = intval(GC_Database::get_setting('prazo_efetivacao_horas'));
        $data_recorrencia = $lancamento_original->data_proxima_recorrencia;
        $data_expiracao = date('Y-m-d H:i:s', strtotime($data_recorrencia . " +{$prazo_efetivacao} hours"));
        
        // Calcular próxima recorrência para este novo lançamento
        $proxima_recorrencia = self::calcular_proxima_recorrencia($data_recorrencia, $lancamento_original->recorrencia);
        
        $lancamento = array(
            'numero_unico' => $numero_unico,
            'projeto_id' => $lancamento_original->projeto_id,
            'projeto_origem_id' => $lancamento_original->projeto_origem_id,
            'doacao_anonima' => $lancamento_original->doacao_anonima,
            'tipo' => $lancamento_original->tipo,
            'descricao_curta' => $lancamento_original->descricao_curta,
            'descricao_detalhada' => $lancamento_original->descricao_detalhada,
            'valor' => floatval($lancamento_original->valor),
            'recorrencia' => $lancamento_original->recorrencia,
            'lancamento_pai_id' => $lancamento_pai_id,
            'data_proxima_recorrencia' => $proxima_recorrencia,
            'recorrencia_ativa' => 1,
            'estado' => 'previsto',
            'autor_id' => $lancamento_original->autor_id,
            'data_criacao' => $data_recorrencia, // Data da recorrência, não hoje!
            'data_expiracao' => $data_expiracao,
            'prazo_atual' => $data_expiracao,
            'tipo_prazo' => 'efetivacao',
            // O comprovante de um pagamento não vale para o seguinte
            'anexos' => null
        );
        
        $result = $wpdb->insert($table_name, $lancamento);
        
        if ($result === false) {
            return false;
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Cancela a recorrência de um lançamento
     */
    public static function cancelar_recorrencia($lancamento_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Obter o lançamento
        $lancamento = self::obter($lancamento_id);
        if (!$lancamento) {
            return false;
        }
        
        // Determinar ID do lançamento pai
        $lancamento_pai_id = $lancamento->lancamento_pai_id ?: $lancamento->id;
        
        // Cancelar recorrência em toda a série
        $wpdb->update(
            $table_name,
            array(
                'recorrencia_ativa' => 0,
                'data_proxima_recorrencia' => null
            ),
            array('id' => $lancamento_pai_id),
            array('%d', '%s'),
            array('%d')
        );
        
        // Cancelar também nos lançamentos filhos
        $wpdb->update(
            $table_name,
            array(
                'recorrencia_ativa' => 0,
                'data_proxima_recorrencia' => null
            ),
            array('lancamento_pai_id' => $lancamento_pai_id),
            array('%d', '%s'),
            array('%d')
        );
        
        return true;
    }
    
    /**
     * Lista lançamentos de uma série de recorrência
     */
    public static function listar_serie_recorrencia($lancamento_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        $lancamento = self::obter($lancamento_id);
        if (!$lancamento) {
            return array();
        }
        
        $lancamento_pai_id = $lancamento->lancamento_pai_id ?: $lancamento->id;
        
        // Buscar todos os lançamentos da série
        $serie = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name 
             WHERE (id = %d OR lancamento_pai_id = %d)
             ORDER BY data_criacao ASC",
            $lancamento_pai_id,
            $lancamento_pai_id
        ));
        
        return $serie;
    }
    
    /**
     * Registra alteração no histórico de edições
     */
    public static function registrar_alteracao($lancamento_id, $campo, $valor_anterior, $valor_novo, $motivo = 'edicao_direta', $contestacao_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_historico_edicoes';
        
        return $wpdb->insert(
            $table_name,
            array(
                'lancamento_id' => intval($lancamento_id),
                'campo_alterado' => sanitize_text_field($campo),
                'valor_anterior' => $valor_anterior,
                'valor_novo' => $valor_novo,
                'motivo' => sanitize_text_field($motivo),
                'contestacao_id' => $contestacao_id ? intval($contestacao_id) : null,
                'usuario_id' => get_current_user_id(),
                'data_alteracao' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s')
        );
    }
    
    /**
     * Obtém histórico de edições de um lançamento
     */
    public static function obter_historico($lancamento_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_historico_edicoes';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT h.*, u.display_name as usuario_nome, c.tipo as contestacao_tipo
             FROM $table_name h
             LEFT JOIN {$wpdb->users} u ON h.usuario_id = u.ID
             LEFT JOIN {$wpdb->prefix}gc_contestacoes c ON h.contestacao_id = c.id
             WHERE h.lancamento_id = %d
             ORDER BY h.data_alteracao DESC",
            $lancamento_id
        ));
    }
    
    public static function contar_contestacoes($lancamento_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE lancamento_id = %d",
            $lancamento_id
        ));
    }
    
    public static function pode_contestar($lancamento_id) {
        // Só valores já efetivados podem ser contestados: um previsto contestado
        // chegaria a efetivado sem que ninguém o efetivasse
        $lancamento = self::obter($lancamento_id);
        if (!$lancamento || !in_array($lancamento->estado, array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade'), true)
            || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
            return false;
        }
        
        // Verificar se há limite configurado
        $limite = GC_Database::get_setting('limite_contestacoes_por_lancamento');
        
        // Se não há limite configurado, sempre pode contestar
        if (empty($limite)) {
            return true;
        }
        
        // Verificar quantidade atual de contestações
        $quantidade_atual = self::contar_contestacoes($lancamento_id);
        
        return $quantidade_atual < $limite;
    }
}