<?php
/**
 * Uma reserva: decisões, retirada, devolução e custo. $reserva
 */
if (!defined('ABSPATH')) {
    exit;
}

$cuida = GC_Recurso::pode_cuidar($reserva->dono_id);
$meu = (int) $reserva->solicitante_id === get_current_user_id();
$decidir = GC_Reserva::pode_decidir($reserva);
$lancamento = GC_Reserva::lancamento($reserva->id);
$fundo_id = GC_Recurso::fundo_do_projeto((int) $reserva->projeto_id);
$data = function($valor) {
    return $valor ? mysql2date('d/m/Y H:i', $valor) : '';
};
$dados = array(
    __('Estado', 'gestao-coletiva') => GC_Reserva::atrasada($reserva) ? __('Devolução em atraso', 'gestao-coletiva') : GC_Reserva::estados()[$reserva->estado],
    __('De quem é', 'gestao-coletiva') => GC_Recurso::nome_do_dono($reserva->dono_id),
    __('Quem pediu', 'gestao-coletiva') => $reserva->solicitante,
    __('Projeto', 'gestao-coletiva') => $reserva->projeto,
    __('Tarefa', 'gestao-coletiva') => $reserva->tarefa,
    __('Quantidade', 'gestao-coletiva') => $reserva->natureza === 'material' ? GC_Recurso::quantidade($reserva->quantidade, $reserva->unidade) : '',
    __('Retirada prevista', 'gestao-coletiva') => $data($reserva->inicio),
    __('Devolução prevista', 'gestao-coletiva') => $data($reserva->fim),
    __('Retirado em', 'gestao-coletiva') => $data($reserva->retirada_em),
    __('Devolvido em', 'gestao-coletiva') => $data($reserva->devolvida_em),
    __('Voltou', 'gestao-coletiva') => $reserva->devolvida_em && $reserva->natureza === 'material' ? GC_Recurso::quantidade($reserva->quantidade_devolvida, $reserva->unidade) : '',
    __('Condição na volta', 'gestao-coletiva') => GC_Recurso::condicoes()[$reserva->condicao_devolucao] ?? '',
    __('Custo de uso', 'gestao-coletiva') => $reserva->custo_previsto > 0 ? gc_valor_em_reais($reserva->custo_previsto) : ''
);
?>
<p><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-reservas')); ?>">← <?php _e('Reservas', 'gestao-coletiva'); ?></a></p>
<h1><?php echo esc_html(sprintf(__('Reserva %1$d: %2$s', 'gestao-coletiva'), $reserva->id, $reserva->nome)); ?>
    <a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $reserva->recurso_id))); ?>"><?php echo esc_html($reserva->codigo); ?></a></h1>
<dl class="gc-caixa gc-dados">
    <?php foreach (array_filter($dados) as $nome => $valor): ?><div><dt><?php echo esc_html($nome); ?></dt><dd><?php echo esc_html($valor); ?></dd></div><?php endforeach; ?>
</dl>
<div class="gc-caixa"><p><strong><?php _e('Finalidade', 'gestao-coletiva'); ?></strong><br><?php echo nl2br(esc_html($reserva->finalidade)); ?></p>
    <?php if ($reserva->motivo): ?><p><strong><?php _e('Motivo', 'gestao-coletiva'); ?></strong><br><?php echo nl2br(esc_html($reserva->motivo)); ?></p><?php endif; ?>
    <?php if ($reserva->observacoes): ?><p><strong><?php _e('Observações da devolução', 'gestao-coletiva'); ?></strong><br><?php echo nl2br(esc_html($reserva->observacoes)); ?></p><?php endif; ?></div>

<h2><?php _e('Decisões', 'gestao-coletiva'); ?></h2>
<?php foreach (GC_Reserva::decisoes($reserva->id) as $decisao): ?>
<p><?php echo $decisao->decisao === 'aprova' ? '✅' : '⛔'; ?> <strong><?php echo esc_html($decisao->pessoa); ?></strong>
    <?php echo esc_html(($decisao->decisao === 'aprova' ? __('aprovou', 'gestao-coletiva') : __('recusou', 'gestao-coletiva')) . ', ' . $data($decisao->data)); ?>
    <?php if ($decisao->comentario) echo '<br>' . nl2br(esc_html($decisao->comentario)); ?></p>
<?php endforeach; ?>
<?php if ($reserva->estado === 'solicitada'):
    $falta = GC_Reserva::quem_falta($reserva);
    $faltam = GC_Reserva::APROVACOES - (int) $reserva->aprovacoes; ?>
<p><?php echo esc_html(sprintf(_n('Falta %d aprovação.', 'Faltam %d aprovações.', $faltam, 'gestao-coletiva'), $faltam) . ' '
    . ($falta ? sprintf(__('Podem aprovar: %s.', 'gestao-coletiva'), implode(', ', array_column($falta, 'name'))) : '')); ?></p>
<?php if (count($falta) < $faltam): ?><p class="gc-atrasada"><?php _e('Não há pessoas suficientes para aprovar. Outra pessoa da instância responsável precisa receber o papel de Gestão, Documentação ou Operação.', 'gestao-coletiva'); ?></p><?php endif; ?>
<?php if ($decidir === true): GC_Recursos::abrir_formulario('aprovar', array('id' => $reserva->id), 'gc-caixa gc-recursos-form'); ?>
    <label class="gc-largo"><?php _e('Comentário (obrigatório para recusar)', 'gestao-coletiva'); ?> <textarea name="comentario" rows="2"></textarea></label>
    <p class="gc-largo"><button class="button button-primary" name="op" value="aprovar"><?php _e('Aprovar', 'gestao-coletiva'); ?></button>
        <button class="button" name="op" value="recusar"><?php _e('Recusar', 'gestao-coletiva'); ?></button></p>
</form>
<?php elseif ($cuida || $meu): ?><p><em><?php echo esc_html($decidir->get_error_message()); ?>.</em></p><?php endif; ?>
<?php endif; ?>

<?php if ($cuida && $reserva->estado === 'aprovada'): ?>
<h2><?php _e('Entrega', 'gestao-coletiva'); ?></h2>
<?php GC_Recursos::abrir_formulario('retirar', array('id' => $reserva->id)); ?><button class="button button-primary"><?php _e('Registrar a retirada agora', 'gestao-coletiva'); ?></button></form>
<?php endif; ?>

<?php if ($cuida && $reserva->estado === 'em_uso'): ?>
<h2><?php _e('Devolução', 'gestao-coletiva'); ?></h2>
<?php if ($meu): ?><p><?php _e('Outra pessoa que cuida deste objeto precisa conferir a sua devolução.', 'gestao-coletiva'); ?></p>
<?php else: GC_Recursos::abrir_formulario('devolver', array('id' => $reserva->id), 'gc-caixa gc-recursos-form'); ?>
    <label><?php _e('Voltou em que condição', 'gestao-coletiva'); ?> <select name="condicao" required><?php GC_Recursos::opcoes(GC_Recurso::condicoes(), '', __('Escolha', 'gestao-coletiva')); ?></select></label>
    <?php if ($reserva->natureza === 'material'): ?>
    <label><?php echo esc_html(sprintf(__('Quanto voltou, de %s (o resto foi consumido)', 'gestao-coletiva'), GC_Recurso::quantidade($reserva->quantidade, $reserva->unidade))); ?>
        <input type="number" name="devolvida" min="0" step="0.001" max="<?php echo esc_attr((float) $reserva->quantidade); ?>" required></label>
    <?php endif; ?>
    <label class="gc-largo"><?php _e('Observações', 'gestao-coletiva'); ?> <textarea name="observacoes" rows="2"></textarea></label>
    <p class="gc-largo"><button class="button button-primary"><?php _e('Registrar a devolução', 'gestao-coletiva'); ?></button></p>
</form>
<?php endif; endif; ?>

<?php if ($lancamento && GC_Permissao::pode('ver', $lancamento->projeto_id)): ?>
<h2><?php _e('Em Finanças', 'gestao-coletiva'); ?></h2>
<p><a href="<?php echo esc_url(admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $lancamento->id)); ?>"><?php echo esc_html($lancamento->descricao_curta); ?></a>:
    <?php echo esc_html(gc_valor_em_reais($lancamento->valor) . ', ' . gc_estado_para_texto($lancamento->estado)); ?></p>
<?php elseif (!$lancamento && $reserva->custo_previsto > 0 && in_array($reserva->estado, array('aprovada', 'em_uso', 'devolvida'), true)): ?>
<h2><?php _e('Em Finanças', 'gestao-coletiva'); ?></h2>
<p><?php _e('O custo de uso ainda não foi lançado: quem deu a segunda aprovação não pode registrar despesas no fundo que vai pagar.', 'gestao-coletiva'); ?></p>
<?php if (GC_Permissao::pode('lancar_despesa', $fundo_id)): GC_Recursos::abrir_formulario('lancar_custo', array('id' => $reserva->id)); ?><button class="button"><?php _e('Lançar o custo em Finanças', 'gestao-coletiva'); ?></button></form><?php endif; ?>
<?php endif; ?>

<?php if (GC_Reserva::pode_cancelar($reserva)): ?>
<details class="gc-caixa"><summary><?php _e('Cancelar a reserva', 'gestao-coletiva'); ?></summary>
    <?php GC_Recursos::abrir_formulario('cancelar', array('id' => $reserva->id)); ?>
        <label class="gc-largo"><?php _e('Motivo', 'gestao-coletiva'); ?> <input type="text" name="motivo" required></label>
        <button class="button"><?php _e('Cancelar a reserva', 'gestao-coletiva'); ?></button>
    </form></details>
<?php endif; ?>
