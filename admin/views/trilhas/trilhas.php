<?php
if (!defined('ABSPATH')) {
    exit;
}

// Obter todos os projetos exceto o coletivo (sempre ID 1)
$coletivo_id = 1;
$todos_projetos = GC_Projeto::get_all();
$trilhas_projetos = array_filter($todos_projetos, function($projeto) use ($coletivo_id) {
    return $projeto->id != $coletivo_id;
});

// Calcular estatísticas das trilhas
$stats_trilhas = array(
    'total_trilhas' => count($trilhas_projetos),
    'trilhas_ativas' => 0,
    'total_arrecadado' => 0,
    'total_despesas' => 0,
    'saldo_consolidado' => 0
);

foreach ($trilhas_projetos as $projeto) {
    if ($projeto->status === 'ativo') {
        $stats_trilhas['trilhas_ativas']++;
    }
    
    $resumo = GC_Projeto::get_financial_summary($projeto->id);
    $stats_trilhas['total_arrecadado'] += $resumo->total_receitas;
    $stats_trilhas['total_despesas'] += $resumo->total_despesas;
    $stats_trilhas['saldo_consolidado'] += $resumo->saldo_atual;
}

$pode_criar_projeto = current_user_can('manage_options') || current_user_can('publish_posts');
?>

<div class="wrap">
    <div class="gc-trilhas-header">
        <h1 class="wp-heading-inline">
            🌳 <?php _e('Trilhas e Projetos Descentralizados', 'gestao-coletiva'); ?>
        </h1>
        
        <?php if ($pode_criar_projeto): ?>
        <a href="<?php echo admin_url('admin.php?page=gc-projetos&action=criar'); ?>" class="page-title-action">
            <?php _e('Nova Trilha/Projeto', 'gestao-coletiva'); ?>
        </a>
        <?php endif; ?>
        
        <p class="description">
            <?php _e('Gestão descentralizada de trilhas de aprendizagem, pesquisa e criação. Cada trilha tem autonomia financeira e gerencial.', 'gestao-coletiva'); ?>
        </p>
    </div>
    
    <hr class="wp-header-end">
    
    <!-- Estatísticas Gerais das Trilhas -->
    <div class="gc-trilhas-stats">
        <div class="gc-stats-cards">
            <div class="gc-stat-card">
                <div class="gc-stat-icon">🌱</div>
                <div class="gc-stat-info">
                    <div class="gc-stat-number"><?php echo $stats_trilhas['total_trilhas']; ?></div>
                    <div class="gc-stat-label"><?php _e('Total de Trilhas', 'gestao-coletiva'); ?></div>
                </div>
            </div>
            
            <div class="gc-stat-card">
                <div class="gc-stat-icon">🚀</div>
                <div class="gc-stat-info">
                    <div class="gc-stat-number"><?php echo $stats_trilhas['trilhas_ativas']; ?></div>
                    <div class="gc-stat-label"><?php _e('Trilhas Ativas', 'gestao-coletiva'); ?></div>
                </div>
            </div>
            
            <div class="gc-stat-card">
                <div class="gc-stat-icon">💰</div>
                <div class="gc-stat-info">
                    <div class="gc-stat-number">R$ <?php echo number_format($stats_trilhas['total_arrecadado'], 0, ',', '.'); ?></div>
                    <div class="gc-stat-label"><?php _e('Total Arrecadado', 'gestao-coletiva'); ?></div>
                </div>
            </div>
            
            <div class="gc-stat-card">
                <div class="gc-stat-icon">📊</div>
                <div class="gc-stat-info">
                    <div class="gc-stat-number gc-<?php echo $stats_trilhas['saldo_consolidado'] >= 0 ? 'positivo' : 'negativo'; ?>">
                        R$ <?php echo number_format($stats_trilhas['saldo_consolidado'], 0, ',', '.'); ?>
                    </div>
                    <div class="gc-stat-label"><?php _e('Saldo Consolidado', 'gestao-coletiva'); ?></div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($trilhas_projetos)): ?>
    
    <!-- Lista de Trilhas e Projetos -->
    <div class="gc-trilhas-lista">
        <h2><?php _e('Trilhas e Projetos Ativos', 'gestao-coletiva'); ?></h2>
        
        <div class="gc-trilhas-grid">
            <?php foreach ($trilhas_projetos as $projeto): ?>
                <?php
                $resumo = GC_Projeto::get_financial_summary($projeto->id);
                $progresso = 0;
                if ($projeto->objetivo_financeiro && $projeto->objetivo_financeiro > 0) {
                    $progresso = ($resumo->total_receitas / $projeto->objetivo_financeiro) * 100;
                }
                $membros_count = GC_Projeto::get_members_count($projeto->id);
                ?>
                
                <div class="gc-trilha-card">
                    <div class="gc-trilha-header">
                        <div class="gc-trilha-info">
                            <h3><?php echo esc_html($projeto->nome); ?></h3>
                            <div class="gc-trilha-meta">
                                <span class="gc-status gc-status-<?php echo $projeto->status; ?>">
                                    <?php echo ucfirst($projeto->status); ?>
                                </span>
                                <span class="gc-visibilidade">
                                    <?php echo $projeto->visibilidade === 'publico' ? '🌍 Público' : '🔒 Privado'; ?>
                                </span>
                                <span class="gc-membros">
                                    👥 <?php echo $membros_count; ?> <?php echo $membros_count == 1 ? 'membro' : 'membros'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($projeto->descricao): ?>
                    <div class="gc-trilha-descricao">
                        <p><?php echo wp_trim_words(esc_html($projeto->descricao), 25, '...'); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="gc-trilha-financeiro">
                        <div class="gc-financeiro-resumo">
                            <div class="gc-resumo-item">
                                <div class="gc-valor gc-receitas">R$ <?php echo number_format($resumo->total_receitas, 2, ',', '.'); ?></div>
                                <div class="gc-label">Arrecadado</div>
                            </div>
                            
                            <div class="gc-resumo-item">
                                <div class="gc-valor gc-despesas">R$ <?php echo number_format($resumo->total_despesas, 2, ',', '.'); ?></div>
                                <div class="gc-label">Despesas</div>
                            </div>
                            
                            <div class="gc-resumo-item">
                                <div class="gc-valor <?php echo $resumo->saldo_atual >= 0 ? 'gc-positivo' : 'gc-negativo'; ?>">
                                    R$ <?php echo number_format($resumo->saldo_atual, 2, ',', '.'); ?>
                                </div>
                                <div class="gc-label">Saldo</div>
                            </div>
                        </div>
                        
                        <?php if ($projeto->objetivo_financeiro > 0): ?>
                        <div class="gc-progresso-container">
                            <div class="gc-progresso-barra">
                                <div class="gc-progresso-fill" style="width: <?php echo min(100, $progresso); ?>%"></div>
                            </div>
                            <div class="gc-progresso-texto">
                                <?php printf('%.1f%% da meta (R$ %s)', $progresso, number_format($projeto->objetivo_financeiro, 2, ',', '.')); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="gc-trilha-actions">
                        <a href="<?php echo admin_url('admin.php?page=gestao-coletiva&projeto_id=' . $projeto->id); ?>" class="button button-primary">
                            <?php _e('Ver Painel', 'gestao-coletiva'); ?>
                        </a>
                        
                        <div class="gc-quick-actions">
                            <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&projeto_id=' . $projeto->id); ?>" class="button button-small">
                                💰 <?php _e('Lançamentos', 'gestao-coletiva'); ?>
                            </a>
                            
                            <a href="<?php echo admin_url('admin.php?page=gc-relatorios&projeto_id=' . $projeto->id); ?>" class="button button-small">
                                📊 <?php _e('Relatórios', 'gestao-coletiva'); ?>
                            </a>
                            
                            <?php if (GC_Projeto::user_can('admin', $projeto->id)): ?>
                            <a href="<?php echo admin_url('admin.php?page=gc-projetos&action=editar&id=' . $projeto->id); ?>" class="button button-small">
                                ⚙️ <?php _e('Configurar', 'gestao-coletiva'); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="gc-trilha-footer">
                        <small>
                            <?php printf(__('Criada em %s', 'gestao-coletiva'), date_i18n('M/Y', strtotime($projeto->data_criacao))); ?>
                        </small>
                    </div>
                </div>
                
            <?php endforeach; ?>
        </div>
    </div>
    
    <?php else: ?>
    
    <!-- Estado vazio -->
    <div class="gc-trilhas-vazio">
        <div class="gc-vazio-content">
            <div class="gc-vazio-icon">🌱</div>
            <h3><?php _e('Nenhuma trilha ou projeto criado ainda', 'gestao-coletiva'); ?></h3>
            <p><?php _e('As trilhas de aprendizagem, pesquisa e criação aparecerão aqui quando forem criadas.', 'gestao-coletiva'); ?></p>
            
            <?php if ($pode_criar_projeto): ?>
            <a href="<?php echo admin_url('admin.php?page=gc-projetos&action=criar'); ?>" class="button button-primary button-large">
                <?php _e('Criar Primeira Trilha', 'gestao-coletiva'); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>
    
    <!-- Informações sobre Trilhas -->
    <div class="gc-trilhas-info">
        <h3><?php _e('O que são Trilhas?', 'gestao-coletiva'); ?></h3>
        
        <div class="gc-info-grid">
            <div class="gc-info-item">
                <div class="gc-info-icon">🎓</div>
                <h4><?php _e('Trilhas de Aprendizagem', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Cursos e formações desenvolvidos na Escola de Projetos, com gestão financeira independente para materiais, professores e recursos.', 'gestao-coletiva'); ?></p>
            </div>
            
            <div class="gc-info-item">
                <div class="gc-info-icon">🔬</div>
                <h4><?php _e('Trilhas de Pesquisa', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Projetos de pesquisa científica e tecnológica com arrecadação específica para equipamentos, materiais e publicações.', 'gestao-coletiva'); ?></p>
            </div>
            
            <div class="gc-info-item">
                <div class="gc-info-icon">🎨</div>
                <h4><?php _e('Trilhas de Criação', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Projetos criativos e culturais gerenciados no Laboratório de Projetos, com financiamento coletivo para desenvolvimento.', 'gestao-coletiva'); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ações Gerais -->
    <div class="gc-acoes-gerais">
        <div class="gc-acoes-grid">
            <div class="gc-acao-item">
                <h4><?php _e('Gerenciar Todos os Projetos', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Acesse a lista completa para editar, configurar permissões e gerenciar projetos.', 'gestao-coletiva'); ?></p>
                <a href="<?php echo admin_url('admin.php?page=gc-projetos'); ?>" class="button">
                    <?php _e('Gerenciar Projetos', 'gestao-coletiva'); ?>
                </a>
            </div>
            
            <div class="gc-acao-item">
                <h4><?php _e('Relatório Consolidado', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Veja relatórios financeiros de todas as trilhas em uma visão consolidada.', 'gestao-coletiva'); ?></p>
                <a href="<?php echo admin_url('admin.php?page=gc-relatorios'); ?>" class="button">
                    <?php _e('Ver Relatórios', 'gestao-coletiva'); ?>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos para página de trilhas */
.gc-trilhas-header {
    margin-bottom: 30px;
}

.gc-trilhas-header h1 {
    margin-bottom: 10px;
}

.gc-trilhas-header .description {
    font-size: 16px;
    color: #666;
    margin: 10px 0 0 0;
    max-width: 800px;
}

.gc-stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.gc-stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.gc-stat-icon {
    font-size: 2.5em;
    opacity: 0.8;
}

.gc-stat-number {
    font-size: 2em;
    font-weight: bold;
    color: #0073aa;
    margin-bottom: 5px;
}

.gc-stat-number.gc-positivo { color: #46b450; }
.gc-stat-number.gc-negativo { color: #dc3232; }

.gc-stat-label {
    font-size: 0.9em;
    color: #666;
}

.gc-trilhas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 25px;
    margin-top: 20px;
}

.gc-trilha-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

.gc-trilha-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.gc-trilha-header h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.3em;
}

.gc-trilha-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 15px;
}

.gc-trilha-meta span {
    font-size: 0.8em;
    padding: 3px 8px;
    border-radius: 12px;
    background: #f1f1f1;
    color: #666;
}

.gc-trilha-descricao {
    margin-bottom: 15px;
}

.gc-trilha-descricao p {
    color: #666;
    margin: 0;
    line-height: 1.5;
}

.gc-financeiro-resumo {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 15px;
}

.gc-resumo-item {
    text-align: center;
    padding: 10px;
    background: #f9f9f9;
    border-radius: 6px;
}

.gc-resumo-item .gc-valor {
    font-weight: bold;
    font-size: 1.1em;
    margin-bottom: 3px;
}

.gc-resumo-item .gc-receitas { color: #46b450; }
.gc-resumo-item .gc-despesas { color: #f56e28; }
.gc-resumo-item .gc-positivo { color: #46b450; }
.gc-resumo-item .gc-negativo { color: #dc3232; }

.gc-resumo-item .gc-label {
    font-size: 0.8em;
    color: #666;
}

.gc-progresso-container {
    margin-bottom: 15px;
}

.gc-progresso-barra {
    width: 100%;
    height: 6px;
    background: #f1f1f1;
    border-radius: 3px;
    overflow: hidden;
    margin-bottom: 5px;
}

.gc-progresso-fill {
    height: 100%;
    background: linear-gradient(90deg, #46b450, #68b759);
    transition: width 0.3s ease;
}

.gc-progresso-texto {
    font-size: 0.8em;
    color: #666;
}

.gc-trilha-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.gc-quick-actions {
    display: flex;
    gap: 5px;
}

.gc-trilha-footer {
    border-top: 1px solid #f1f1f1;
    padding-top: 10px;
    color: #999;
    font-size: 0.8em;
}

.gc-trilhas-vazio {
    text-align: center;
    padding: 60px 20px;
}

.gc-vazio-icon {
    font-size: 4em;
    margin-bottom: 20px;
    opacity: 0.5;
}

.gc-vazio-content h3 {
    color: #666;
    margin-bottom: 10px;
}

.gc-vazio-content p {
    color: #999;
    max-width: 400px;
    margin: 0 auto 20px auto;
}

.gc-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.gc-info-item {
    padding: 20px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
}

.gc-info-icon {
    font-size: 2.5em;
    margin-bottom: 10px;
}

.gc-info-item h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.gc-info-item p {
    margin: 0;
    color: #666;
    line-height: 1.5;
}

.gc-acoes-gerais {
    margin-top: 40px;
    padding-top: 30px;
    border-top: 1px solid #ddd;
}

.gc-acoes-gerais .gc-acoes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.gc-acoes-gerais .gc-acao-item {
    padding: 20px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
}

.gc-acoes-gerais .gc-acao-item h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.gc-acoes-gerais .gc-acao-item p {
    margin: 0 0 15px 0;
    color: #666;
}

/* Responsive */
@media (max-width: 768px) {
    .gc-stats-cards {
        grid-template-columns: 1fr 1fr;
    }
    
    .gc-trilhas-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-trilha-actions {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
    }
    
    .gc-quick-actions {
        justify-content: space-between;
    }
    
    .gc-financeiro-resumo {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .gc-stats-cards {
        grid-template-columns: 1fr;
    }
    
    .gc-stat-card {
        flex-direction: column;
        text-align: center;
    }
}
</style>