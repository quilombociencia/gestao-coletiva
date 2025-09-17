<?php
if (!defined('ABSPATH')) {
    exit;
}

// $projeto foi definido no shortcode
if (!$projeto) {
    return;
}

// Processar parâmetros de filtro
$periodo_inicio = isset($_GET['inicio']) ? sanitize_text_field($_GET['inicio']) : date('Y-m-01');
$periodo_fim = isset($_GET['fim']) ? sanitize_text_field($_GET['fim']) : date('Y-m-t');

// Validar datas
$inicio = DateTime::createFromFormat('Y-m-d', $periodo_inicio);
$fim = DateTime::createFromFormat('Y-m-d', $periodo_fim);

if (!$inicio || !$fim) {
    $periodo_inicio = date('Y-m-01');
    $periodo_fim = date('Y-m-t');
    $inicio = new DateTime($periodo_inicio);
    $fim = new DateTime($periodo_fim);
}

// Obter lançamentos do período
$lancamentos = GC_Lancamento::listar([
    'projeto_id' => $projeto->id,
    'data_inicio' => $periodo_inicio . ' 00:00:00',
    'data_fim' => $periodo_fim . ' 23:59:59'
]);

// Calcular totais
$total_receitas = 0;
$total_despesas = 0;
$saldo_periodo = 0;

foreach ($lancamentos as $lancamento) {
    if (in_array($lancamento->estado, ['efetivado', 'confirmado', 'aceito', 'retificado_comunidade'])) {
        if ($lancamento->tipo === 'receita') {
            $total_receitas += $lancamento->valor;
        } else {
            $total_despesas += $lancamento->valor;
        }
    }
}

$saldo_periodo = $total_receitas - $total_despesas;

// Obter resumo geral do projeto
$resumo_geral = GC_Projeto::get_financial_summary($projeto->id);

// Dados para gráfico de evolução (últimos 12 meses) - por enquanto vazio
$evolucao = [];

?>

<div class="gc-projeto-livro-caixa-container">
    
    <!-- Breadcrumb -->
    <nav class="gc-breadcrumb">
        <a href="<?php echo home_url(); ?>"><?php _e('Início', 'gestao-coletiva'); ?></a>
        <span class="separator">›</span>
        <a href="<?php echo home_url('/projetos/'); ?>"><?php _e('Projetos', 'gestao-coletiva'); ?></a>
        <span class="separator">›</span>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>"><?php echo esc_html($projeto->nome); ?></a>
        <span class="separator">›</span>
        <span class="current"><?php _e('Livro-Caixa', 'gestao-coletiva'); ?></span>
    </nav>
    
    <!-- Header do projeto -->
    <div class="gc-projeto-header">
        <h1><?php echo esc_html($projeto->nome); ?> - <?php _e('Livro-Caixa', 'gestao-coletiva'); ?></h1>
        <?php if ($projeto->descricao): ?>
            <p class="gc-projeto-descricao"><?php echo esc_html($projeto->descricao); ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Menu de navegação do projeto -->
    <nav class="gc-projeto-nav">
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>" class="gc-nav-item">
            <?php _e('Painel', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/lancamentos/'); ?>" class="gc-nav-item">
            <?php _e('Lançamentos', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/livro-caixa/'); ?>" class="gc-nav-item active">
            <?php _e('Livro-Caixa', 'gestao-coletiva'); ?>
        </a>
    </nav>
    
    <!-- Resumo Financeiro Geral -->
    <div class="gc-resumo-geral">
        <h3><?php _e('Resumo Geral do Projeto', 'gestao-coletiva'); ?></h3>
        <div class="gc-stats-grid">
            <div class="gc-stat gc-stat-receitas">
                <div class="gc-stat-value">R$ <?php echo number_format($resumo_geral->total_receitas, 2, ',', '.'); ?></div>
                <div class="gc-stat-label"><?php _e('Total Arrecadado', 'gestao-coletiva'); ?></div>
            </div>
            <div class="gc-stat gc-stat-despesas">
                <div class="gc-stat-value">R$ <?php echo number_format($resumo_geral->total_despesas, 2, ',', '.'); ?></div>
                <div class="gc-stat-label"><?php _e('Total Gastos', 'gestao-coletiva'); ?></div>
            </div>
            <div class="gc-stat gc-stat-saldo">
                <div class="gc-stat-value">R$ <?php echo number_format($resumo_geral->saldo_atual, 2, ',', '.'); ?></div>
                <div class="gc-stat-label"><?php _e('Saldo Atual', 'gestao-coletiva'); ?></div>
            </div>
            <div class="gc-stat gc-stat-objetivo">
                <div class="gc-stat-value">
                    <?php if ($projeto->objetivo_financeiro): ?>
                        <?php echo number_format(($resumo_geral->total_receitas / $projeto->objetivo_financeiro) * 100, 1); ?>%
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </div>
                <div class="gc-stat-label"><?php _e('Do Objetivo', 'gestao-coletiva'); ?></div>
            </div>
        </div>
    </div>
    
    <!-- Gráfico de Evolução -->
    <?php if (!empty($evolucao)): ?>
    <div class="gc-section">
        <h3><?php _e('Evolução do Saldo (Últimos 12 Meses)', 'gestao-coletiva'); ?></h3>
        <div class="gc-chart-container">
            <canvas id="gcChartEvolucao" width="800" height="300"></canvas>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Filtro de Período -->
    <div class="gc-section">
        <h3><?php _e('Livro-Caixa por Período', 'gestao-coletiva'); ?></h3>
        
        <form method="get" class="gc-filtro-periodo">
            <div class="gc-form-row">
                <div class="gc-form-group">
                    <label for="inicio"><?php _e('Data Início:', 'gestao-coletiva'); ?></label>
                    <input type="date" 
                           name="inicio" 
                           id="inicio"
                           value="<?php echo esc_attr($periodo_inicio); ?>"
                           class="gc-input">
                </div>
                
                <div class="gc-form-group">
                    <label for="fim"><?php _e('Data Fim:', 'gestao-coletiva'); ?></label>
                    <input type="date" 
                           name="fim" 
                           id="fim"
                           value="<?php echo esc_attr($periodo_fim); ?>"
                           class="gc-input">
                </div>
                
                <div class="gc-form-group">
                    <button type="submit" class="gc-button gc-button-primary">
                        <?php _e('Filtrar', 'gestao-coletiva'); ?>
                    </button>
                </div>
            </div>
            
            <div class="gc-filtros-rapidos">
                <strong><?php _e('Períodos:', 'gestao-coletiva'); ?></strong>
                <a href="?inicio=<?php echo date('Y-m-01'); ?>&fim=<?php echo date('Y-m-t'); ?>" class="gc-filtro-link">
                    <?php _e('Este Mês', 'gestao-coletiva'); ?>
                </a>
                <a href="?inicio=<?php echo date('Y-01-01'); ?>&fim=<?php echo date('Y-12-31'); ?>" class="gc-filtro-link">
                    <?php _e('Este Ano', 'gestao-coletiva'); ?>
                </a>
                <a href="?inicio=<?php echo date('Y-m-d', strtotime('-30 days')); ?>&fim=<?php echo date('Y-m-d'); ?>" class="gc-filtro-link">
                    <?php _e('Últimos 30 dias', 'gestao-coletiva'); ?>
                </a>
                <a href="?inicio=<?php echo date('Y-m-d', strtotime('-90 days')); ?>&fim=<?php echo date('Y-m-d'); ?>" class="gc-filtro-link">
                    <?php _e('Últimos 90 dias', 'gestao-coletiva'); ?>
                </a>
            </div>
        </form>
        
        <!-- Resumo do Período -->
        <div class="gc-resumo-periodo">
            <h4><?php _e('Resumo do Período:', 'gestao-coletiva'); ?> 
                <?php echo wp_date('d/m/Y', strtotime($periodo_inicio)); ?> até 
                <?php echo wp_date('d/m/Y', strtotime($periodo_fim)); ?>
            </h4>
            <div class="gc-stats-periodo">
                <div class="gc-stat-periodo gc-stat-receitas">
                    <strong>+ R$ <?php echo number_format($total_receitas, 2, ',', '.'); ?></strong>
                    <span><?php _e('Receitas', 'gestao-coletiva'); ?></span>
                </div>
                <div class="gc-stat-periodo gc-stat-despesas">
                    <strong>- R$ <?php echo number_format($total_despesas, 2, ',', '.'); ?></strong>
                    <span><?php _e('Despesas', 'gestao-coletiva'); ?></span>
                </div>
                <div class="gc-stat-periodo gc-stat-saldo">
                    <strong><?php echo $saldo_periodo >= 0 ? '+' : '-'; ?> R$ <?php echo number_format(abs($saldo_periodo), 2, ',', '.'); ?></strong>
                    <span><?php _e('Saldo do Período', 'gestao-coletiva'); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Lista de Lançamentos -->
    <div class="gc-section">
        <h3><?php _e('Lançamentos do Período', 'gestao-coletiva'); ?></h3>
        
        <?php if (!empty($lancamentos)): ?>
            <div class="gc-table-container">
                <table class="gc-table gc-livro-caixa">
                    <thead>
                        <tr>
                            <th><?php _e('Data', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Número', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Descrição', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Receita', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Despesa', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Estado', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Autor', 'gestao-coletiva'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $saldo_acumulado = 0;
                        foreach ($lancamentos as $lancamento): 
                            $valor_exibir = 0;
                            if (in_array($lancamento->estado, ['efetivado', 'confirmado', 'aceito', 'retificado_comunidade'])) {
                                if ($lancamento->tipo === 'receita') {
                                    $saldo_acumulado += $lancamento->valor;
                                    $valor_exibir = $lancamento->valor;
                                } else {
                                    $saldo_acumulado -= $lancamento->valor;
                                    $valor_exibir = $lancamento->valor;
                                }
                            }
                        ?>
                        <tr class="gc-lancamento-<?php echo esc_attr($lancamento->tipo); ?> gc-estado-<?php echo esc_attr($lancamento->estado); ?>">
                            <td><?php echo wp_date('d/m/Y', strtotime($lancamento->data_criacao)); ?></td>
                            <td class="gc-numero">
                                <button onclick="gcVerLancamentoModal('<?php echo esc_js($lancamento->numero_unico); ?>')" 
                                        class="gc-link-button">
                                    <?php echo esc_html($lancamento->numero_unico); ?>
                                </button>
                            </td>
                            <td><?php echo esc_html($lancamento->descricao_curta); ?></td>
                            <td class="gc-valor gc-valor-receita">
                                <?php if ($lancamento->tipo === 'receita' && $valor_exibir > 0): ?>
                                    R$ <?php echo number_format($valor_exibir, 2, ',', '.'); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="gc-valor gc-valor-despesa">
                                <?php if ($lancamento->tipo === 'despesa' && $valor_exibir > 0): ?>
                                    R$ <?php echo number_format($valor_exibir, 2, ',', '.'); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="gc-estado gc-estado-<?php echo esc_attr($lancamento->estado); ?>">
                                    <?php echo esc_html(gc_estado_para_texto($lancamento->estado)); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (gc_deve_mostrar_autoria_publica($lancamento)): ?>
                                    <?php 
                                    $autor = get_user_by('id', $lancamento->autor_id);
                                    echo $autor ? esc_html($autor->display_name) : __('Usuário removido', 'gestao-coletiva');
                                    ?>
                                <?php else: ?>
                                    <em><?php _e('Anônimo', 'gestao-coletiva'); ?></em>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="gc-total-row">
                            <td colspan="3"><strong><?php _e('Totais do Período:', 'gestao-coletiva'); ?></strong></td>
                            <td class="gc-total-receitas">
                                <strong>R$ <?php echo number_format($total_receitas, 2, ',', '.'); ?></strong>
                            </td>
                            <td class="gc-total-despesas">
                                <strong>R$ <?php echo number_format($total_despesas, 2, ',', '.'); ?></strong>
                            </td>
                            <td colspan="2" class="gc-saldo-periodo">
                                <strong><?php _e('Saldo:', 'gestao-coletiva'); ?> 
                                <?php echo $saldo_periodo >= 0 ? '+' : '-'; ?> 
                                R$ <?php echo number_format(abs($saldo_periodo), 2, ',', '.'); ?></strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div class="gc-notice gc-notice-info">
                <?php _e('Nenhum lançamento encontrado no período selecionado.', 'gestao-coletiva'); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Ações de Exportação -->
    <div class="gc-section">
        <h3><?php _e('Exportar Dados', 'gestao-coletiva'); ?></h3>
        <div class="gc-export-actions">
            <button onclick="gcExportarPDF('<?php echo $projeto->id; ?>', '<?php echo $periodo_inicio; ?>', '<?php echo $periodo_fim; ?>')" 
                    class="gc-button gc-button-secondary">
                <?php _e('Exportar PDF', 'gestao-coletiva'); ?>
            </button>
            <button onclick="gcExportarCSV('<?php echo $projeto->id; ?>', '<?php echo $periodo_inicio; ?>', '<?php echo $periodo_fim; ?>')" 
                    class="gc-button gc-button-secondary">
                <?php _e('Exportar CSV', 'gestao-coletiva'); ?>
            </button>
            <button onclick="window.print()" class="gc-button gc-button-outline">
                <?php _e('Imprimir', 'gestao-coletiva'); ?>
            </button>
        </div>
    </div>
    
    <!-- Link para navegação -->
    <div class="gc-navigation">
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>" 
           class="gc-button gc-button-secondary">
            ← <?php _e('Voltar ao Painel do Projeto', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/lancamentos/'); ?>" 
           class="gc-button gc-button-primary">
            <?php _e('Ver Lançamentos Recentes', 'gestao-coletiva'); ?> →
        </a>
    </div>
    
</div>

<style>
.gc-projeto-livro-caixa-container {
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

.gc-resumo-geral {
    margin-bottom: 40px;
    padding: 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 12px;
}

.gc-resumo-geral h3 {
    margin: 0 0 20px 0;
    color: white;
    text-align: center;
}

.gc-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.gc-stat {
    text-align: center;
    padding: 15px;
    background: rgba(255,255,255,0.1);
    border-radius: 8px;
}

.gc-stat-value {
    font-size: 1.8em;
    font-weight: bold;
    margin-bottom: 5px;
}

.gc-stat-label {
    font-size: 0.9em;
    opacity: 0.9;
}

.gc-chart-container {
    position: relative;
    height: 300px;
    margin: 20px 0;
}

.gc-filtro-periodo {
    margin-bottom: 30px;
}

.gc-form-row {
    display: flex;
    gap: 20px;
    align-items: end;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.gc-form-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.gc-form-group label {
    font-weight: bold;
    color: #333;
}

.gc-form-group .gc-input {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1em;
}

.gc-filtros-rapidos {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.gc-filtro-link {
    color: #0073aa;
    text-decoration: none;
    padding: 5px 10px;
    border: 1px solid #0073aa;
    border-radius: 4px;
    font-size: 0.9em;
    transition: all 0.3s;
}

.gc-filtro-link:hover {
    background: #0073aa;
    color: white;
}

.gc-resumo-periodo {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.gc-resumo-periodo h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.gc-stats-periodo {
    display: flex;
    gap: 30px;
    justify-content: center;
    flex-wrap: wrap;
}

.gc-stat-periodo {
    text-align: center;
}

.gc-stat-periodo strong {
    display: block;
    font-size: 1.4em;
    margin-bottom: 5px;
}

.gc-stat-periodo.gc-stat-receitas strong {
    color: #28a745;
}

.gc-stat-periodo.gc-stat-despesas strong {
    color: #dc3545;
}

.gc-stat-periodo.gc-stat-saldo strong {
    color: #333;
}

.gc-table-container {
    overflow-x: auto;
}

.gc-livro-caixa {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
}

.gc-livro-caixa th,
.gc-livro-caixa td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.gc-livro-caixa th {
    background: #f8f9fa;
    font-weight: bold;
    color: #333;
    position: sticky;
    top: 0;
}

.gc-livro-caixa .gc-valor {
    text-align: right;
    font-weight: bold;
}

.gc-valor-receita {
    color: #28a745;
}

.gc-valor-despesa {
    color: #dc3545;
}

.gc-link-button {
    background: none;
    border: none;
    color: #0073aa;
    cursor: pointer;
    text-decoration: underline;
    padding: 0;
    font-family: inherit;
    font-size: inherit;
}

.gc-link-button:hover {
    color: #005a87;
}

.gc-total-row {
    background: #f8f9fa !important;
    font-weight: bold;
}

.gc-total-receitas {
    color: #28a745;
}

.gc-total-despesas {
    color: #dc3545;
}

.gc-saldo-periodo {
    text-align: center;
}

.gc-export-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.gc-navigation {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 30px;
}

/* Estados dos lançamentos */
.gc-estado-efetivado, .gc-estado-confirmado, .gc-estado-aceito, .gc-estado-retificado_comunidade {
    background: #d4edda;
    color: #155724;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85em;
}

.gc-estado-previsto {
    background: #fff3cd;
    color: #856404;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85em;
}

.gc-estado-em_contestacao, .gc-estado-em_disputa {
    background: #f8d7da;
    color: #721c24;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85em;
}

/* Impressão */
@media print {
    .gc-filtro-periodo,
    .gc-export-actions,
    .gc-navigation,
    .gc-projeto-nav {
        display: none !important;
    }
    
    .gc-section {
        box-shadow: none;
        border: 1px solid #ddd;
    }
    
    .gc-table {
        font-size: 0.9em;
    }
}

/* Responsivo */
@media (max-width: 768px) {
    .gc-projeto-nav {
        flex-direction: column;
    }
    
    .gc-form-row {
        flex-direction: column;
        align-items: stretch;
    }
    
    .gc-stats-periodo {
        flex-direction: column;
        gap: 15px;
    }
    
    .gc-export-actions {
        flex-direction: column;
    }
    
    .gc-navigation {
        flex-direction: column;
    }
}
</style>

<?php if (!empty($evolucao)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('gcChartEvolucao');
    if (canvas && canvas.getContext) {
        const ctx = canvas.getContext('2d');
        const data = <?php echo json_encode($evolucao); ?>;
        
        // Preparar dados para o gráfico
        const labels = data.map(item => item.mes_ano);
        const saldos = data.map(item => parseFloat(item.saldo_final));
        
        // Desenhar gráfico simples
        gcDesenharGraficoLinha(ctx, labels, saldos, canvas.width, canvas.height);
    }
});

function gcDesenharGraficoLinha(ctx, labels, data, width, height) {
    const padding = 60;
    const chartWidth = width - (padding * 2);
    const chartHeight = height - (padding * 2);
    
    // Encontrar min e max para escala
    const minVal = Math.min(...data);
    const maxVal = Math.max(...data);
    const range = maxVal - minVal;
    
    // Limpar canvas
    ctx.clearRect(0, 0, width, height);
    
    // Fundo
    ctx.fillStyle = '#f8f9fa';
    ctx.fillRect(0, 0, width, height);
    
    // Grade
    ctx.strokeStyle = '#e9ecef';
    ctx.lineWidth = 1;
    for (let i = 0; i <= 10; i++) {
        const y = padding + (chartHeight / 10) * i;
        ctx.beginPath();
        ctx.moveTo(padding, y);
        ctx.lineTo(width - padding, y);
        ctx.stroke();
    }
    
    // Linha principal
    ctx.strokeStyle = '#0073aa';
    ctx.lineWidth = 3;
    ctx.beginPath();
    
    data.forEach((value, index) => {
        const x = padding + (chartWidth / (data.length - 1)) * index;
        const y = padding + chartHeight - ((value - minVal) / range) * chartHeight;
        
        if (index === 0) {
            ctx.moveTo(x, y);
        } else {
            ctx.lineTo(x, y);
        }
    });
    
    ctx.stroke();
    
    // Pontos
    ctx.fillStyle = '#0073aa';
    data.forEach((value, index) => {
        const x = padding + (chartWidth / (data.length - 1)) * index;
        const y = padding + chartHeight - ((value - minVal) / range) * chartHeight;
        
        ctx.beginPath();
        ctx.arc(x, y, 4, 0, 2 * Math.PI);
        ctx.fill();
    });
    
    // Labels nos eixos
    ctx.fillStyle = '#666';
    ctx.font = '12px Arial';
    ctx.textAlign = 'center';
    
    // Eixo X
    labels.forEach((label, index) => {
        const x = padding + (chartWidth / (labels.length - 1)) * index;
        ctx.fillText(label, x, height - 20);
    });
    
    // Eixo Y
    ctx.textAlign = 'right';
    for (let i = 0; i <= 5; i++) {
        const value = minVal + (range / 5) * i;
        const y = padding + chartHeight - (chartHeight / 5) * i;
        ctx.fillText('R$ ' + value.toFixed(0), padding - 10, y + 4);
    }
}
</script>
<?php endif; ?>