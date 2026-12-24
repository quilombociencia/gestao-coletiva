<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Permissões por fundo.
 *
 * Toda decisão pergunta "esta pessoa pode fazer isto neste fundo?". Nos fundos ligados
 * a um projeto do Quilombo Lab, quem responde é o Lab, pelos papéis do projeto; nos
 * demais, ou sem o Lab ativo, vale a lista de membros do próprio fundo.
 */
class GC_Permissao {
    
    /** Papéis da lista de membros do fundo que podem cada ação */
    const PAPEIS = array(
        'ver' => array('visualizador', 'colaborador', 'gestor', 'admin'),
        'lancar_despesa' => array('gestor', 'admin'),
        'efetivar' => array('gestor', 'admin'),
        'administrar' => array('admin')
    );
    
    /** Limite usado enquanto nenhum valor for configurado: o mesmo que a tela mostra */
    const LIMITE_PADRAO = 100.0;
    
    const CHAVE_LIMITE = 'valor_maximo_doacao_anonima';
    
    /** 'unico' ou 'projeto' (padrão) */
    const CHAVE_MODO = 'limite_anonimo_modo';
    
    /**
     * Ações: ver, lancar_receita, lancar_despesa, efetivar, administrar
     */
    public static function pode($acao, $fundo_id, $user_id = null) {
        $user_id = $user_id === null ? get_current_user_id() : (int) $user_id;
        $fundo = $fundo_id ? GC_Projeto::get_by_id((int) $fundo_id) : null;
        
        if (!$fundo) {
            return false;
        }
        
        // Contribuir é aberto a qualquer pessoa que possa ver o fundo, se ele estiver ativo
        if ($acao === 'lancar_receita') {
            $recebe = GC_Projeto::get_by_id(GC_Projeto::fundo_da_contribuicao($fundo->id));
            return $fundo->status === 'ativo' && $recebe->status === 'ativo' && self::pode('ver', $fundo->id, $user_id);
        }
        
        if (!isset(self::PAPEIS[$acao])) {
            return false;
        }
        
        if ($acao === 'ver' && $fundo->visibilidade !== 'privado') {
            return true;
        }
        
        if (!$user_id) {
            return false;
        }
        
        if (user_can($user_id, 'manage_options')) {
            return true;
        }
        
        $resposta = apply_filters('gc_permissao_no_fundo', null, $acao, $fundo, $user_id);
        if ($resposta !== null) {
            return (bool) $resposta;
        }
        
        global $wpdb;
        $papel = $wpdb->get_var($wpdb->prepare(
            "SELECT role FROM {$wpdb->prefix}gc_projeto_membros WHERE projeto_id = %d AND usuario_id = %d AND ativo = 1",
            $fundo->id,
            $user_id
        ));
        
        return in_array($papel, self::PAPEIS[$acao], true);
    }
    
    /**
     * Fundos em que a pessoa participa
     */
    public static function fundos_da_pessoa($user_id) {
        global $wpdb;
        
        if (!$user_id) {
            return array();
        }
        
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT projeto_id FROM {$wpdb->prefix}gc_projeto_membros WHERE usuario_id = %d AND ativo = 1",
            $user_id
        ));
        
        return array_values(array_unique(array_map('intval', apply_filters('gc_fundos_da_pessoa', $ids, (int) $user_id))));
    }
    
    /**
     * Um só limite para todos os projetos? Senão, cada projeto pode ter o seu
     */
    public static function limite_unico() {
        return GC_Database::get_setting(self::CHAVE_MODO) === 'unico';
    }
    
    /**
     * Limite do coletivo todo: vale sempre no modo único e, no outro, para quem não tem o próprio
     */
    public static function limite_geral() {
        $limite = GC_Database::get_setting(self::CHAVE_LIMITE);
        return is_numeric($limite) && $limite >= 0 ? (float) $limite : self::LIMITE_PADRAO;
    }
    
    /**
     * Valor até o qual uma contribuição ao projeto não exige cadastro.
     * Zero exige cadastro para qualquer valor.
     */
    public static function limite_sem_identificacao($fundo_id) {
        $proprio = self::limite_unico() ? '' : self::limite_do_projeto($fundo_id);
        return is_numeric($proprio) && $proprio >= 0 ? (float) $proprio : self::limite_geral();
    }
    
    /**
     * Limite próprio do projeto, ou '' se não tem. No modo único fica guardado, sem valer.
     */
    public static function limite_do_projeto($fundo_id) {
        return (string) GC_Database::get_project_setting(self::CHAVE_LIMITE, $fundo_id);
    }
    
    /**
     * O limite que vale no projeto e de onde ele vem, para as telas de configuração
     */
    public static function descricao_do_limite($fundo_id) {
        $recebe = GC_Projeto::fundo_da_contribuicao($fundo_id);
        if ($recebe !== (int) $fundo_id && !self::limite_unico()) {
            $origem = __('limite do coletivo, que recebe as contribuições enquanto este projeto não tem PIX próprio', 'gestao-coletiva');
        } elseif (self::limite_unico()) {
            $origem = __('limite único, igual para todos os projetos', 'gestao-coletiva');
        } elseif (self::limite_do_projeto($fundo_id) !== '') {
            $origem = __('limite próprio deste projeto', 'gestao-coletiva');
        } else {
            $origem = __('limite geral, porque este projeto não definiu o seu', 'gestao-coletiva');
        }
        return sprintf(__('Em vigor: R$ %1$s (%2$s)', 'gestao-coletiva'), number_format(self::limite_sem_identificacao($recebe), 2, ',', '.'), $origem);
    }
    
    public static function ajuda_do_limite() {
        return self::limite_unico()
            ? __('Acima deste valor, só contribui quem tem cadastro no site. O valor é definido por um administrador para todos os projetos.', 'gestao-coletiva')
            : __('Acima deste valor, só contribui quem tem cadastro no site. Vazio usa o limite geral; zero exige cadastro para qualquer valor.', 'gestao-coletiva');
    }
    
    /**
     * @return string|WP_Error Valor pronto para gravar; '' quando não informado
     */
    public static function normalizar_limite($valor) {
        $valor = str_replace(',', '.', trim((string) $valor));
        if ($valor === '') {
            return '';
        }
        if (!is_numeric($valor) || !is_finite((float) $valor) || $valor < 0) {
            return new WP_Error('invalid_limit', __('O limite para doações anônimas precisa ser um valor igual ou maior que zero', 'gestao-coletiva'));
        }
        return number_format((float) $valor, 2, '.', '');
    }
    
    /**
     * Grava o limite próprio do projeto; vazio volta ao geral
     *
     * @return true|WP_Error
     */
    public static function definir_limite_do_projeto($fundo_id, $valor) {
        if (self::limite_unico()) {
            return new WP_Error('single_limit', __('O limite para doações anônimas é único para todos os projetos', 'gestao-coletiva'));
        }
        $valor = self::normalizar_limite($valor);
        if (is_wp_error($valor)) {
            return $valor;
        }
        if (GC_Database::update_setting_by_project(self::CHAVE_LIMITE, $valor, (int) $fundo_id) === false) {
            return new WP_Error('db_error', __('Não foi possível gravar o limite para doações anônimas', 'gestao-coletiva'));
        }
        return true;
    }
    
    /**
     * Fundo pedido na tela ou no formulário; sem nenhum, o do coletivo
     */
    public static function fundo_do_pedido($dados) {
        $id = isset($dados['projeto_id']) ? intval($dados['projeto_id']) : 0;
        return $id ?: (int) get_option('gc_projeto_padrao_id', 1);
    }
    
    /**
     * Seletor de fundo das telas do painel
     */
    public static function seletor($pagina, $acao = '') {
        $atual = self::fundo_do_pedido($_GET);
        
        echo '<form method="get" class="gc-seletor-fundo" style="margin: 12px 0;">';
        echo '<input type="hidden" name="page" value="' . esc_attr($pagina) . '">';
        if ($acao) {
            echo '<input type="hidden" name="action" value="' . esc_attr($acao) . '">';
        }
        echo '<label for="gc-fundo"><strong>' . esc_html__('Fundo:', 'gestao-coletiva') . '</strong></label> ';
        echo '<select name="projeto_id" id="gc-fundo" onchange="this.form.submit()">';
        foreach (GC_Projeto::get_all() as $fundo) {
            echo '<option value="' . (int) $fundo->id . '"' . selected($atual, (int) $fundo->id, false) . '>' . esc_html($fundo->nome) . '</option>';
        }
        echo '</select></form>';
    }
}
