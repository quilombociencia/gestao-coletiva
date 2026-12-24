<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Contribuição recorrente é um compromisso: entra na previsão do projeto antes de ser paga.
 * Quem o assume concorda em receber lembretes por e-mail. O aceite fica no primeiro
 * lançamento da série
 */
class GC_Compromisso {
    
    const DIAS_MAXIMO = 15;
    
    /**
     * Configuração em vigor. Só os dias e a instrução aceitam ficar vazios:
     * sem dias não há lembretes nem aceite; sem instrução, nada é pedido sobre o banco
     */
    public static function config($chave) {
        global $wpdb;
        
        // get_setting() não serve: o WordPress devolve null tanto para vazio quanto para ausente
        $valores = $wpdb->get_col($wpdb->prepare(
            "SELECT valor FROM {$wpdb->prefix}gc_configuracoes WHERE chave = %s AND projeto_id IS NULL",
            $chave
        ));
        $valor = $valores ? (string) $valores[0] : null;
        $aceita_vazio = in_array($chave, array('lembrete_dias', 'instrucao_recorrencia_banco'), true);
        
        if ($valor !== null && ($valor !== '' || $aceita_vazio)) {
            return self::reconhecer_nome_do_campo($valor);
        }
        
        $padroes = self::padroes();
        return $padroes[$chave];
    }
    
    /**
     * Quem escreve {Quando enviar os lembretes}, o nome do campo, espera ver o valor dele. A frase em volta
     * só serviria para um lembrete com dias de antecedência: trocada inteira, concorda com qualquer valor
     */
    private static function reconhecer_nome_do_campo($texto) {
        $campo = '\{\s*quando enviar os lembretes\s*\}(?:\s+antes\b(?:\s+d[ae]\b)?(?:\s+data\b)?(?:\s+d[ae]\s+recorrência)?)?';
        $texto = preg_replace('/(?:um|1|\d+)\s*(?:\(\d+\)\s*)?lembretes?\s+por\s+e-?mail\s*,?\s*' . $campo . '/iu', '{lembretes}', $texto);
        return preg_replace('/' . $campo . '/iu', '{quando}', $texto);
    }
    
    /**
     * Concordância como a pessoa lê, com os dias que estão configurados
     */
    public static function texto_aceite() {
        $dias = self::dias();
        return strtr(self::config('texto_aceite_lembrete'), array(
            '{lembretes}' => self::lembretes_por_extenso($dias),
            '{quando}' => self::quando_por_extenso($dias)
        ));
    }
    
    public static function padroes() {
        return array(
            'lembrete_dias' => '3',
            'instrucao_recorrencia_banco' => __('Pedimos que você programe esta contribuição no aplicativo do seu banco, com o Pix agendado recorrente. Assim ela acontece sem que você precise se lembrar. O site não faz a cobrança.', 'gestao-coletiva'),
            'aviso_pix_coletivo' => __('{projeto} ainda não indicou uma chave PIX própria. Sua contribuição vai para o sustento de {coletivo} e de todos os projetos do site, e não deste projeto em particular. Ela aparece nas contas de {coletivo}.', 'gestao-coletiva'),
            'texto_aceite_lembrete' => __('Assumo este compromisso com o projeto e concordo em receber {lembretes}. Posso cancelar quando quiser.', 'gestao-coletiva'),
            'lembrete_assunto' => __('Lembrete: sua contribuição para {projeto}', 'gestao-coletiva'),
            'lembrete_texto' => __("Olá, {nome}!\n\nEssa mensagem é apenas um lembrete. Sua contribuição {frequencia} de {valor} para {projeto} está prevista para o dia {data}.\nSe você configurou a sua contribuição como recorrente no aplicativo do seu banco, não é necessário fazer nada.\n\nSe você não configurou, os dados para a contribuição são:\nChave PIX: {chave_pix}\nBeneficiário: {beneficiario}\n\n{aviso_coletivo}\n\n{instrucao}\n\nVocê pode acompanhar ou cancelar a sua contribuição na página de gestão colaborativa do projeto:\n{link}\n\nObrigado por sustentar este projeto!", 'gestao-coletiva')
        );
    }
    
    /**
     * "3, 0" vira [3, 0]: três dias antes e no dia. Erro se houver algo que não seja um dia válido
     */
    public static function ler_dias($texto) {
        $dias = array();
        foreach (preg_split('/[\s,;]+/', (string) $texto, -1, PREG_SPLIT_NO_EMPTY) as $dia) {
            if (!ctype_digit($dia) || (int) $dia > self::DIAS_MAXIMO) {
                return new WP_Error('invalid_days', sprintf(
                    __('Os dias dos lembretes precisam ser números de 0 a %d, separados por vírgula. Nada foi salvo.', 'gestao-coletiva'),
                    self::DIAS_MAXIMO
                ));
            }
            $dias[] = (int) $dia;
        }
        
        $dias = array_values(array_unique($dias));
        rsort($dias);
        return $dias;
    }
    
    public static function dias() {
        $dias = self::ler_dias(self::config('lembrete_dias'));
        return is_wp_error($dias) ? array() : $dias;
    }
    
    /**
     * Quantos lembretes e quando, para que a concordância diga exatamente o que será enviado
     */
    public static function lembretes_por_extenso($dias) {
        $quantos = count($dias) === 1
            ? __('um (01) lembrete por e-mail', 'gestao-coletiva')
            : sprintf(__('%d lembretes por e-mail', 'gestao-coletiva'), count($dias));
        
        return $quantos . ', ' . self::quando_por_extenso($dias);
    }
    
    /**
     * O campo "Quando enviar os lembretes" em palavras: "3 dias antes da data de recorrência"
     */
    public static function quando_por_extenso($dias) {
        $antes = array_values(array_filter($dias));
        $no_dia = in_array(0, $dias, true);
        $quando = '';
        
        if ($antes) {
            $ultimo = array_pop($antes);
            $numeros = $antes ? implode(', ', $antes) . __(' e ', 'gestao-coletiva') . $ultimo : $ultimo;
            $quando = sprintf(
                !$antes && $ultimo === 1
                    ? __('%s dia antes da data de recorrência', 'gestao-coletiva')
                    : __('%s dias antes da data de recorrência', 'gestao-coletiva'),
                $numeros
            );
            $quando .= $no_dia ? __(' e na própria data', 'gestao-coletiva') : '';
        } elseif ($no_dia) {
            $quando = __('na data de recorrência', 'gestao-coletiva');
        }
        
        return $quando;
    }
    
    /**
     * Uma contribuição recorrente precisa do aceite, se os lembretes estiverem ligados
     */
    public static function precisa_aceite($tipo, $recorrencia) {
        return $tipo === 'receita' && $recorrencia !== 'unica' && self::dias();
    }
    
    /**
     * Instrução e aceite para os formulários. Começa escondido e desligado:
     * cada tela mostra quando a frequência for recorrente
     */
    public static function campo_aceite() {
        $instrucao = self::config('instrucao_recorrencia_banco');
        ?>
        <div class="gc-compromisso" style="display: none; padding: 15px 20px; border-left: 4px solid #0073aa; background: #f0f8ff; border-radius: 4px; max-width: 700px;">
            <p style="margin-top: 0;"><?php _e('A contribuição recorrente é um compromisso com o projeto. Ela entra na previsão de recursos e só conta como recebida depois que o pagamento é confirmado.', 'gestao-coletiva'); ?></p>
            <?php if ($instrucao !== ''): ?>
                <p><?php echo nl2br(esc_html($instrucao)); ?></p>
            <?php endif; ?>
            <?php if (self::dias()): ?>
                <label style="display: block; margin: 0; font-weight: normal;">
                    <input type="checkbox" name="aceita_lembretes" value="1" required disabled style="width: auto;">
                    <?php echo esc_html(self::texto_aceite()); ?>
                </label>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Quantos compromissos estão ativos: cada série conta uma vez, e não uma por mês
     */
    public static function contar_ativos($projeto_id) {
        global $wpdb;
        
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT COALESCE(lancamento_pai_id, id)) FROM {$wpdb->prefix}gc_lancamentos
             WHERE projeto_id = %d AND tipo = 'receita' AND recorrencia != 'unica' AND recorrencia_ativa = 1",
            $projeto_id
        ));
    }
    
    /**
     * O primeiro lançamento da série
     */
    public static function origem($lancamento) {
        return $lancamento->lancamento_pai_id ? GC_Lancamento::obter($lancamento->lancamento_pai_id) : $lancamento;
    }
    
    /**
     * Aceite de quem já contribuía antes de existirem os lembretes
     */
    public static function aceitar($lancamento_id) {
        global $wpdb;
        
        $lancamento = GC_Lancamento::obter($lancamento_id);
        $origem = $lancamento ? self::origem($lancamento) : null;
        
        if (!$origem || !get_current_user_id() || (int) $origem->autor_id !== get_current_user_id()) {
            return new WP_Error('permission_denied', __('Só quem assumiu o compromisso pode aceitar os lembretes', 'gestao-coletiva'));
        }
        
        if (!$origem->recorrencia_ativa || !self::precisa_aceite($origem->tipo, $origem->recorrencia)) {
            return new WP_Error('not_available', __('Não há lembretes para este lançamento', 'gestao-coletiva'));
        }
        
        return false !== $wpdb->update(
            $wpdb->prefix . 'gc_lancamentos',
            array('lembretes_aceitos_em' => current_time('mysql')),
            array('id' => $origem->id)
        );
    }
    
    /**
     * Logo depois do registro: os dados do pagamento, o pedido sobre o banco e como cancelar
     */
    public static function enviar_confirmacao($lancamento_id) {
        $lancamento = GC_Lancamento::obter($lancamento_id);
        if (!$lancamento || empty($lancamento->lembretes_aceitos_em)) {
            return false;
        }
        
        return self::enviar(
            $lancamento,
            $lancamento->data_criacao,
            __('Seu compromisso com {projeto}', 'gestao-coletiva'),
            __("Olá, {nome}!\n\nRegistramos seu compromisso de contribuição {frequencia} de {valor} para {projeto}, com o número {numero}, a partir de {data}. A contribuição seguinte está prevista para {proxima}.\n\nChave PIX: {chave_pix}\nBeneficiário: {beneficiario}\n\n{aviso_coletivo}\n\n{instrucao}\n\nVocê vai receber {lembretes}. Para acompanhar ou cancelar o compromisso, acesse:\n{link}\n\nObrigado por sustentar este projeto!", 'gestao-coletiva')
        );
    }
    
    /**
     * Envia o que estiver na hora, no máximo um lembrete por compromisso. Devolve quantos saíram
     */
    public static function enviar_lembretes($limite = 50) {
        global $wpdb;
        
        $dias = self::dias();
        if (!$dias) {
            return 0;
        }
        
        $tabela = $wpdb->prefix . 'gc_lancamentos';
        $hoje = current_time('Y-m-d');
        $ultimo_dia = current_datetime()->modify('+' . max($dias) . ' days')->format('Y-m-d');
        
        // A ocorrência de hoje pode já ter sido criada; as próximas ainda são só a data prevista
        $series = $wpdb->get_results($wpdb->prepare(
            "SELECT s.*, h.id AS ocorrencia_id, h.estado AS ocorrencia_estado FROM $tabela s
             LEFT JOIN $tabela h ON h.lancamento_pai_id = s.id AND DATE(h.data_criacao) = %s
             WHERE s.lancamento_pai_id IS NULL AND s.tipo = 'receita' AND s.recorrencia != 'unica'
             AND s.recorrencia_ativa = 1 AND s.lembretes_aceitos_em IS NOT NULL
             AND (h.id IS NOT NULL OR DATE(s.data_proxima_recorrencia) BETWEEN %s AND %s)
             ORDER BY s.id",
            $hoje,
            $hoje,
            $ultimo_dia
        ));
        
        $enviados = 0;
        foreach ($series as $serie) {
            if ($enviados >= $limite) {
                break;
            }
            
            // Já confirmada, contestada ou cancelada: não há o que lembrar
            if ($serie->ocorrencia_id && $serie->ocorrencia_estado !== 'previsto') {
                continue;
            }
            
            $data = $serie->ocorrencia_id ? $hoje : substr($serie->data_proxima_recorrencia, 0, 10);
            $faltam = (int) (new DateTime($hoje))->diff(new DateTime($data))->days;
            $devidos = array_filter($dias, function($dia) use ($faltam) {
                return $dia >= $faltam;
            });
            if (!$devidos || !GC_Permissao::pode('lancar_receita', $serie->projeto_id, $serie->autor_id)) {
                continue;
            }
            
            $dia = min($devidos);
            $anterior = explode('|', (string) $serie->ultimo_lembrete);
            if ($anterior[0] === $data && (int) $anterior[1] <= $dia) {
                continue;
            }
            
            // Reservar antes de enviar: dois processamentos ao mesmo tempo não repetem o e-mail
            $reservado = $wpdb->query($wpdb->prepare(
                "UPDATE $tabela SET ultimo_lembrete = %s WHERE id = %d AND COALESCE(ultimo_lembrete, '') = %s",
                "$data|$dia",
                $serie->id,
                (string) $serie->ultimo_lembrete
            ));
            if (!$reservado) {
                continue;
            }
            
            if (self::enviar($serie, $data, self::config('lembrete_assunto'), self::config('lembrete_texto'))) {
                $enviados++;
            } else {
                // Não saiu: tentar de novo no próximo processamento
                $wpdb->update($tabela, array('ultimo_lembrete' => $serie->ultimo_lembrete), array('id' => $serie->id));
            }
        }
        
        return $enviados;
    }
    
    private static function enviar($lancamento, $data, $assunto, $texto) {
        $pessoa = get_userdata($lancamento->autor_id);
        $projeto = GC_Projeto::get_by_id($lancamento->projeto_id);
        if (!$pessoa || !is_email($pessoa->user_email) || !$projeto) {
            return false;
        }
        
        $frequencias = array(
            'mensal' => __('mensal', 'gestao-coletiva'),
            'trimestral' => __('trimestral', 'gestao-coletiva'),
            'anual' => __('anual', 'gestao-coletiva')
        );
        $chave_pix = (string) GC_Database::get_setting_by_project('chave_pix', $projeto->id);
        $beneficiario = (string) GC_Database::get_setting_by_project('nome_beneficiario_pix', $projeto->id);
        
        $aviso_coletivo = GC_Projeto::aviso_pix_coletivo($lancamento->projeto_origem_id ?: $projeto->id);
        
        // Sem chave PIX, o parágrafo que apresenta os dados do pagamento não faz sentido
        if ($chave_pix === '') {
            $texto = implode("\n\n", array_filter(preg_split('/\R\h*\R/u', $texto), function($paragrafo) {
                return strpos($paragrafo, '{chave_pix}') === false || strpos($paragrafo, '{data}') !== false;
            }));
        }
        
        // Sem o dado, a linha inteira sai do e-mail
        foreach (array('{chave_pix}' => $chave_pix, '{beneficiario}' => $beneficiario, '{aviso_coletivo}' => $aviso_coletivo, '{instrucao}' => self::config('instrucao_recorrencia_banco')) as $marca => $valor) {
            if ($valor === '') {
                $texto = preg_replace('/^.*' . preg_quote($marca, '/') . '.*\R?/mu', '', $texto);
            }
        }
        
        $trocas = array(
            '{nome}' => $pessoa->display_name,
            '{projeto}' => $projeto->nome,
            '{valor}' => 'R$ ' . number_format($lancamento->valor, 2, ',', '.'),
            '{data}' => mysql2date('d/m/Y', $data),
            '{proxima}' => $lancamento->data_proxima_recorrencia ? mysql2date('d/m/Y', $lancamento->data_proxima_recorrencia) : '',
            '{frequencia}' => $frequencias[$lancamento->recorrencia] ?? '',
            '{frequência}' => $frequencias[$lancamento->recorrencia] ?? '',
            '{lembretes}' => self::lembretes_por_extenso(self::dias()),
            '{quando}' => self::quando_por_extenso(self::dias()),
            '{numero}' => $lancamento->numero_unico,
            '{chave_pix}' => $chave_pix,
            '{beneficiario}' => $beneficiario,
            '{aviso_coletivo}' => $aviso_coletivo,
            '{instrucao}' => self::config('instrucao_recorrencia_banco'),
            '{link}' => add_query_arg('numero', $lancamento->numero_unico, home_url('/projeto/' . $projeto->slug . '/lancamentos/'))
        );
        
        $assunto = preg_replace('/\s+/u', ' ', wp_specialchars_decode(strtr($assunto, $trocas), ENT_QUOTES));
        $texto = preg_replace('/(\R){3,}/u', "\n\n", strtr($texto, $trocas));
        
        return wp_mail($pessoa->user_email, $assunto, $texto);
    }
}
