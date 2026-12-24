<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Patrimônio: espaços, equipamentos e materiais do coletivo e de cada instância.
 *
 * O valor e a quantidade só mudam por movimentos (gc_recurso_movimentos). A soma deles até um dia é o
 * patrimônio naquele dia, e é dela que saem os relatórios.
 */
class GC_Recurso {
    
    /** Dono 0 é o coletivo; os outros são instâncias do Quilombo Lab */
    const COLETIVO = 0;
    
    /** Responsabilidades, e papéis, que cuidam de patrimônio no modelo organizativo */
    const RESPONSABILIDADES = array('gestao', 'documentacao', 'operacao');
    
    /** Tipos de instância com patrimônio próprio */
    const INSTANCIAS = array('circulo', 'nucleo');
    
    private static $responsaveis = array();
    
    // ==================== Vocabulário ====================
    
    public static function naturezas() {
        return array(
            'espaco' => __('Espaço', 'gestao-coletiva'),
            'equipamento' => __('Equipamento', 'gestao-coletiva'),
            'material' => __('Material', 'gestao-coletiva')
        );
    }
    
    /** Parâmetros próprios de cada natureza: chave => [nome, tipo do campo] */
    public static function parametros($natureza) {
        $parametros = array(
            'espaco' => array(
                'endereco' => array(__('Endereço', 'gestao-coletiva'), 'text'),
                'area' => array(__('Área (m²)', 'gestao-coletiva'), 'number'),
                'capacidade' => array(__('Capacidade (pessoas)', 'gestao-coletiva'), 'number'),
                'funcionamento' => array(__('Dias e horários de uso', 'gestao-coletiva'), 'text'),
                'acessibilidade' => array(__('Acessibilidade', 'gestao-coletiva'), 'text'),
                'infraestrutura' => array(__('Infraestrutura (água, energia, internet, mobiliário)', 'gestao-coletiva'), 'textarea'),
                'regras' => array(__('Combinados de uso', 'gestao-coletiva'), 'textarea')
            ),
            'equipamento' => array(
                'marca' => array(__('Marca', 'gestao-coletiva'), 'text'),
                'modelo' => array(__('Modelo', 'gestao-coletiva'), 'text'),
                'serie' => array(__('Número de série', 'gestao-coletiva'), 'text'),
                'energia' => array(__('Tensão e potência', 'gestao-coletiva'), 'text'),
                'dimensoes' => array(__('Dimensões e peso', 'gestao-coletiva'), 'text'),
                'garantia' => array(__('Garantia até', 'gestao-coletiva'), 'date'),
                'acessorios' => array(__('Acessórios que acompanham', 'gestao-coletiva'), 'textarea'),
                'regras' => array(__('Cuidados e segurança no uso', 'gestao-coletiva'), 'textarea')
            ),
            'material' => array(
                'composicao' => array(__('Tipo ou composição', 'gestao-coletiva'), 'text'),
                'tamanho' => array(__('Tamanho ou medida', 'gestao-coletiva'), 'text'),
                'validade' => array(__('Validade', 'gestao-coletiva'), 'date'),
                'minimo' => array(__('Avisar quando restar menos que', 'gestao-coletiva'), 'number'),
                'armazenamento' => array(__('Como guardar', 'gestao-coletiva'), 'textarea')
            )
        );
        return apply_filters('gc_recurso_parametros', $parametros[$natureza] ?? array(), $natureza);
    }
    
    public static function condicoes() {
        return array(
            'novo' => __('Novo', 'gestao-coletiva'),
            'bom' => __('Bom', 'gestao-coletiva'),
            'regular' => __('Regular', 'gestao-coletiva'),
            'conserto' => __('Precisa de conserto', 'gestao-coletiva'),
            'inservivel' => __('Sem condição de uso', 'gestao-coletiva')
        );
    }
    
    public static function estados() {
        return array(
            'ativo' => __('Disponível para uso', 'gestao-coletiva'),
            'manutencao' => __('Em manutenção', 'gestao-coletiva'),
            'baixado' => __('Baixado', 'gestao-coletiva')
        );
    }
    
    public static function aquisicoes() {
        return array(
            'compra' => __('Compra', 'gestao-coletiva'),
            'doacao' => __('Doação', 'gestao-coletiva'),
            'producao' => __('Produção própria', 'gestao-coletiva'),
            'cessao' => __('Cessão ou comodato', 'gestao-coletiva'),
            'outra' => __('Outra', 'gestao-coletiva')
        );
    }
    
    public static function baixas() {
        return array(
            'desgaste' => __('Quebra ou desgaste', 'gestao-coletiva'),
            'perda' => __('Perda ou furto', 'gestao-coletiva'),
            'doacao' => __('Doação', 'gestao-coletiva'),
            'venda' => __('Venda', 'gestao-coletiva'),
            'consumo' => __('Consumido', 'gestao-coletiva'),
            'erro' => __('Cadastro indevido', 'gestao-coletiva')
        );
    }
    
    /** Como se conta o custo de uso */
    public static function bases() {
        return array(
            'uso' => __('por reserva', 'gestao-coletiva'),
            'hora' => __('por hora', 'gestao-coletiva'),
            'dia' => __('por dia', 'gestao-coletiva'),
            'unidade' => __('por unidade', 'gestao-coletiva')
        );
    }
    
    public static function movimentos() {
        return array(
            'entrada' => __('Entrada', 'gestao-coletiva'),
            'ajuste' => __('Ajuste de quantidade', 'gestao-coletiva'),
            'reavaliacao' => __('Reavaliação', 'gestao-coletiva'),
            'consumo' => __('Consumo', 'gestao-coletiva'),
            'transferencia' => __('Transferência', 'gestao-coletiva'),
            'manutencao' => __('Manutenção', 'gestao-coletiva'),
            'baixa' => __('Baixa', 'gestao-coletiva')
        );
    }
    
    public static function quantidade($valor, $unidade = '') {
        $texto = rtrim(rtrim(number_format((float) $valor, 3, ',', '.'), '0'), ',');
        return $unidade !== '' && $unidade !== null ? $texto . ' ' . $unidade : $texto;
    }
    
    // ==================== De quem é, e quem cuida ====================
    
    private static function tem_lab() {
        return class_exists('QL_Responsibility_System') && method_exists('QL_Responsibility_System', 'get_people');
    }
    
    /** Donos possíveis: id => nome, com o coletivo primeiro */
    public static function donos() {
        $donos = array(self::COLETIVO => sprintf(__('Coletivo (%s)', 'gestao-coletiva'), wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)));
        if (self::tem_lab()) {
            foreach (QL_Responsibility_System::get_assignable_instances() as $instancia) {
                if (in_array($instancia->type, self::INSTANCIAS, true)) {
                    $donos[(int) $instancia->id] = QL_Instances::INSTANCE_TYPES[$instancia->type]['label'] . ': ' . $instancia->name;
                }
            }
        }
        return $donos;
    }
    
    public static function nome_do_dono($dono_id) {
        global $wpdb;
        $donos = self::donos();
        if (isset($donos[$dono_id])) {
            return $donos[$dono_id];
        }
        $nome = self::tem_lab() ? $wpdb->get_var($wpdb->prepare("SELECT name FROM {$wpdb->prefix}ql_instances WHERE id = %d", $dono_id)) : '';
        return sprintf(__('%s (instância encerrada)', 'gestao-coletiva'), $nome ?: "#$dono_id");
    }
    
    /** Projeto do Laboratório a que o dono pertence; 0 se nenhum */
    private static function projeto_do_dono($dono_id) {
        global $wpdb;
        return $dono_id && self::tem_lab()
            ? (int) $wpdb->get_var($wpdb->prepare("SELECT project_id FROM {$wpdb->prefix}ql_instances WHERE id = %d", $dono_id)) : 0;
    }
    
    /** Fundo que paga as despesas do patrimônio: o do projeto da instância ou, sem ele, o do coletivo */
    public static function fundo_do_dono($dono_id) {
        return self::fundo_do_projeto(self::projeto_do_dono($dono_id));
    }
    
    public static function fundo_do_projeto($ql_project_id) {
        global $wpdb;
        $fundo = $ql_project_id ? $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}gc_projetos WHERE ql_project_id = %d", $ql_project_id)) : 0;
        return (int) ($fundo ?: get_option('gc_projeto_padrao_id', 1));
    }
    
    /** Donos cujo patrimônio aparece nos relatórios de um fundo */
    public static function donos_do_fundo($fundo) {
        $donos = GC_Projeto::is_coletivo($fundo->id) || GC_Projeto::is_default_project($fundo->id) ? array(self::COLETIVO) : array();
        foreach (array_keys(self::donos()) as $dono_id) {
            if ($dono_id && !empty($fundo->ql_project_id) && self::projeto_do_dono($dono_id) === (int) $fundo->ql_project_id) {
                $donos[] = $dono_id;
            }
        }
        return $donos;
    }
    
    /**
     * Quem cuida do patrimônio do dono, e por isso cadastra, aprova reservas, entrega e recebe.
     *
     * De uma instância: as pessoas dela com papel de Gestão, Documentação ou Operação.
     * Do coletivo: quem exerce uma dessas responsabilidades pelas instâncias que as assumiram.
     * Nos dois casos, também quem ainda responde inicialmente por elas.
     * @return array user_id => objeto com user_id, name, email e roles
     */
    public static function responsaveis($dono_id) {
        $dono_id = (int) $dono_id;
        if (isset(self::$responsaveis[$dono_id])) {
            return self::$responsaveis[$dono_id];
        }
        
        $lista = array();
        if (!self::tem_lab()) {
            foreach ($dono_id ? array() : GC_Projeto::get_members((int) get_option('gc_projeto_padrao_id', 1)) as $membro) {
                $pessoa = in_array($membro->role, array('admin', 'gestor'), true) ? get_userdata($membro->usuario_id) : null;
                if ($pessoa) {
                    $lista[$pessoa->ID] = (object) array('user_id' => $pessoa->ID, 'name' => $pessoa->display_name, 'email' => $pessoa->user_email, 'roles' => array('gestao'));
                }
            }
        } else {
            // [instância, papéis que valem nela]
            $origens = $dono_id ? array(array($dono_id, self::RESPONSABILIDADES)) : array();
            foreach ($dono_id ? array() : QL_Responsibility_System::get_active() as $item) {
                if (in_array($item->responsibility_key, self::RESPONSABILIDADES, true)) {
                    $origens[] = array((int) $item->assignee_id, array($item->responsibility_key));
                }
            }
            foreach ($origens as $origem) {
                foreach (QL_Responsibility_System::get_people($origem[0]) as $id => $pessoa) {
                    $papeis = array_intersect($pessoa->roles, $origem[1]);
                    if ($papeis) {
                        $pessoa->roles = array_values(array_unique(array_merge($papeis, isset($lista[$id]) ? $lista[$id]->roles : array())));
                        $lista[$id] = $pessoa;
                    }
                }
            }
            $lista = self::somar_iniciais($lista, $dono_id);
        }
        return self::$responsaveis[$dono_id] = $lista;
    }
    
    /**
     * Enquanto nenhuma instância assume uma responsabilidade, ela é de quem criou o projeto ou, no coletivo, da administração.
     * No patrimônio de uma instância, essa pessoa conta se participar dela.
     */
    private static function somar_iniciais($lista, $dono_id) {
        if (!method_exists('QL_Responsibility_System', 'get_initial_people')) {
            return $lista;
        }
        $projeto_id = self::projeto_do_dono($dono_id);
        $papeis = array_intersect(QL_Responsibility_System::get_initial_keys($projeto_id), self::RESPONSABILIDADES);
        $participantes = $dono_id && $papeis ? QL_Responsibility_System::get_people($dono_id) : array();
        foreach ($papeis ? QL_Responsibility_System::get_initial_people($projeto_id) : array() as $id => $pessoa) {
            if (!$dono_id || isset($participantes[$id])) {
                $pessoa->roles = array_values(array_unique(array_merge($papeis, isset($lista[$id]) ? $lista[$id]->roles : array())));
                $lista[$id] = $pessoa;
            }
        }
        return $lista;
    }
    
    /** Depois de mudar papéis ou responsabilidades na mesma execução */
    public static function esquecer_responsaveis() {
        self::$responsaveis = array();
    }
    
    /** Cadastrar e movimentar. A administração do site também pode; só aprova reservas se responder pelo patrimônio */
    public static function pode_cuidar($dono_id, $user_id = null) {
        $user_id = $user_id === null ? get_current_user_id() : (int) $user_id;
        return $user_id && (user_can($user_id, 'manage_options') || isset(self::responsaveis($dono_id)[$user_id]));
    }
    
    /** O patrimônio é visto por quem tem conta; os valores e relatórios de uma instância, por quem participa dela ou do projeto */
    public static function pode_ver_valor($dono_id) {
        if (!is_user_logged_in()) {
            return false;
        }
        if (!$dono_id || self::pode_cuidar($dono_id)) {
            return true;
        }
        return self::tem_lab() && (isset(QL_Responsibility_System::get_people($dono_id)[get_current_user_id()])
            || (($projeto = self::projeto_do_dono($dono_id)) && QL_Project::current_user_is_member($projeto)));
    }
    
    // ==================== Leitura ====================
    
    public static function obter($id) {
        global $wpdb;
        return self::preparar($wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gc_recursos WHERE id = %d", $id)));
    }
    
    public static function obter_por_codigo($codigo) {
        global $wpdb;
        return self::preparar($wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gc_recursos WHERE codigo = %s", strtoupper(trim($codigo)))));
    }
    
    private static function preparar($recurso) {
        if ($recurso) {
            $recurso->id = (int) $recurso->id;
            $recurso->dono_id = (int) $recurso->dono_id;
            $recurso->parametros = json_decode((string) $recurso->parametros, true) ?: array();
        }
        return $recurso;
    }
    
    /** @param array $filtros dono, natureza, estado (vazio: os não baixados; 'todos'), busca, emprestavel, ids, limite */
    public static function listar($filtros = array()) {
        global $wpdb;
        
        $onde = array('1 = 1');
        if (isset($filtros['dono']) && $filtros['dono'] !== '') {
            $onde[] = 'dono_id = ' . (int) $filtros['dono'];
        }
        if (isset(self::naturezas()[$filtros['natureza'] ?? ''])) {
            $onde[] = $wpdb->prepare('natureza = %s', $filtros['natureza']);
        }
        $estado = $filtros['estado'] ?? '';
        if (isset(self::estados()[$estado])) {
            $onde[] = $wpdb->prepare('estado = %s', $estado);
        } elseif ($estado !== 'todos') {
            $onde[] = "estado <> 'baixado'";
        }
        if (!empty($filtros['emprestavel'])) {
            $onde[] = 'emprestavel = 1';
        }
        if (isset($filtros['ids'])) {
            $onde[] = 'id IN (' . implode(',', array_map('intval', $filtros['ids']) ?: array(0)) . ')';
        }
        if (trim((string) ($filtros['busca'] ?? '')) !== '') {
            $busca = '%' . $wpdb->esc_like(trim($filtros['busca'])) . '%';
            $onde[] = $wpdb->prepare('(codigo LIKE %s OR nome LIKE %s OR categoria LIKE %s OR descricao_curta LIKE %s OR localizacao LIKE %s)', $busca, $busca, $busca, $busca, $busca);
        }
        return array_map(array(__CLASS__, 'preparar'), $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}gc_recursos WHERE " . implode(' AND ', $onde) . ' ORDER BY nome, id LIMIT ' . (int) ($filtros['limite'] ?? 500)
        ));
    }
    
    public static function historico($recurso_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT m.*, u.display_name AS pessoa FROM {$wpdb->prefix}gc_recurso_movimentos m
             LEFT JOIN {$wpdb->users} u ON u.ID = m.usuario_id WHERE m.recurso_id = %d ORDER BY m.data DESC, m.id DESC",
            $recurso_id
        ));
    }
    
    // ==================== Cadastro ====================
    
    /** @return array|WP_Error Campos prontos para gravar */
    private static function ler_dados($dados, $natureza) {
        $texto = function($chave, $limite = 255) use ($dados) {
            return mb_substr(sanitize_text_field($dados[$chave] ?? ''), 0, $limite);
        };
        $campos = array(
            'nome' => $texto('nome', 200),
            'descricao_curta' => $texto('descricao_curta'),
            'descricao_detalhada' => sanitize_textarea_field($dados['descricao_detalhada'] ?? ''),
            'categoria' => $texto('categoria', 100),
            'localizacao' => $texto('localizacao'),
            'condicao' => sanitize_key($dados['condicao'] ?? 'bom'),
            'unidade' => $natureza === 'material' ? $texto('unidade', 30) : '',
            'quantidade' => $natureza === 'material' ? round((float) ($dados['quantidade'] ?? 0), 3) : 1,
            'valor_unitario' => round((float) ($dados['valor_unitario'] ?? -1), 2),
            'aquisicao_forma' => sanitize_key($dados['aquisicao_forma'] ?? ''),
            'aquisicao_data' => $texto('aquisicao_data', 10) ?: null,
            'emprestavel' => empty($dados['emprestavel']) ? 0 : 1,
            'custo_uso' => round((float) ($dados['custo_uso'] ?? 0), 2),
            'custo_base' => sanitize_key($dados['custo_base'] ?? 'uso')
        );
        
        if ($campos['nome'] === '' || $campos['descricao_curta'] === '') {
            return new WP_Error('no_name', __('Informe o nome e a descrição resumida', 'gestao-coletiva'));
        }
        if (!isset($dados['valor_unitario']) || $dados['valor_unitario'] === '' || $campos['valor_unitario'] < 0 || $campos['valor_unitario'] > 999999999) {
            return new WP_Error('no_value', __('Informe o valor estimado', 'gestao-coletiva'));
        }
        if ($campos['quantidade'] < 0 || $campos['quantidade'] > 99999999) {
            return new WP_Error('invalid_quantity', __('Quantidade inválida', 'gestao-coletiva'));
        }
        if (!isset(self::condicoes()[$campos['condicao']]) || !isset(self::bases()[$campos['custo_base']]) || $campos['custo_uso'] < 0) {
            return new WP_Error('invalid_data', __('Confira a condição e o custo de uso', 'gestao-coletiva'));
        }
        if ($campos['aquisicao_forma'] !== '' && !isset(self::aquisicoes()[$campos['aquisicao_forma']])) {
            return new WP_Error('invalid_data', __('Forma de aquisição inválida', 'gestao-coletiva'));
        }
        if ($campos['aquisicao_data'] && (!self::data_valida($campos['aquisicao_data']) || $campos['aquisicao_data'] > current_time('Y-m-d'))) {
            return new WP_Error('invalid_date', __('Data de aquisição inválida', 'gestao-coletiva'));
        }
        
        $parametros = array();
        $recebidos = isset($dados['parametros'][$natureza]) && is_array($dados['parametros'][$natureza]) ? $dados['parametros'][$natureza] : array();
        foreach (self::parametros($natureza) as $chave => $parametro) {
            $valor = isset($recebidos[$chave]) && is_scalar($recebidos[$chave]) ? sanitize_textarea_field($recebidos[$chave]) : '';
            if ($valor === '') {
                continue;
            }
            if (($parametro[1] === 'date' && !self::data_valida($valor)) || ($parametro[1] === 'number' && (!is_numeric($valor) || $valor < 0))) {
                return new WP_Error('invalid_parameter', sprintf(__('Valor inválido em "%s"', 'gestao-coletiva'), $parametro[0]));
            }
            $parametros[$chave] = $valor;
        }
        $outros = sanitize_textarea_field($dados['outros_parametros'] ?? '');
        if ($outros !== '') {
            $parametros['outros'] = $outros;
        }
        $campos['parametros'] = wp_json_encode($parametros, JSON_UNESCAPED_UNICODE);
        return $campos;
    }
    
    private static function data_valida($texto) {
        $data = DateTime::createFromFormat('!Y-m-d', $texto);
        return $data && $data->format('Y-m-d') === $texto;
    }
    
    /**
     * Cadastrar. Várias unidades iguais de um equipamento ou espaço viram vários objetos, cada um com o próprio código
     * @return int[]|WP_Error Os objetos criados
     */
    public static function criar($dados) {
        global $wpdb;
        
        $dono_id = (int) ($dados['dono_id'] ?? -1);
        $natureza = sanitize_key($dados['natureza'] ?? '');
        if (!isset(self::donos()[$dono_id]) || !isset(self::naturezas()[$natureza])) {
            return new WP_Error('invalid_data', __('Escolha de quem é o objeto e a natureza dele', 'gestao-coletiva'));
        }
        if (!self::pode_cuidar($dono_id)) {
            return new WP_Error('permission_denied', __('Você não cuida do patrimônio dessa instância', 'gestao-coletiva'));
        }
        $campos = self::ler_dados($dados, $natureza);
        if (is_wp_error($campos)) {
            return $campos;
        }
        if ($natureza === 'material' && $campos['quantidade'] <= 0) {
            return new WP_Error('invalid_quantity', __('Informe a quantidade do material', 'gestao-coletiva'));
        }
        
        $copias = $natureza === 'material' ? 1 : min(100, max(1, (int) ($dados['copias'] ?? 1)));
        $ids = array();
        for ($i = 0; $i < $copias; $i++) {
            if (!$wpdb->insert($wpdb->prefix . 'gc_recursos', $campos + array(
                'natureza' => $natureza, 'dono_id' => $dono_id, 'estado' => 'ativo',
                'criado_por' => get_current_user_id(), 'criado_em' => current_time('mysql')
            ))) {
                return new WP_Error('db_error', __('Erro ao gravar o objeto', 'gestao-coletiva'));
            }
            $id = (int) $wpdb->insert_id;
            // O código não muda mais, nem quando o objeto troca de dono
            $codigo = sanitize_key(apply_filters('gc_recurso_prefixo', 'PAT')) . '-' . str_pad($id, 5, '0', STR_PAD_LEFT);
            $wpdb->update($wpdb->prefix . 'gc_recursos', array('codigo' => strtoupper($codigo)), array('id' => $id));
            self::movimentar($id, 'entrada', $dono_id, $campos['quantidade'], $campos['quantidade'] * $campos['valor_unitario'],
                self::aquisicoes()[$campos['aquisicao_forma']] ?? '');
            $ids[] = $id;
        }
        return $ids;
    }
    
    /** @return true|WP_Error A natureza, o código e o dono não mudam aqui */
    public static function atualizar($id, $dados) {
        global $wpdb;
        
        $recurso = self::para_cuidar($id);
        if (is_wp_error($recurso)) {
            return $recurso;
        }
        $campos = self::ler_dados($dados, $recurso->natureza);
        if (is_wp_error($campos)) {
            return $campos;
        }
        
        $motivo = sanitize_text_field($dados['motivo'] ?? '');
        $diferenca = round($campos['quantidade'] - $recurso->quantidade, 3);
        $mudou_valor = abs($campos['valor_unitario'] - $recurso->valor_unitario) >= 0.005;
        if (($diferenca != 0 || $mudou_valor) && $motivo === '') {
            return new WP_Error('no_reason', __('Informe o motivo da mudança de valor ou de quantidade', 'gestao-coletiva'));
        }
        if ($diferenca < 0 && $campos['quantidade'] < GC_Reserva::pico($recurso, current_time('mysql'), '9999-12-31 00:00:00')) {
            return new WP_Error('reserved', __('Há reservas aprovadas para uma quantidade maior que essa', 'gestao-coletiva'));
        }
        
        if ($wpdb->update($wpdb->prefix . 'gc_recursos', $campos, array('id' => $recurso->id)) === false) {
            return new WP_Error('db_error', __('Erro ao gravar o objeto', 'gestao-coletiva'));
        }
        if ($diferenca != 0) {
            self::movimentar($recurso->id, 'ajuste', $recurso->dono_id, $diferenca, $diferenca * $recurso->valor_unitario, $motivo);
        }
        if ($mudou_valor) {
            self::movimentar($recurso->id, 'reavaliacao', $recurso->dono_id, 0, $campos['quantidade'] * ($campos['valor_unitario'] - $recurso->valor_unitario), $motivo);
        }
        return true;
    }
    
    /** @return object|WP_Error O objeto, se a pessoa cuida dele e ele não foi baixado */
    private static function para_cuidar($id) {
        $recurso = self::obter($id);
        if (!$recurso || $recurso->estado === 'baixado') {
            return new WP_Error('not_found', __('Objeto não encontrado ou já baixado', 'gestao-coletiva'));
        }
        return self::pode_cuidar($recurso->dono_id) ? $recurso
            : new WP_Error('permission_denied', __('Você não cuida do patrimônio dessa instância', 'gestao-coletiva'));
    }
    
    private static function movimentar($id, $tipo, $dono_id, $quantidade, $valor, $descricao) {
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'gc_recurso_movimentos', array(
            'recurso_id' => $id, 'tipo' => $tipo, 'dono_id' => $dono_id, 'data' => current_time('mysql'),
            'quantidade' => $quantidade, 'valor' => round($valor, 2), 'descricao' => $descricao, 'usuario_id' => get_current_user_id()
        ));
    }
    
    // ==================== Movimentação ====================
    
    public static function transferir($id, $dono_id, $motivo) {
        global $wpdb;
        
        $recurso = self::para_cuidar($id);
        if (is_wp_error($recurso)) {
            return $recurso;
        }
        $dono_id = (int) $dono_id;
        $motivo = sanitize_text_field($motivo);
        if (!isset(self::donos()[$dono_id]) || $dono_id === $recurso->dono_id || $motivo === '') {
            return new WP_Error('invalid_data', __('Escolha para quem vai o objeto e informe o motivo', 'gestao-coletiva'));
        }
        if (GC_Reserva::abertas($recurso->id)) {
            return new WP_Error('reserved', __('Há reservas pedidas, aprovadas ou em uso. Conclua ou cancele antes de transferir', 'gestao-coletiva'));
        }
        
        $wpdb->update($wpdb->prefix . 'gc_recursos', array('dono_id' => $dono_id), array('id' => $recurso->id));
        $valor = $recurso->quantidade * $recurso->valor_unitario;
        self::movimentar($recurso->id, 'transferencia', $recurso->dono_id, -$recurso->quantidade, -$valor,
            sprintf(__('Para %1$s. %2$s', 'gestao-coletiva'), self::nome_do_dono($dono_id), $motivo));
        self::movimentar($recurso->id, 'transferencia', $dono_id, $recurso->quantidade, $valor,
            sprintf(__('De %1$s. %2$s', 'gestao-coletiva'), self::nome_do_dono($recurso->dono_id), $motivo));
        return true;
    }
    
    public static function dar_baixa($id, $causa, $motivo) {
        global $wpdb;
        
        $recurso = self::para_cuidar($id);
        if (is_wp_error($recurso)) {
            return $recurso;
        }
        $motivo = sanitize_text_field($motivo);
        if (!isset(self::baixas()[$causa]) || $motivo === '') {
            return new WP_Error('invalid_data', __('Informe a causa da baixa e o que aconteceu', 'gestao-coletiva'));
        }
        if (GC_Reserva::abertas($recurso->id)) {
            return new WP_Error('reserved', __('Há reservas pedidas, aprovadas ou em uso. Conclua ou cancele antes da baixa', 'gestao-coletiva'));
        }
        
        $wpdb->update($wpdb->prefix . 'gc_recursos', array('estado' => 'baixado', 'emprestavel' => 0), array('id' => $recurso->id));
        self::movimentar($recurso->id, 'baixa', $recurso->dono_id, -$recurso->quantidade, -$recurso->quantidade * $recurso->valor_unitario,
            self::baixas()[$causa] . '. ' . $motivo);
        return true;
    }
    
    /** Entrar em manutenção ou voltar dela */
    public static function mudar_manutencao($id, $motivo) {
        global $wpdb;
        
        $recurso = self::para_cuidar($id);
        if (is_wp_error($recurso)) {
            return $recurso;
        }
        $motivo = sanitize_text_field($motivo);
        if ($motivo === '') {
            return new WP_Error('no_reason', __('Descreva a manutenção', 'gestao-coletiva'));
        }
        $entrar = $recurso->estado !== 'manutencao';
        $wpdb->update($wpdb->prefix . 'gc_recursos', array('estado' => $entrar ? 'manutencao' : 'ativo')
            + ($entrar ? array() : array('condicao' => 'bom')), array('id' => $recurso->id));
        self::movimentar($recurso->id, 'manutencao', $recurso->dono_id, 0, 0, ($entrar ? __('Início', 'gestao-coletiva') : __('Fim', 'gestao-coletiva')) . '. ' . $motivo);
        return true;
    }
    
    /** O que voltou de uma reserva: a condição e, nos materiais, o que foi consumido. Quem chama já conferiu a permissão */
    public static function receber($recurso, $condicao, $consumido, $descricao) {
        global $wpdb;
        $campos = array('condicao' => $condicao);
        if (in_array($condicao, array('conserto', 'inservivel'), true)) {
            $campos['estado'] = 'manutencao';
        }
        if ($consumido > 0) {
            $campos['quantidade'] = max(0, $recurso->quantidade - $consumido);
            self::movimentar($recurso->id, 'consumo', $recurso->dono_id, -$consumido, -$consumido * $recurso->valor_unitario, $descricao);
        }
        $wpdb->update($wpdb->prefix . 'gc_recursos', $campos, array('id' => $recurso->id));
        if (isset($campos['estado']) && $recurso->estado !== 'manutencao') {
            self::movimentar($recurso->id, 'manutencao', $recurso->dono_id, 0, 0, sprintf(__('Início. Voltou de uma reserva: %s', 'gestao-coletiva'), self::condicoes()[$condicao]));
        }
    }
    
    // ==================== Finanças ====================
    
    public static function tipos_de_custo() {
        return array(
            'aquisicao' => __('Aquisição', 'gestao-coletiva'),
            'manutencao' => __('Manutenção', 'gestao-coletiva'),
            'uso' => __('Uso', 'gestao-coletiva')
        );
    }
    
    /** Ligar uma despesa: uma que já existe, pelo número, ou uma nova, que nasce prevista */
    public static function registrar_custo($id, $dados) {
        global $wpdb;
        
        $recurso = self::para_cuidar($id);
        if (is_wp_error($recurso)) {
            return $recurso;
        }
        $tipo = sanitize_key($dados['tipo_custo'] ?? '');
        if (!in_array($tipo, array('aquisicao', 'manutencao'), true)) {
            return new WP_Error('invalid_data', __('Escolha entre aquisição e manutenção', 'gestao-coletiva'));
        }
        
        $numero = sanitize_text_field($dados['numero'] ?? '');
        if ($numero !== '') {
            $lancamento = $wpdb->get_row($wpdb->prepare("SELECT id, projeto_id, tipo FROM {$wpdb->prefix}gc_lancamentos WHERE numero_unico = %s", $numero));
            if (!$lancamento || $lancamento->tipo !== 'despesa' || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
                return new WP_Error('not_found', __('Despesa não encontrada com esse número', 'gestao-coletiva'));
            }
            return self::ligar_custo($recurso->id, $tipo, (int) $lancamento->id);
        }
        
        $descricao = sanitize_text_field($dados['descricao'] ?? '');
        return self::lancar_despesa($recurso, $tipo, (float) ($dados['valor'] ?? 0), self::fundo_do_dono($recurso->dono_id),
            self::tipos_de_custo()[$tipo] . ': ' . $recurso->nome . ($descricao !== '' ? ' (' . $descricao . ')' : ''), sanitize_text_field($dados['data'] ?? ''), null, true);
    }
    
    /** @return int|WP_Error O lançamento */
    public static function lancar_despesa($recurso, $tipo, $valor, $fundo_id, $descricao, $data, $reserva_id = null, $aceita_data_passada = false) {
        $lancamento_id = GC_Lancamento::criar(array(
            'tipo' => 'despesa',
            'projeto_id' => $fundo_id,
            'valor' => round($valor, 2),
            'descricao_curta' => mb_substr($descricao, 0, 255),
            'descricao_detalhada' => sprintf(__('Patrimônio %1$s: %2$s', 'gestao-coletiva'), $recurso->codigo, $recurso->nome),
            'data_prevista' => $data,
            'aceita_data_passada' => $aceita_data_passada
        ));
        return is_wp_error($lancamento_id) ? $lancamento_id : self::ligar_custo($recurso->id, $tipo, (int) $lancamento_id, $reserva_id);
    }
    
    private static function ligar_custo($recurso_id, $tipo, $lancamento_id, $reserva_id = null) {
        global $wpdb;
        $tabela = $wpdb->prefix . 'gc_recurso_custos';
        if ($wpdb->get_var($wpdb->prepare("SELECT 1 FROM $tabela WHERE recurso_id = %d AND lancamento_id = %d", $recurso_id, $lancamento_id))) {
            return new WP_Error('exists', __('Essa despesa já está ligada a este objeto', 'gestao-coletiva'));
        }
        $wpdb->insert($tabela, array(
            'recurso_id' => $recurso_id, 'reserva_id' => $reserva_id, 'tipo' => $tipo, 'lancamento_id' => $lancamento_id,
            'criado_por' => get_current_user_id(), 'criado_em' => current_time('mysql')
        ));
        return $lancamento_id;
    }
    
    /** Despesas ligadas ao patrimônio, só dos fundos que a pessoa pode ver */
    public static function custos($filtros) {
        global $wpdb;
        $onde = array('1 = 1');
        if (isset($filtros['recurso'])) {
            $onde[] = 'c.recurso_id = ' . (int) $filtros['recurso'];
        }
        if (isset($filtros['donos'])) {
            $onde[] = 'r.dono_id IN (' . implode(',', array_map('intval', $filtros['donos']) ?: array(-1)) . ')';
        }
        if (isset($filtros['inicio'])) {
            $onde[] = $wpdb->prepare('l.data_criacao BETWEEN %s AND %s', $filtros['inicio'] . ' 00:00:00', $filtros['fim'] . ' 23:59:59');
        }
        return array_values(array_filter($wpdb->get_results(
            "SELECT c.tipo AS tipo_custo, c.reserva_id, r.codigo, r.nome, l.*
             FROM {$wpdb->prefix}gc_recurso_custos c
             JOIN {$wpdb->prefix}gc_recursos r ON r.id = c.recurso_id
             JOIN {$wpdb->prefix}gc_lancamentos l ON l.id = c.lancamento_id
             WHERE " . implode(' AND ', $onde) . ' ORDER BY l.data_criacao, l.id'
        ), function($custo) {
            return GC_Permissao::pode('ver', $custo->projeto_id);
        }));
    }
}
