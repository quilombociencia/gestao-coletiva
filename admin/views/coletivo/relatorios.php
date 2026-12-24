<?php
if (!defined('ABSPATH')) {
    exit;
}

$action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'listar';
$tipo = isset($_GET['tipo']) ? sanitize_text_field($_GET['tipo']) : '';
$periodo = isset($_GET['periodo']) ? sanitize_text_field($_GET['periodo']) : '';

$fundo_id = GC_Permissao::fundo_do_pedido($_GET);
$relatorios_mensais = GC_Relatorio::listar('mensal', null, $fundo_id);
$relatorios_trimestrais = GC_Relatorio::listar('trimestral', null, $fundo_id);
$relatorios_anuais = GC_Relatorio::listar('anual', null, $fundo_id);
?>

<div class="wrap">
    <div class="gc-header-admin">
        <?php $logo_url = GC_Database::get_setting('logo_url'); ?>
        <?php if (!empty($logo_url)): ?>
            <div class="gc-logo-admin">
                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php _e('Logo da Organização', 'gestao-coletiva'); ?>" class="gc-admin-logo">
            </div>
        <?php endif; ?>
        <h1>
            <?php _e('Relatórios', 'gestao-coletiva'); ?>
            <?php if (GC_Permissao::pode('administrar', $fundo_id)): ?>
            <a href="#" class="page-title-action" id="btn-upload-relatorio">
            <?php _e('Incluir Relatório', 'gestao-coletiva'); ?>
        </a>
        <?php endif; ?>
        </h1>
    </div>
    
    <?php GC_Permissao::seletor('gc-relatorios'); ?>
    
    <!-- Relatórios gerados na hora -->
    <?php
    $textos = array(
        'prestacao' => __('O que entrou e o que saiu: movimentação por mês, formas de receita e de despesa, despesas recorrentes estimadas e pagas, contestações e a lista de lançamentos.', 'gestao-coletiva'),
        'previsao' => __('O que já foi realizado e o que se espera: saldo de cada mês no pior e no melhor caso, compromissos recorrentes, parcelamentos em aberto e lançamentos previstos.', 'gestao-coletiva'),
        'consolidado' => __('Um resumo de cada fundo que você pode ver, com o total.', 'gestao-coletiva'),
        'patrimonio' => __('Os espaços, equipamentos e materiais do coletivo ou das instâncias do projeto: valor estimado no início e no fim, inventário, movimentações, reservas e despesas ligadas.', 'gestao-coletiva')
    );
    $periodos = array(
        'prestacao' => array(current_time('Y-01-01'), current_time('Y-m-t')),
        'previsao' => array(current_time('Y-m-01'), current_datetime()->modify('first day of this month')->modify('+11 months')->format('Y-m-t')),
        'consolidado' => array(current_time('Y-01-01'), current_time('Y-m-t')),
        'patrimonio' => array(current_time('Y-01-01'), current_time('Y-m-t'))
    );
    ?>
    <div class="gc-relatorios-dinamicos">
        <div class="gc-tabs">
            <?php foreach (GC_Relatorio_Elaborado::tipos() as $chave => $nome): ?>
            <button type="button" class="gc-tab-btn <?php if ($chave === 'prestacao') echo 'active'; ?>" data-tab="<?php echo $chave; ?>"><?php echo esc_html($nome); ?></button>
            <?php endforeach; ?>
        </div>
        
        <?php foreach (GC_Relatorio_Elaborado::tipos() as $chave => $nome): ?>
        <div id="tab-<?php echo $chave; ?>" class="gc-tab-content <?php if ($chave === 'prestacao') echo 'active'; ?>">
            <h3><?php echo esc_html($nome); ?></h3>
            <p><?php echo esc_html($textos[$chave]); ?></p>
            
            <form class="gc-form-relatorio gc-form-inline">
                <input type="hidden" name="tipo" value="<?php echo $chave; ?>">
                <input type="hidden" name="projeto_id" value="<?php echo (int) $fundo_id; ?>">
                <label><?php _e('De:', 'gestao-coletiva'); ?>
                    <input type="date" name="inicio" value="<?php echo esc_attr($periodos[$chave][0]); ?>" required></label>
                <label><?php _e('Até:', 'gestao-coletiva'); ?>
                    <input type="date" name="fim" value="<?php echo esc_attr($periodos[$chave][1]); ?>" required></label>
                
                <?php if ($chave === 'previsao'): ?>
                <button type="button" class="button gc-preset-periodo" data-meses="3"><?php _e('3 meses', 'gestao-coletiva'); ?></button>
                <button type="button" class="button gc-preset-periodo" data-meses="6"><?php _e('6 meses', 'gestao-coletiva'); ?></button>
                <button type="button" class="button gc-preset-periodo" data-meses="12"><?php _e('12 meses', 'gestao-coletiva'); ?></button>
                <?php endif; ?>
                
                <button type="submit" class="button button-primary"><?php _e('Gerar relatório', 'gestao-coletiva'); ?></button>
                <a class="button gc-baixar-pdf" href="#" hidden><?php _e('Baixar PDF', 'gestao-coletiva'); ?></a>
            </form>
            
            <div class="gc-relatorio-destino" aria-live="polite"></div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Relatórios Mensais -->
    <div class="gc-relatorios-secao">
        <h2><?php _e('Relatórios Mensais', 'gestao-coletiva'); ?></h2>
        <?php if (!empty($relatorios_mensais)): ?>
        <div class="gc-relatorios-grid">
            <?php foreach ($relatorios_mensais as $relatorio): ?>
            <div class="gc-relatorio-item">
                <div class="gc-relatorio-info">
                    <h4><?php echo esc_html($relatorio->titulo); ?></h4>
                    <p><?php _e('Período:', 'gestao-coletiva'); ?> <?php echo esc_html($relatorio->periodo); ?></p>
                    <p><?php _e('Enviado em:', 'gestao-coletiva'); ?> <?php echo date('d/m/Y H:i', strtotime($relatorio->data_upload)); ?></p>
                    <p><?php _e('Por:', 'gestao-coletiva'); ?> <?php echo esc_html($relatorio->autor_nome); ?></p>
                </div>
                <div class="gc-relatorio-acoes">
                    <a href="<?php echo GC_Relatorio::get_arquivo_url($relatorio->arquivo); ?>" 
                       target="_blank" class="button button-small">
                        <?php _e('Download', 'gestao-coletiva'); ?>
                    </a>
                    <?php if (GC_Permissao::pode('administrar', $fundo_id)): ?>
                    <button type="button" class="button button-small gc-excluir-relatorio" 
                            data-id="<?php echo $relatorio->id; ?>">
                        <?php _e('Excluir', 'gestao-coletiva'); ?>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p><?php _e('Nenhum relatório mensal encontrado.', 'gestao-coletiva'); ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Relatórios Trimestrais -->
    <div class="gc-relatorios-secao">
        <h2><?php _e('Relatórios Trimestrais', 'gestao-coletiva'); ?></h2>
        <?php if (!empty($relatorios_trimestrais)): ?>
        <div class="gc-relatorios-grid">
            <?php foreach ($relatorios_trimestrais as $relatorio): ?>
            <div class="gc-relatorio-item">
                <div class="gc-relatorio-info">
                    <h4><?php echo esc_html($relatorio->titulo); ?></h4>
                    <p><?php _e('Período:', 'gestao-coletiva'); ?> <?php echo esc_html($relatorio->periodo); ?></p>
                    <p><?php _e('Enviado em:', 'gestao-coletiva'); ?> <?php echo date('d/m/Y H:i', strtotime($relatorio->data_upload)); ?></p>
                    <p><?php _e('Por:', 'gestao-coletiva'); ?> <?php echo esc_html($relatorio->autor_nome); ?></p>
                </div>
                <div class="gc-relatorio-acoes">
                    <a href="<?php echo GC_Relatorio::get_arquivo_url($relatorio->arquivo); ?>" 
                       target="_blank" class="button button-small">
                        <?php _e('Download', 'gestao-coletiva'); ?>
                    </a>
                    <?php if (GC_Permissao::pode('administrar', $fundo_id)): ?>
                    <button type="button" class="button button-small gc-excluir-relatorio" 
                            data-id="<?php echo $relatorio->id; ?>">
                        <?php _e('Excluir', 'gestao-coletiva'); ?>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p><?php _e('Nenhum relatório trimestral encontrado.', 'gestao-coletiva'); ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Relatórios Anuais -->
    <div class="gc-relatorios-secao">
        <h2><?php _e('Relatórios Anuais', 'gestao-coletiva'); ?></h2>
        <?php if (!empty($relatorios_anuais)): ?>
        <div class="gc-relatorios-grid">
            <?php foreach ($relatorios_anuais as $relatorio): ?>
            <div class="gc-relatorio-item">
                <div class="gc-relatorio-info">
                    <h4><?php echo esc_html($relatorio->titulo); ?></h4>
                    <p><?php _e('Período:', 'gestao-coletiva'); ?> <?php echo esc_html($relatorio->periodo); ?></p>
                    <p><?php _e('Enviado em:', 'gestao-coletiva'); ?> <?php echo date('d/m/Y H:i', strtotime($relatorio->data_upload)); ?></p>
                    <p><?php _e('Por:', 'gestao-coletiva'); ?> <?php echo esc_html($relatorio->autor_nome); ?></p>
                </div>
                <div class="gc-relatorio-acoes">
                    <a href="<?php echo GC_Relatorio::get_arquivo_url($relatorio->arquivo); ?>" 
                       target="_blank" class="button button-small">
                        <?php _e('Download', 'gestao-coletiva'); ?>
                    </a>
                    <?php if (GC_Permissao::pode('administrar', $fundo_id)): ?>
                    <button type="button" class="button button-small gc-excluir-relatorio" 
                            data-id="<?php echo $relatorio->id; ?>">
                        <?php _e('Excluir', 'gestao-coletiva'); ?>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p><?php _e('Nenhum relatório anual encontrado.', 'gestao-coletiva'); ?></p>
        <?php endif; ?>
    </div>
</div>