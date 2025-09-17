<?php
if (!defined('ABSPATH')) {
    exit;
}

// $projeto foi definido no shortcode
if (!$projeto) {
    return;
}

// Obter resumo financeiro
$resumo = GC_Projeto::get_financial_summary($projeto->id);

// Calcular progresso se há objetivo
$progresso = 0;
if ($projeto->objetivo_financeiro && $projeto->objetivo_financeiro > 0) {
    $progresso = ($resumo->total_receitas / $projeto->objetivo_financeiro) * 100;
}

// Obter configurações do projeto
$chave_pix = GC_Database::get_setting_by_project('chave_pix', $projeto->id);
$nome_beneficiario = GC_Database::get_setting_by_project('nome_beneficiario_pix', $projeto->id);

// Verificar se usuário pode contribuir
$pode_contribuir = is_user_logged_in() && (
    current_user_can('manage_options') || 
    GC_Projeto::user_can('create', $projeto->id)
);

// Obter lançamentos recentes
$lancamentos_recentes = GC_Lancamento::listar([
    'projeto_id' => $projeto->id,
    'estados_realizados' => true,
    'limit' => 5,
    'order' => 'data_criacao DESC'
]);
?>

<div class="gc-projeto-painel" data-projeto-id="<?php echo $projeto->id; ?>">
    
    <!-- Header do Projeto -->
    <div class="gc-projeto-header">
        <div class="gc-header-content">
            <h1 class="gc-projeto-titulo"><?php echo esc_html($projeto->nome); ?></h1>
            
            <div class="gc-projeto-meta">
                <span class="gc-projeto-status gc-status-<?php echo $projeto->status; ?>">
                    <?php echo ucfirst($projeto->status); ?>
                </span>
                <span class="gc-projeto-data">
                    <?php printf(__('Desde %s', 'gestao-coletiva'), date_i18n('F Y', strtotime($projeto->data_criacao))); ?>
                </span>
            </div>
            
            <?php if ($projeto->descricao): ?>
            <div class="gc-projeto-descricao">
                <p><?php echo wp_kses_post(nl2br($projeto->descricao)); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Resumo Financeiro -->
    <div class="gc-resumo-financeiro">
        <div class="gc-resumo-cards">
            <div class="gc-card gc-card-receitas">
                <h3><?php _e('Arrecadado', 'gestao-coletiva'); ?></h3>
                <span class="gc-valor">R$ <?php echo number_format($resumo->total_receitas, 2, ',', '.'); ?></span>
            </div>
            
            <div class="gc-card gc-card-despesas">
                <h3><?php _e('Investido', 'gestao-coletiva'); ?></h3>
                <span class="gc-valor">R$ <?php echo number_format($resumo->total_despesas, 2, ',', '.'); ?></span>
            </div>
            
            <div class="gc-card gc-card-saldo">
                <h3><?php _e('Disponível', 'gestao-coletiva'); ?></h3>
                <span class="gc-valor <?php echo $resumo->saldo_atual >= 0 ? 'positive' : 'negative'; ?>">
                    R$ <?php echo number_format($resumo->saldo_atual, 2, ',', '.'); ?>
                </span>
            </div>
        </div>
        
        <?php if ($projeto->objetivo_financeiro): ?>
        <div class="gc-objetivo-meta">
            <div class="gc-meta-info">
                <span class="gc-meta-label"><?php _e('Meta do Projeto', 'gestao-coletiva'); ?></span>
                <span class="gc-meta-valor">R$ <?php echo number_format($projeto->objetivo_financeiro, 2, ',', '.'); ?></span>
            </div>
            
            <div class="gc-progresso-meta">
                <div class="gc-progresso-barra">
                    <div class="gc-progresso-fill" style="width: <?php echo min(100, $progresso); ?>%"></div>
                </div>
                <div class="gc-progresso-info">
                    <span class="gc-progresso-percent">
                        <?php echo number_format($progresso, 1); ?>% <?php _e('alcançado', 'gestao-coletiva'); ?>
                    </span>
                    <?php if ($progresso < 100): ?>
                    <span class="gc-progresso-falta">
                        <?php printf(__('Faltam R$ %s', 'gestao-coletiva'), number_format($projeto->objetivo_financeiro - $resumo->total_receitas, 2, ',', '.')); ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Alertas -->
    <?php if ($resumo->lancamentos_pendentes > 0 || $resumo->contestacoes_ativas > 0): ?>
    <div class="gc-alertas">
        <?php if ($resumo->lancamentos_pendentes > 0): ?>
        <div class="gc-alert gc-alert-warning">
            <strong><?php printf(_n('%d lançamento aguardando confirmação', '%d lançamentos aguardando confirmação', $resumo->lancamentos_pendentes, 'gestao-coletiva'), $resumo->lancamentos_pendentes); ?></strong>
        </div>
        <?php endif; ?>
        
        <?php if ($resumo->contestacoes_ativas > 0): ?>
        <div class="gc-alert gc-alert-error">
            <strong><?php printf(_n('%d contestação ativa', '%d contestações ativas', $resumo->contestacoes_ativas, 'gestao-coletiva'), $resumo->contestacoes_ativas); ?></strong>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Ações Rápidas -->
    <div class="gc-acoes-rapidas">
        <h3><?php _e('Ações', 'gestao-coletiva'); ?></h3>
        
        <div class="gc-acoes-grid">
            <?php if ($pode_contribuir): ?>
            <button class="gc-acao-btn gc-contribuir-btn" data-projeto-id="<?php echo $projeto->id; ?>">
                <span class="gc-acao-icon">💰</span>
                <span class="gc-acao-texto">
                    <strong><?php _e('Fazer Doação', 'gestao-coletiva'); ?></strong>
                    <small><?php _e('Contribuir com o projeto', 'gestao-coletiva'); ?></small>
                </span>
            </button>
            <?php endif; ?>
            
            <button class="gc-acao-btn gc-consultar-btn" data-projeto-id="<?php echo $projeto->id; ?>">
                <span class="gc-acao-icon">🔍</span>
                <span class="gc-acao-texto">
                    <strong><?php _e('Consultar Lançamento', 'gestao-coletiva'); ?></strong>
                    <small><?php _e('Ver detalhes por número', 'gestao-coletiva'); ?></small>
                </span>
            </button>
            
            <button class="gc-acao-btn gc-livro-btn" data-projeto-id="<?php echo $projeto->id; ?>">
                <span class="gc-acao-icon">📊</span>
                <span class="gc-acao-texto">
                    <strong><?php _e('Livro-Caixa', 'gestao-coletiva'); ?></strong>
                    <small><?php _e('Ver todas movimentações', 'gestao-coletiva'); ?></small>
                </span>
            </button>
            
            <button class="gc-acao-btn gc-certificado-btn" data-projeto-id="<?php echo $projeto->id; ?>">
                <span class="gc-acao-icon">🏆</span>
                <span class="gc-acao-texto">
                    <strong><?php _e('Verificar Certificado', 'gestao-coletiva'); ?></strong>
                    <small><?php _e('Confirmar autenticidade', 'gestao-coletiva'); ?></small>
                </span>
            </button>
        </div>
    </div>
    
    <!-- Movimentações Recentes -->
    <?php if (!empty($lancamentos_recentes)): ?>
    <div class="gc-movimentacoes-recentes">
        <h3><?php _e('Movimentações Recentes', 'gestao-coletiva'); ?></h3>
        
        <div class="gc-movimentacoes-lista">
            <?php foreach ($lancamentos_recentes as $lancamento): ?>
            <div class="gc-movimentacao-item gc-tipo-<?php echo $lancamento->tipo; ?>">
                <div class="gc-mov-info">
                    <span class="gc-mov-descricao"><?php echo esc_html($lancamento->descricao_curta); ?></span>
                    <span class="gc-mov-data"><?php echo date_i18n('d/m/Y', strtotime($lancamento->data_criacao)); ?></span>
                </div>
                <div class="gc-mov-valor gc-<?php echo $lancamento->tipo; ?>">
                    <?php echo $lancamento->tipo === 'receita' ? '+' : '-'; ?>R$ <?php echo number_format($lancamento->valor, 2, ',', '.'); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="gc-ver-mais">
            <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/lancamentos/'); ?>" class="gc-btn gc-btn-outline gc-ver-todas-movimentacoes" data-projeto-id="<?php echo $projeto->id; ?>">
                <?php _e('Ver Todas as Movimentações', 'gestao-coletiva'); ?>
            </a>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Informações PIX -->
    <?php if ($chave_pix): ?>
    <div class="gc-pix-info">
        <h3><?php _e('Doação via PIX', 'gestao-coletiva'); ?></h3>
        <div class="gc-pix-dados">
            <div class="gc-pix-campo">
                <label><?php _e('Chave PIX:', 'gestao-coletiva'); ?></label>
                <span class="gc-pix-valor" data-pix="<?php echo esc_attr($chave_pix); ?>">
                    <?php echo esc_html($chave_pix); ?>
                    <button class="gc-copiar-pix" title="<?php _e('Copiar', 'gestao-coletiva'); ?>">📋</button>
                </span>
            </div>
            
            <?php if ($nome_beneficiario): ?>
            <div class="gc-pix-campo">
                <label><?php _e('Beneficiário:', 'gestao-coletiva'); ?></label>
                <span class="gc-pix-valor"><?php echo esc_html($nome_beneficiario); ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="gc-pix-aviso">
            <small>
                <?php _e('Após a doação via PIX, registre o valor usando o botão "Fazer Doação" acima para que apareça no livro-caixa.', 'gestao-coletiva'); ?>
            </small>
        </div>
    </div>
    <?php endif; ?>
    
</div>

<!-- Modals para ações -->
<div id="gc-modal-contribuir" class="gc-modal" style="display: none;">
    <div class="gc-modal-content">
        <div class="gc-modal-header">
            <h2><?php _e('Fazer Doação', 'gestao-coletiva'); ?></h2>
            <span class="gc-modal-close">&times;</span>
        </div>
        <div class="gc-modal-body">
            <!-- Conteúdo do formulário de doação será carregado aqui -->
        </div>
    </div>
</div>

<div id="gc-modal-consultar" class="gc-modal" style="display: none;">
    <div class="gc-modal-content">
        <div class="gc-modal-header">
            <h2><?php _e('Consultar Lançamento', 'gestao-coletiva'); ?></h2>
            <span class="gc-modal-close">&times;</span>
        </div>
        <div class="gc-modal-body">
            <form id="gc-form-consultar">
                <p>
                    <label for="numero-lancamento"><?php _e('Número do Lançamento:', 'gestao-coletiva'); ?></label>
                    <input type="text" id="numero-lancamento" name="numero" class="gc-input" placeholder="GC2025000001" required>
                </p>
                <p>
                    <button type="submit" class="gc-btn gc-btn-primary"><?php _e('Consultar', 'gestao-coletiva'); ?></button>
                </p>
            </form>
            <div id="gc-resultado-consulta"></div>
        </div>
    </div>
</div>

<style>
.gc-projeto-painel {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.gc-projeto-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 40px;
    border-radius: 12px;
    margin-bottom: 30px;
    text-align: center;
}

.gc-projeto-titulo {
    margin: 0 0 20px 0;
    font-size: 2.5em;
    font-weight: 300;
}

.gc-projeto-meta {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.gc-projeto-status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.9em;
    font-weight: bold;
    text-transform: uppercase;
}

.gc-status-ativo { background: rgba(70, 180, 80, 0.9); }
.gc-status-rascunho { background: rgba(255, 185, 0, 0.9); color: #333; }
.gc-status-pausado { background: rgba(245, 110, 40, 0.9); }

.gc-projeto-descricao {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    line-height: 1.6;
    margin-top: 20px;
}

.gc-resumo-financeiro {
    margin-bottom: 30px;
}

.gc-resumo-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.gc-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    text-align: center;
    transition: transform 0.2s, box-shadow 0.2s;
}

.gc-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
}

.gc-card h3 {
    margin: 0 0 15px 0;
    color: #666;
    font-size: 1.1em;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.gc-card .gc-valor {
    display: block;
    font-size: 2em;
    font-weight: bold;
    margin: 0;
}

.gc-card-receitas .gc-valor { color: #46b450; }
.gc-card-despesas .gc-valor { color: #f56e28; }
.gc-card-saldo .gc-valor.positive { color: #46b450; }
.gc-card-saldo .gc-valor.negative { color: #dc3232; }

.gc-objetivo-meta {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.gc-meta-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.gc-meta-label {
    font-weight: bold;
    color: #333;
}

.gc-meta-valor {
    font-size: 1.2em;
    font-weight: bold;
    color: #0073aa;
}

.gc-progresso-barra {
    width: 100%;
    height: 12px;
    background: #e0e0e0;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 10px;
}

.gc-progresso-fill {
    height: 100%;
    background: linear-gradient(90deg, #46b450, #68b759);
    transition: width 0.5s ease;
    position: relative;
}

.gc-progresso-info {
    display: flex;
    justify-content: space-between;
    font-size: 0.9em;
}

.gc-progresso-percent {
    font-weight: bold;
    color: #46b450;
}

.gc-progresso-falta {
    color: #666;
}

.gc-alertas {
    margin-bottom: 30px;
}

.gc-alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 10px;
}

.gc-alert-warning {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    color: #856404;
}

.gc-alert-error {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
}

.gc-acoes-rapidas {
    margin-bottom: 30px;
}

.gc-acoes-rapidas h3 {
    margin-bottom: 20px;
    color: #333;
}

.gc-acoes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 15px;
}

.gc-acao-btn {
    display: flex;
    align-items: center;
    padding: 20px;
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s;
    text-align: left;
}

.gc-acao-btn:hover {
    border-color: #0073aa;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 115, 170, 0.15);
}

.gc-acao-icon {
    font-size: 2em;
    margin-right: 15px;
}

.gc-acao-texto strong {
    display: block;
    margin-bottom: 5px;
    color: #333;
}

.gc-acao-texto small {
    color: #666;
}

.gc-movimentacoes-recentes {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    margin-bottom: 30px;
}

.gc-movimentacoes-recentes h3 {
    margin: 0 0 20px 0;
    color: #333;
}

.gc-movimentacao-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
}

.gc-movimentacao-item:last-child {
    border-bottom: none;
}

.gc-mov-info {
    flex: 1;
}

.gc-mov-descricao {
    display: block;
    font-weight: 500;
    color: #333;
    margin-bottom: 5px;
}

.gc-mov-data {
    font-size: 0.9em;
    color: #666;
}

.gc-mov-valor {
    font-weight: bold;
    font-size: 1.1em;
}

.gc-mov-valor.gc-receita { color: #46b450; }
.gc-mov-valor.gc-despesa { color: #f56e28; }

.gc-ver-mais {
    text-align: center;
    margin-top: 20px;
}

.gc-pix-info {
    background: #f8f9ff;
    padding: 25px;
    border-radius: 12px;
    border: 2px solid #e6e9ff;
}

.gc-pix-info h3 {
    margin: 0 0 20px 0;
    color: #333;
}

.gc-pix-campo {
    margin-bottom: 15px;
}

.gc-pix-campo label {
    display: block;
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.gc-pix-valor {
    display: flex;
    align-items: center;
    background: white;
    padding: 10px 15px;
    border-radius: 6px;
    border: 1px solid #ddd;
    font-family: monospace;
    font-size: 1.1em;
}

.gc-copiar-pix {
    margin-left: auto;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.2em;
    opacity: 0.7;
    transition: opacity 0.2s;
}

.gc-copiar-pix:hover {
    opacity: 1;
}

.gc-pix-aviso {
    background: rgba(0, 115, 170, 0.1);
    padding: 15px;
    border-radius: 6px;
    border-left: 4px solid #0073aa;
    margin-top: 15px;
}

/* Botões */
.gc-btn {
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    font-size: 1em;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-block;
    text-align: center;
    font-weight: 500;
}

.gc-btn-primary {
    background: #0073aa;
    color: white;
}

.gc-btn-primary:hover {
    background: #005a87;
    color: white;
}

.gc-btn-outline {
    background: transparent;
    color: #0073aa;
    border: 2px solid #0073aa;
}

.gc-btn-outline:hover {
    background: #0073aa;
    color: white;
}

/* Modal styles */
.gc-modal {
    position: fixed;
    z-index: 100000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.gc-modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    width: 90%;
    max-width: 600px;
    border-radius: 12px;
    max-height: 80vh;
    overflow-y: auto;
}

.gc-modal-header {
    padding: 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    border-radius: 12px 12px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.gc-modal-close {
    font-size: 24px;
    font-weight: bold;
    cursor: pointer;
    color: #666;
    line-height: 1;
}

.gc-modal-close:hover {
    color: #dc3232;
}

.gc-modal-body {
    padding: 20px;
}

.gc-input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1em;
    margin-top: 5px;
}

/* Responsive */
@media (max-width: 768px) {
    .gc-projeto-painel {
        padding: 10px;
    }
    
    .gc-projeto-header {
        padding: 30px 20px;
    }
    
    .gc-projeto-titulo {
        font-size: 2em;
    }
    
    .gc-resumo-cards {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .gc-acoes-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-projeto-meta {
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Copiar PIX
    $('.gc-copiar-pix').on('click', function() {
        var pixValue = $(this).parent().data('pix');
        navigator.clipboard.writeText(pixValue).then(function() {
            alert('<?php _e("Chave PIX copiada!", "gestao-coletiva"); ?>');
        });
    });
    
    // Abrir modais
    $('.gc-contribuir-btn').on('click', function() {
        $('#gc-modal-contribuir').show();
    });
    
    $('.gc-consultar-btn').on('click', function() {
        $('#gc-modal-consultar').show();
    });
    
    // Fechar modais
    $('.gc-modal-close').on('click', function() {
        $('.gc-modal').hide();
    });
    
    // Fechar modal clicando fora
    $(window).on('click', function(e) {
        if ($(e.target).hasClass('gc-modal')) {
            $('.gc-modal').hide();
        }
    });
    
    // Implementar navegação para outras páginas
    $('.gc-livro-btn').on('click', function(e) {
        e.preventDefault();
        var projetoId = $(this).data('projeto-id');
        var projetoSlug = '<?php echo $projeto->slug; ?>';
        window.location.href = '/projeto/' + projetoSlug + '/livro-caixa/';
    });
    
    $('.gc-certificado-btn').on('click', function(e) {
        e.preventDefault();
        alert('<?php _e("Funcionalidade em desenvolvimento", "gestao-coletiva"); ?>');
    });
});
</script>