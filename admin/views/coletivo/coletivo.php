<?php
if (!defined('ABSPATH')) {
    exit;
}

// Obter coletivo (sempre ID 1)
$coletivo_id = 1;
$coletivo = GC_Projeto::get_by_id($coletivo_id);

if (!$coletivo) {
    // Se não existe, criar o coletivo com ID 1
    $dados_coletivo = array(
        'nome' => 'Quilombo Ciência',
        'slug' => 'quilombo-ciencia',
        'descricao' => 'Coletivo da plataforma Quilombo Ciência - Blog, Escola de Projetos e Laboratório de Projetos',
        'status' => 'ativo',
        'visibilidade' => 'publico',
        'objetivo_financeiro' => null
    );
    
    // Forçar criação com ID 1
    global $wpdb;
    $projetos_table = $wpdb->prefix . 'gc_projetos';
    $dados_coletivo['data_criacao'] = current_time('mysql');
    
    $result = $wpdb->insert($projetos_table, $dados_coletivo);
    if ($result !== false) {
        // Garantir que o coletivo é o projeto padrão
        update_option('gc_projeto_padrao_id', 1);
        $coletivo = GC_Projeto::get_by_id(1);
    }
}

$resumo_financeiro = null;
$pode_admin = current_user_can('manage_options');

if ($coletivo) {
    $resumo_financeiro = GC_Projeto::get_financial_summary($coletivo_id);
}
?>

<div class="wrap">
    <div class="gc-coletivo-header">
        <h1 class="wp-heading-inline">
            🏛️ <?php _e('Coletivo - Quilombo Ciência', 'gestao-coletiva'); ?>
        </h1>
        <p class="description">
            <?php _e('Gestão financeira do coletivo que mantém toda a plataforma: Blog, Escola de Projetos e Laboratório de Projetos.', 'gestao-coletiva'); ?>
        </p>
    </div>
    
    <hr class="wp-header-end">
    
    <?php if ($coletivo): ?>
    
    <!-- Informações do Coletivo -->
    <div class="gc-coletivo-info">
        <div class="gc-info-cards">
            <div class="gc-info-card gc-projeto-info">
                <div class="gc-card-header">
                    <h2><?php echo esc_html($coletivo->nome); ?></h2>
                    <span class="gc-projeto-status gc-status-<?php echo $coletivo->status; ?>">
                        <?php echo ucfirst($coletivo->status); ?>
                    </span>
                </div>
                
                <div class="gc-card-body">
                    <?php if ($coletivo->descricao): ?>
                    <p><strong><?php _e('Descrição:', 'gestao-coletiva'); ?></strong></p>
                    <p><?php echo wp_kses_post(nl2br($coletivo->descricao)); ?></p>
                    <?php endif; ?>
                    
                    <div class="gc-projeto-meta">
                        <div class="gc-meta-item">
                            <strong><?php _e('Status:', 'gestao-coletiva'); ?></strong>
                            <span class="gc-status gc-status-<?php echo $projeto_central->status; ?>">
                                <?php echo ucfirst($coletivo->status); ?>
                            </span>
                        </div>
                        
                        <div class="gc-meta-item">
                            <strong><?php _e('Visibilidade:', 'gestao-coletiva'); ?></strong>
                            <span><?php echo $coletivo->visibilidade === 'publico' ? __('Público', 'gestao-coletiva') : __('Privado', 'gestao-coletiva'); ?></span>
                        </div>
                        
                        <div class="gc-meta-item">
                            <strong><?php _e('Criado em:', 'gestao-coletiva'); ?></strong>
                            <span><?php echo date_i18n(get_option('date_format'), strtotime($coletivo->data_criacao)); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($pode_admin): ?>
                    <div class="gc-actions">
                        <a href="#" class="button gc-editar-coletivo" data-projeto-id="<?php echo $coletivo->id; ?>">
                            <?php _e('Editar Coletivo', 'gestao-coletiva'); ?>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Resumo Financeiro -->
            <?php if ($resumo_financeiro): ?>
            <div class="gc-info-card gc-financeiro-resumo">
                <div class="gc-card-header">
                    <h3><?php _e('Resumo Financeiro', 'gestao-coletiva'); ?></h3>
                </div>
                
                <div class="gc-card-body">
                    <div class="gc-financeiro-grid">
                        <div class="gc-financeiro-item gc-receitas">
                            <div class="gc-valor">R$ <?php echo number_format($resumo_financeiro->total_receitas, 2, ',', '.'); ?></div>
                            <div class="gc-label"><?php _e('Total de Receitas', 'gestao-coletiva'); ?></div>
                        </div>
                        
                        <div class="gc-financeiro-item gc-despesas">
                            <div class="gc-valor">R$ <?php echo number_format($resumo_financeiro->total_despesas, 2, ',', '.'); ?></div>
                            <div class="gc-label"><?php _e('Total de Despesas', 'gestao-coletiva'); ?></div>
                        </div>
                        
                        <div class="gc-financeiro-item gc-saldo">
                            <div class="gc-valor <?php echo $resumo_financeiro->saldo_atual >= 0 ? 'gc-positivo' : 'gc-negativo'; ?>">
                                R$ <?php echo number_format($resumo_financeiro->saldo_atual, 2, ',', '.'); ?>
                            </div>
                            <div class="gc-label"><?php _e('Saldo Atual', 'gestao-coletiva'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Ações Rápidas -->
    <div class="gc-acoes-rapidas">
        <h3><?php _e('Ações Rápidas - Coletivo', 'gestao-coletiva'); ?></h3>
        
        <div class="gc-acoes-grid">
            <div class="gc-acao-item">
                <div class="gc-acao-icon">💰</div>
                <div class="gc-acao-info">
                    <h4><?php _e('Lançamentos', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Gerenciar receitas e despesas do coletivo', 'gestao-coletiva'); ?></p>
                </div>
                <div class="gc-acao-button">
                    <a href="<?php echo admin_url('admin.php?page=gc-central-lancamentos'); ?>" class="button button-primary">
                        <?php _e('Acessar', 'gestao-coletiva'); ?>
                    </a>
                </div>
            </div>
            
            <div class="gc-acao-item">
                <div class="gc-acao-icon">📊</div>
                <div class="gc-acao-info">
                    <h4><?php _e('Relatórios', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Livro caixa e relatórios financeiros detalhados', 'gestao-coletiva'); ?></p>
                </div>
                <div class="gc-acao-button">
                    <a href="<?php echo admin_url('admin.php?page=gc-central-relatorios'); ?>" class="button button-primary">
                        <?php _e('Acessar', 'gestao-coletiva'); ?>
                    </a>
                </div>
            </div>
            
            <div class="gc-acao-item">
                <div class="gc-acao-icon">⚖️</div>
                <div class="gc-acao-info">
                    <h4><?php _e('Contestações', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Gerenciar questionamentos sobre lançamentos', 'gestao-coletiva'); ?></p>
                </div>
                <div class="gc-acao-button">
                    <a href="<?php echo admin_url('admin.php?page=gc-central-contestacoes'); ?>" class="button button-primary">
                        <?php _e('Acessar', 'gestao-coletiva'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Links para outras seções -->
    <div class="gc-links-plataforma">
        <h3><?php _e('Componentes da Plataforma', 'gestao-coletiva'); ?></h3>
        
        <div class="gc-componentes-grid">
            <div class="gc-componente-item">
                <div class="gc-componente-icon">📝</div>
                <div class="gc-componente-info">
                    <h4><?php _e('Pilão de Ideias (Blog)', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Artigos, reflexões e conteúdo da comunidade', 'gestao-coletiva'); ?></p>
                    <a href="<?php echo home_url('/blog'); ?>" class="button" target="_blank">
                        <?php _e('Visitar Blog', 'gestao-coletiva'); ?>
                    </a>
                </div>
            </div>
            
            <div class="gc-componente-item">
                <div class="gc-componente-icon">🎓</div>
                <div class="gc-componente-info">
                    <h4><?php _e('Escola de Projetos (Moodle)', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Cursos e trilhas de aprendizagem online', 'gestao-coletiva'); ?></p>
                    <?php if (class_exists('QL_Scope') && current_user_can('manage_options')): ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=quilombo-lab-moodle')); ?>" class="button">
                        <?php _e('Configurar Integração', 'gestao-coletiva'); ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="gc-componente-item">
                <div class="gc-componente-icon">📋</div>
                <div class="gc-componente-info">
                    <h4><?php _e('Laboratório de Projetos', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Gestão colaborativa de projetos e tarefas', 'gestao-coletiva'); ?></p>
                    <?php if (class_exists('QL_Scope')): ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=quilombo-lab')); ?>" class="button">
                        <?php _e('Abrir', 'gestao-coletiva'); ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    
    <div class="notice notice-error">
        <p><strong><?php _e('Erro:', 'gestao-coletiva'); ?></strong> <?php _e('Não foi possível carregar ou criar o coletivo.', 'gestao-coletiva'); ?></p>
    </div>
    
    <?php endif; ?>
</div>

<style>
/* Estilos específicos para página do coletivo */
.gc-coletivo-header {
    margin-bottom: 30px;
}

.gc-coletivo-header h1 {
    margin-bottom: 10px;
}

.gc-coletivo-header .description {
    font-size: 16px;
    color: #666;
    margin: 0;
    max-width: 800px;
}

.gc-info-cards {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 40px;
}

.gc-info-card {
    background: white;
    border: 1px solid #ccd0d4;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.gc-card-header {
    padding: 20px 20px 15px 20px;
    border-bottom: 1px solid #f1f1f1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.gc-card-header h2,
.gc-card-header h3 {
    margin: 0;
    color: #333;
}

.gc-card-body {
    padding: 20px;
}

.gc-projeto-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.gc-meta-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.gc-financeiro-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
}

.gc-financeiro-item {
    text-align: center;
    padding: 15px;
    background: #f9f9f9;
    border-radius: 6px;
}

.gc-financeiro-item .gc-valor {
    font-size: 1.8em;
    font-weight: bold;
    margin-bottom: 5px;
}

.gc-financeiro-item.gc-receitas .gc-valor { color: #46b450; }
.gc-financeiro-item.gc-despesas .gc-valor { color: #f56e28; }
.gc-financeiro-item.gc-saldo .gc-valor.gc-positivo { color: #46b450; }
.gc-financeiro-item.gc-saldo .gc-valor.gc-negativo { color: #dc3232; }

.gc-financeiro-item .gc-label {
    font-size: 0.9em;
    color: #666;
}

.gc-acoes-rapidas {
    margin-bottom: 40px;
}

.gc-acoes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.gc-acao-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.gc-acao-icon {
    font-size: 2.5em;
    min-width: 60px;
    text-align: center;
}

.gc-acao-info {
    flex: 1;
}

.gc-acao-info h4 {
    margin: 0 0 5px 0;
    color: #333;
}

.gc-acao-info p {
    margin: 0;
    color: #666;
    font-size: 0.9em;
}

.gc-componentes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.gc-componente-item {
    padding: 20px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    text-align: center;
}

.gc-componente-icon {
    font-size: 3em;
    margin-bottom: 15px;
}

.gc-componente-info h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.gc-componente-info p {
    margin: 0 0 15px 0;
    color: #666;
}

/* Responsive */
@media (max-width: 768px) {
    .gc-info-cards {
        grid-template-columns: 1fr;
    }
    
    .gc-acoes-grid,
    .gc-componentes-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-acao-item {
        flex-direction: column;
        text-align: center;
    }
    
    .gc-financeiro-grid {
        grid-template-columns: 1fr;
    }
}
</style>