<?php

if (!defined('ABSPATH')) {
    exit;
}

class GC_Database {
    
    /** Aumentar quando a estrutura das tabelas mudar */
    const ESQUEMA = 8;
    
    /**
     * Criar o que faltar nas tabelas de quem já tinha o plugin instalado
     */
    public static function atualizar_esquema() {
        if ((int) get_option('gc_esquema', 0) >= self::ESQUEMA) {
            return;
        }
        
        global $wpdb;
        self::create_tables();
        self::insert_default_settings();
        self::atualizar_estrutura_lancamentos();
        
        $colunas = (array) $wpdb->get_col("SHOW COLUMNS FROM {$wpdb->prefix}gc_projetos LIKE 'ql_project_id'");
        $efetivacao = (array) $wpdb->get_col("SHOW COLUMNS FROM {$wpdb->prefix}gc_lancamentos LIKE 'efetivado_por'");
        $lembretes = (array) $wpdb->get_col("SHOW COLUMNS FROM {$wpdb->prefix}gc_lancamentos LIKE 'ultimo_lembrete'");
        $origem = (array) $wpdb->get_col("SHOW COLUMNS FROM {$wpdb->prefix}gc_lancamentos LIKE 'projeto_origem_id'");
        
        $estimativa = (array) $wpdb->get_col("SHOW COLUMNS FROM {$wpdb->prefix}gc_lancamentos LIKE 'parcelas'");
        if ($estimativa) {
            $wpdb->query("UPDATE {$wpdb->prefix}gc_lancamentos SET valor_previsto = valor WHERE recorrencia != 'unica' AND valor_previsto IS NULL");
        }
        
        // Restos da sincronização antiga: hoje o Laboratório atualiza os fundos direto
        wp_clear_scheduled_hook('gc_laboratorio_sync');
        foreach (array('gc_integration_enabled', 'gc_integration_initial_fund_status', 'gc_lab_initial_sync_done', 'gc_lab_last_sync', 'gc_collective_fund_id', 'gc_webhook_urls', 'gc_webhook_secret', 'gc_moodle_webhook_url') as $opcao) {
            delete_option($opcao);
        }
        
        // O que valia para o projeto único continua nas configurações gerais, que o coletivo usa:
        // uma cópia presa ao fundo ignoraria as mudanças feitas na tela
        $wpdb->query(
            "DELETE copia FROM {$wpdb->prefix}gc_configuracoes copia
             JOIN {$wpdb->prefix}gc_configuracoes geral ON geral.chave = copia.chave AND geral.projeto_id IS NULL
             WHERE copia.projeto_id IS NOT NULL AND copia.descricao = 'Configuração migrada para projeto padrão'
             AND copia.valor IN ('', geral.valor)"
        );
        
        $recursos = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}gc_reserva_decisoes'");
        
        if ($recursos && $colunas && $efetivacao && $lembretes && $origem && $estimativa && !self::chave_unica_antiga()) {
            update_option('gc_esquema', self::ESQUEMA);
        } else {
            error_log('Gestão Coletiva: estrutura das tabelas incompleta: ' . $wpdb->last_error);
        }
    }
    
    /**
     * A versão de um projeto só aceitava cada configuração uma única vez
     */
    private static function chave_unica_antiga() {
        global $wpdb;
        
        $tabela = $wpdb->prefix . 'gc_configuracoes';
        return $wpdb->get_var("SHOW TABLES LIKE '$tabela'")
            && $wpdb->get_row("SHOW INDEX FROM $tabela WHERE Key_name = 'chave' AND Non_unique = 0");
    }
    
    public static function create_tables() {
        global $wpdb;
        
        // Antes do dbDelta, que não troca um índice que já existe
        if (self::chave_unica_antiga()) {
            $wpdb->query("ALTER TABLE {$wpdb->prefix}gc_configuracoes DROP INDEX chave");
        }
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $tables = array();
        
        // Tabela de lançamentos
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_lancamentos (
            id int(11) NOT NULL AUTO_INCREMENT,
            numero_unico varchar(20) NOT NULL UNIQUE,
            projeto_id int(11) DEFAULT 1 COMMENT 'ID do projeto (1 = projeto padrão)',
            projeto_origem_id int(11) NULL COMMENT 'Projeto sem PIX próprio pelo qual a contribuição ao coletivo foi feita',
            tipo enum('receita', 'despesa') NOT NULL,
            descricao_curta varchar(255) NOT NULL,
            descricao_detalhada text,
            valor decimal(10,2) NOT NULL,
            valor_previsto decimal(10,2) NULL COMMENT 'Valor esperado de um pagamento recorrente, antes de saber o que foi pago',
            valor_minimo decimal(10,2) NULL COMMENT 'Estimativa mais baixa de um pagamento recorrente',
            valor_maximo decimal(10,2) NULL COMMENT 'Estimativa mais alta de um pagamento recorrente',
            estimativa_serie text NULL COMMENT 'No primeiro da série: estimativa dos próximos, quando mudou depois do início',
            recorrencia enum('unica', 'mensal', 'trimestral', 'anual') DEFAULT 'unica',
            dia_vencimento tinyint NULL COMMENT 'Dia do mês da série, mantido depois de um mês mais curto',
            parcela smallint NULL COMMENT 'Número desta parcela, em um pagamento parcelado',
            parcelas smallint NULL COMMENT 'Total de parcelas',
            lancamento_pai_id int(11) NULL COMMENT 'ID do lançamento original para recorrências',
            data_proxima_recorrencia datetime NULL COMMENT 'Data da próxima ocorrência para lançamentos recorrentes',
            recorrencia_ativa boolean DEFAULT TRUE COMMENT 'Se a recorrência ainda está ativa',
            lembretes_aceitos_em datetime NULL COMMENT 'Quando quem contribui aceitou os lembretes, no primeiro da série',
            ultimo_lembrete varchar(20) NULL COMMENT 'Vencimento e antecedência do último lembrete enviado',
            estado enum('previsto', 'efetivado', 'cancelado', 'expirado', 'em_contestacao', 'contestado', 'confirmado', 'aceito', 'em_disputa', 'retificado_comunidade', 'contestado_comunidade') DEFAULT 'previsto',
            autor_id int(11) NOT NULL,
            doacao_anonima boolean DEFAULT FALSE COMMENT 'Se a doação deve aparecer como anônima na view pública',
            data_criacao datetime NOT NULL,
            data_efetivacao datetime NULL,
            efetivado_por int(11) NULL COMMENT 'Quem efetivou, nunca quem lançou',
            data_expiracao datetime NOT NULL,
            prazo_atual datetime NOT NULL,
            tipo_prazo enum('efetivacao', 'cancelamento', 'expiracao', 'resposta_contestacao', 'analise_resposta', 'publicacao_disputa', 'resolucao_disputa') NOT NULL,
            anexos text,
            PRIMARY KEY (id),
            KEY projeto_id (projeto_id),
            KEY autor_id (autor_id),
            KEY estado (estado),
            KEY data_criacao (data_criacao)
        ) $charset_collate;";
        
        // Tabela de contestações
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_contestacoes (
            id int(11) NOT NULL AUTO_INCREMENT,
            lancamento_id int(11) NOT NULL,
            projeto_id int(11) DEFAULT 1 COMMENT 'ID do projeto (1 = projeto padrão)',
            autor_id int(11) NOT NULL,
            tipo enum('doacao_nao_contabilizada', 'valor_incorreto_receita', 'data_incorreta_receita', 'doacao_inexistente', 'doador_incorreto', 'despesa_nao_verificada', 'valor_incorreto_despesa', 'finalidade_questionavel', 'documentacao_insuficiente', 'despesa_desnecessaria') NOT NULL,
            descricao text NOT NULL,
            comprovante text,
            estado enum('pendente', 'respondida', 'aceita', 'rejeitada', 'em_disputa', 'votacao_aberta', 'disputa_finalizada', 'expirada') DEFAULT 'pendente',
            data_criacao datetime NOT NULL,
            data_resposta datetime NULL,
            data_analise datetime NULL,
            data_finalizacao_disputa datetime NULL,
            data_resolucao_final datetime NULL,
            resposta text,
            link_postagem_blog varchar(500) NULL,
            link_formulario_votacao varchar(500) NULL,
            resultado_votacao enum('contestacao_procedente', 'contestacao_improcedente') NULL,
            observacoes_finais text NULL,
            PRIMARY KEY (id),
            KEY lancamento_id (lancamento_id),
            KEY projeto_id (projeto_id),
            KEY autor_id (autor_id),
            KEY estado (estado)
        ) $charset_collate;";
        
        // Tabela de histórico de edições
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_historico_edicoes (
            id int(11) NOT NULL AUTO_INCREMENT,
            lancamento_id int(11) NOT NULL,
            campo_alterado varchar(50) NOT NULL,
            valor_anterior text NULL,
            valor_novo text NULL,
            motivo enum('contestacao_admin', 'contestacao_aceita', 'edicao_direta') NOT NULL,
            contestacao_id int(11) NULL,
            usuario_id int(11) NOT NULL,
            data_alteracao datetime NOT NULL,
            PRIMARY KEY (id),
            KEY lancamento_id (lancamento_id),
            KEY contestacao_id (contestacao_id),
            KEY usuario_id (usuario_id),
            KEY data_alteracao (data_alteracao)
        ) $charset_collate;";
        
        // Tabela de relatórios
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_relatorios (
            id int(11) NOT NULL AUTO_INCREMENT,
            titulo varchar(255) NOT NULL,
            tipo enum('mensal', 'trimestral', 'anual') NOT NULL,
            periodo varchar(20) NOT NULL,
            arquivo varchar(255) NOT NULL,
            data_upload datetime NOT NULL,
            autor_id int(11) NOT NULL,
            projeto_id int(11) DEFAULT 1 COMMENT 'ID do projeto (1 = projeto padrão)',
            PRIMARY KEY (id),
            KEY tipo (tipo),
            KEY periodo (periodo),
            KEY data_upload (data_upload),
            KEY projeto_id (projeto_id)
        ) $charset_collate;";
        
        // Tabela de configurações
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_configuracoes (
            id int(11) NOT NULL AUTO_INCREMENT,
            chave varchar(100) NOT NULL,
            valor text NOT NULL,
            descricao text,
            projeto_id int(11) NULL COMMENT 'NULL para configurações globais, ID específico para projeto',
            PRIMARY KEY (id),
            KEY chave (chave),
            KEY projeto_id (projeto_id),
            UNIQUE KEY chave_projeto (chave, projeto_id)
        ) $charset_collate;";
        
        // Tabela de projetos (do coletivo ou criados por trilhas) - NOVA v2.0.0
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_projetos (
            id int(11) NOT NULL AUTO_INCREMENT,
            trilha_id int(11) NULL COMMENT 'ID da trilha origem (NULL = projeto manual)',
            wordpress_page_id int(11) NULL COMMENT 'ID da página no WordPress',
            ql_project_id bigint(20) NULL COMMENT 'Projeto do Quilombo Lab a que o fundo pertence',
            slug varchar(100) NOT NULL UNIQUE,
            nome varchar(255) NOT NULL,
            descricao longtext,
            tipo enum('coletivo', 'trilha') DEFAULT 'trilha' COMMENT 'Projeto do coletivo ou de trilha',
            is_coletivo_principal boolean DEFAULT FALSE COMMENT 'Se é o projeto principal do coletivo',
            objetivo_financeiro decimal(15,2) NULL,
            data_inicio date NOT NULL,
            data_fim date NULL,
            status enum('rascunho', 'ativo', 'pausado', 'finalizado', 'arquivado') DEFAULT 'rascunho',
            visibilidade enum('publico', 'privado', 'listado') DEFAULT 'publico',
            criador_id int(11) NOT NULL,
            logo varchar(255) NULL,
            configuracoes_json text NULL COMMENT 'Configurações específicas em JSON',
            data_criacao datetime NOT NULL,
            data_atualizacao datetime NOT NULL,
            PRIMARY KEY (id),
            KEY trilha_id (trilha_id),
            KEY wordpress_page_id (wordpress_page_id),
            UNIQUE KEY ql_project_id (ql_project_id),
            KEY tipo (tipo),
            KEY status (status),
            KEY visibilidade (visibilidade),
            KEY criador_id (criador_id),
            KEY data_criacao (data_criacao)
        ) $charset_collate;";
        
        // Tabela de membros de projetos - NOVA v2.0.0
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_projeto_membros (
            id int(11) NOT NULL AUTO_INCREMENT,
            projeto_id int(11) NOT NULL,
            usuario_id int(11) NOT NULL,
            role enum('admin', 'gestor', 'colaborador', 'visualizador') NOT NULL,
            data_entrada datetime NOT NULL,
            data_saida datetime NULL,
            ativo boolean DEFAULT TRUE,
            convidado_por int(11) NULL,
            PRIMARY KEY (id),
            KEY projeto_id (projeto_id),
            KEY usuario_id (usuario_id),
            KEY role (role),
            KEY ativo (ativo),
            UNIQUE KEY projeto_usuario (projeto_id, usuario_id)
        ) $charset_collate;";
        
        // Patrimônio. dono_id: 0 é o coletivo; os outros, instâncias do Quilombo Lab
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_recursos (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NULL,
            natureza varchar(20) NOT NULL,
            dono_id bigint(20) NOT NULL DEFAULT 0,
            nome varchar(200) NOT NULL,
            categoria varchar(100) NOT NULL DEFAULT '',
            descricao_curta varchar(255) NOT NULL,
            descricao_detalhada text,
            parametros longtext,
            condicao varchar(20) NOT NULL DEFAULT 'bom',
            estado varchar(20) NOT NULL DEFAULT 'ativo',
            localizacao varchar(255) NOT NULL DEFAULT '',
            quantidade decimal(14,3) NOT NULL DEFAULT 1,
            unidade varchar(30) NOT NULL DEFAULT '',
            valor_unitario decimal(14,2) NOT NULL DEFAULT 0,
            aquisicao_forma varchar(20) NOT NULL DEFAULT '',
            aquisicao_data date NULL,
            emprestavel tinyint(1) NOT NULL DEFAULT 1,
            custo_uso decimal(12,2) NOT NULL DEFAULT 0,
            custo_base varchar(10) NOT NULL DEFAULT 'uso',
            criado_por bigint(20) NOT NULL,
            criado_em datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY codigo (codigo),
            KEY dono_id (dono_id),
            KEY estado (estado)
        ) $charset_collate;";
        
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_recurso_movimentos (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            recurso_id bigint(20) NOT NULL,
            tipo varchar(20) NOT NULL,
            dono_id bigint(20) NOT NULL,
            data datetime NOT NULL,
            quantidade decimal(14,3) NOT NULL DEFAULT 0,
            valor decimal(16,2) NOT NULL DEFAULT 0,
            descricao text,
            usuario_id bigint(20) NOT NULL,
            PRIMARY KEY  (id),
            KEY recurso_id (recurso_id),
            KEY dono_data (dono_id, data)
        ) $charset_collate;";
        
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_recurso_custos (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            recurso_id bigint(20) NOT NULL,
            reserva_id bigint(20) NULL,
            tipo varchar(20) NOT NULL,
            lancamento_id bigint(20) NOT NULL,
            criado_por bigint(20) NOT NULL,
            criado_em datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY recurso_lancamento (recurso_id, lancamento_id),
            KEY reserva_id (reserva_id)
        ) $charset_collate;";
        
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_reservas (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            recurso_id bigint(20) NOT NULL,
            quantidade decimal(14,3) NOT NULL DEFAULT 1,
            solicitante_id bigint(20) NOT NULL,
            projeto_id bigint(20) NULL,
            tarefa_id bigint(20) NULL,
            inicio datetime NOT NULL,
            fim datetime NOT NULL,
            finalidade text NOT NULL,
            estado varchar(20) NOT NULL DEFAULT 'solicitada',
            motivo text,
            custo_previsto decimal(12,2) NOT NULL DEFAULT 0,
            retirada_em datetime NULL,
            retirada_por bigint(20) NULL,
            devolvida_em datetime NULL,
            devolvida_por bigint(20) NULL,
            quantidade_devolvida decimal(14,3) NULL,
            condicao_devolucao varchar(20) NULL,
            observacoes text,
            lembrete_em datetime NULL,
            atraso_em datetime NULL,
            criado_em datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY recurso_estado (recurso_id, estado),
            KEY solicitante_id (solicitante_id),
            KEY tarefa_id (tarefa_id)
        ) $charset_collate;";
        
        $tables[] = "CREATE TABLE {$wpdb->prefix}gc_reserva_decisoes (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            reserva_id bigint(20) NOT NULL,
            usuario_id bigint(20) NOT NULL,
            decisao varchar(10) NOT NULL,
            papeis varchar(100) NOT NULL DEFAULT '',
            comentario text,
            data datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY reserva_usuario (reserva_id, usuario_id)
        ) $charset_collate;";
        
        if (!function_exists('dbDelta')) {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        }
        
        foreach ($tables as $table) {
            $result = dbDelta($table);
            
            // Se dbDelta falhar, tentar criar diretamente
            if (empty($result)) {
                // Extrair nome da tabela do SQL
                if (preg_match('/CREATE TABLE (\w+)/', $table, $matches)) {
                    $table_name = $matches[1];
                    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
                    
                    if (!$table_exists) {
                        $wpdb->query($table);
                        error_log("Gestão Coletiva: Tabela $table_name criada diretamente via query()");
                    }
                }
            }
        }
        
        // Garantir que as atualizações estruturais sejam aplicadas automaticamente
        self::atualizar_estrutura_contestacoes();
        
        // Executar migração para multi-projetos se necessário
        self::migrar_para_multiprojetos();
    }
    
    public static function insert_default_settings() {
        global $wpdb;
        
        $default_settings = array(
            array(
                'chave' => 'prazo_efetivacao_horas',
                'valor' => '72',
                'descricao' => 'Prazo em horas para efetivação de lançamentos'
            ),
            array(
                'chave' => 'prazo_resposta_contestacao_horas',
                'valor' => '48',
                'descricao' => 'Prazo em horas para resposta a contestações'
            ),
            array(
                'chave' => 'prazo_analise_resposta_horas',
                'valor' => '24',
                'descricao' => 'Prazo em horas para análise das respostas'
            ),
            array(
                'chave' => 'prazo_publicacao_disputa_horas',
                'valor' => '24',
                'descricao' => 'Prazo em horas para publicação de disputas'
            ),
            array(
                'chave' => 'prazo_resolucao_disputa_dias',
                'valor' => '7',
                'descricao' => 'Prazo em dias para resolução de disputas após a publicação'
            ),
            array(
                'chave' => 'texto_agradecimento_certificado',
                'valor' => 'Agradecemos sua contribuição para o projeto!',
                'descricao' => 'Texto de agradecimento para certificados de doação'
            ),
            array(
                'chave' => 'chave_pix',
                'valor' => '',
                'descricao' => 'Chave PIX para recebimento de doações'
            ),
            array(
                'chave' => 'nome_beneficiario_pix',
                'valor' => '',
                'descricao' => 'Nome do beneficiário da chave PIX'
            )
        );
        
        $table_name = $wpdb->prefix . 'gc_configuracoes';
        
        foreach ($default_settings as $setting) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table_name WHERE chave = %s AND projeto_id IS NULL",
                $setting['chave']
            ));
            
            if (!$existing) {
                $wpdb->insert($table_name, $setting);
            }
        }
    }
    
    /**
     * Data e hora do site somadas a um prazo, como "+24 hours". As datas do banco estão
     * no fuso do site; strtotime() usa UTC e adiantaria ou atrasaria os prazos
     */
    public static function daqui_a($prazo) {
        return current_datetime()->modify($prazo)->format('Y-m-d H:i:s');
    }
    
    public static function get_setting($key) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_configuracoes';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT valor FROM $table_name WHERE chave = %s AND projeto_id IS NULL",
            $key
        ));
    }
    
    /**
     * Valor próprio do projeto, sem recorrer ao geral
     */
    public static function get_project_setting($key, $projeto_id) {
        global $wpdb;
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT valor FROM {$wpdb->prefix}gc_configuracoes WHERE chave = %s AND projeto_id = %d",
            $key,
            $projeto_id
        ));
    }
    
    public static function update_setting($key, $value) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_configuracoes';
        
        // Verificar se a chave já existe
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE chave = %s AND projeto_id IS NULL",
            $key
        ));
        
        if ($exists) {
            // Só o valor geral: os projetos guardam os seus na mesma tabela
            return $wpdb->update(
                $table_name,
                array('valor' => $value),
                array('id' => $exists)
            );
        } else {
            // Inserir novo registro
            return $wpdb->insert(
                $table_name,
                array(
                    'chave' => $key,
                    'valor' => $value
                )
            );
        }
    }
    
    public static function generate_unique_number() {
        global $wpdb;
        
        do {
            $numero = 'GC' . date('Y') . sprintf('%06d', rand(1, 999999));
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}gc_lancamentos WHERE numero_unico = %s",
                $numero
            ));
        } while ($exists);
        
        return $numero;
    }
    
    public static function limpar_lancamentos_periodo($data_inicial, $data_final) {
        global $wpdb;
        
        if (!current_user_can('manage_options')) {
            return new WP_Error('permission_denied', 'Permissão negada');
        }
        
        $lancamentos_table = $wpdb->prefix . 'gc_lancamentos';
        $contestacoes_table = $wpdb->prefix . 'gc_contestacoes';
        
        $wpdb->query('START TRANSACTION');
        
        try {
            $lancamentos_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT id FROM $lancamentos_table WHERE DATE(data_criacao) BETWEEN %s AND %s",
                $data_inicial,
                $data_final
            ));
            
            if (!empty($lancamentos_ids)) {
                $placeholders = implode(',', array_fill(0, count($lancamentos_ids), '%d'));
                
                $wpdb->query($wpdb->prepare(
                    "DELETE FROM $contestacoes_table WHERE lancamento_id IN ($placeholders)",
                    ...$lancamentos_ids
                ));
                
                $wpdb->query($wpdb->prepare(
                    "DELETE FROM {$wpdb->prefix}gc_historico_edicoes WHERE lancamento_id IN ($placeholders)",
                    ...$lancamentos_ids
                ));
                
                $wpdb->query($wpdb->prepare(
                    "DELETE FROM $lancamentos_table WHERE id IN ($placeholders)",
                    ...$lancamentos_ids
                ));
            }
            
            $wpdb->query('COMMIT');
            
            return array(
                'success' => true,
                'lancamentos_removidos' => count($lancamentos_ids)
            );
            
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_error', 'Erro ao limpar dados: ' . $e->getMessage());
        }
    }
    
    /**
     * Cópias da mesma ocorrência de uma recorrência, criadas por versões anteriores.
     * Só entram as expiradas, sem contestação nem edição; de cada ocorrência sempre fica uma.
     */
    public static function ids_repetidos() {
        global $wpdb;
        
        $l = $wpdb->prefix . 'gc_lancamentos';
        return array_map('intval', $wpdb->get_col(
            "SELECT DISTINCT copia.id FROM $l copia
             JOIN $l fica ON fica.lancamento_pai_id = copia.lancamento_pai_id AND fica.data_criacao = copia.data_criacao
                 AND fica.projeto_id = copia.projeto_id AND fica.tipo = copia.tipo AND fica.valor = copia.valor
                 AND fica.descricao_curta = copia.descricao_curta AND fica.autor_id = copia.autor_id
                 AND (fica.id < copia.id OR fica.estado <> 'expirado') AND fica.id <> copia.id
             WHERE copia.estado = 'expirado' AND copia.lancamento_pai_id IS NOT NULL
                 AND NOT EXISTS (SELECT 1 FROM {$wpdb->prefix}gc_contestacoes c WHERE c.lancamento_id = copia.id)
                 AND NOT EXISTS (SELECT 1 FROM {$wpdb->prefix}gc_historico_edicoes h WHERE h.lancamento_id = copia.id)
             ORDER BY copia.id"
        ));
    }
    
    /**
     * Apagar as cópias, guardando-as antes na tabela gc_lancamentos_repetidos. Devolve quantas saíram.
     */
    public static function limpar_repetidos() {
        global $wpdb;
        
        if (!current_user_can('manage_options')) {
            return new WP_Error('permission_denied', __('Permissão negada', 'gestao-coletiva'));
        }
        
        $ids = self::ids_repetidos();
        if (!$ids) {
            return 0;
        }
        
        $l = $wpdb->prefix . 'gc_lancamentos';
        $guardados = $wpdb->prefix . 'gc_lancamentos_repetidos';
        $lista = implode(',', $ids);
        
        // Fora da transação: criar tabela a encerraria
        $wpdb->query("CREATE TABLE IF NOT EXISTS $guardados LIKE $l");
        
        $wpdb->query('START TRANSACTION');
        $copiados = $wpdb->query("INSERT INTO $guardados SELECT * FROM $l WHERE id IN ($lista)");
        $apagados = $copiados === count($ids) ? $wpdb->query("DELETE FROM $l WHERE id IN ($lista)") : false;
        
        if ($apagados !== count($ids)) {
            $erro = $wpdb->last_error;
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_error', __('Nada foi apagado: não foi possível guardar as cópias antes.', 'gestao-coletiva') . ' ' . $erro);
        }
        
        $wpdb->query('COMMIT');
        return $apagados;
    }
    
    public static function limpar_todos_dados() {
        global $wpdb;
        
        if (!current_user_can('manage_options')) {
            return new WP_Error('permission_denied', 'Permissão negada');
        }
        
        $tables = array(
            $wpdb->prefix . 'gc_historico_edicoes',
            $wpdb->prefix . 'gc_contestacoes',
            $wpdb->prefix . 'gc_lancamentos',
            $wpdb->prefix . 'gc_relatorios',
            $wpdb->prefix . 'gc_configuracoes'
        );
        
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}gc_lancamentos_repetidos");
        $wpdb->query('START TRANSACTION');
        
        try {
            $total_registros = 0;
            
            foreach ($tables as $table) {
                $count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
                $total_registros += intval($count);
                
                // TRUNCATE encerraria a transação
                if ($wpdb->query("DELETE FROM $table") === false) {
                    throw new Exception($wpdb->last_error);
                }
            }
            
            self::insert_default_settings();
            
            $wpdb->query('COMMIT');
            
            return array(
                'success' => true,
                'registros_removidos' => $total_registros,
                'tabelas_limpas' => count($tables)
            );
            
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_error', 'Erro ao limpar todos os dados: ' . $e->getMessage());
        }
    }
    
    public static function remover_tabelas_plugin() {
        global $wpdb;
        
        $tables = array(
            $wpdb->prefix . 'gc_lancamentos_repetidos',
            $wpdb->prefix . 'gc_contestacoes',
            $wpdb->prefix . 'gc_lancamentos', 
            $wpdb->prefix . 'gc_relatorios',
            $wpdb->prefix . 'gc_configuracoes'
        );
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
        
        delete_option('gc_installed');
        delete_option('gc_db_version');
        delete_option('gc_activation_error');
        
        wp_clear_scheduled_hook('gc_processar_vencimentos');
    }
    
    public static function atualizar_estrutura_contestacoes() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_contestacoes';
        
        // Verificar se os novos campos existem
        $columns = $wpdb->get_results("DESCRIBE $table_name");
        $column_names = array_column($columns, 'Field');
        
        $alteracoes_executadas = array();
        
        // Adicionar campo data_resolucao_final se não existir
        if (!in_array('data_resolucao_final', $column_names)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN data_resolucao_final datetime NULL AFTER data_finalizacao_disputa");
            $alteracoes_executadas[] = 'data_resolucao_final';
        }
        
        // Adicionar campo resultado_votacao se não existir
        if (!in_array('resultado_votacao', $column_names)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN resultado_votacao enum('contestacao_procedente', 'contestacao_improcedente') NULL AFTER link_formulario_votacao");
            $alteracoes_executadas[] = 'resultado_votacao';
        }
        
        // Adicionar campo observacoes_finais se não existir
        if (!in_array('observacoes_finais', $column_names)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN observacoes_finais text NULL AFTER resultado_votacao");
            $alteracoes_executadas[] = 'observacoes_finais';
        }
        
        // Verificar se o enum de estado inclui 'disputa_resolvida'
        $estado_column = null;
        foreach ($columns as $column) {
            if ($column->Field === 'estado') {
                $estado_column = $column;
                break;
            }
        }
        
        if ($estado_column && (strpos($estado_column->Type, 'votacao_aberta') === false || strpos($estado_column->Type, 'expirada') === false)) {
            $wpdb->query("ALTER TABLE $table_name MODIFY estado enum('pendente', 'respondida', 'aceita', 'rejeitada', 'em_disputa', 'votacao_aberta', 'disputa_finalizada', 'expirada') DEFAULT 'pendente'");
            $alteracoes_executadas[] = 'estado_enum_atualizado_v2';
        }
        
        // Atualizar enum de tipos de contestação - v1.1.1
        $columns = $wpdb->get_results("DESCRIBE $table_name");
        $tipo_column = null;
        foreach ($columns as $column) {
            if ($column->Field === 'tipo') {
                $tipo_column = $column;
                break;
            }
        }
        
        if ($tipo_column && (strpos($tipo_column->Type, 'valor_incorreto_receita') === false || strpos($tipo_column->Type, 'despesa_desnecessaria') === false)) {
            $wpdb->query("ALTER TABLE $table_name MODIFY tipo enum('doacao_nao_contabilizada', 'valor_incorreto_receita', 'data_incorreta_receita', 'doacao_inexistente', 'doador_incorreto', 'despesa_nao_verificada', 'valor_incorreto_despesa', 'finalidade_questionavel', 'documentacao_insuficiente', 'despesa_desnecessaria') NOT NULL");
            $alteracoes_executadas[] = 'tipo_contestacao_enum_expandido';
        }
        
        return $alteracoes_executadas;
    }
    
    public static function atualizar_estrutura_lancamentos() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_lancamentos';
        
        // Verificar se os novos campos existem
        $columns = $wpdb->get_results("DESCRIBE $table_name");
        $column_names = array_column($columns, 'Field');
        
        $alteracoes_executadas = array();
        
        // Adicionar campo lancamento_pai_id se não existir
        if (!in_array('lancamento_pai_id', $column_names)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN lancamento_pai_id int(11) NULL COMMENT 'ID do lançamento original para recorrências' AFTER recorrencia");
            $alteracoes_executadas[] = 'lancamento_pai_id';
        }
        
        // Adicionar campo data_proxima_recorrencia se não existir
        if (!in_array('data_proxima_recorrencia', $column_names)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN data_proxima_recorrencia datetime NULL COMMENT 'Data da próxima ocorrência para lançamentos recorrentes' AFTER lancamento_pai_id");
            $alteracoes_executadas[] = 'data_proxima_recorrencia';
        }
        
        // Adicionar campo recorrencia_ativa se não existir
        if (!in_array('recorrencia_ativa', $column_names)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN recorrencia_ativa boolean DEFAULT TRUE COMMENT 'Se a recorrência ainda está ativa' AFTER data_proxima_recorrencia");
            $alteracoes_executadas[] = 'recorrencia_ativa';
        }
        
        return $alteracoes_executadas;
    }
    
    // ==================== FUNÇÕES MULTI-PROJETOS v2.0.0 ====================
    
    /**
     * Migra a instalação atual para o sistema multi-projetos
     * Cria projeto padrão e atualiza estruturas de tabelas
     */
    public static function migrar_para_multiprojetos() {
        global $wpdb;
        
        // Verificar se já migrou
        $migrado = get_option('gc_migrado_multiprojetos', false);
        if ($migrado) {
            return;
        }
        
        try {
            // 1. Criar projeto padrão se não existe
            $projeto_padrao_id = self::criar_projeto_padrao();
            
            // 2. Adicionar campos projeto_id às tabelas existentes
            self::adicionar_campos_projeto_id();
            
            // 3. Migrar lançamentos existentes para o projeto do coletivo
            self::migrar_lancamentos_existentes($projeto_padrao_id);
            
            // Configuração do Moodle removida - agora gerenciada pelo Quilombo Laboratório
            
            // Marcar como migrado
            add_option('gc_migrado_multiprojetos', true);
            add_option('gc_projeto_padrao_id', $projeto_padrao_id);
            
            error_log('Gestão Coletiva: Migração para multi-projetos concluída com sucesso');
            
        } catch (Exception $e) {
            error_log('Gestão Coletiva: Erro na migração multi-projetos: ' . $e->getMessage());
        }
    }
    
    /**
     * Cria o projeto do coletivo baseado nas configurações atuais
     */
    public static function criar_projeto_padrao() {
        global $wpdb;
        
        $projetos_table = $wpdb->prefix . 'gc_projetos';
        
        // Verificar se já existe projeto com ID 1
        $existe = $wpdb->get_var("SELECT id FROM $projetos_table WHERE id = 1");
        if ($existe) {
            return 1;
        }
        
        // Obter dados do site WordPress atual para o Coletivo
        $site_name = get_bloginfo('name') ?: 'Quilombo Ciência';
        $site_description = get_bloginfo('description') ?: 'Coletivo de gestão colaborativa de recursos e projetos educacionais';
        $admin_user = get_users(['role' => 'administrator', 'number' => 1]);
        $criador_id = !empty($admin_user) ? $admin_user[0]->ID : 1;
        
        $projeto_data = [
            'id' => 1,
            'trilha_id' => NULL, // Projeto do coletivo pode ter trilha depois
            'slug' => 'coletivo',
            'nome' => $site_name,
            'tipo' => 'coletivo', // Marcar como projeto do coletivo
            'is_coletivo_principal' => TRUE, // Projeto principal do coletivo
            'descricao' => $site_description,
            'objetivo_financeiro' => null,
            'data_inicio' => current_time('mysql', false),
            'status' => 'ativo',
            'visibilidade' => 'publico',
            'criador_id' => $criador_id,
            'data_criacao' => current_time('mysql'),
            'data_atualizacao' => current_time('mysql')
        ];
        
        $result = $wpdb->insert($projetos_table, $projeto_data);
        
        if ($result === false) {
            throw new Exception('Erro ao criar projeto padrão: ' . $wpdb->last_error);
        }
        
        // Adicionar criador como admin do projeto
        $membros_table = $wpdb->prefix . 'gc_projeto_membros';
        $wpdb->insert($membros_table, [
            'projeto_id' => 1,
            'usuario_id' => $criador_id,
            'role' => 'admin',
            'data_entrada' => current_time('mysql'),
            'ativo' => true
        ]);
        
        return 1;
    }
    
    /**
     * Adiciona campos projeto_id às tabelas existentes que não possuem
     */
    public static function adicionar_campos_projeto_id() {
        global $wpdb;
        
        $alteracoes = [];
        
        // Tabela de lançamentos
        $lancamentos_table = $wpdb->prefix . 'gc_lancamentos';
        $columns = $wpdb->get_results("DESCRIBE $lancamentos_table");
        $column_names = array_column($columns, 'Field');
        
        if (!in_array('projeto_id', $column_names)) {
            $wpdb->query("ALTER TABLE $lancamentos_table ADD COLUMN projeto_id int(11) DEFAULT 1 COMMENT 'ID do projeto (1 = projeto padrão)' AFTER numero_unico");
            $wpdb->query("ALTER TABLE $lancamentos_table ADD KEY projeto_id (projeto_id)");
            $alteracoes[] = 'lancamentos.projeto_id';
        }
        
        // Tabela de contestações
        $contestacoes_table = $wpdb->prefix . 'gc_contestacoes';
        $columns = $wpdb->get_results("DESCRIBE $contestacoes_table");
        $column_names = array_column($columns, 'Field');
        
        if (!in_array('projeto_id', $column_names)) {
            $wpdb->query("ALTER TABLE $contestacoes_table ADD COLUMN projeto_id int(11) DEFAULT 1 COMMENT 'ID do projeto (1 = projeto padrão)' AFTER lancamento_id");
            $wpdb->query("ALTER TABLE $contestacoes_table ADD KEY projeto_id (projeto_id)");
            $alteracoes[] = 'contestacoes.projeto_id';
        }
        
        // Tabela de relatórios
        $relatorios_table = $wpdb->prefix . 'gc_relatorios';
        $columns = $wpdb->get_results("DESCRIBE $relatorios_table");
        $column_names = array_column($columns, 'Field');
        
        if (!in_array('projeto_id', $column_names)) {
            $wpdb->query("ALTER TABLE $relatorios_table ADD COLUMN projeto_id int(11) DEFAULT 1 COMMENT 'ID do projeto (1 = projeto padrão)' AFTER autor_id");
            $wpdb->query("ALTER TABLE $relatorios_table ADD KEY projeto_id (projeto_id)");
            $alteracoes[] = 'relatorios.projeto_id';
        }
        
        // Tabela de configurações - modificar unique constraint
        $config_table = $wpdb->prefix . 'gc_configuracoes';
        $columns = $wpdb->get_results("DESCRIBE $config_table");
        $column_names = array_column($columns, 'Field');
        
        if (!in_array('projeto_id', $column_names)) {
            // Primeiro, remover constraint único antigo
            $wpdb->query("ALTER TABLE $config_table DROP INDEX chave");
            
            // Adicionar campo projeto_id
            $wpdb->query("ALTER TABLE $config_table ADD COLUMN projeto_id int(11) NULL COMMENT 'NULL para configurações globais, ID específico para projeto' AFTER descricao");
            
            // Adicionar novos índices
            $wpdb->query("ALTER TABLE $config_table ADD KEY chave (chave)");
            $wpdb->query("ALTER TABLE $config_table ADD KEY projeto_id (projeto_id)");
            $wpdb->query("ALTER TABLE $config_table ADD UNIQUE KEY chave_projeto (chave, projeto_id)");
            
            $alteracoes[] = 'configuracoes.projeto_id';
        }
        
        if (!empty($alteracoes)) {
            error_log('Gestão Coletiva: Campos projeto_id adicionados: ' . implode(', ', $alteracoes));
        }
        
        return $alteracoes;
    }
    
    /**
     * Migrar lançamentos existentes para o projeto do coletivo
     */
    public static function migrar_lancamentos_existentes($projeto_id) {
        global $wpdb;
        
        $lancamentos_table = $wpdb->prefix . 'gc_lancamentos';
        
        // Verificar se já existem lançamentos com projeto_id definido
        $lancamentos_sem_projeto = $wpdb->get_var(
            "SELECT COUNT(*) FROM $lancamentos_table WHERE projeto_id IS NULL OR projeto_id = 0"
        );
        
        if ($lancamentos_sem_projeto > 0) {
            // Atribuir todos os lançamentos existentes ao projeto do coletivo
            $result = $wpdb->update(
                $lancamentos_table,
                ['projeto_id' => $projeto_id],
                ['projeto_id' => null]
            );
            
            // Também pegar os que têm projeto_id = 0
            $wpdb->update(
                $lancamentos_table,
                ['projeto_id' => $projeto_id],
                ['projeto_id' => 0]
            );
            
            error_log("Gestão Coletiva: $lancamentos_sem_projeto lançamentos migrados para o projeto do coletivo (ID: $projeto_id)");
        }
        
        // Migrar contestações também
        $contestacoes_table = $wpdb->prefix . 'gc_contestacoes';
        if ($wpdb->get_var("SHOW TABLES LIKE '$contestacoes_table'")) {
            $contestacoes_sem_projeto = $wpdb->get_var(
                "SELECT COUNT(*) FROM $contestacoes_table WHERE projeto_id IS NULL OR projeto_id = 0"
            );
            
            if ($contestacoes_sem_projeto > 0) {
                $wpdb->update(
                    $contestacoes_table,
                    ['projeto_id' => $projeto_id],
                    ['projeto_id' => null]
                );
                
                $wpdb->update(
                    $contestacoes_table,
                    ['projeto_id' => $projeto_id],
                    ['projeto_id' => 0]
                );
                
                error_log("Gestão Coletiva: $contestacoes_sem_projeto contestações migradas para o projeto do coletivo");
            }
        }
        
        // Migrar relatórios
        $relatorios_table = $wpdb->prefix . 'gc_relatorios';
        if ($wpdb->get_var("SHOW TABLES LIKE '$relatorios_table'")) {
            $relatorios_sem_projeto = $wpdb->get_var(
                "SELECT COUNT(*) FROM $relatorios_table WHERE projeto_id IS NULL OR projeto_id = 0"
            );
            
            if ($relatorios_sem_projeto > 0) {
                $wpdb->update(
                    $relatorios_table,
                    ['projeto_id' => $projeto_id],
                    ['projeto_id' => null]
                );
                
                $wpdb->update(
                    $relatorios_table,
                    ['projeto_id' => $projeto_id],
                    ['projeto_id' => 0]
                );
                
                error_log("Gestão Coletiva: $relatorios_sem_projeto relatórios migrados para o projeto do coletivo");
            }
        }
    }
    
    // Método configurar_curso_principal_moodle removido - funcionalidade movida para Quilombo Laboratório
    
    /**
     * Obtém configuração por projeto (fallback para global)
     */
    public static function get_setting_by_project($key, $projeto_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_configuracoes';
        
        // Se projeto não especificado, usar projeto padrão
        if ($projeto_id === null) {
            $projeto_id = get_option('gc_projeto_padrao_id', 1);
        }
        
        // A tela de configurações do projeto grava a chave PIX com nome próprio
        if (in_array($key, array('chave_pix', 'nome_beneficiario_pix'), true)) {
            $do_projeto = self::get_setting("projeto_{$projeto_id}_{$key}_projeto");
            if ($do_projeto !== null && $do_projeto !== '') {
                return $do_projeto;
            }
        }
        
        // Primeiro, tentar configuração específica do projeto
        $valor = $wpdb->get_var($wpdb->prepare(
            "SELECT valor FROM $table_name WHERE chave = %s AND projeto_id = %d",
            $key,
            $projeto_id
        ));
        
        // Se não encontrou ou está vazia, tentar configuração global
        if ($valor === null || $valor === '') {
            $valor = $wpdb->get_var($wpdb->prepare(
                "SELECT valor FROM $table_name WHERE chave = %s AND projeto_id IS NULL",
                $key
            ));
        }
        
        return $valor;
    }
    
    /**
     * Atualiza configuração por projeto
     */
    public static function update_setting_by_project($key, $value, $projeto_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'gc_configuracoes';
        
        // Se projeto não especificado, usar projeto padrão
        if ($projeto_id === null) {
            $projeto_id = get_option('gc_projeto_padrao_id', 1);
        }
        
        // Verificar se a configuração já existe para este projeto
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE chave = %s AND projeto_id = %d",
            $key,
            $projeto_id
        ));
        
        if ($exists) {
            // Atualizar
            return $wpdb->update(
                $table_name,
                ['valor' => $value],
                ['chave' => $key, 'projeto_id' => $projeto_id]
            );
        } else {
            // Inserir
            return $wpdb->insert($table_name, [
                'chave' => $key,
                'valor' => $value,
                'projeto_id' => $projeto_id
            ]);
        }
    }
}