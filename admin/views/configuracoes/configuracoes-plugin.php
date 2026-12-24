<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options')) {
    wp_die(__('Você não tem permissão para acessar esta página.', 'gestao-coletiva'));
}

$configuracoes = array(
    'logo_url' => GC_Database::get_setting('logo_url'),
    'prazo_efetivacao_horas' => GC_Database::get_setting('prazo_efetivacao_horas'),
    'prazo_resposta_contestacao_horas' => GC_Database::get_setting('prazo_resposta_contestacao_horas'),
    'prazo_analise_resposta_horas' => GC_Database::get_setting('prazo_analise_resposta_horas'),
    'prazo_publicacao_disputa_horas' => GC_Database::get_setting('prazo_publicacao_disputa_horas'),
    'prazo_resolucao_disputa_dias' => GC_Database::get_setting('prazo_resolucao_disputa_dias'),
    'limite_contestacoes_por_lancamento' => GC_Database::get_setting('limite_contestacoes_por_lancamento'),
    'valor_maximo_doacao_anonima' => GC_Permissao::limite_geral(),
    'texto_agradecimento_certificado' => GC_Database::get_setting('texto_agradecimento_certificado'),
    'chave_pix' => GC_Database::get_setting('chave_pix'),
    'nome_beneficiario_pix' => GC_Database::get_setting('nome_beneficiario_pix')
);
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        ⚙️ <?php _e('Configurações Globais - Plugin', 'gestao-coletiva'); ?>
    </h1>
    
    <p class="description">
        <?php _e('Configure as definições globais que afetam todo o sistema e todos os projetos.', 'gestao-coletiva'); ?>
    </p>
    
    <hr class="wp-header-end">
    
    <form id="gc-form-configuracoes" method="post">
        <?php wp_nonce_field('gc_nonce', 'gc_nonce'); ?>
        
        <h2><?php _e('Identidade Visual', 'gestao-coletiva'); ?></h2>
        <p class="description">
            <?php _e('Configure a aparência e identidade visual global do sistema.', 'gestao-coletiva'); ?>
        </p>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="logo_url">
                        <?php _e('Logo da Organização', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <div class="gc-logo-upload">
                        <div class="gc-logo-preview">
                            <?php if (!empty($configuracoes['logo_url'])): ?>
                                <img src="<?php echo esc_url($configuracoes['logo_url']); ?>" alt="Logo atual" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; padding: 10px;">
                            <?php else: ?>
                                <div class="gc-no-logo" style="width: 200px; height: 100px; border: 2px dashed #ddd; display: flex; align-items: center; justify-content: center; color: #666;">
                                    <?php _e('Nenhum logo selecionado', 'gestao-coletiva'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="gc-logo-actions" style="margin-top: 10px;">
                            <input type="hidden" id="logo_url" name="logo_url" value="<?php echo esc_attr($configuracoes['logo_url']); ?>">
                            <button type="button" id="btn-selecionar-logo" class="button">
                                <?php _e('Selecionar Logo', 'gestao-coletiva'); ?>
                            </button>
                            <?php if (!empty($configuracoes['logo_url'])): ?>
                                <button type="button" id="btn-remover-logo" class="button">
                                    <?php _e('Remover Logo', 'gestao-coletiva'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <p class="description">
                            <?php _e('Logo usado em certificados, cabeçalhos administrativos e comunicações oficiais da plataforma.', 'gestao-coletiva'); ?>
                        </p>
                    </div>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('Prazos do Sistema', 'gestao-coletiva'); ?></h2>
        <p class="description">
            <?php _e('Prazos globais aplicados a todos os projetos da plataforma.', 'gestao-coletiva'); ?>
        </p>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="prazo_efetivacao_horas">
                        <?php _e('Prazo para Efetivação (horas)', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="number" 
                           name="prazo_efetivacao_horas" 
                           id="prazo_efetivacao_horas" 
                           value="<?php echo esc_attr($configuracoes['prazo_efetivacao_horas']); ?>" 
                           min="1" 
                           class="small-text">
                    <p class="description">
                        <?php _e('Tempo para administrador conferir créditos ou recibos de despesa.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="prazo_resposta_contestacao_horas">
                        <?php _e('Prazo para Resposta a Contestações (horas)', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="number" 
                           name="prazo_resposta_contestacao_horas" 
                           id="prazo_resposta_contestacao_horas" 
                           value="<?php echo esc_attr($configuracoes['prazo_resposta_contestacao_horas']); ?>" 
                           min="1" 
                           class="small-text">
                    <p class="description">
                        <?php _e('Tempo para responder contestações em qualquer projeto.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="prazo_analise_resposta_horas">
                        <?php _e('Prazo para Análise de Resposta (horas)', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="number" 
                           name="prazo_analise_resposta_horas" 
                           id="prazo_analise_resposta_horas" 
                           value="<?php echo esc_attr($configuracoes['prazo_analise_resposta_horas']); ?>" 
                           min="1" 
                           class="small-text">
                    <p class="description">
                        <?php _e('Tempo para quem contestou analisar a resposta. Sem análise no prazo, a resposta vale como aceita.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="prazo_publicacao_disputa_horas">
                        <?php _e('Prazo para Publicação de Disputas (horas)', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="number" 
                           name="prazo_publicacao_disputa_horas" 
                           id="prazo_publicacao_disputa_horas" 
                           value="<?php echo esc_attr($configuracoes['prazo_publicacao_disputa_horas']); ?>" 
                           min="1" 
                           class="small-text">
                    <p class="description">
                        <?php _e('Tempo para publicar disputas no blog.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="prazo_resolucao_disputa_dias">
                        <?php _e('Prazo para Resolução de Disputas (dias)', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="number" 
                           name="prazo_resolucao_disputa_dias" 
                           id="prazo_resolucao_disputa_dias" 
                           value="<?php echo esc_attr($configuracoes['prazo_resolucao_disputa_dias']); ?>" 
                           min="1" 
                           class="small-text">
                    <p class="description">
                        <?php _e('Tempo para votação comunitária sobre disputas.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('Limites e Regras Globais', 'gestao-coletiva'); ?></h2>
        <p class="description">
            <?php _e('Limitações aplicadas a todos os projetos da plataforma.', 'gestao-coletiva'); ?>
        </p>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="limite_contestacoes_por_lancamento">
                        <?php _e('Limite de Contestações por Lançamento', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="number" 
                           name="limite_contestacoes_por_lancamento" 
                           id="limite_contestacoes_por_lancamento" 
                           value="<?php echo esc_attr($configuracoes['limite_contestacoes_por_lancamento']); ?>" 
                           min="1" 
                           class="small-text"
                           placeholder="<?php _e('Deixe em branco para ilimitado', 'gestao-coletiva'); ?>">
                    <p class="description">
                        <?php _e('Número máximo de contestações por lançamento em qualquer projeto.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('Limite para doações anônimas', 'gestao-coletiva'); ?></th>
                <td>
                    <fieldset>
                        <label><input type="radio" name="limite_anonimo_modo" value="unico" <?php checked(GC_Permissao::limite_unico()); ?>>
                            <?php _e('Único: o mesmo valor para todos os projetos', 'gestao-coletiva'); ?></label><br>
                        <label><input type="radio" name="limite_anonimo_modo" value="projeto" <?php checked(!GC_Permissao::limite_unico()); ?>>
                            <?php _e('Por projeto: cada um pode definir o seu; quem não definir usa este', 'gestao-coletiva'); ?></label>
                    </fieldset>
                    <p>
                        <label for="valor_maximo_doacao_anonima"><?php _e('Valor (R$):', 'gestao-coletiva'); ?></label>
                        <input type="number" name="valor_maximo_doacao_anonima" id="valor_maximo_doacao_anonima"
                               value="<?php echo esc_attr($configuracoes['valor_maximo_doacao_anonima']); ?>"
                               min="0" step="0.01" style="width: 10em;" placeholder="100,00">
                    </p>
                    <p class="description">
                        <?php _e('Acima deste valor, só contribui quem tem cadastro no site, e a autoria aparece. Zero exige cadastro para qualquer valor.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('Textos e Mensagens Globais', 'gestao-coletiva'); ?></h2>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="texto_agradecimento_certificado">
                        <?php _e('Texto de Agradecimento para Certificados', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <textarea name="texto_agradecimento_certificado" 
                              id="texto_agradecimento_certificado" 
                              rows="3" 
                              cols="50" 
                              class="large-text"><?php echo esc_textarea($configuracoes['texto_agradecimento_certificado']); ?></textarea>
                    <p class="description">
                        <?php _e('Texto padrão nos certificados de doação da plataforma.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('Contribuições Recorrentes', 'gestao-coletiva'); ?></h2>
        <p class="description">
            <?php _e('A contribuição recorrente é um compromisso: entra na previsão do projeto e só conta como recebida depois de confirmada. Quem a assume concorda em receber lembretes por e-mail.', 'gestao-coletiva'); ?>
        </p>
        
        <table class="form-table">
            <tr>
                <th scope="row"><label for="lembrete_dias"><?php _e('Quando enviar os lembretes', 'gestao-coletiva'); ?></label></th>
                <td>
                    <input type="text" name="lembrete_dias" id="lembrete_dias" class="small-text" style="width: 10em;" value="<?php echo esc_attr(GC_Compromisso::config('lembrete_dias')); ?>">
                    <p class="description"><?php printf(esc_html__('Dias antes do vencimento, de 0 a %d, separados por vírgula. "3" envia um lembrete, três dias antes; "3, 0" envia também no dia. Vazio desliga os lembretes e o pedido de concordância.', 'gestao-coletiva'), GC_Compromisso::DIAS_MAXIMO); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="instrucao_recorrencia_banco"><?php _e('Pedido para programar no banco', 'gestao-coletiva'); ?></label></th>
                <td>
                    <textarea name="instrucao_recorrencia_banco" id="instrucao_recorrencia_banco" rows="3" class="large-text"><?php echo esc_textarea(GC_Compromisso::config('instrucao_recorrencia_banco')); ?></textarea>
                    <p class="description"><?php _e('Aparece ao escolher uma frequência, junto da chave PIX e nos e-mails. Vazio não mostra nada.', 'gestao-coletiva'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="texto_aceite_lembrete"><?php _e('Texto da concordância', 'gestao-coletiva'); ?></label></th>
                <td>
                    <textarea name="texto_aceite_lembrete" id="texto_aceite_lembrete" rows="2" class="large-text"><?php echo esc_textarea(GC_Compromisso::config('texto_aceite_lembrete')); ?></textarea>
                    <p class="description"><?php _e('A pessoa precisa marcar para assumir a contribuição recorrente. {lembretes} mostra a quantidade e os dias do campo "Quando enviar os lembretes"; {quando} mostra só os dias. Vazio volta ao texto padrão.', 'gestao-coletiva'); ?></p>
                    <?php if (GC_Compromisso::dias()): ?>
                    <p class="description"><strong><?php _e('Com o que está salvo, a pessoa lê:', 'gestao-coletiva'); ?></strong> <?php echo esc_html(GC_Compromisso::texto_aceite()); ?></p>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lembrete_assunto"><?php _e('Assunto do lembrete', 'gestao-coletiva'); ?></label></th>
                <td><input type="text" name="lembrete_assunto" id="lembrete_assunto" class="large-text" value="<?php echo esc_attr(GC_Compromisso::config('lembrete_assunto')); ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="lembrete_texto"><?php _e('Texto do lembrete', 'gestao-coletiva'); ?></label></th>
                <td>
                    <textarea name="lembrete_texto" id="lembrete_texto" rows="14" class="large-text"><?php echo esc_textarea(GC_Compromisso::config('lembrete_texto')); ?></textarea>
                    <p class="description"><?php _e('O site preenche: {nome}, {projeto}, {valor}, {data}, {frequencia}, {lembretes}, {quando}, {numero}, {chave_pix}, {beneficiario}, {aviso_coletivo}, {instrucao} e {link}. A linha de um dado que não existe é retirada. Vazio volta ao texto padrão.', 'gestao-coletiva'); ?></p>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('🏛️ Configurações do Coletivo', 'gestao-coletiva'); ?></h2>
        <p class="description">
            <?php _e('Configurações do coletivo principal da plataforma. Essas configurações podem ser herdadas ou sobrescritas por trilhas/projetos específicos.', 'gestao-coletiva'); ?>
        </p>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="chave_pix">
                        <?php _e('Chave PIX do Coletivo', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="text" 
                           name="chave_pix" 
                           id="chave_pix" 
                           value="<?php echo esc_attr($configuracoes['chave_pix']); ?>" 
                           class="regular-text"
                           placeholder="<?php _e('exemplo@email.com, CPF, telefone, ou chave aleatória', 'gestao-coletiva'); ?>">
                    <p class="description">
                        <?php _e('Chave PIX da organização para doações diretas ao coletivo.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="nome_beneficiario_pix">
                        <?php _e('Nome do Beneficiário do Coletivo', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="text" 
                           name="nome_beneficiario_pix" 
                           id="nome_beneficiario_pix" 
                           value="<?php echo esc_attr($configuracoes['nome_beneficiario_pix']); ?>" 
                           class="regular-text"
                           placeholder="<?php _e('Nome completo do titular da conta', 'gestao-coletiva'); ?>">
                    <p class="description">
                        <?php _e('Nome que aparecerá para doadores do coletivo.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <!-- Configurações específicas do coletivo -->
            <tr>
                <th scope="row"><label for="aviso_pix_coletivo"><?php _e('Aviso em projetos sem PIX próprio', 'gestao-coletiva'); ?></label></th>
                <td>
                    <textarea name="aviso_pix_coletivo" id="aviso_pix_coletivo" rows="3" class="large-text"><?php echo esc_textarea(GC_Compromisso::config('aviso_pix_coletivo')); ?></textarea>
                    <p class="description"><?php _e('Aparece antes da doação e junto da chave PIX quando o projeto não indicou a dele. O site preenche {projeto} e {coletivo}. Vazio volta ao texto padrão.', 'gestao-coletiva'); ?></p>
                </td>
            </tr>
            
            <?php 
            $coletivo_id = (int) get_option('gc_projeto_padrao_id', 1);
            $coletivo = GC_Projeto::get_by_id($coletivo_id);
            $configuracoes_coletivo = $coletivo ? GC_Projeto::get_configurations($coletivo_id) : array();
            ?>
            
            <tr>
                <th colspan="2">
                    <h3 style="margin: 20px 0 10px 0; color: #23282d;"><?php _e('Configurações Específicas do Coletivo', 'gestao-coletiva'); ?></h3>
                </th>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="chave_pix_coletivo_especifica">
                        <?php _e('PIX Específico do Coletivo', 'gestao-coletiva'); ?>
                    </label>
                </th>
                <td>
                    <input type="text" 
                           name="chave_pix_coletivo_especifica" 
                           id="chave_pix_coletivo_especifica" 
                           value="<?php echo esc_attr($configuracoes_coletivo['chave_pix_projeto'] ?? ''); ?>" 
                           class="regular-text"
                           placeholder="<?php _e('Deixe em branco para usar PIX principal', 'gestao-coletiva'); ?>">
                    <p class="description">
                        <?php _e('PIX específico apenas para doações ao coletivo. Se vazio, usa o PIX principal.', 'gestao-coletiva'); ?>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="limite_anonimo_coletivo"><?php _e('Limite para doações anônimas ao Coletivo (R$)', 'gestao-coletiva'); ?></label>
                </th>
                <td>
                    <input type="number" name="limite_anonimo_coletivo" id="limite_anonimo_coletivo"
                           value="<?php echo esc_attr(GC_Permissao::limite_do_projeto($coletivo_id)); ?>"
                           min="0" step="0.01" style="width: 10em;" <?php disabled(GC_Permissao::limite_unico()); ?>>
                    <p class="description"><strong><?php echo esc_html(GC_Permissao::descricao_do_limite($coletivo_id)); ?></strong></p>
                    <p class="description"><?php _e('Só vale na opção "Por projeto". Vazio usa o valor geral, definido acima.', 'gestao-coletiva'); ?></p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(__('Salvar Configurações do Coletivo', 'gestao-coletiva'), 'primary', 'submit', true, array('id' => 'submit-configuracoes')); ?>
    </form>
    
    <hr>
    
    <h2><?php _e('Informações do Sistema', 'gestao-coletiva'); ?></h2>
    <table class="form-table">
        <tr>
            <th scope="row"><?php _e('Versão do Plugin:', 'gestao-coletiva'); ?></th>
            <td><?php echo GC_VERSION; ?></td>
        </tr>
        <tr>
            <th scope="row"><?php _e('Próximo Processamento:', 'gestao-coletiva'); ?></th>
            <td><?php echo wp_next_scheduled('gc_processar_vencimentos') ? wp_date('d/m/Y H:i', wp_next_scheduled('gc_processar_vencimentos')) : __('Não agendado', 'gestao-coletiva'); ?></td>
        </tr>
        <tr>
            <th scope="row"><?php _e('Status do Cron:', 'gestao-coletiva'); ?></th>
            <td>
                <?php if (wp_next_scheduled('gc_processar_vencimentos')): ?>
                    <span style="color: green;"><?php _e('Ativo', 'gestao-coletiva'); ?></span>
                <?php else: ?>
                    <span style="color: red;"><?php _e('Inativo', 'gestao-coletiva'); ?></span>
                <?php endif; ?>
            </td>
        </tr>
    </table>
    
    <h3><?php _e('Ações de Sistema', 'gestao-coletiva'); ?></h3>
    <p>
        <button type="button" id="btn-processar-vencimentos" class="button">
            <?php _e('Processar Vencimentos Agora', 'gestao-coletiva'); ?>
        </button>
        <span class="description">
            <?php _e('Executa manualmente o processamento de lançamentos e contestações vencidas.', 'gestao-coletiva'); ?>
        </span>
    </p>
    
    
    <h3 style="color: #d63638;"><?php _e('⚠️ Zona de Perigo - Limpeza de Dados', 'gestao-coletiva'); ?></h3>
    <div class="notice notice-warning">
        <p><strong><?php _e('ATENÇÃO:', 'gestao-coletiva'); ?></strong> <?php _e('As ações abaixo são IRREVERSÍVEIS e afetam TODOS os projetos. Faça backup antes de prosseguir.', 'gestao-coletiva'); ?></p>
    </div>
    
    <table class="form-table">
        <?php $repetidos = count(GC_Database::ids_repetidos()); ?>
        <?php if ($repetidos): ?>
        <tr>
            <th scope="row"><?php _e('Lançamentos Repetidos', 'gestao-coletiva'); ?></th>
            <td>
                <button type="button" id="btn-limpar-repetidos" class="button button-secondary">
                    <?php printf(esc_html__('Apagar %d lançamentos repetidos', 'gestao-coletiva'), $repetidos); ?>
                </button>
                <p class="description">
                    <?php _e('Cópias da mesma ocorrência de lançamentos recorrentes, criadas por versões anteriores. Todas expiradas: o saldo não muda. Fica uma de cada, e as apagadas são guardadas antes em uma tabela do banco de dados.', 'gestao-coletiva'); ?>
                </p>
            </td>
        </tr>
        <?php endif; ?>
        <tr>
            <th scope="row"><?php _e('Limpar Lançamentos por Período', 'gestao-coletiva'); ?></th>
            <td>
                <fieldset>
                    <label>
                        <?php _e('Data inicial:', 'gestao-coletiva'); ?> 
                        <input type="date" id="data-inicial-limpeza" class="regular-text">
                    </label>
                    <br><br>
                    <label>
                        <?php _e('Data final:', 'gestao-coletiva'); ?> 
                        <input type="date" id="data-final-limpeza" class="regular-text">
                    </label>
                    <br><br>
                    <button type="button" id="btn-limpar-periodo" class="button button-secondary">
                        <?php _e('Limpar Lançamentos do Período', 'gestao-coletiva'); ?>
                    </button>
                    <p class="description">
                        <?php _e('Remove lançamentos e contestações de TODOS os projetos no período especificado.', 'gestao-coletiva'); ?>
                    </p>
                </fieldset>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php _e('Limpar Todos os Dados', 'gestao-coletiva'); ?></th>
            <td>
                <fieldset>
                    <label>
                        <input type="checkbox" id="confirmar-limpeza-total"> 
                        <?php _e('Confirmo que quero apagar TODOS os dados (lançamentos, contestações, relatórios e configurações)', 'gestao-coletiva'); ?>
                    </label>
                    <br><br>
                    <button type="button" id="btn-limpar-tudo" class="button button-secondary" disabled>
                        <?php _e('🗑️ Apagar Todos os Dados', 'gestao-coletiva'); ?>
                    </button>
                    <p class="description" style="color: #d63638;">
                        <?php _e('Apaga lançamentos, histórico de edições, contestações, a lista de relatórios e todas as configurações, inclusive as de cada projeto. Os projetos e os membros são mantidos. Esta ação NÃO PODE ser desfeita!', 'gestao-coletiva'); ?>
                    </p>
                </fieldset>
            </td>
        </tr>
    </table>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Seletor de mídia para logo
    var gc_media_uploader;
    
    $('#btn-selecionar-logo').on('click', function(e) {
        e.preventDefault();
        
        // Se o uploader já existe, reabre
        if (gc_media_uploader) {
            gc_media_uploader.open();
            return;
        }
        
        // Cria o seletor de mídia
        gc_media_uploader = wp.media({
            title: '<?php _e("Selecionar Logo", "gestao-coletiva"); ?>',
            button: {
                text: '<?php _e("Usar esta imagem", "gestao-coletiva"); ?>'
            },
            library: {
                type: 'image'
            },
            multiple: false
        });
        
        // Quando uma imagem for selecionada
        gc_media_uploader.on('select', function() {
            var attachment = gc_media_uploader.state().get('selection').first().toJSON();
            
            // Atualizar campo hidden
            $('#logo_url').val(attachment.url);
            
            // Atualizar preview
            $('.gc-logo-preview').html('<img src="' + attachment.url + '" alt="Logo selecionado" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; padding: 10px;">');
            
            // Mostrar botão remover se não existe
            if (!$('#btn-remover-logo').length) {
                $('.gc-logo-actions').append('<button type="button" id="btn-remover-logo" class="button"><?php _e("Remover Logo", "gestao-coletiva"); ?></button>');
            }
        });
        
        // Abre o seletor
        gc_media_uploader.open();
    });
    
    // Remover logo
    $(document).on('click', '#btn-remover-logo', function(e) {
        e.preventDefault();
        
        if (confirm('<?php _e("Tem certeza que deseja remover o logo?", "gestao-coletiva"); ?>')) {
            $('#logo_url').val('');
            $('.gc-logo-preview').html('<div class="gc-no-logo" style="width: 200px; height: 100px; border: 2px dashed #ddd; display: flex; align-items: center; justify-content: center; color: #666;"><?php _e("Nenhum logo selecionado", "gestao-coletiva"); ?></div>');
            $(this).remove();
        }
    });
    
    $('input[name="limite_anonimo_modo"]').on('change', function() {
        $('#limite_anonimo_coletivo').prop('disabled', this.value === 'unico');
    });
    
    // Salvar configurações
    $('#gc-form-configuracoes').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        formData += '&action=gc_salvar_configuracoes&nonce=' + gc_ajax.nonce;
        
        $('#submit-configuracoes').prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    alert(response.data);
                } else {
                    alert('<?php _e("Erro:", "gestao-coletiva"); ?> ' + response.data);
                }
                $('#submit-configuracoes').prop('disabled', false);
            },
            error: function() {
                alert('<?php _e("Erro ao processar solicitação", "gestao-coletiva"); ?>');
                $('#submit-configuracoes').prop('disabled', false);
            }
        });
    });
    
});
</script>