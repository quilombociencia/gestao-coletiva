<?php
if (!defined('ABSPATH')) {
    exit;
}

// $projeto foi definido no shortcode
if (!$projeto) {
    return;
}

$mostrar_cabecalho = ($atts['cabecalho'] ?? 'sim') !== 'nao';

// Verificar se usuário pode contribuir
$pode_contribuir = GC_Permissao::pode('lancar_receita', $projeto->id);

// Obter configurações do projeto
$chave_pix = GC_Database::get_setting_by_project('chave_pix', $projeto->id);
$nome_beneficiario = GC_Database::get_setting_by_project('nome_beneficiario_pix', $projeto->id);

// Obter lançamentos do projeto
$lancamentos_recentes = GC_Lancamento::listar([
    'projeto_id' => $projeto->id,
    'limit' => 50,
    'order' => 'data_criacao DESC'
]);

// Obter resumo financeiro
$resumo = GC_Projeto::get_financial_summary($projeto->id);

// Processar parâmetros da URL
$numero_busca = isset($_GET['numero']) ? sanitize_text_field($_GET['numero']) : '';
$lancamento_detalhado = null;

if (!empty($numero_busca)) {
    $lancamento_detalhado = GC_Lancamento::obter_por_numero($numero_busca);
    // A contribuição que foi para o coletivo também é encontrada no projeto por onde chegou
    if (!$lancamento_detalhado || !in_array((int) $projeto->id, array((int) $lancamento_detalhado->projeto_id, (int) $lancamento_detalhado->projeto_origem_id), true)) {
        $lancamento_detalhado = null;
    }
}

?>

<div class="gc-projeto-lancamentos-container">
    
    <?php if ($mostrar_cabecalho): ?>
    <!-- Breadcrumb -->
    <nav class="gc-breadcrumb">
        <a href="<?php echo home_url(); ?>"><?php _e('Início', 'gestao-coletiva'); ?></a>
        <span class="separator">›</span>
        <a href="<?php echo home_url('/projetos/'); ?>"><?php _e('Projetos', 'gestao-coletiva'); ?></a>
        <span class="separator">›</span>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>"><?php echo esc_html($projeto->nome); ?></a>
        <span class="separator">›</span>
        <span class="current"><?php _e('Lançamentos', 'gestao-coletiva'); ?></span>
    </nav>
    
    <!-- Header do projeto -->
    <div class="gc-projeto-header">
        <h1><?php echo esc_html($projeto->nome); ?> - <?php _e('Lançamentos', 'gestao-coletiva'); ?></h1>
        <?php $descricao = GC_Projeto::descricao_em_texto($projeto); if ($descricao): ?>
            <p class="gc-projeto-descricao"><?php echo nl2br(esc_html($descricao)); ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Menu de navegação do projeto -->
    <nav class="gc-projeto-nav">
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>" class="gc-nav-item">
            <?php _e('Painel', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/lancamentos/'); ?>" class="gc-nav-item active">
            <?php _e('Lançamentos', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/livro-caixa/'); ?>" class="gc-nav-item">
            <?php _e('Livro-Caixa', 'gestao-coletiva'); ?>
        </a>
    </nav>
    <?php endif; ?>
    
    <!-- Resumo financeiro rápido -->
    <div class="gc-resumo-rapido">
        <div class="gc-stat">
            <strong><?php echo gc_valor_em_reais($resumo->total_receitas); ?></strong>
            <span><?php _e('Total Arrecadado', 'gestao-coletiva'); ?></span>
        </div>
        <div class="gc-stat">
            <strong><?php echo gc_valor_em_reais($resumo->total_despesas); ?></strong>
            <span><?php _e('Total Gastos', 'gestao-coletiva'); ?></span>
        </div>
        <div class="gc-stat">
            <strong><?php echo gc_valor_em_reais($resumo->saldo_atual); ?></strong>
            <span><?php _e('Saldo Atual', 'gestao-coletiva'); ?></span>
        </div>
    </div>
    
    <!-- Seção de buscar lançamento -->
    <div class="gc-section">
        <h3><?php _e('Consultar Lançamento', 'gestao-coletiva'); ?></h3>
        <form method="get" class="gc-form-horizontal">
            <div class="gc-form-group">
                <label for="numero"><?php _e('Número do Lançamento:', 'gestao-coletiva'); ?></label>
                <input type="text" 
                       name="numero" 
                       id="numero"
                       value="<?php echo esc_attr($numero_busca); ?>"
                       placeholder="<?php _e('Ex: GC2026000001', 'gestao-coletiva'); ?>"
                       class="gc-input">
                <button type="submit" class="gc-button gc-button-primary">
                    <?php _e('Buscar', 'gestao-coletiva'); ?>
                </button>
            </div>
        </form>
        
        <?php if (!empty($numero_busca)): ?>
            <div class="gc-search-result">
                <?php if ($lancamento_detalhado): ?>
                    <h4><?php _e('Resultado da busca:', 'gestao-coletiva'); ?></h4>
                    <div class="gc-lancamento-detalhes">
                        <div class="gc-detail-header">
                            <span class="gc-numero"><?php echo esc_html($lancamento_detalhado->numero_unico); ?></span>
                            <span class="gc-estado gc-estado-<?php echo esc_attr($lancamento_detalhado->estado); ?>">
                                <?php echo esc_html(gc_estado_para_texto($lancamento_detalhado->estado)); ?>
                            </span>
                        </div>
                        
                        <div class="gc-detail-content">
                            <div class="gc-detail-item">
                                <strong><?php _e('Tipo:', 'gestao-coletiva'); ?></strong>
                                <span class="gc-tipo gc-tipo-<?php echo esc_attr($lancamento_detalhado->tipo); ?>">
                                    <?php echo $lancamento_detalhado->tipo === 'receita' ? __('Receita', 'gestao-coletiva') : __('Despesa', 'gestao-coletiva'); ?>
                                </span>
                            </div>
                            
                            <div class="gc-detail-item">
                                <strong><?php _e('Descrição:', 'gestao-coletiva'); ?></strong>
                                <?php echo esc_html($lancamento_detalhado->descricao_curta); ?>
                                <?php $origem_texto = GC_Lancamento::texto_origem($lancamento_detalhado); if ($origem_texto): ?><br><em><?php echo esc_html($origem_texto); ?></em><?php endif; ?>
                            </div>
                            
                            <div class="gc-detail-item">
                                <strong><?php _e('Valor:', 'gestao-coletiva'); ?></strong>
                                <span class="gc-valor gc-valor-<?php echo esc_attr($lancamento_detalhado->tipo); ?>">
                                    R$ <?php echo number_format($lancamento_detalhado->valor, 2, ',', '.'); ?>
                                </span>
                                <?php if ($faixa = GC_Lancamento::texto_faixa($lancamento_detalhado)): ?><small>(<?php printf(esc_html__('estimativa: %s', 'gestao-coletiva'), esc_html($faixa)); ?>)</small><?php endif; ?>
                            </div>
                            
                            <?php if ($lancamento_detalhado->parcelas > 1 || $lancamento_detalhado->recorrencia !== 'unica'): ?>
                            <div class="gc-detail-item">
                                <strong><?php _e('Forma:', 'gestao-coletiva'); ?></strong>
                                <?php echo esc_html(GC_Lancamento::texto_recorrencia($lancamento_detalhado)); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="gc-detail-item">
                                <strong><?php _e('Data:', 'gestao-coletiva'); ?></strong>
                                <?php echo mysql2date('d/m/Y H:i', $lancamento_detalhado->data_criacao); ?>
                            </div>
                            
                            <?php if (gc_deve_mostrar_autoria_publica($lancamento_detalhado)): ?>
                                <div class="gc-detail-item">
                                    <strong><?php _e('Autor:', 'gestao-coletiva'); ?></strong>
                                    <?php 
                                    $autor = get_user_by('id', $lancamento_detalhado->autor_id);
                                    echo $autor ? esc_html($autor->display_name) : __('Usuário removido', 'gestao-coletiva');
                                    ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($anexos = GC_Lancamento::anexos_visiveis($lancamento_detalhado)): ?>
                                <div class="gc-detail-item">
                                    <strong><?php _e('Comprovantes:', 'gestao-coletiva'); ?></strong>
                                    <?php foreach ($anexos as $indice => $anexo): ?>
                                        <a href="<?php echo esc_url($anexo); ?>" target="_blank" rel="noopener"><?php printf(esc_html__('Comprovante %d', 'gestao-coletiva'), $indice + 1); ?></a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($lancamento_detalhado->descricao_detalhada)): ?>
                                <div class="gc-detail-item gc-detail-full">
                                    <strong><?php _e('Detalhes:', 'gestao-coletiva'); ?></strong>
                                    <p><?php echo esc_html($lancamento_detalhado->descricao_detalhada); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Ações disponíveis -->
                        <div class="gc-detail-actions">
                            <?php $realizado = in_array($lancamento_detalhado->estado, ['efetivado', 'confirmado', 'aceito', 'retificado_comunidade'], true); ?>
                            <?php if ($realizado && $lancamento_detalhado->tipo === 'receita' && GC_Lancamento::eh_autor_ou_administra($lancamento_detalhado)): ?>
                                <button type="button" data-id="<?php echo $lancamento_detalhado->id; ?>"
                                        class="gc-button gc-button-secondary gc-gerar-certificado">
                                    <?php _e('Gerar Certificado', 'gestao-coletiva'); ?>
                                </button>
                            <?php endif; ?>
                            
                            <?php if ($lancamento_detalhado->tipo === 'receita' && $lancamento_detalhado->recorrencia !== 'unica' && $lancamento_detalhado->recorrencia_ativa): ?>
                                <?php if (!is_user_logged_in()): ?>
                                    <p><?php _e('Este é um compromisso recorrente. Para cancelar, quem o assumiu precisa', 'gestao-coletiva'); ?>
                                        <a href="<?php echo esc_url(wp_login_url(add_query_arg('numero', $lancamento_detalhado->numero_unico, home_url('/projeto/' . $projeto->slug . '/lancamentos/')))); ?>"><?php _e('entrar na conta', 'gestao-coletiva'); ?></a>.</p>
                                <?php elseif (GC_Lancamento::eh_autor_ou_administra($lancamento_detalhado)): ?>
                                    <?php $origem = GC_Compromisso::origem($lancamento_detalhado); ?>
                                    <p><?php printf(esc_html__('Compromisso recorrente (%1$s). Próxima contribuição prevista para %2$s.', 'gestao-coletiva'), esc_html($lancamento_detalhado->recorrencia), esc_html(mysql2date('d/m/Y', $lancamento_detalhado->data_proxima_recorrencia))); ?></p>
                                    <?php if ($origem && empty($origem->lembretes_aceitos_em) && (int) $origem->autor_id === get_current_user_id() && GC_Compromisso::dias()): ?>
                                    <button type="button" data-id="<?php echo $lancamento_detalhado->id; ?>"
                                            class="gc-button gc-button-secondary gc-aceitar-lembretes">
                                        <?php _e('Aceitar lembretes por e-mail', 'gestao-coletiva'); ?>
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" data-id="<?php echo $lancamento_detalhado->id; ?>"
                                            class="gc-button gc-button-secondary gc-cancelar-recorrencia">
                                        <?php _e('Cancelar Recorrência', 'gestao-coletiva'); ?>
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if ($lancamento_detalhado->tipo === 'despesa' && GC_Lancamento::eh_autor_ou_administra($lancamento_detalhado)): ?>
                                <?php if ($lancamento_detalhado->recorrencia !== 'unica' && $lancamento_detalhado->recorrencia_ativa): ?>
                                <button type="button" data-id="<?php echo $lancamento_detalhado->id; ?>"
                                        class="gc-button gc-button-secondary gc-cancelar-recorrencia">
                                    <?php _e('Cancelar Recorrência', 'gestao-coletiva'); ?>
                                </button>
                                <?php elseif ($lancamento_detalhado->parcelas > 1 && $lancamento_detalhado->estado === 'previsto'): ?>
                                <button type="button" data-id="<?php echo $lancamento_detalhado->id; ?>" data-confirmar="<?php esc_attr_e('Cancelar todas as parcelas que ainda estão previstas?', 'gestao-coletiva'); ?>"
                                        class="gc-button gc-button-secondary gc-cancelar-recorrencia">
                                    <?php _e('Cancelar Parcelas Previstas', 'gestao-coletiva'); ?>
                                </button>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if ($realizado && is_user_logged_in()): ?>
                                <button type="button" data-id="<?php echo $lancamento_detalhado->id; ?>"
                                        class="gc-button gc-button-warning gc-abrir-contestacao">
                                    <?php _e('Contestar', 'gestao-coletiva'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="gc-notice gc-notice-error">
                        <?php _e('Nenhum lançamento encontrado com este número neste projeto.', 'gestao-coletiva'); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Seção de criar lançamento -->
    <?php if ($pode_contribuir): ?>
    <div class="gc-section">
        <h3><?php _e('Novo Lançamento', 'gestao-coletiva'); ?></h3>
        <div class="gc-action-buttons">
            <button type="button" data-tipo="receita" data-projeto-id="<?php echo $projeto->id; ?>"
                    class="gc-button gc-button-success gc-btn-acao">
                <?php _e('Registrar Receita', 'gestao-coletiva'); ?>
            </button>
            
            <?php if (GC_Permissao::pode('lancar_despesa', $projeto->id)): ?>
                <button type="button" data-tipo="despesa" data-projeto-id="<?php echo $projeto->id; ?>"
                        class="gc-button gc-button-danger gc-btn-acao">
                    <?php _e('Registrar Despesa', 'gestao-coletiva'); ?>
                </button>
            <?php endif; ?>
        </div>
        
        <!-- Informações PIX se disponível -->
        <?php if (!empty($chave_pix)): ?>
        <div class="gc-pix-info">
            <h4><?php _e('Recebimento via PIX:', 'gestao-coletiva'); ?></h4>
            <?php GC_Projeto::mostrar_aviso_pix_coletivo($projeto->id); ?>
            <div class="gc-pix-details">
                <div class="gc-pix-item">
                    <strong><?php _e('Chave PIX:', 'gestao-coletiva'); ?></strong>
                    <span class="gc-pix-key" data-copiar="<?php echo esc_attr($chave_pix); ?>">
                        <?php echo esc_html($chave_pix); ?>
                        <small><?php _e('(clique para copiar)', 'gestao-coletiva'); ?></small>
                    </span>
                </div>
                <?php if (!empty($nome_beneficiario)): ?>
                <div class="gc-pix-item">
                    <strong><?php _e('Beneficiário:', 'gestao-coletiva'); ?></strong>
                    <?php echo esc_html($nome_beneficiario); ?>
                </div>
                <?php endif; ?>
            </div>
            <p class="gc-pix-instrucao">
                <?php _e('Após fazer o PIX, registre a receita acima para acompanhar a verificação.', 'gestao-coletiva'); ?>
            </p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Lançamentos recentes -->
    <div class="gc-section">
        <h3><?php _e('Lançamentos Recentes', 'gestao-coletiva'); ?></h3>
        
        <?php if (!empty($lancamentos_recentes)): ?>
        <div class="gc-table-container">
            <table class="gc-table">
                <thead>
                    <tr>
                        <th><?php _e('Número', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Tipo', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Descrição', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Valor', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Estado', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Data', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Ações', 'gestao-coletiva'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lancamentos_recentes as $lancamento): ?>
                    <tr>
                        <td class="gc-numero"><?php echo esc_html($lancamento->numero_unico); ?></td>
                        <td>
                            <span class="gc-tipo gc-tipo-<?php echo esc_attr($lancamento->tipo); ?>">
                                <?php echo $lancamento->tipo === 'receita' ? __('Receita', 'gestao-coletiva') : __('Despesa', 'gestao-coletiva'); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html($lancamento->descricao_curta); ?></td>
                        <td class="gc-valor gc-valor-<?php echo esc_attr($lancamento->tipo); ?>">
                            R$ <?php echo number_format($lancamento->valor, 2, ',', '.'); ?>
                            <?php if ($lancamento->parcelas > 1 || $lancamento->recorrencia !== 'unica'): ?><br><small><?php echo esc_html(GC_Lancamento::texto_recorrencia($lancamento)); ?></small><?php endif; ?>
                            <?php if ($faixa = GC_Lancamento::texto_faixa($lancamento)): ?><br><small><?php echo esc_html($faixa); ?></small><?php endif; ?>
                        </td>
                        <td>
                            <span class="gc-estado gc-estado-<?php echo esc_attr($lancamento->estado); ?>">
                                <?php echo esc_html(gc_estado_para_texto($lancamento->estado)); ?>
                            </span>
                        </td>
                        <td><?php echo mysql2date('d/m/Y', $lancamento->data_criacao); ?></td>
                        <td>
                            <button type="button" class="gc-button gc-button-small gc-ver-lancamento"
                                    data-numero="<?php echo esc_attr($lancamento->numero_unico); ?>">
                                <?php _e('Ver', 'gestao-coletiva'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="gc-notice gc-notice-info">
            <?php _e('Nenhum lançamento encontrado para este projeto ainda.', 'gestao-coletiva'); ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Link para voltar ao painel do projeto -->
    <?php if ($mostrar_cabecalho): ?>
    <div class="gc-navigation">
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>" 
           class="gc-button gc-button-secondary">
            ← <?php _e('Voltar ao Painel do Projeto', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/livro-caixa/'); ?>" 
           class="gc-button gc-button-primary">
            <?php _e('Ver Livro-Caixa Completo', 'gestao-coletiva'); ?> →
        </a>
    </div>
    <?php endif; ?>
    
</div>

<style>
.gc-projeto-lancamentos-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.gc-projeto-header {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.gc-projeto-header h1 {
    margin: 0 0 10px 0;
    color: #333;
}

.gc-projeto-descricao {
    color: #666;
    margin: 10px 0 0 0;
    font-size: 1.1em;
}

.gc-projeto-nav {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
    border-bottom: 1px solid #ddd;
}

.gc-nav-item {
    padding: 10px 20px;
    text-decoration: none;
    color: #666;
    border-bottom: 3px solid transparent;
    transition: all 0.3s;
}

.gc-nav-item:hover,
.gc-nav-item.active {
    color: #0073aa;
    border-bottom-color: #0073aa;
}

.gc-resumo-rapido {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.gc-stat {
    text-align: center;
}

.gc-stat strong {
    display: block;
    font-size: 1.5em;
    color: #333;
}

.gc-stat span {
    color: #666;
    font-size: 0.9em;
}

.gc-section {
    margin-bottom: 40px;
    padding: 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.gc-section h3 {
    margin: 0 0 20px 0;
    color: #333;
}

.gc-form-horizontal .gc-form-group {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.gc-form-horizontal label {
    min-width: 150px;
    font-weight: bold;
}

.gc-form-horizontal .gc-input {
    flex: 1;
    min-width: 200px;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.gc-action-buttons {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.gc-pix-info {
    background: #e8f4f8;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #0073aa;
    margin-top: 20px;
}

.gc-pix-details {
    margin: 15px 0;
}

.gc-pix-item {
    margin-bottom: 10px;
}

.gc-pix-key {
    background: white;
    padding: 8px 12px;
    border-radius: 4px;
    cursor: pointer;
    display: inline-block;
    border: 1px solid #0073aa;
    margin-left: 10px;
}

.gc-pix-key:hover {
    background: #f0f8ff;
}

.gc-pix-instrucao {
    margin-top: 15px;
    font-style: italic;
    color: #666;
}

.gc-table-container {
    overflow-x: auto;
}

.gc-table {
    width: 100%;
    border-collapse: collapse;
}

.gc-table th,
.gc-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.gc-table th {
    background: #f8f9fa;
    font-weight: bold;
    color: #333;
}

.gc-navigation {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 30px;
}

/* Estados */
.gc-estado-efetivado, .gc-estado-confirmado, .gc-estado-aceito, .gc-estado-retificado_comunidade {
    background: #d4edda;
    color: #155724;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.9em;
}

.gc-estado-previsto {
    background: #fff3cd;
    color: #856404;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.9em;
}

.gc-estado-em_contestacao, .gc-estado-em_disputa {
    background: #f8d7da;
    color: #721c24;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.9em;
}

/* Tipos */
.gc-tipo-receita, .gc-valor-receita {
    color: #28a745;
    font-weight: bold;
}

.gc-tipo-despesa, .gc-valor-despesa {
    color: #dc3545;
    font-weight: bold;
}

/* Responsivo */
@media (max-width: 768px) {
    .gc-projeto-nav {
        flex-direction: column;
    }
    
    .gc-form-horizontal .gc-form-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .gc-action-buttons {
        flex-direction: column;
    }
    
    .gc-navigation {
        flex-direction: column;
    }
}
</style>