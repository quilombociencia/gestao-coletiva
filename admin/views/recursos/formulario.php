<?php
/**
 * Cadastrar ou editar um objeto. $recurso vem preenchido na edição
 */
if (!defined('ABSPATH')) {
    exit;
}

$donos = array_filter(GC_Recurso::donos(), array('GC_Recurso', 'pode_cuidar'), ARRAY_FILTER_USE_KEY);
if (!$recurso && !$donos): ?>
<h1><?php _e('Cadastrar objeto', 'gestao-coletiva'); ?></h1>
<div class="notice notice-warning inline"><p><?php _e('Cadastra quem cuida do patrimônio: pessoas com papel de Gestão, Documentação ou Operação na instância. O do coletivo, as das instâncias que assumiram essas responsabilidades.', 'gestao-coletiva'); ?></p></div>
<?php return; endif;

$v = function($nome, $padrao = '') use ($recurso) {
    return GC_Recursos::campo($nome, $recurso ? $recurso->$nome : $padrao);
};
$natureza = $recurso ? $recurso->natureza : (GC_Recursos::campo('natureza') ?: 'equipamento');
$numero = function($valor) {
    return $valor === '' || $valor === null ? '' : (string) (float) $valor;
};
$emprestavel = GC_Recursos::campo('nome') !== '' ? GC_Recursos::campo('emprestavel') : ($recurso ? $recurso->emprestavel : 1);
$parametros = GC_Recursos::campo('parametros') ?: array();
?>
<p><a href="<?php echo esc_url($recurso ? GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $recurso->id)) : GC_Recursos::url('gc-recursos-patrimonio')); ?>">← <?php _e('Voltar', 'gestao-coletiva'); ?></a></p>
<h1><?php echo $recurso ? esc_html(sprintf(__('Editar %s', 'gestao-coletiva'), $recurso->codigo)) : esc_html__('Cadastrar objeto', 'gestao-coletiva'); ?></h1>

<?php GC_Recursos::abrir_formulario($recurso ? 'atualizar' : 'criar', $recurso ? array('id' => $recurso->id) : array(), 'gc-caixa gc-recursos-form'); ?>
    <?php if (!$recurso): ?>
    <label><?php _e('De quem é', 'gestao-coletiva'); ?> <select name="dono_id" required><?php GC_Recursos::opcoes($donos, GC_Recursos::campo('dono_id'), count($donos) > 1 ? __('Escolha', 'gestao-coletiva') : null); ?></select></label>
    <label><?php _e('Natureza', 'gestao-coletiva'); ?> <select name="natureza" id="gc-natureza" required><?php GC_Recursos::opcoes(GC_Recurso::naturezas(), $natureza); ?></select></label>
    <?php endif; ?>
    <label class="gc-largo"><?php _e('Nome', 'gestao-coletiva'); ?> <input type="text" name="nome" maxlength="200" value="<?php echo esc_attr($v('nome')); ?>" required></label>
    <label class="gc-largo"><?php _e('Descrição resumida', 'gestao-coletiva'); ?> <input type="text" name="descricao_curta" maxlength="255" value="<?php echo esc_attr($v('descricao_curta')); ?>" required></label>
    <label class="gc-largo"><?php _e('Descrição detalhada', 'gestao-coletiva'); ?> <textarea name="descricao_detalhada" rows="4"><?php echo esc_textarea($v('descricao_detalhada')); ?></textarea></label>
    <label><?php _e('Categoria', 'gestao-coletiva'); ?> <input type="text" name="categoria" maxlength="100" value="<?php echo esc_attr($v('categoria')); ?>" placeholder="<?php esc_attr_e('Ex.: som, ferramenta, papelaria', 'gestao-coletiva'); ?>"></label>
    <label><?php _e('Condição', 'gestao-coletiva'); ?> <select name="condicao"><?php GC_Recursos::opcoes(GC_Recurso::condicoes(), $v('condicao', 'bom')); ?></select></label>
    <label><?php _e('Onde fica', 'gestao-coletiva'); ?> <input type="text" name="localizacao" maxlength="255" value="<?php echo esc_attr($v('localizacao')); ?>"></label>
    
    <fieldset class="gc-largo"><legend><?php _e('Valor e quantidade', 'gestao-coletiva'); ?></legend>
        <label><?php _e('Valor estimado de cada unidade (R$)', 'gestao-coletiva'); ?> <input type="number" name="valor_unitario" min="0" step="0.01" value="<?php echo esc_attr($numero($v('valor_unitario'))); ?>" required></label>
        <label data-natureza="material"><?php _e('Quantidade', 'gestao-coletiva'); ?> <input type="number" name="quantidade" min="0" step="0.001" value="<?php echo esc_attr($numero($v('quantidade'))); ?>"></label>
        <label data-natureza="material"><?php _e('Unidade', 'gestao-coletiva'); ?> <input type="text" name="unidade" maxlength="30" value="<?php echo esc_attr($v('unidade')); ?>" placeholder="<?php esc_attr_e('kg, litro, folha', 'gestao-coletiva'); ?>"></label>
        <?php if (!$recurso): ?>
        <label data-natureza="equipamento espaco"><?php _e('Quantos iguais (cada um recebe o próprio código)', 'gestao-coletiva'); ?> <input type="number" name="copias" min="1" max="100" value="<?php echo esc_attr(GC_Recursos::campo('copias', 1) ?: 1); ?>"></label>
        <?php else: ?>
        <label class="gc-largo"><?php _e('Motivo, se mudar o valor ou a quantidade', 'gestao-coletiva'); ?> <input type="text" name="motivo" value="<?php echo esc_attr(GC_Recursos::campo('motivo')); ?>"></label>
        <?php endif; ?>
    </fieldset>
    
    <?php foreach ($recurso ? array($natureza => '') : GC_Recurso::naturezas() as $chave => $nome): ?>
    <fieldset class="gc-largo" data-natureza="<?php echo esc_attr($chave); ?>">
        <legend><?php echo esc_html(array('espaco' => __('Sobre o espaço', 'gestao-coletiva'), 'equipamento' => __('Sobre o equipamento', 'gestao-coletiva'), 'material' => __('Sobre o material', 'gestao-coletiva'))[$chave]); ?></legend>
        <?php foreach (GC_Recurso::parametros($chave) as $campo => $parametro):
            $nome_campo = "parametros[$chave][$campo]";
            $valor = $parametros ? ($parametros[$chave][$campo] ?? '') : ($recurso->parametros[$campo] ?? ''); ?>
        <label <?php if ($parametro[1] === 'textarea') echo 'class="gc-largo"'; ?>><?php echo esc_html($parametro[0]); ?>
            <?php if ($parametro[1] === 'textarea'): ?><textarea name="<?php echo esc_attr($nome_campo); ?>" rows="2"><?php echo esc_textarea($valor); ?></textarea>
            <?php else: ?><input type="<?php echo esc_attr($parametro[1]); ?>" name="<?php echo esc_attr($nome_campo); ?>" value="<?php echo esc_attr($valor); ?>" <?php if ($parametro[1] === 'number') echo 'min="0" step="any"'; ?>><?php endif; ?></label>
        <?php endforeach; ?>
    </fieldset>
    <?php endforeach; ?>
    <label class="gc-largo"><?php _e('Outras características, uma por linha, como "Cor: azul"', 'gestao-coletiva'); ?>
        <textarea name="outros_parametros" rows="2"><?php echo esc_textarea(GC_Recursos::campo('outros_parametros', $recurso->parametros['outros'] ?? '')); ?></textarea></label>
    
    <fieldset class="gc-largo"><legend><?php _e('Origem', 'gestao-coletiva'); ?></legend>
        <label><?php _e('Como veio', 'gestao-coletiva'); ?> <select name="aquisicao_forma"><?php GC_Recursos::opcoes(GC_Recurso::aquisicoes(), $v('aquisicao_forma'), __('Não informado', 'gestao-coletiva')); ?></select></label>
        <label><?php _e('Quando', 'gestao-coletiva'); ?> <input type="date" name="aquisicao_data" max="<?php echo esc_attr(current_time('Y-m-d')); ?>" value="<?php echo esc_attr($v('aquisicao_data')); ?>"></label>
    </fieldset>
    <fieldset class="gc-largo"><legend><?php _e('Reserva', 'gestao-coletiva'); ?></legend>
        <label class="gc-marcar"><input type="checkbox" name="emprestavel" value="1" <?php checked((bool) $emprestavel); ?>> <?php _e('Pode ser reservado ou emprestado', 'gestao-coletiva'); ?></label>
        <label><?php _e('Custo de uso (R$), se houver', 'gestao-coletiva'); ?> <input type="number" name="custo_uso" min="0" step="0.01" value="<?php echo esc_attr($numero($v('custo_uso'))); ?>"></label>
        <label><?php _e('Cobrado', 'gestao-coletiva'); ?> <select name="custo_base"><?php GC_Recursos::opcoes(GC_Recurso::bases(), $v('custo_base', 'uso')); ?></select></label>
        <p class="description gc-largo"><?php _e('Quando a reserva é aprovada, o custo de uso vira uma despesa prevista no fundo do projeto que vai usar.', 'gestao-coletiva'); ?></p>
    </fieldset>
    <p class="gc-largo"><button class="button button-primary"><?php echo $recurso ? esc_html__('Salvar', 'gestao-coletiva') : esc_html__('Cadastrar', 'gestao-coletiva'); ?></button></p>
</form>
<script>
(function () {
    var natureza = document.getElementById('gc-natureza');
    function mostrar() {
        var atual = natureza ? natureza.value : <?php echo wp_json_encode($natureza); ?>;
        document.querySelectorAll('.gc-recursos-form [data-natureza]').forEach(function (parte) {
            var usar = parte.dataset.natureza.split(' ').indexOf(atual) >= 0;
            parte.hidden = !usar;
            (parte.matches('fieldset') ? [parte] : parte.querySelectorAll('input')).forEach(function (campo) { campo.disabled = !usar; });
        });
        document.querySelector('.gc-recursos-form [name="quantidade"]').required = atual === 'material';
    }
    if (natureza) natureza.addEventListener('change', mostrar);
    mostrar();
})();
</script>
