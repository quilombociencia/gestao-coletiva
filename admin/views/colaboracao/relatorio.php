<?php
/**
 * Relatório de horas, na tela. Variáveis vêm de GC_Colaboracao::pagina()
 */
if (!defined('ABSPATH')) {
    exit;
}

list($inicio, $fim) = gc_periodo_do_pedido('inicio', 'fim');
?>
<div class="wrap gc-colaboracao">
    <h1><?php _e('Relatório de horas', 'gestao-coletiva'); ?></h1>
    <form method="get" class="gc-form-inline">
        <input type="hidden" name="page" value="gc-relatorio-horas">
        <?php GC_Colaboracao::seletor_projeto($projetos, $projeto_id); ?>
        <label><?php _e('De:', 'gestao-coletiva'); ?> <input type="date" name="inicio" value="<?php echo esc_attr($inicio); ?>" required></label>
        <label><?php _e('Até:', 'gestao-coletiva'); ?> <input type="date" name="fim" value="<?php echo esc_attr($fim); ?>" required></label>
        <button class="button button-primary"><?php _e('Gerar relatório', 'gestao-coletiva'); ?></button>
        <a class="button" href="<?php echo esc_url(GC_Colaboracao::url_exportar('pdf', $inicio, $fim, $projeto_id)); ?>"><?php _e('Baixar PDF', 'gestao-coletiva'); ?></a>
        <a class="button" href="<?php echo esc_url(GC_Colaboracao::url_exportar('csv', $inicio, $fim, $projeto_id)); ?>"><?php _e('Exportar CSV', 'gestao-coletiva'); ?></a>
    </form>
    <?php echo GC_Relatorio_Elaborado::html(GC_Colaboracao::relatorio($inicio, $fim, $projetos, $projeto_id)); ?>
</div>
