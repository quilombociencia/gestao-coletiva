<?php if (!defined('ABSPATH')) exit; ?>
<h1><?php _e('Recursos', 'gestao-coletiva'); ?></h1>
<div class="notice notice-error inline"><p><?php _e('Não encontrado, ou você não participa desta reserva.', 'gestao-coletiva'); ?></p></div>
<p><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos')); ?>">← <?php _e('Voltar a Recursos', 'gestao-coletiva'); ?></a></p>
