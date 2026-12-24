<?php
/**
 * Página do QR Code para quem não entrou na conta: de quem é o objeto. $recurso ou null
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<?php if (!$recurso): ?>
<h1><?php _e('Objeto não encontrado', 'gestao-coletiva'); ?></h1>
<p><?php _e('Este código não está no nosso patrimônio.', 'gestao-coletiva'); ?></p>
<?php else: ?>
<h1><?php echo esc_html($recurso->nome); ?></h1>
<p><strong><?php echo esc_html($recurso->codigo); ?></strong></p>
<p><?php echo esc_html($recurso->estado === 'baixado'
    ? sprintf(__('Este objeto fez parte do patrimônio de %s.', 'gestao-coletiva'), get_bloginfo('name'))
    : sprintf(__('Este objeto faz parte do patrimônio de %s.', 'gestao-coletiva'), get_bloginfo('name'))); ?></p>
<p><a class="gc-btn gc-btn-primary" href="<?php echo esc_url(wp_login_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $recurso->id)))); ?>"><?php _e('Entrar para ver ou reservar', 'gestao-coletiva'); ?></a></p>
<?php endif; ?>
