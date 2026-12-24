<?php
if (!defined('ABSPATH')) {
    exit;
}

// $projeto foi definido no shortcode
if (!$projeto) {
    return;
}

$mostrar_cabecalho = ($atts['cabecalho'] ?? 'sim') !== 'nao';

// Processar parâmetros de filtro
list($periodo_inicio, $periodo_fim) = gc_periodo_do_pedido('inicio', 'fim');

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

$evolucao = GC_Relatorio::gerar_relatorio_periodo($periodo_inicio . ' 00:00:00', $periodo_fim . ' 23:59:59', $projeto->id)['evolucao_diaria'];

?>

<div class="gc-projeto-livro-caixa-container">
    
    <?php if ($mostrar_cabecalho): ?>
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
        <?php $descricao = GC_Projeto::descricao_em_texto($projeto); if ($descricao): ?>
            <p class="gc-projeto-descricao"><?php echo nl2br(esc_html($descricao)); ?></p>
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
    <?php endif; ?>
    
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
                <div class="gc-stat-value"><?php echo gc_valor_em_reais($resumo_geral->saldo_atual); ?></div>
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
        <h3><?php _e('Evolução do Saldo no Período', 'gestao-coletiva'); ?></h3>
        <div class="gc-chart-container">
            <canvas id="gcChartEvolucao" style="width: 100%; height: 300px;"></canvas>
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
                <a href="?inicio=<?php echo current_time('Y-m-01'); ?>&fim=<?php echo current_time('Y-m-t'); ?>" class="gc-filtro-link">
                    <?php _e('Este Mês', 'gestao-coletiva'); ?>
                </a>
                <a href="?inicio=<?php echo current_time('Y-01-01'); ?>&fim=<?php echo current_time('Y-12-31'); ?>" class="gc-filtro-link">
                    <?php _e('Este Ano', 'gestao-coletiva'); ?>
                </a>
                <a href="?inicio=<?php echo wp_date('Y-m-d', strtotime('-30 days')); ?>&fim=<?php echo current_time('Y-m-d'); ?>" class="gc-filtro-link">
                    <?php _e('Últimos 30 dias', 'gestao-coletiva'); ?>
                </a>
                <a href="?inicio=<?php echo wp_date('Y-m-d', strtotime('-90 days')); ?>&fim=<?php echo current_time('Y-m-d'); ?>" class="gc-filtro-link">
                    <?php _e('Últimos 90 dias', 'gestao-coletiva'); ?>
                </a>
            </div>
        </form>
        
        <!-- Resumo do Período -->
        <div class="gc-resumo-periodo">
            <h4><?php _e('Resumo do Período:', 'gestao-coletiva'); ?> 
                <?php echo mysql2date('d/m/Y', $periodo_inicio); ?> até 
                <?php echo mysql2date('d/m/Y', $periodo_fim); ?>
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
                            <td><?php echo mysql2date('d/m/Y', $lancamento->data_criacao); ?></td>
                            <td class="gc-numero">
                                <button type="button" class="gc-link-button gc-ver-lancamento"
                                        data-numero="<?php echo esc_attr($lancamento->numero_unico); ?>">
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
    
    <!-- Relatórios e exportação -->
    <?php
    $previsao_inicio = current_time('Y-m-01');
    $previsao_fim = current_datetime()->modify('first day of this month')->modify('+11 months')->format('Y-m-t');
    $relatorios = array(
        'prestacao' => array(__('Prestação de contas', 'gestao-coletiva'), __('O período escolhido acima: movimentação por mês, formas de receita e de despesa, estimado e pago.', 'gestao-coletiva'), $periodo_inicio, $periodo_fim),
        'previsao' => array(__('Previsão', 'gestao-coletiva'), __('Os próximos 12 meses, no pior e no melhor caso, com os compromissos recorrentes e os parcelamentos.', 'gestao-coletiva'), $previsao_inicio, $previsao_fim)
    );
    $relatorio_pedido = isset($_GET['relatorio']) && is_string($_GET['relatorio']) && isset($relatorios[$_GET['relatorio']]) ? $_GET['relatorio'] : '';
    ?>
    <div class="gc-section" id="gc-relatorios">
        <h3><?php _e('Relatórios', 'gestao-coletiva'); ?></h3>
        <?php foreach ($relatorios as $chave => $item): ?>
        <div style="margin-bottom: 20px;">
            <p style="margin: 0 0 8px;"><strong><?php echo esc_html($item[0]); ?>.</strong> <?php echo esc_html($item[1]); ?></p>
            <div class="gc-export-actions">
                <a href="<?php echo esc_url(add_query_arg(array('relatorio' => $chave, 'inicio' => $periodo_inicio, 'fim' => $periodo_fim)) . '#gc-relatorios'); ?>" class="gc-button gc-button-secondary"><?php _e('Ver na página', 'gestao-coletiva'); ?></a>
                <a href="<?php echo esc_url(GC_Relatorio_Elaborado::url_pdf($chave, $item[2], $item[3], $projeto->id)); ?>" rel="nofollow" class="gc-button gc-button-primary"><?php _e('Baixar PDF', 'gestao-coletiva'); ?></a>
                <?php if ($chave === 'prestacao'): ?>
                <a href="<?php echo esc_url(add_query_arg(array(
                        'action' => 'gc_exportar_csv',
                        'projeto_id' => $projeto->id,
                        'inicio' => $periodo_inicio,
                        'fim' => $periodo_fim
                    ), admin_url('admin-ajax.php'))); ?>" rel="nofollow" class="gc-button gc-button-secondary"><?php _e('Exportar CSV', 'gestao-coletiva'); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php
        if ($relatorio_pedido) {
            $relatorio = GC_Relatorio_Elaborado::gerar($relatorio_pedido, $relatorios[$relatorio_pedido][2], $relatorios[$relatorio_pedido][3], $projeto->id);
            if (!is_wp_error($relatorio)) {
                echo GC_Relatorio_Elaborado::html($relatorio);
            }
        }
        ?>
    </div>
    
    <!-- Link para navegação -->
    <?php if ($mostrar_cabecalho): ?>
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
    <?php endif; ?>
    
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

.gc-resumo-geral .gc-stat-label {
    color: #fff;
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
    gc_desenhar_grafico(
        document.getElementById('gcChartEvolucao'),
        <?php echo wp_json_encode(array_column($evolucao, 'data')); ?>,
        <?php echo wp_json_encode(array_column($evolucao, 'saldo_acumulado')); ?>
    );
});
</script>
<?php endif; ?>
