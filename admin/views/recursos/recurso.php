<?php
/**
 * Um objeto do patrimônio: $recurso
 */
if (!defined('ABSPATH')) {
    exit;
}

$cuida = GC_Recurso::pode_cuidar($recurso->dono_id) && $recurso->estado !== 'baixado';
$ve_valor = GC_Recurso::pode_ver_valor($recurso->dono_id);
$reservavel = $recurso->estado === 'ativo' && $recurso->emprestavel;
$unidade = $recurso->unidade !== '' ? $recurso->unidade : __('unidade', 'gestao-coletiva');
$dados = array(
    __('De quem é', 'gestao-coletiva') => GC_Recurso::nome_do_dono($recurso->dono_id),
    __('Natureza', 'gestao-coletiva') => GC_Recurso::naturezas()[$recurso->natureza],
    __('Categoria', 'gestao-coletiva') => $recurso->categoria,
    __('Estado', 'gestao-coletiva') => GC_Recurso::estados()[$recurso->estado],
    __('Condição', 'gestao-coletiva') => GC_Recurso::condicoes()[$recurso->condicao] ?? '',
    __('Onde fica', 'gestao-coletiva') => $recurso->localizacao,
    __('Quantidade', 'gestao-coletiva') => $recurso->natureza === 'material' ? GC_Recurso::quantidade($recurso->quantidade, $recurso->unidade) : '',
    __('Valor estimado', 'gestao-coletiva') => $ve_valor ? gc_valor_em_reais($recurso->quantidade * $recurso->valor_unitario)
        . ($recurso->natureza === 'material' ? sprintf(' (%s / %s)', gc_valor_em_reais($recurso->valor_unitario), $unidade) : '') : '',
    __('Origem', 'gestao-coletiva') => trim((GC_Recurso::aquisicoes()[$recurso->aquisicao_forma] ?? '') . ($recurso->aquisicao_data ? ', ' . mysql2date('d/m/Y', $recurso->aquisicao_data) : ''), ', '),
    __('Custo de uso', 'gestao-coletiva') => $recurso->custo_uso > 0 ? gc_valor_em_reais($recurso->custo_uso) . ' ' . GC_Recurso::bases()[$recurso->custo_base] : ''
);
$parametros = GC_Recursos::parametros_em_texto($recurso);
$custos = $ve_valor ? GC_Recurso::custos(array('recurso' => $recurso->id)) : array();
$fundo = $cuida ? GC_Projeto::get_by_id(GC_Recurso::fundo_do_dono($recurso->dono_id)) : null;
?>
<p><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio')); ?>">← <?php _e('Patrimônio', 'gestao-coletiva'); ?></a></p>
<h1><?php echo esc_html($recurso->nome); ?>
    <?php if ($reservavel): ?><a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-reservas', array('reservar' => $recurso->id))); ?>"><?php _e('Reservar', 'gestao-coletiva'); ?></a><?php endif; ?>
    <?php if ($cuida): ?><a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $recurso->id, 'editar' => 1))); ?>"><?php _e('Editar', 'gestao-coletiva'); ?></a><?php endif; ?></h1>

<div class="gc-caixa gc-recurso-topo">
    <div class="gc-recurso-codigo"><?php echo GC_Recursos::qr_svg(GC_Recursos::url_codigo($recurso)); // montado aqui, só com números ?>
        <strong><?php echo esc_html($recurso->codigo); ?></strong>
        <a href="<?php echo esc_url(GC_Recursos::url_etiquetas(array($recurso->id))); ?>"><?php _e('Etiqueta (PDF)', 'gestao-coletiva'); ?></a></div>
    <div>
        <p><strong><?php echo esc_html($recurso->descricao_curta); ?></strong></p>
        <dl class="gc-dados">
            <?php foreach (array_filter($dados) as $nome => $valor): ?>
            <div><dt><?php echo esc_html($nome); ?></dt><dd><?php echo esc_html($valor); ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </div>
</div>
<?php if ((string) $recurso->descricao_detalhada !== ''): ?><div class="gc-caixa"><?php echo wp_kses_post(wpautop(esc_html($recurso->descricao_detalhada))); ?></div><?php endif; ?>
<?php if ($parametros): ?>
<h2><?php _e('Características', 'gestao-coletiva'); ?></h2>
<dl class="gc-caixa gc-dados">
    <?php foreach ($parametros as $parametro): ?><div><dt><?php echo esc_html($parametro[0]); ?></dt><dd><?php echo nl2br(esc_html($parametro[1])); ?></dd></div><?php endforeach; ?>
</dl>
<?php endif; ?>

<h2><?php _e('Reservas', 'gestao-coletiva'); ?></h2>
<?php $lista = GC_Reserva::listar(array('recurso' => $recurso->id, 'limite' => 50)); include __DIR__ . '/tabela-reservas.php'; ?>

<?php if ($custos): ?>
<h2><?php _e('Em Finanças', 'gestao-coletiva'); ?></h2>
<div class="gc-rolagem"><table class="wp-list-table widefat striped gc-tabela-recursos">
    <thead><tr><th><?php _e('Lançamento', 'gestao-coletiva'); ?></th><th><?php _e('Custo de', 'gestao-coletiva'); ?></th><th><?php _e('Data', 'gestao-coletiva'); ?></th><th><?php _e('Estado', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Valor', 'gestao-coletiva'); ?></th></tr></thead>
    <tbody>
    <?php foreach ($custos as $custo): ?>
    <tr><td><a href="<?php echo esc_url(admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $custo->id)); ?>"><?php echo esc_html($custo->descricao_curta); ?></a> <small><?php echo esc_html($custo->numero_unico); ?></small></td>
        <td><?php echo esc_html(GC_Recurso::tipos_de_custo()[$custo->tipo_custo] ?? ''); ?></td>
        <td><?php echo esc_html(mysql2date('d/m/Y', $custo->data_criacao)); ?></td>
        <td><?php echo esc_html(gc_estado_para_texto($custo->estado)); GC_Lancamento::mostrar_impedimentos($custo); ?></td>
        <td class="gc-num"><?php echo esc_html(gc_valor_em_reais($custo->valor)); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php if ($cuida): ?>
<h2><?php _e('Cuidar deste objeto', 'gestao-coletiva'); ?></h2>
<details class="gc-caixa"><summary><?php _e('Lançar a compra ou uma manutenção em Finanças', 'gestao-coletiva'); ?></summary>
    <?php GC_Recursos::abrir_formulario('custo', array('id' => $recurso->id)); ?>
        <label><?php _e('Custo de', 'gestao-coletiva'); ?> <select name="tipo_custo"><?php GC_Recursos::opcoes(array_diff_key(GC_Recurso::tipos_de_custo(), array('uso' => 1)), 'manutencao'); ?></select></label>
        <label><?php _e('Valor (R$)', 'gestao-coletiva'); ?> <input type="number" name="valor" min="0.01" step="0.01"></label>
        <label><?php _e('Data do pagamento', 'gestao-coletiva'); ?> <input type="date" name="data" min="1990-01-01" max="2100-12-31" value="<?php echo esc_attr(current_time('Y-m-d')); ?>"></label>
        <label class="gc-largo"><?php _e('Descrição', 'gestao-coletiva'); ?> <input type="text" name="descricao" maxlength="150"></label>
        <label class="gc-largo"><?php _e('Ou o número de uma despesa que já está em Finanças', 'gestao-coletiva'); ?> <input type="text" name="numero" maxlength="20"></label>
        <p class="description gc-largo"><?php echo esc_html(sprintf(__('A despesa nova fica prevista no fundo %s. Outra pessoa a efetiva, com o comprovante.', 'gestao-coletiva'), $fundo ? $fundo->nome : '')); ?></p>
        <button class="button"><?php _e('Registrar', 'gestao-coletiva'); ?></button>
    </form></details>
<details class="gc-caixa"><summary><?php echo $recurso->estado === 'manutencao' ? esc_html__('Terminar a manutenção', 'gestao-coletiva') : esc_html__('Colocar em manutenção', 'gestao-coletiva'); ?></summary>
    <?php GC_Recursos::abrir_formulario('manutencao', array('id' => $recurso->id)); ?>
        <label class="gc-largo"><?php _e('O que foi ou será feito', 'gestao-coletiva'); ?> <input type="text" name="motivo" required></label>
        <button class="button"><?php _e('Registrar', 'gestao-coletiva'); ?></button>
    </form></details>
<details class="gc-caixa"><summary><?php _e('Transferir para outra instância ou para o coletivo', 'gestao-coletiva'); ?></summary>
    <?php GC_Recursos::abrir_formulario('transferir', array('id' => $recurso->id)); ?>
        <label><?php _e('Para', 'gestao-coletiva'); ?> <select name="dono_id" required><?php GC_Recursos::opcoes(array_diff_key(GC_Recurso::donos(), array($recurso->dono_id => 1)), '', __('Escolha', 'gestao-coletiva')); ?></select></label>
        <label class="gc-largo"><?php _e('Motivo', 'gestao-coletiva'); ?> <input type="text" name="motivo" required></label>
        <button class="button"><?php _e('Transferir', 'gestao-coletiva'); ?></button>
    </form></details>
<details class="gc-caixa"><summary><?php _e('Dar baixa', 'gestao-coletiva'); ?></summary>
    <?php GC_Recursos::abrir_formulario('baixa', array('id' => $recurso->id)); ?>
        <label><?php _e('Causa', 'gestao-coletiva'); ?> <select name="causa" required><?php GC_Recursos::opcoes(GC_Recurso::baixas(), '', __('Escolha', 'gestao-coletiva')); ?></select></label>
        <label class="gc-largo"><?php _e('O que aconteceu', 'gestao-coletiva'); ?> <input type="text" name="motivo" required></label>
        <p class="description gc-largo"><?php _e('O objeto sai do patrimônio e continua no histórico. A baixa não se desfaz.', 'gestao-coletiva'); ?></p>
        <button class="button"><?php _e('Dar baixa', 'gestao-coletiva'); ?></button>
    </form></details>
<?php endif; ?>

<?php if ($ve_valor): ?>
<h2><?php _e('Histórico', 'gestao-coletiva'); ?></h2>
<div class="gc-rolagem"><table class="wp-list-table widefat striped gc-tabela-recursos">
    <thead><tr><th><?php _e('Data', 'gestao-coletiva'); ?></th><th><?php _e('Movimento', 'gestao-coletiva'); ?></th><th><?php _e('Descrição', 'gestao-coletiva'); ?></th><th><?php _e('Quem registrou', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Quantidade', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Valor', 'gestao-coletiva'); ?></th></tr></thead>
    <tbody>
    <?php foreach (GC_Recurso::historico($recurso->id) as $movimento): ?>
    <tr><td><?php echo esc_html(mysql2date('d/m/Y H:i', $movimento->data)); ?></td>
        <td><?php echo esc_html(GC_Recurso::movimentos()[$movimento->tipo] ?? $movimento->tipo); ?></td>
        <td><?php echo esc_html($movimento->descricao); ?></td>
        <td><?php echo esc_html($movimento->pessoa); ?></td>
        <td class="gc-num"><?php echo $movimento->quantidade != 0 ? esc_html(GC_Recurso::quantidade($movimento->quantidade, $recurso->unidade)) : ''; ?></td>
        <td class="gc-num"><?php echo $movimento->valor != 0 ? esc_html(gc_valor_em_reais($movimento->valor)) : ''; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
