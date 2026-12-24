<?php
/**
 * Relatório de patrimônio, na tela
 */
if (!defined('ABSPATH')) {
    exit;
}

list($inicio, $fim) = isset($_GET['inicio']) ? gc_periodo_do_pedido('inicio', 'fim') : array(current_time('Y-01-01'), current_time('Y-12-31'));
$visiveis = self::donos_visiveis();
$dono = self::dono_do_pedido();
$argumentos = array('inicio' => $inicio, 'fim' => $fim, 'dono' => $dono);
?>
<h1><?php _e('Relatório de patrimônio', 'gestao-coletiva'); ?></h1>
<form method="get" class="gc-form-inline">
    <input type="hidden" name="page" value="gc-recursos-relatorio">
    <label><?php _e('De quem é', 'gestao-coletiva'); ?> <select name="dono"><?php self::opcoes($visiveis, $dono, __('Todos que posso ver', 'gestao-coletiva')); ?></select></label>
    <label><?php _e('De:', 'gestao-coletiva'); ?> <input type="date" name="inicio" value="<?php echo esc_attr($inicio); ?>" required></label>
    <label><?php _e('Até:', 'gestao-coletiva'); ?> <input type="date" name="fim" value="<?php echo esc_attr($fim); ?>" required></label>
    <button class="button button-primary"><?php _e('Gerar relatório', 'gestao-coletiva'); ?></button>
    <a class="button" href="<?php echo esc_url(self::url_exportar('pdf', $argumentos)); ?>"><?php _e('Baixar PDF', 'gestao-coletiva'); ?></a>
    <a class="button" href="<?php echo esc_url(self::url_exportar('csv', $argumentos)); ?>"><?php _e('Inventário de hoje (CSV)', 'gestao-coletiva'); ?></a>
    <a class="button" href="<?php echo esc_url(self::url_exportar('csv', $argumentos + array('lista' => 'reservas'))); ?>"><?php _e('Reservas (CSV)', 'gestao-coletiva'); ?></a>
</form>
<?php echo GC_Relatorio_Elaborado::html(self::relatorio($inicio, $fim, $dono)); ?>
