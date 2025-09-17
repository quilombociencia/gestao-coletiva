<?php
if (!defined('ABSPATH')) {
    exit;
}

// Obter projeto selecionado ou todos os projetos
$projeto_selecionado_id = isset($_GET['projeto_id']) ? intval($_GET['projeto_id']) : null;
$projeto_selecionado = null;

// Obter lista de todos os projetos que o usuário pode acessar
if (current_user_can('manage_options')) {
    $projetos_disponiveis = GC_Projeto::get_all();
} else {
    $projetos_disponiveis = GC_Projeto::get_user_projects();
}

// Validar se o projeto selecionado é acessível
if ($projeto_selecionado_id) {
    foreach ($projetos_disponiveis as $projeto) {
        if ($projeto->id == $projeto_selecionado_id) {
            $projeto_selecionado = $projeto;
            break;
        }
    }
    // Se não encontrou, resetar seleção
    if (!$projeto_selecionado) {
        $projeto_selecionado_id = null;
    }
}

// Preparar dados baseados na seleção
$mes_atual = date('Y-m');
$data_inicio = $mes_atual . '-01 00:00:00';
$data_fim = date('Y-m-t 23:59:59');

if ($projeto_selecionado) {
    // Dados específicos do projeto
    $balanco_mes = GC_Lancamento::calcular_saldo_periodo($data_inicio, $data_fim, true, $projeto_selecionado->id);
    $lancamentos_recentes = GC_Lancamento::listar(array('limit' => 5, 'projeto_id' => $projeto_selecionado->id));
    $contestacoes_pendentes = GC_Contestacao::obter_pendentes_por_usuario($projeto_selecionado->id);
    $resumo_projeto = GC_Projeto::get_financial_summary($projeto_selecionado->id);
} else {
    // Dados consolidados de todos os projetos
    $balanco_mes = GC_Lancamento::calcular_saldo_periodo($data_inicio, $data_fim, true);
    $lancamentos_recentes = GC_Lancamento::listar(array('limit' => 8)); // Mais itens para visão geral
    $contestacoes_pendentes = GC_Contestacao::obter_pendentes_por_usuario();
    
    // Calcular estatísticas consolidadas
    $stats_consolidadas = array(
        'total_projetos' => count($projetos_disponiveis),
        'projetos_ativos' => 0,
        'total_arrecadado' => 0,
        'total_despesas' => 0,
        'saldo_consolidado' => 0
    );
    
    foreach ($projetos_disponiveis as $projeto) {
        if ($projeto->status === 'ativo') {
            $stats_consolidadas['projetos_ativos']++;
        }
        $resumo = GC_Projeto::get_financial_summary($projeto->id);
        $stats_consolidadas['total_arrecadado'] += $resumo->total_receitas;
        $stats_consolidadas['total_despesas'] += $resumo->total_despesas;
        $stats_consolidadas['saldo_consolidado'] += $resumo->saldo_atual;
    }
}
?>

<div class="wrap">
    <div class="gc-header-admin">
        <?php $logo_url = GC_Database::get_setting('logo_url'); ?>
        <?php if (!empty($logo_url)): ?>
            <div class="gc-logo-admin">
                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php _e('Logo da Organização', 'gestao-coletiva'); ?>" class="gc-admin-logo">
            </div>
        <?php endif; ?>
        <div class="gc-header-content">
            <h1>
                <?php if ($projeto_selecionado): ?>
                    <?php printf(__('Painel - %s', 'gestao-coletiva'), esc_html($projeto_selecionado->nome)); ?>
                <?php else: ?>
                    <?php _e('Painel Multi-Projetos', 'gestao-coletiva'); ?>
                <?php endif; ?>
            </h1>
            
            <!-- Seletor de Projetos -->
            <div class="gc-projeto-selector">
                <label for="gc-select-projeto"><?php _e('Projeto:', 'gestao-coletiva'); ?></label>
                <select id="gc-select-projeto" name="projeto_id">
                    <option value=""><?php _e('Todos os Projetos (Visão Geral)', 'gestao-coletiva'); ?></option>
                    <?php foreach ($projetos_disponiveis as $projeto): ?>
                        <option value="<?php echo $projeto->id; ?>" <?php selected($projeto_selecionado_id, $projeto->id); ?>>
                            <?php echo esc_html($projeto->nome); ?>
                            <?php if ($projeto->status !== 'ativo'): ?>
                                (<?php echo ucfirst($projeto->status); ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <?php if ($projeto_selecionado): ?>
                    <div class="gc-projeto-meta">
                        <span class="gc-projeto-status gc-status-<?php echo $projeto_selecionado->status; ?>">
                            <?php echo ucfirst($projeto_selecionado->status); ?>
                        </span>
                        <span class="gc-projeto-visibilidade">
                            <?php echo $projeto_selecionado->visibilidade === 'publico' ? __('Público', 'gestao-coletiva') : __('Privado', 'gestao-coletiva'); ?>
                        </span>
                        <a href="<?php echo admin_url('admin.php?page=gc-projetos&action=editar&id=' . $projeto_selecionado->id); ?>" class="button button-small">
                            <?php _e('Editar Projeto', 'gestao-coletiva'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="gc-painel">
        
        <?php if (!$projeto_selecionado): ?>
            <!-- Visão Geral de Todos os Projetos -->
            <div class="gc-row gc-overview-row">
                <div class="gc-card gc-stats-overview">
                    <h2><?php _e('Visão Geral da Plataforma', 'gestao-coletiva'); ?></h2>
                    <div class="gc-stats-grid">
                        <div class="gc-stat-item">
                            <span class="gc-stat-number"><?php echo $stats_consolidadas['total_projetos']; ?></span>
                            <span class="gc-stat-label"><?php _e('Total de Projetos', 'gestao-coletiva'); ?></span>
                        </div>
                        <div class="gc-stat-item">
                            <span class="gc-stat-number"><?php echo $stats_consolidadas['projetos_ativos']; ?></span>
                            <span class="gc-stat-label"><?php _e('Projetos Ativos', 'gestao-coletiva'); ?></span>
                        </div>
                        <div class="gc-stat-item">
                            <span class="gc-stat-number">R$ <?php echo number_format($stats_consolidadas['total_arrecadado'], 0, ',', '.'); ?></span>
                            <span class="gc-stat-label"><?php _e('Total Arrecadado', 'gestao-coletiva'); ?></span>
                        </div>
                        <div class="gc-stat-item">
                            <span class="gc-stat-number gc-<?php echo $stats_consolidadas['saldo_consolidado'] >= 0 ? 'positivo' : 'negativo'; ?>">
                                R$ <?php echo number_format($stats_consolidadas['saldo_consolidado'], 0, ',', '.'); ?>
                            </span>
                            <span class="gc-stat-label"><?php _e('Saldo Consolidado', 'gestao-coletiva'); ?></span>
                        </div>
                    </div>
                    
                    <div class="gc-quick-actions">
                        <a href="<?php echo admin_url('admin.php?page=gc-projetos&action=criar'); ?>" class="button button-primary">
                            <span class="dashicons dashicons-plus-alt"></span>
                            <?php _e('Novo Projeto', 'gestao-coletiva'); ?>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=gc-projetos'); ?>" class="button">
                            <?php _e('Gerenciar Projetos', 'gestao-coletiva'); ?>
                        </a>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Visão Específica do Projeto -->
            <div class="gc-row">
                <!-- Resumo Financeiro do Projeto -->
                <div class="gc-card gc-projeto-resumo">
                    <h2><?php _e('Resumo Financeiro', 'gestao-coletiva'); ?></h2>
                    <div class="gc-projeto-financial-grid">
                        <div class="gc-financial-item">
                            <span class="gc-label"><?php _e('Total Arrecadado:', 'gestao-coletiva'); ?></span>
                            <span class="gc-valor gc-positivo">R$ <?php echo number_format($resumo_projeto->total_receitas, 2, ',', '.'); ?></span>
                        </div>
                        <div class="gc-financial-item">
                            <span class="gc-label"><?php _e('Total de Despesas:', 'gestao-coletiva'); ?></span>
                            <span class="gc-valor gc-negativo">R$ <?php echo number_format($resumo_projeto->total_despesas, 2, ',', '.'); ?></span>
                        </div>
                        <div class="gc-financial-item">
                            <span class="gc-label"><?php _e('Saldo Atual:', 'gestao-coletiva'); ?></span>
                            <span class="gc-valor <?php echo ($resumo_projeto->saldo_atual >= 0) ? 'gc-positivo' : 'gc-negativo'; ?>">
                                R$ <?php echo number_format($resumo_projeto->saldo_atual, 2, ',', '.'); ?>
                            </span>
                        </div>
                        <?php if ($projeto_selecionado->objetivo_financeiro > 0): ?>
                        <div class="gc-financial-item">
                            <span class="gc-label"><?php _e('Meta Financeira:', 'gestao-coletiva'); ?></span>
                            <span class="gc-valor gc-meta">R$ <?php echo number_format($projeto_selecionado->objetivo_financeiro, 2, ',', '.'); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($projeto_selecionado->objetivo_financeiro > 0): ?>
                    <div class="gc-progress-section">
                        <?php 
                        $progresso = ($resumo_projeto->total_receitas / $projeto_selecionado->objetivo_financeiro) * 100;
                        $progresso = min(100, $progresso);
                        ?>
                        <div class="gc-progress-bar">
                            <div class="gc-progress-fill" style="width: <?php echo $progresso; ?>%"></div>
                        </div>
                        <span class="gc-progress-text">
                            <?php printf(__('%s%% da meta atingida', 'gestao-coletiva'), number_format($progresso, 1)); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Banner para contribuir -->
                <div class="gc-card gc-banner-contribuir">
                    <h2><?php printf(__('Contribua com %s', 'gestao-coletiva'), esc_html($projeto_selecionado->nome)); ?></h2>
                    <p><?php _e('Sua contribuição ajuda a manter este projeto ativo e em constante desenvolvimento.', 'gestao-coletiva'); ?></p>
                    <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=criar&tipo=receita&projeto_id=' . $projeto_selecionado->id); ?>" class="button button-primary button-large">
                        <?php _e('Registrar Receita', 'gestao-coletiva'); ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="gc-row">
            <!-- Balanço financeiro do mês -->
            <div class="gc-card gc-balanco-mes">
                <h3>
                    <?php if ($projeto_selecionado): ?>
                        <?php printf(__('Balanço do Mês - %s', 'gestao-coletiva'), esc_html($projeto_selecionado->nome)); ?>
                    <?php else: ?>
                        <?php _e('Balanço Consolidado do Mês', 'gestao-coletiva'); ?>
                    <?php endif; ?>
                    <span class="gc-mes-referencia"><?php echo date('m/Y'); ?></span>
                </h3>
                <div class="gc-balanco-valores">
                    <div class="gc-receitas">
                        <span class="gc-label"><?php _e('Receitas:', 'gestao-coletiva'); ?></span>
                        <span class="gc-valor gc-positivo">R$ <?php echo number_format($balanco_mes['receitas'], 2, ',', '.'); ?></span>
                    </div>
                    <div class="gc-despesas">
                        <span class="gc-label"><?php _e('Despesas:', 'gestao-coletiva'); ?></span>
                        <span class="gc-valor gc-negativo">R$ <?php echo number_format($balanco_mes['despesas'], 2, ',', '.'); ?></span>
                    </div>
                    <div class="gc-saldo">
                        <span class="gc-label"><?php _e('Saldo:', 'gestao-coletiva'); ?></span>
                        <span class="gc-valor <?php echo ($balanco_mes['saldo'] >= 0) ? 'gc-positivo' : 'gc-negativo'; ?>">
                            R$ <?php echo number_format($balanco_mes['saldo'], 2, ',', '.'); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Ações rápidas -->
            <div class="gc-card gc-acoes-rapidas">
                <h3><?php _e('Ações Rápidas', 'gestao-coletiva'); ?></h3>
                <div class="gc-acoes-grid">
                    <?php 
                    $params_projeto = $projeto_selecionado ? '&projeto_id=' . $projeto_selecionado->id : '';
                    ?>
                    <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=criar&tipo=receita' . $params_projeto); ?>" class="gc-acao">
                        <span class="dashicons dashicons-plus-alt"></span>
                        <?php _e('Registrar Receita', 'gestao-coletiva'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=criar&tipo=despesa' . $params_projeto); ?>" class="gc-acao">
                        <span class="dashicons dashicons-minus"></span>
                        <?php _e('Registrar Despesa', 'gestao-coletiva'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=buscar' . $params_projeto); ?>" class="gc-acao">
                        <span class="dashicons dashicons-search"></span>
                        <?php _e('Buscar Lançamento', 'gestao-coletiva'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=gc-relatorios' . $params_projeto); ?>" class="gc-acao">
                        <span class="dashicons dashicons-chart-line"></span>
                        <?php _e('Relatórios', 'gestao-coletiva'); ?>
                    </a>
                    
                    <?php if (!$projeto_selecionado): ?>
                    <a href="<?php echo admin_url('admin.php?page=gc-projetos'); ?>" class="gc-acao">
                        <span class="dashicons dashicons-portfolio"></span>
                        <?php _e('Gerenciar Projetos', 'gestao-coletiva'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=gc-projetos&action=criar'); ?>" class="gc-acao">
                        <span class="dashicons dashicons-plus"></span>
                        <?php _e('Novo Projeto', 'gestao-coletiva'); ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Projetos Recentes ou Contestações -->
            <?php if (!$projeto_selecionado && !empty($projetos_disponiveis)): ?>
            <div class="gc-card gc-projetos-recentes">
                <h3><?php _e('Projetos Recentes', 'gestao-coletiva'); ?></h3>
                <div class="gc-projetos-lista">
                    <?php 
                    $projetos_recentes = array_slice($projetos_disponiveis, 0, 5);
                    foreach ($projetos_recentes as $projeto): 
                        $resumo = GC_Projeto::get_financial_summary($projeto->id);
                    ?>
                    <div class="gc-projeto-item">
                        <div class="gc-projeto-info">
                            <strong>
                                <a href="?page=gestao-coletiva&projeto_id=<?php echo $projeto->id; ?>">
                                    <?php echo esc_html($projeto->nome); ?>
                                </a>
                            </strong>
                            <span class="gc-projeto-status gc-status-<?php echo $projeto->status; ?>">
                                <?php echo ucfirst($projeto->status); ?>
                            </span>
                        </div>
                        <div class="gc-projeto-financial">
                            <span class="gc-valor gc-positivo">
                                R$ <?php echo number_format($resumo->total_receitas, 2, ',', '.'); ?>
                            </span>
                            <small><?php _e('arrecadado', 'gestao-coletiva'); ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?php echo admin_url('admin.php?page=gc-projetos'); ?>" class="button">
                    <?php _e('Ver Todos os Projetos', 'gestao-coletiva'); ?>
                </a>
            </div>
            
            <?php elseif (!empty($contestacoes_pendentes)): ?>
            <!-- Contestações pendentes -->
            <div class="gc-card gc-contestacoes-pendentes">
                <h3>
                    <?php if ($projeto_selecionado): ?>
                        <?php printf(__('Contestações - %s', 'gestao-coletiva'), esc_html($projeto_selecionado->nome)); ?>
                    <?php else: ?>
                        <?php _e('Contestações Pendentes', 'gestao-coletiva'); ?>
                    <?php endif; ?>
                </h3>
                <div class="gc-contestacoes-lista">
                    <?php foreach ($contestacoes_pendentes as $contestacao): ?>
                    <div class="gc-contestacao-item">
                        <strong>#<?php echo esc_html($contestacao->numero_unico); ?></strong>
                        <span><?php echo esc_html($contestacao->lancamento_descricao); ?></span>
                        <span class="gc-valor">R$ <?php echo number_format($contestacao->lancamento_valor, 2, ',', '.'); ?></span>
                        <a href="<?php echo admin_url('admin.php?page=gc-contestacoes&action=ver&id=' . $contestacao->id); ?>" class="button button-small">
                            <?php _e('Ver', 'gestao-coletiva'); ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?php echo admin_url('admin.php?page=gc-contestacoes'); ?>" class="button">
                    <?php _e('Ver Todas', 'gestao-coletiva'); ?>
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="gc-row">
            <!-- Lançamentos recentes -->
            <div class="gc-card gc-lancamentos-recentes">
                <h3>
                    <?php if ($projeto_selecionado): ?>
                        <?php printf(__('Lançamentos Recentes - %s', 'gestao-coletiva'), esc_html($projeto_selecionado->nome)); ?>
                    <?php else: ?>
                        <?php _e('Lançamentos Recentes (Todos os Projetos)', 'gestao-coletiva'); ?>
                    <?php endif; ?>
                </h3>
                <?php if (!empty($lancamentos_recentes)): ?>
                <table class="gc-table">
                    <thead>
                        <tr>
                            <th><?php _e('Número', 'gestao-coletiva'); ?></th>
                            <?php if (!$projeto_selecionado): ?>
                            <th><?php _e('Projeto', 'gestao-coletiva'); ?></th>
                            <?php endif; ?>
                            <th><?php _e('Tipo', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Descrição', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Valor', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Estado', 'gestao-coletiva'); ?></th>
                            <th><?php _e('Data', 'gestao-coletiva'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lancamentos_recentes as $lancamento): ?>
                        <tr>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $lancamento->id); ?>">
                                    #<?php echo esc_html($lancamento->numero_unico); ?>
                                </a>
                            </td>
                            <?php if (!$projeto_selecionado && isset($lancamento->projeto_nome)): ?>
                            <td>
                                <a href="?page=gestao-coletiva&projeto_id=<?php echo $lancamento->projeto_id; ?>">
                                    <?php echo esc_html($lancamento->projeto_nome); ?>
                                </a>
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="gc-tipo-<?php echo $lancamento->tipo; ?>">
                                    <?php echo ($lancamento->tipo == 'receita') ? __('Receita', 'gestao-coletiva') : __('Despesa', 'gestao-coletiva'); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($lancamento->descricao_curta); ?></td>
                            <td class="gc-valor <?php echo ($lancamento->tipo == 'receita') ? 'gc-positivo' : 'gc-negativo'; ?>">
                                R$ <?php echo number_format($lancamento->valor, 2, ',', '.'); ?>
                            </td>
                            <td>
                                <span class="gc-estado gc-estado-<?php echo $lancamento->estado; ?>">
                                    <?php echo esc_html(gc_estado_para_texto($lancamento->estado)); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($lancamento->data_criacao)); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <a href="<?php echo admin_url('admin.php?page=gc-lancamentos' . ($projeto_selecionado ? '&projeto_id=' . $projeto_selecionado->id : '')); ?>" class="button">
                    <?php _e('Ver Todos os Lançamentos', 'gestao-coletiva'); ?>
                </a>
                <?php else: ?>
                <p>
                    <?php if ($projeto_selecionado): ?>
                        <?php _e('Nenhum lançamento encontrado para este projeto.', 'gestao-coletiva'); ?>
                    <?php else: ?>
                        <?php _e('Nenhum lançamento encontrado.', 'gestao-coletiva'); ?>
                    <?php endif; ?>
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Status do Ecossistema -->
        <div class="gc-row">
            <div class="gc-card gc-status-ecossistema">
                <h3><?php _e('Status do Ecossistema Quilombo Ciência', 'gestao-coletiva'); ?></h3>
                <div class="gc-ecosystem-grid">
                    <!-- WordPress Central -->
                    <div class="gc-ecosystem-item gc-wp-central">
                        <div class="gc-ecosystem-icon">
                            <span class="dashicons dashicons-wordpress-alt"></span>
                        </div>
                        <div class="gc-ecosystem-info">
                            <h4><?php _e('WordPress', 'gestao-coletiva'); ?></h4>
                            <p><?php _e('Centro de Comando', 'gestao-coletiva'); ?></p>
                            <span class="gc-ecosystem-status gc-status-active">
                                ✅ <?php _e('Ativo', 'gestao-coletiva'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Moodle Integration -->
                    <div class="gc-ecosystem-item gc-moodle-integration" id="gc-ecosystem-moodle">
                        <div class="gc-ecosystem-icon">
                            <span class="dashicons dashicons-welcome-learn-more"></span>
                        </div>
                        <div class="gc-ecosystem-info">
                            <h4><?php _e('Moodle', 'gestao-coletiva'); ?></h4>
                            <p><?php _e('Escola de Projetos', 'gestao-coletiva'); ?></p>
                            <span class="gc-ecosystem-status" id="moodle-status">
                                ⏳ <?php _e('Verificando...', 'gestao-coletiva'); ?>
                            </span>
                        </div>
                        <div class="gc-ecosystem-actions">
                            <a href="<?php echo admin_url('admin.php?page=gc-moodle-integration'); ?>" class="button button-small">
                                <?php _e('Configurar', 'gestao-coletiva'); ?>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Kanboard Integration -->
                    <div class="gc-ecosystem-item gc-kanboard-integration" id="gc-ecosystem-kanboard">
                        <div class="gc-ecosystem-icon">
                            <span class="dashicons dashicons-portfolio"></span>
                        </div>
                        <div class="gc-ecosystem-info">
                            <h4><?php _e('Kanboard', 'gestao-coletiva'); ?></h4>
                            <p><?php _e('Laboratório de Projetos', 'gestao-coletiva'); ?></p>
                            <span class="gc-ecosystem-status" id="kanboard-status">
                                ⏳ <?php _e('Verificando...', 'gestao-coletiva'); ?>
                            </span>
                        </div>
                        <div class="gc-ecosystem-actions">
                            <a href="<?php echo admin_url('admin.php?page=gc-kanboard-integration'); ?>" class="button button-small">
                                <?php _e('Configurar', 'gestao-coletiva'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Métricas do Ecossistema -->
                <div class="gc-ecosystem-metrics">
                    <div class="gc-metric-item">
                        <span class="gc-metric-label"><?php _e('Projetos Sincronizados (Moodle):', 'gestao-coletiva'); ?></span>
                        <span class="gc-metric-value" id="moodle-synced-projects">-</span>
                    </div>
                    <div class="gc-metric-item">
                        <span class="gc-metric-label"><?php _e('Projetos Sincronizados (Kanboard):', 'gestao-coletiva'); ?></span>
                        <span class="gc-metric-value" id="kanboard-synced-projects">-</span>
                    </div>
                    <div class="gc-metric-item">
                        <span class="gc-metric-label"><?php _e('Última Sincronização:', 'gestao-coletiva'); ?></span>
                        <span class="gc-metric-value" id="last-sync-time">-</span>
                    </div>
                </div>
            </div>
            
            <!-- Status do Sistema -->
            <div class="gc-card gc-status-sistema">
                <h3><?php _e('Status do Sistema', 'gestao-coletiva'); ?></h3>
                <div class="gc-status-grid">
                    <?php if (!$projeto_selecionado): ?>
                    <div class="gc-status-item">
                        <span class="gc-status-label"><?php _e('Total de Projetos:', 'gestao-coletiva'); ?></span>
                        <span class="gc-status-valor"><?php echo count($projetos_disponiveis); ?></span>
                    </div>
                    <div class="gc-status-item">
                        <span class="gc-status-label"><?php _e('Projetos Ativos:', 'gestao-coletiva'); ?></span>
                        <span class="gc-status-valor"><?php echo $stats_consolidadas['projetos_ativos']; ?></span>
                    </div>
                    <?php else: ?>
                    <div class="gc-status-item">
                        <span class="gc-status-label"><?php _e('Membros do projeto:', 'gestao-coletiva'); ?></span>
                        <span class="gc-status-valor"><?php echo GC_Projeto::get_members_count($projeto_selecionado->id); ?></span>
                    </div>
                    <div class="gc-status-item">
                        <span class="gc-status-label"><?php _e('Criado em:', 'gestao-coletiva'); ?></span>
                        <span class="gc-status-valor"><?php echo date('d/m/Y', strtotime($projeto_selecionado->data_criacao)); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="gc-status-item">
                        <span class="gc-status-label"><?php _e('Próximo processamento:', 'gestao-coletiva'); ?></span>
                        <span class="gc-status-valor">
                            <?php 
                            $next_scheduled = wp_next_scheduled('gc_processar_vencimentos');
                            echo $next_scheduled ? date('d/m/Y H:i', $next_scheduled) : __('Não agendado', 'gestao-coletiva');
                            ?>
                        </span>
                    </div>
                    <div class="gc-status-item">
                        <span class="gc-status-label"><?php _e('Plugin versão:', 'gestao-coletiva'); ?></span>
                        <span class="gc-status-valor"><?php echo GC_VERSION; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Seletor de projetos
    $('#gc-select-projeto').on('change', function() {
        var projetoId = $(this).val();
        var url = new URL(window.location);
        
        if (projetoId) {
            url.searchParams.set('projeto_id', projetoId);
        } else {
            url.searchParams.delete('projeto_id');
        }
        
        window.location.href = url.toString();
    });
    
    // Verificar status das integrações do ecossistema
    function loadEcosystemStatus() {
        // Status Moodle
        $.get(ajaxurl, {
            action: 'gc_moodle_status',
            nonce: '<?php echo wp_create_nonce('gc_admin_nonce'); ?>'
        }).done(function(response) {
            var $status = $('#moodle-status');
            var $syncedProjects = $('#moodle-synced-projects');
            
            if (response.success && response.data) {
                var data = response.data;
                if (data.configured && data.connection) {
                    $status.html('✅ <?php _e('Conectado', 'gestao-coletiva'); ?>').addClass('gc-status-connected');
                    $syncedProjects.text(data.synced_projects || 0);
                } else if (data.configured) {
                    $status.html('⚠️ <?php _e('Configurado (sem conexão)', 'gestao-coletiva'); ?>').addClass('gc-status-warning');
                    $syncedProjects.text('0');
                } else {
                    $status.html('❌ <?php _e('Não configurado', 'gestao-coletiva'); ?>').addClass('gc-status-error');
                    $syncedProjects.text('0');
                }
                
                // Atualizar última sincronização se houver
                if (data.last_sync) {
                    var lastSync = new Date(data.last_sync);
                    $('#last-sync-time').text(lastSync.toLocaleString('pt-BR'));
                }
            } else {
                $status.html('❓ <?php _e('Status indisponível', 'gestao-coletiva'); ?>').addClass('gc-status-unknown');
            }
        }).fail(function() {
            $('#moodle-status').html('❌ <?php _e('Erro ao verificar', 'gestao-coletiva'); ?>').addClass('gc-status-error');
        });
        
        // Status Kanboard
        $.get(ajaxurl, {
            action: 'gc_kanboard_status',
            nonce: '<?php echo wp_create_nonce('gc_admin_nonce'); ?>'
        }).done(function(response) {
            var $status = $('#kanboard-status');
            var $syncedProjects = $('#kanboard-synced-projects');
            
            if (response.success && response.data) {
                var data = response.data;
                if (data.configured && data.connection) {
                    $status.html('✅ <?php _e('Conectado', 'gestao-coletiva'); ?>').addClass('gc-status-connected');
                    $syncedProjects.text(data.synced_projects || 0);
                } else if (data.configured) {
                    $status.html('⚠️ <?php _e('Configurado (sem conexão)', 'gestao-coletiva'); ?>').addClass('gc-status-warning');
                    $syncedProjects.text('0');
                } else {
                    $status.html('❌ <?php _e('Não configurado', 'gestao-coletiva'); ?>').addClass('gc-status-error');
                    $syncedProjects.text('0');
                }
            } else {
                $status.html('❓ <?php _e('Status indisponível', 'gestao-coletiva'); ?>').addClass('gc-status-unknown');
            }
        }).fail(function() {
            $('#kanboard-status').html('❌ <?php _e('Erro ao verificar', 'gestao-coletiva'); ?>').addClass('gc-status-error');
        });
    }
    
    // Carregar status do ecossistema na inicialização
    loadEcosystemStatus();
    
    // Atualizar status a cada 30 segundos
    setInterval(loadEcosystemStatus, 30000);
});
</script>

<style>
/* Estilos específicos para o painel multi-projetos */
.gc-header-admin {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #ddd;
}

.gc-header-content {
    flex: 1;
}

.gc-projeto-selector {
    margin-top: 15px;
}

.gc-projeto-selector label {
    font-weight: 600;
    margin-right: 10px;
}

.gc-projeto-selector select {
    min-width: 300px;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.gc-projeto-meta {
    margin-top: 10px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.gc-projeto-status {
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.gc-status-ativo { background: #46b450; color: white; }
.gc-status-rascunho { background: #ffb900; color: black; }
.gc-status-pausado { background: #f56e28; color: white; }
.gc-status-finalizado { background: #826eb4; color: white; }

.gc-projeto-visibilidade {
    color: #666;
    font-size: 13px;
}

/* Estilos para visão geral */
.gc-stats-overview .gc-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.gc-stat-item {
    text-align: center;
    padding: 20px;
    background: #f9f9f9;
    border-radius: 8px;
}

.gc-stat-number {
    display: block;
    font-size: 2.5em;
    font-weight: bold;
    color: #0073aa;
    margin-bottom: 5px;
}

.gc-stat-number.gc-positivo { color: #46b450; }
.gc-stat-number.gc-negativo { color: #dc3232; }

.gc-stat-label {
    font-size: 13px;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.gc-quick-actions {
    text-align: center;
    padding: 15px 0;
    border-top: 1px solid #eee;
}

.gc-quick-actions .button {
    margin: 0 5px;
}

/* Resumo financeiro do projeto */
.gc-projeto-financial-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.gc-financial-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px;
    background: #f9f9f9;
    border-radius: 6px;
}

.gc-progress-section {
    margin-top: 15px;
}

.gc-progress-bar {
    width: 100%;
    height: 12px;
    background: #f1f1f1;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 8px;
}

.gc-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #46b450, #68b759);
    transition: width 0.3s ease;
}

.gc-progress-text {
    font-size: 14px;
    color: #666;
}

/* Lista de projetos */
.gc-projetos-lista {
    max-height: 300px;
    overflow-y: auto;
}

.gc-projeto-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f1f1f1;
}

.gc-projeto-item:last-child {
    border-bottom: none;
}

.gc-projeto-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.gc-projeto-financial {
    text-align: right;
}

.gc-projeto-financial small {
    display: block;
    color: #666;
    font-size: 11px;
}

/* Estilos do Ecossistema */
.gc-status-ecossistema {
    border-left: 4px solid #0073aa;
}

.gc-ecosystem-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.gc-ecosystem-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #f9f9f9;
    border-radius: 8px;
    border: 1px solid #e5e5e5;
    transition: all 0.3s ease;
}

.gc-ecosystem-item:hover {
    background: #f1f1f1;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.gc-ecosystem-icon {
    flex-shrink: 0;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: white;
}

.gc-wp-central .gc-ecosystem-icon { background: #0073aa; }
.gc-moodle-integration .gc-ecosystem-icon { background: #f78627; }
.gc-kanboard-integration .gc-ecosystem-icon { background: #d9534f; }

.gc-ecosystem-icon .dashicons {
    font-size: 24px;
    width: 24px;
    height: 24px;
}

.gc-ecosystem-info {
    flex: 1;
}

.gc-ecosystem-info h4 {
    margin: 0 0 5px 0;
    font-size: 16px;
    font-weight: 600;
}

.gc-ecosystem-info p {
    margin: 0 0 8px 0;
    color: #666;
    font-size: 13px;
}

.gc-ecosystem-status {
    font-size: 12px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 4px;
    background: #f0f0f0;
}

.gc-ecosystem-status.gc-status-active { 
    background: #d4edda; color: #155724; 
}

.gc-ecosystem-status.gc-status-connected { 
    background: #d4edda; color: #155724; 
}

.gc-ecosystem-status.gc-status-warning { 
    background: #fff3cd; color: #856404; 
}

.gc-ecosystem-status.gc-status-error { 
    background: #f8d7da; color: #721c24; 
}

.gc-ecosystem-status.gc-status-unknown { 
    background: #e2e3e5; color: #383d41; 
}

.gc-ecosystem-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.gc-ecosystem-metrics {
    background: #f7f7f7;
    border-radius: 6px;
    padding: 15px;
    border: 1px solid #e1e1e1;
}

.gc-metric-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #e9e9e9;
}

.gc-metric-item:last-child {
    border-bottom: none;
}

.gc-metric-label {
    font-size: 13px;
    color: #666;
    font-weight: 500;
}

.gc-metric-value {
    font-weight: 600;
    color: #333;
}

/* Ajustes responsivos */
@media (max-width: 782px) {
    .gc-header-admin {
        flex-direction: column;
        gap: 15px;
    }
    
    .gc-projeto-selector select {
        min-width: unset;
        width: 100%;
    }
    
    .gc-projeto-meta {
        flex-wrap: wrap;
    }
    
    .gc-stats-grid {
        grid-template-columns: 1fr !important;
    }
    
    .gc-projeto-financial-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-ecosystem-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-ecosystem-item {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .gc-ecosystem-actions {
        flex-direction: row;
        justify-content: center;
    }
}
</style>