<?php
if (!defined('ABSPATH')) {
    exit;
}

$data_inicio = current_time('Y-m-01 00:00:00');
$data_fim = current_time('Y-m-t 23:59:59');

// Obter projeto padrão ou global
$projeto_id = get_option('gc_projeto_padrao_id', 1);
$projeto_padrao = GC_Projeto::se_puder_ver(GC_Projeto::get_by_id($projeto_id));

if (!$projeto_padrao) {
    echo '<p>' . esc_html__('Projeto não encontrado.', 'gestao-coletiva') . '</p>';
    return;
}

$balanco_mes = GC_Lancamento::calcular_saldo_periodo($data_inicio, $data_fim, false, $projeto_id);
$saldo_atual = GC_Lancamento::calcular_saldo_periodo('2000-01-01', current_time('Y-m-d 23:59:59'), false, $projeto_id);

?>

<div id="gc-painel-publico" class="gc-container">
    <!-- Banner para contribuir -->
    <div class="gc-banner-contribuir">
        <div class="gc-banner-content">
            <h2><?php _e('Contribua com o Projeto', 'gestao-coletiva'); ?></h2>
            <p><?php _e('Sua contribuição ajuda a manter este projeto ativo e em constante desenvolvimento. Seja parte desta iniciativa coletiva!', 'gestao-coletiva'); ?></p>
            <div class="gc-banner-actions">
                <button type="button" class="gc-btn gc-btn-primary gc-btn-contribuir" data-tipo="receita" data-projeto-id="<?php echo $projeto_id; ?>">
                    <span class="gc-icon">💝</span>
                    <?php _e('Fazer Doação', 'gestao-coletiva'); ?>
                </button>
                <button type="button" class="gc-btn gc-btn-secondary gc-btn-ver-lancamento">
                    <span class="gc-icon">🔍</span>
                    <?php _e('Consultar Doação', 'gestao-coletiva'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Balanço financeiro resumido -->
    <div class="gc-balanco-resumo">
        <div class="gc-card gc-balanco-card">
            <h3><?php _e('Situação Financeira', 'gestao-coletiva'); ?></h3>
            
            <div class="gc-saldo-principal">
                <span class="gc-label"><?php _e('Saldo Atual:', 'gestao-coletiva'); ?></span>
                <span class="gc-valor gc-saldo-valor <?php echo ($saldo_atual['saldo'] >= 0) ? 'gc-positivo' : 'gc-negativo'; ?>">
                    <?php echo gc_valor_em_reais($saldo_atual['saldo']); ?>
                </span>
            </div>
            
            <div class="gc-balanco-mes-atual">
                <h4><?php _e('Movimento do Mês', 'gestao-coletiva'); ?> (<?php echo current_time('m/Y'); ?>)</h4>
                <div class="gc-balanco-detalhes">
                    <div class="gc-receitas">
                        <span class="gc-label"><?php _e('Entradas:', 'gestao-coletiva'); ?></span>
                        <span class="gc-valor gc-positivo">+R$ <?php echo number_format($balanco_mes['receitas'], 2, ',', '.'); ?></span>
                    </div>
                    <div class="gc-despesas">
                        <span class="gc-label"><?php _e('Saídas:', 'gestao-coletiva'); ?></span>
                        <span class="gc-valor gc-negativo">-R$ <?php echo number_format($balanco_mes['despesas'], 2, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Ações rápidas -->
    <div class="gc-acoes-container">
        <h3><?php _e('O que você pode fazer?', 'gestao-coletiva'); ?></h3>
        
        <div class="gc-acoes-grid">
            <div class="gc-acao-card" data-acao="incluir-fundos">
                <div class="gc-acao-icon">💰</div>
                <h4><?php _e('Incluir Fundos', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Registre sua doação pontual ou recorrente via PIX', 'gestao-coletiva'); ?></p>
                <button type="button" class="gc-btn gc-btn-outline gc-btn-acao" data-tipo="receita" data-projeto-id="<?php echo $projeto_id; ?>">
                    <?php _e('Doar Agora', 'gestao-coletiva'); ?>
                </button>
            </div>
            
            <?php if (GC_Permissao::pode('lancar_despesa', $projeto_id)): ?>
            <div class="gc-acao-card" data-acao="incluir-despesa">
                <div class="gc-acao-icon">📝</div>
                <h4><?php _e('Incluir Despesa', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Registre gastos do projeto com comprovantes', 'gestao-coletiva'); ?></p>
                <button type="button" class="gc-btn gc-btn-outline gc-btn-acao" data-tipo="despesa" data-projeto-id="<?php echo $projeto_id; ?>">
                    <?php _e('Registrar Gasto', 'gestao-coletiva'); ?>
                </button>
            </div>
            <?php endif; ?>
            
            <div class="gc-acao-card" data-acao="ver-lancamento">
                <div class="gc-acao-icon">🔍</div>
                <h4><?php _e('Ver Lançamento', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Consulte o status de uma doação ou gasto', 'gestao-coletiva'); ?></p>
                <button type="button" class="gc-btn gc-btn-outline gc-btn-ver-lancamento">
                    <?php _e('Consultar', 'gestao-coletiva'); ?>
                </button>
            </div>
            
            <div class="gc-acao-card" data-acao="livro-caixa">
                <div class="gc-acao-icon">📊</div>
                <h4><?php _e('Livro Caixa', 'gestao-coletiva'); ?></h4>
                <p><?php _e('Veja a transparência total das finanças', 'gestao-coletiva'); ?></p>
                <a href="<?php echo home_url('/projeto/' . ($projeto_padrao->slug) . '/livro-caixa/'); ?>" class="gc-btn gc-btn-outline gc-ver-livro-caixa">
                    <?php _e('Ver Livro-Caixa', 'gestao-coletiva'); ?>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Transparência e informações -->
    <div class="gc-transparencia">
        <div class="gc-card">
            <h3><?php _e('Transparência Total', 'gestao-coletiva'); ?></h3>
            <p><?php _e('Todos os lançamentos são públicos e podem ser verificados a qualquer momento. A prestação de contas acontece em tempo real através do livro-caixa público e periodicamente através de relatórios detalhados.', 'gestao-coletiva'); ?></p>
            
            <div class="gc-stats-grid">
                <div class="gc-stat">
                    <span class="gc-stat-numero"><?php echo count(GC_Lancamento::listar(array('estados_realizados' => true, 'projeto_id' => $projeto_id))); ?></span>
                    <span class="gc-stat-label"><?php _e('Lançamentos Confirmados', 'gestao-coletiva'); ?></span>
                </div>
                <div class="gc-stat">
                    <span class="gc-stat-numero"><?php 
                        $recorrentes_ativas = GC_Lancamento::listar(array(
                            'recorrencia_ativa' => 1,
                            'tipo' => 'receita',
                            'projeto_id' => $projeto_id
                        ));
                        // Filtrar apenas doações recorrentes ativas (não pontuais)
                        $count = 0;
                        foreach ($recorrentes_ativas as $lancamento) {
                            if ($lancamento->recorrencia !== 'unica' && $lancamento->recorrencia_ativa == 1) {
                                $count++;
                            }
                        }
                        echo $count;
                    ?></span>
                    <span class="gc-stat-label"><?php _e('Doações Recorrentes', 'gestao-coletiva'); ?></span>
                </div>
                <div class="gc-stat">
                    <span class="gc-stat-numero"><?php 
                        $todas_contestacoes = GC_Contestacao::listar(array('projeto_id' => $projeto_id));
                        $total = count($todas_contestacoes);
                        
                        if ($total > 0) {
                            $resolvidas = 0;
                            foreach ($todas_contestacoes as $contestacao) {
                                if (in_array($contestacao->estado, ['aceita', 'rejeitada', 'disputa_finalizada'])) {
                                    $resolvidas++;
                                }
                            }
                            $porcentagem = round(($resolvidas / $total) * 100);
                            echo $porcentagem . '%';
                        } else {
                            echo '—';
                        }
                    ?></span>
                    <span class="gc-stat-label"><?php _e('Contestações Resolvidas', 'gestao-coletiva'); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>
