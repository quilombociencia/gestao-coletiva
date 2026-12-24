<?php
/**
 * Lista de reservas. Recebe $lista
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!$lista): ?>
<p><?php _e('Nenhuma reserva.', 'gestao-coletiva'); ?></p>
<?php else: ?>
<div class="gc-rolagem">
<table class="wp-list-table widefat striped gc-tabela-recursos">
    <thead><tr><th><?php _e('Objeto', 'gestao-coletiva'); ?></th><th><?php _e('Quem pediu', 'gestao-coletiva'); ?></th><th><?php _e('De', 'gestao-coletiva'); ?></th><th><?php _e('Até', 'gestao-coletiva'); ?></th><th><?php _e('Estado', 'gestao-coletiva'); ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $item): $ver = GC_Reserva::pode_ver($item); ?>
    <tr>
        <td><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $item->recurso_id))); ?>"><?php echo esc_html($item->nome); ?></a> <small><?php echo esc_html($item->codigo); ?></small>
            <?php if ($item->natureza === 'material') echo '<br><small>' . esc_html(GC_Recurso::quantidade($item->quantidade, $item->unidade)) . '</small>'; ?></td>
        <td><?php echo $ver ? esc_html($item->solicitante . ($item->projeto ? ', ' . $item->projeto : '')) : '—'; ?></td>
        <td><?php echo esc_html(mysql2date('d/m/Y H:i', $item->inicio)); ?></td>
        <td><?php echo esc_html(mysql2date('d/m/Y H:i', $item->fim)); ?></td>
        <td><?php if (GC_Reserva::atrasada($item)): ?><span class="gc-atrasada"><?php _e('Devolução em atraso', 'gestao-coletiva'); ?></span>
            <?php else: echo esc_html(GC_Reserva::estados()[$item->estado]); if ($item->estado === 'solicitada') echo ' <small>(' . (int) $item->aprovacoes . '/' . GC_Reserva::APROVACOES . ')</small>'; endif; ?></td>
        <td><?php if ($ver): ?><a class="button button-small" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-reservas', array('reserva' => $item->id))); ?>"><?php _e('Abrir', 'gestao-coletiva'); ?></a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
