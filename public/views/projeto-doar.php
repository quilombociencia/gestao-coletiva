<?php
if (!defined('ABSPATH')) {
    exit;
}

// $projeto foi definido no shortcode
if (!$projeto) {
    return;
}

// Obter configurações do projeto
$chave_pix = GC_Database::get_setting_by_project('chave_pix', $projeto->id);
$nome_beneficiario = GC_Database::get_setting_by_project('nome_beneficiario_pix', $projeto->id);
$agradecimento_certificado = GC_Database::get_setting_by_project('agradecimento_certificado', $projeto->id);

// Obter resumo financeiro para mostrar progresso
$resumo = GC_Projeto::get_financial_summary($projeto->id);

// Calcular progresso se há objetivo
$progresso = 0;
$meta_atingida = false;
if ($projeto->objetivo_financeiro && $projeto->objetivo_financeiro > 0) {
    $progresso = ($resumo->total_receitas / $projeto->objetivo_financeiro) * 100;
    $meta_atingida = $progresso >= 100;
}

// Verificar se usuário pode contribuir
$pode_contribuir = GC_Permissao::pode('lancar_receita', $projeto->id);

// Sem PIX próprio, quem recebe e registra é o coletivo
$fundo_da_contribuicao = GC_Projeto::get_by_id(GC_Projeto::fundo_da_contribuicao($projeto->id));
$limite_sem_identificacao = GC_Permissao::limite_sem_identificacao($fundo_da_contribuicao->id);

// Obter doações recentes para mostrar apoiadores
$doacoes_recentes = GC_Lancamento::listar([
    'projeto_id' => $projeto->id,
    'tipo' => 'receita',
    'estados_realizados' => true,
    'limit' => 10,
    'order' => 'data_criacao DESC'
]);

?>

<div class="gc-projeto-doar-container">
    
    <!-- Breadcrumb -->
    <nav class="gc-breadcrumb">
        <a href="<?php echo home_url(); ?>"><?php _e('Início', 'gestao-coletiva'); ?></a>
        <span class="separator">›</span>
        <a href="<?php echo home_url('/projetos/'); ?>"><?php _e('Projetos', 'gestao-coletiva'); ?></a>
        <span class="separator">›</span>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>"><?php echo esc_html($projeto->nome); ?></a>
        <span class="separator">›</span>
        <span class="current"><?php _e('Fazer Doação', 'gestao-coletiva'); ?></span>
    </nav>
    
    <!-- Header da campanha -->
    <div class="gc-campanha-header">
        <?php if ($projeto->logo): ?>
            <img src="<?php echo esc_url($projeto->logo); ?>" 
                 alt="<?php echo esc_attr($projeto->nome); ?>" 
                 class="gc-projeto-logo">
        <?php endif; ?>
        
        <div class="gc-campanha-info">
            <h1><?php _e('Apoie:', 'gestao-coletiva'); ?> <?php echo esc_html($projeto->nome); ?></h1>
            
            <?php $descricao = GC_Projeto::descricao_em_texto($projeto); if ($descricao): ?>
                <p class="gc-projeto-descricao"><?php echo nl2br(esc_html($descricao)); ?></p>
            <?php endif; ?>
            
            <?php if ($meta_atingida && $pode_contribuir): ?>
                <div class="gc-meta-atingida">
                    🎉 <strong><?php _e('Meta atingida!', 'gestao-coletiva'); ?></strong> 
                    <?php _e('Mas você ainda pode contribuir para ampliar o impacto.', 'gestao-coletiva'); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Progresso da campanha -->
    <?php if ($projeto->objetivo_financeiro && $projeto->objetivo_financeiro > 0): ?>
    <div class="gc-progresso-campanha">
        <div class="gc-progresso-info">
            <div class="gc-progresso-stats">
                <div class="gc-stat-arrecadado">
                    <strong>R$ <?php echo number_format($resumo->total_receitas, 2, ',', '.'); ?></strong>
                    <span><?php _e('arrecadados', 'gestao-coletiva'); ?></span>
                </div>
                <div class="gc-stat-meta">
                    <strong><?php echo number_format($progresso, 1); ?>%</strong>
                    <span><?php _e('da meta de', 'gestao-coletiva'); ?> R$ <?php echo number_format($projeto->objetivo_financeiro, 2, ',', '.'); ?></span>
                </div>
                <div class="gc-stat-falta">
                    <strong>R$ <?php echo number_format(max(0, $projeto->objetivo_financeiro - $resumo->total_receitas), 2, ',', '.'); ?></strong>
                    <span><?php _e('ainda necessários', 'gestao-coletiva'); ?></span>
                </div>
            </div>
        </div>
        
        <div class="gc-barra-progresso">
            <div class="gc-progresso-fill" style="width: <?php echo min(100, $progresso); ?>%;"></div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Formulário de doação -->
    <?php if ($pode_contribuir): ?>
    <div class="gc-form-doacao">
        <h2 id="gcTituloDoacao"><?php _e('Fazer Doação', 'gestao-coletiva'); ?></h2>
        <?php GC_Projeto::mostrar_aviso_pix_coletivo($projeto->id); ?>
        
        <!-- Aparece depois do registro, junto com as instruções para PIX -->
        <div id="gcDoacaoRegistrada" class="gc-doacao-registrada" role="status" tabindex="-1" style="display: none;">
            <p><?php _e('Número do lançamento:', 'gestao-coletiva'); ?> <strong id="gcNumeroDoacao"></strong></p>
            <p><?php echo !empty($chave_pix)
                ? esc_html__('Falta fazer o PIX: use os dados abaixo. Até o pagamento ser confirmado, a contribuição fica como prevista.', 'gestao-coletiva')
                : esc_html__('Até o pagamento ser confirmado, a contribuição fica como prevista. Anote o número para acompanhar.', 'gestao-coletiva'); ?></p>
            <?php if (GC_Compromisso::config('instrucao_recorrencia_banco') !== ''): ?>
            <p class="gc-so-recorrente" style="display: none;"><strong><?php echo nl2br(esc_html(GC_Compromisso::config('instrucao_recorrencia_banco'))); ?></strong></p>
            <?php endif; ?>
            <a id="gcAcompanharDoacao" class="gc-button gc-button-secondary" href="<?php echo esc_url(home_url('/projeto/' . $fundo_da_contribuicao->slug . '/lancamentos/')); ?>"><?php _e('Acompanhar esta doação', 'gestao-coletiva'); ?></a>
        </div>
        
        <!-- Valores sugeridos -->
        <div class="gc-valores-sugeridos">
            <h3><?php _e('Valores sugeridos:', 'gestao-coletiva'); ?></h3>
            <div class="gc-valores-grid">
                <?php foreach ([25, 50, 100, 200, 500] as $sugerido): ?>
                    <?php if (is_user_logged_in() || $sugerido <= $limite_sem_identificacao): ?>
                <button type="button" class="gc-valor-sugerido" onclick="gcDefinirValorDoacao(<?php echo $sugerido; ?>, this)">R$ <?php echo $sugerido; ?></button>
                    <?php endif; ?>
                <?php endforeach; ?>
                <button type="button" class="gc-valor-custom" onclick="gcMostrarCampoPersonalizado(this)"><?php _e('Outro valor', 'gestao-coletiva'); ?></button>
            </div>
        </div>
        
        <!-- Formulário principal -->
        <form id="gcFormDoacao" class="gc-form-principal">
            <div class="gc-form-group">
                <label for="valor_doacao"><?php _e('Valor da doação (R$):', 'gestao-coletiva'); ?></label>
                <input type="number" 
                       id="valor_doacao" 
                       name="valor" 
                       step="0.01" 
                       min="0.01" 
                       required
                       class="gc-input gc-input-valor"
                       placeholder="0,00">
                <small class="gc-help-text" id="gc_valor_help"></small>
                <?php if (!is_user_logged_in()): ?>
                <small class="gc-help-text">
                    <?php echo $limite_sem_identificacao > 0
                        ? esc_html(sprintf(__('Sem cadastro, até R$ %s. Acima disso:', 'gestao-coletiva'), number_format($limite_sem_identificacao, 2, ',', '.')))
                        : esc_html__('Para contribuir com este projeto é preciso ter cadastro:', 'gestao-coletiva'); ?>
                    <a href="<?php echo esc_url(wp_login_url(home_url('/projeto/' . $projeto->slug . '/doar/'))); ?>"><?php _e('entrar', 'gestao-coletiva'); ?></a><?php if (get_option('users_can_register')): ?>
                    <?php _e('ou', 'gestao-coletiva'); ?> <a href="<?php echo esc_url(wp_registration_url()); ?>"><?php _e('cadastrar-se', 'gestao-coletiva'); ?></a><?php endif; ?>.
                    <?php _e('A contribuição recorrente também precisa de cadastro.', 'gestao-coletiva'); ?>
                </small>
                <?php endif; ?>
            </div>
            
            <div class="gc-form-group">
                <label for="descricao_doacao"><?php _e('Descrição da doação:', 'gestao-coletiva'); ?></label>
                <input type="text" 
                       id="descricao_doacao" 
                       name="descricao_curta" 
                       maxlength="255"
                       required
                       class="gc-input"
                       placeholder="<?php _e('Ex: Apoio ao projeto', 'gestao-coletiva'); ?>">
            </div>
            
            <?php if (is_user_logged_in()): ?>
            <div class="gc-form-group">
                <label for="recorrencia_doacao"><?php _e('Frequência:', 'gestao-coletiva'); ?></label>
                <select id="recorrencia_doacao" name="recorrencia" class="gc-input">
                    <option value="unica"><?php _e('Doação única', 'gestao-coletiva'); ?></option>
                    <option value="mensal"><?php _e('Mensal', 'gestao-coletiva'); ?></option>
                    <option value="trimestral"><?php _e('Trimestral', 'gestao-coletiva'); ?></option>
                    <option value="anual"><?php _e('Anual', 'gestao-coletiva'); ?></option>
                </select>
            </div>
            <div class="gc-form-group"><?php GC_Compromisso::campo_aceite(); ?></div>
            <?php endif; ?>
            
            <div class="gc-form-group">
                <textarea id="detalhes_doacao" 
                          name="descricao_detalhada" 
                          class="gc-textarea"
                          rows="3"
                          placeholder="<?php _e('Detalhes adicionais ou mensagem (opcional)', 'gestao-coletiva'); ?>"></textarea>
            </div>
            
            <div class="gc-form-group gc-checkbox-group" id="gc_anonimo_group" style="display: none;">
                <label class="gc-checkbox-label">
                    <input type="checkbox" id="doacao_anonima" name="doacao_anonima" value="1">
                    <?php _e('Fazer doação anônima', 'gestao-coletiva'); ?>
                    <small class="gc-help-text"><?php _e('Seu nome não aparecerá nas listas públicas', 'gestao-coletiva'); ?></small>
                </label>
            </div>
            
            <button type="submit" class="gc-button gc-button-success gc-button-large">
                <?php _e('Registrar Doação', 'gestao-coletiva'); ?>
            </button>
            
            <input type="hidden" name="projeto_id" value="<?php echo $projeto->id; ?>">
            <input type="hidden" name="action" value="gc_criar_lancamento">
            <input type="hidden" name="tipo" value="receita">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('gc_nonce'); ?>">
        </form>
        
        <!-- Informações PIX -->
        <?php if (!empty($chave_pix)): ?>
        <div id="gcInfoPix" class="gc-pix-instructions" style="display: none;">
            <h3><?php _e('Instruções para PIX', 'gestao-coletiva'); ?></h3>
            
            <div class="gc-pix-step">
                <div class="gc-step-number">1</div>
                <div class="gc-step-content">
                    <h4><?php _e('Faça o PIX', 'gestao-coletiva'); ?></h4>
                    <div class="gc-pix-details">
                        <div class="gc-pix-item">
                            <strong><?php _e('Chave PIX:', 'gestao-coletiva'); ?></strong>
                            <span class="gc-pix-key" data-copiar="<?php echo esc_attr($chave_pix); ?>">
                                <?php echo esc_html($chave_pix); ?>
                                <small><?php _e('(clique para copiar)', 'gestao-coletiva'); ?></small>
                            </span>
                        </div>
                        <?php if (!empty($nome_beneficiario)): ?>
                        <div class="gc-pix-item">
                            <strong><?php _e('Beneficiário:', 'gestao-coletiva'); ?></strong>
                            <?php echo esc_html($nome_beneficiario); ?>
                        </div>
                        <?php endif; ?>
                        <div class="gc-pix-item">
                            <strong><?php _e('Valor:', 'gestao-coletiva'); ?></strong>
                            <span id="gcValorPix">R$ 0,00</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="gc-pix-step">
                <div class="gc-step-number">2</div>
                <div class="gc-step-content">
                    <h4><?php _e('Aguarde a verificação', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Nossa equipe verificará a transferência e confirmará sua doação. Acompanhe pelo número do lançamento, que aparece depois do registro.', 'gestao-coletiva'); ?></p>
                </div>
            </div>
            
            <div class="gc-pix-step">
                <div class="gc-step-number">3</div>
                <div class="gc-step-content">
                    <h4><?php _e('Receba seu certificado', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Após a aprovação, você poderá gerar seu certificado digital de doação.', 'gestao-coletiva'); ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="gc-login-required">
        <h2><?php echo in_array($projeto->status, ['arquivado', 'finalizado'], true) ? esc_html__('Projeto encerrado', 'gestao-coletiva') : esc_html__('Fundo ainda não aberto', 'gestao-coletiva'); ?></h2>
        <p><?php _e('Este fundo não está recebendo contribuições no momento.', 'gestao-coletiva'); ?></p>
    </div>
    <?php endif; ?>
    
    <!-- Informações importantes -->
    <div class="gc-info-importante">
        <div class="gc-info-item">
            <div class="gc-info-icon">🔍</div>
            <div class="gc-info-content">
                <h3><?php _e('Transparência Total', 'gestao-coletiva'); ?></h3>
                <p><?php _e('Todas as doações são públicas e verificáveis. Você pode acompanhar como cada centavo é usado.', 'gestao-coletiva'); ?></p>
            </div>
        </div>
        
        <div class="gc-info-item">
            <div class="gc-info-icon">📄</div>
            <div class="gc-info-content">
                <h3><?php _e('Certificado Digital', 'gestao-coletiva'); ?></h3>
                <p><?php _e('Após a verificação, você receberá um certificado digital de doação com QR Code para autenticidade.', 'gestao-coletiva'); ?></p>
            </div>
        </div>
        
        <div class="gc-info-item">
            <div class="gc-info-icon">💡</div>
            <div class="gc-info-content">
                <h3><?php _e('Sistema Colaborativo', 'gestao-coletiva'); ?></h3>
                <p><?php _e('A comunidade pode contestar e verificar todos os lançamentos, garantindo a veracidade das informações.', 'gestao-coletiva'); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Apoiadores recentes -->
    <?php if (!empty($doacoes_recentes)): ?>
    <div class="gc-apoiadores-recentes">
        <h2><?php _e('Apoiadores Recentes', 'gestao-coletiva'); ?></h2>
        <div class="gc-apoiadores-lista">
            <?php foreach ($doacoes_recentes as $doacao): ?>
            <div class="gc-apoiador-item">
                <div class="gc-apoiador-info">
                    <div class="gc-apoiador-nome">
                        <?php if (gc_deve_mostrar_autoria_publica($doacao)): ?>
                            <?php 
                            $autor = get_user_by('id', $doacao->autor_id);
                            echo $autor ? esc_html($autor->display_name) : __('Usuário removido', 'gestao-coletiva');
                            ?>
                        <?php else: ?>
                            <em><?php _e('Apoiador anônimo', 'gestao-coletiva'); ?></em>
                        <?php endif; ?>
                    </div>
                    <div class="gc-apoiador-descricao"><?php echo esc_html($doacao->descricao_curta); ?></div>
                </div>
                <div class="gc-apoiador-valor">
                    R$ <?php echo number_format($doacao->valor, 2, ',', '.'); ?>
                </div>
                <div class="gc-apoiador-data">
                    <?php echo mysql2date('d/m/Y', $doacao->data_criacao); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="gc-ver-mais-apoiadores">
            <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/livro-caixa/'); ?>" 
               class="gc-button gc-button-outline">
                <?php _e('Ver todas as doações', 'gestao-coletiva'); ?>
            </a>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Navegação -->
    <div class="gc-navigation">
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/'); ?>" 
           class="gc-button gc-button-secondary">
            ← <?php _e('Voltar ao Projeto', 'gestao-coletiva'); ?>
        </a>
        <a href="<?php echo home_url('/projeto/' . $projeto->slug . '/livro-caixa/'); ?>" 
           class="gc-button gc-button-outline">
            <?php _e('Ver Transparência Completa', 'gestao-coletiva'); ?> →
        </a>
    </div>
    
</div>

<style>
.gc-projeto-doar-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.gc-campanha-header {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 40px;
    padding: 30px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
}

.gc-projeto-logo {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 15px;
    border: 3px solid rgba(255,255,255,0.3);
}

.gc-campanha-info {
    flex: 1;
}

.gc-campanha-info h1 {
    margin: 0 0 15px 0;
    color: white;
    font-size: 2em;
}

.gc-projeto-descricao {
    margin: 0;
    font-size: 1.1em;
    opacity: 0.9;
    line-height: 1.6;
}

.gc-meta-atingida {
    background: rgba(255,255,255,0.2);
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
    font-size: 1.1em;
}

.gc-progresso-campanha {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 40px;
}

.gc-progresso-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 30px;
    margin-bottom: 25px;
    text-align: center;
}

.gc-progresso-stats strong {
    display: block;
    font-size: 1.8em;
    color: #333;
    margin-bottom: 5px;
}

.gc-progresso-stats span {
    color: #666;
    font-size: 0.9em;
}

.gc-barra-progresso {
    height: 12px;
    background: #e9ecef;
    border-radius: 6px;
    overflow: hidden;
}

.gc-progresso-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
    transition: width 1s ease;
}

.gc-info-importante {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.gc-info-item {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: start;
    gap: 15px;
}

.gc-info-icon {
    font-size: 2em;
    flex-shrink: 0;
}

.gc-info-content h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.1em;
}

.gc-info-content p {
    margin: 0;
    color: #666;
    line-height: 1.5;
    font-size: 0.95em;
}

.gc-form-doacao {
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 40px;
}

.gc-form-doacao h2 {
    margin: 0 0 30px 0;
    color: #333;
    text-align: center;
}

.gc-valores-sugeridos {
    margin-bottom: 30px;
}

.gc-valores-sugeridos h3 {
    margin: 0 0 15px 0;
    color: #333;
}

.gc-valores-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
}

.gc-valor-sugerido,
.gc-valor-custom {
    padding: 15px;
    border: 2px solid #e9ecef;
    background: white;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 1.1em;
    font-weight: bold;
    text-align: center;
}

.gc-valor-sugerido:hover,
.gc-valor-custom:hover,
.gc-valor-sugerido.selected,
.gc-valor-custom.selected {
    border-color: #0073aa;
    background: #f0f8ff;
    color: #0073aa;
}

.gc-form-principal {
    margin-top: 30px;
}

.gc-form-group {
    margin-bottom: 25px;
}

.gc-form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #333;
}

.gc-input,
.gc-textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1em;
    transition: border-color 0.3s;
}

.gc-input:focus,
.gc-textarea:focus {
    outline: none;
    border-color: #0073aa;
}

/* Mais específicas que as do tema, que estreita os campos de número e clareia os botões */
.gc-projeto-doar-container .gc-input,
.gc-projeto-doar-container .gc-textarea {
    width: 100%;
    max-width: 100%;
}

.gc-projeto-doar-container .gc-input-valor {
    max-width: 260px;
    font-size: 1.2em;
    font-weight: bold;
}

.gc-form-group .gc-help-text {
    display: block;
    margin-top: 6px;
}

.gc-form-doacao button.gc-button-success,
.gc-form-doacao button.gc-button-success:hover,
.gc-form-doacao button.gc-button-success:focus {
    background: #1e7e34;
    color: #fff;
    border: 0;
    border-radius: 8px;
    opacity: 1;
    cursor: pointer;
}

.gc-form-doacao button.gc-button-success:hover {
    background: #155d27;
}

.gc-form-doacao button.gc-button-success:disabled {
    opacity: 0.6;
    cursor: wait;
}

.gc-doacao-registrada {
    padding: 20px;
    border-radius: 8px;
    background: #e8f5e9;
    text-align: center;
}

.gc-doacao-registrada a {
    text-decoration: underline;
}

.gc-checkbox-group {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
}

.gc-checkbox-label {
    display: flex;
    align-items: start;
    gap: 10px;
    cursor: pointer;
    font-weight: normal;
}

.gc-checkbox-label input[type="checkbox"] {
    margin: 0;
    width: auto;
}

.gc-button-large {
    width: 100%;
    padding: 20px;
    font-size: 1.2em;
    font-weight: bold;
    margin-top: 20px;
}

.gc-pix-instructions {
    background: #e8f4f8;
    padding: 30px;
    border-radius: 12px;
    margin-top: 30px;
    border-left: 5px solid #0073aa;
}

.gc-pix-instructions h3 {
    margin: 0 0 25px 0;
    color: #333;
    text-align: center;
}

.gc-pix-step {
    display: flex;
    align-items: start;
    gap: 20px;
    margin-bottom: 25px;
}

.gc-step-number {
    width: 40px;
    height: 40px;
    background: #0073aa;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
}

.gc-step-content {
    flex: 1;
}

.gc-step-content h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.gc-pix-details {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin: 15px 0;
}

.gc-pix-item {
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.gc-pix-key {
    background: #f8f9fa;
    padding: 10px 15px;
    border-radius: 6px;
    cursor: pointer;
    border: 1px solid #0073aa;
    transition: all 0.3s;
    font-family: monospace;
    font-weight: bold;
}

.gc-pix-key:hover {
    background: #f0f8ff;
}

.gc-login-required {
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    text-align: center;
    margin-bottom: 40px;
}

.gc-login-required h2 {
    margin: 0 0 20px 0;
    color: #333;
}

.gc-login-actions {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-top: 25px;
}

.gc-apoiadores-recentes {
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 40px;
}

.gc-apoiadores-recentes h2 {
    margin: 0 0 25px 0;
    color: #333;
    text-align: center;
}

.gc-apoiadores-lista {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 25px;
}

.gc-apoiador-item {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 20px;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.gc-apoiador-nome {
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.gc-apoiador-descricao {
    color: #666;
    font-size: 0.9em;
}

.gc-apoiador-valor {
    font-weight: bold;
    color: #28a745;
    font-size: 1.1em;
}

.gc-apoiador-data {
    color: #666;
    font-size: 0.9em;
}

.gc-ver-mais-apoiadores {
    text-align: center;
}

.gc-navigation {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 40px;
}

/* Responsivo */
@media (max-width: 768px) {
    .gc-campanha-header {
        flex-direction: column;
        text-align: center;
    }
    
    .gc-progresso-stats {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .gc-info-importante {
        grid-template-columns: 1fr;
    }
    
    .gc-valores-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .gc-apoiador-item {
        grid-template-columns: 1fr;
        text-align: center;
    }
    
    .gc-navigation {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .gc-projeto-doar-container {
        padding: 15px;
    }
    
    .gc-campanha-header {
        padding: 20px;
    }
    
    .gc-progresso-campanha,
    .gc-form-doacao,
    .gc-apoiadores-recentes {
        padding: 25px;
    }
    
    .gc-valores-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Mostrar o valor nas instruções PIX, que só existem se houver chave configurada
function gcMostrarValorPix(valor) {
    const infoPix = document.getElementById('gcInfoPix');
    if (infoPix && valor > 0) {
        document.getElementById('gcValorPix').textContent = 'R$ ' + valor.toFixed(2).replace('.', ',');
        infoPix.style.display = 'block';
    }
}

// Trocar o formulário pela confirmação, sem tirar a chave PIX da tela
function gcMostrarDoacaoRegistrada(numero) {
    const aviso = document.getElementById('gcDoacaoRegistrada');
    const link = document.getElementById('gcAcompanharDoacao');
    
    const frequencia = document.getElementById('recorrencia_doacao');
    const recorrente = !!frequencia && frequencia.value !== 'unica';
    const instrucao = aviso.querySelector('.gc-so-recorrente');
    
    document.getElementById('gcTituloDoacao').textContent = recorrente
        ? <?php echo wp_json_encode(__('🤝 Compromisso registrado', 'gestao-coletiva')); ?>
        : <?php echo wp_json_encode(__('📝 Doação registrada', 'gestao-coletiva')); ?>;
    if (instrucao) {
        instrucao.style.display = recorrente ? 'block' : 'none';
    }
    document.getElementById('gcNumeroDoacao').textContent = numero;
    link.href += (link.href.includes('?') ? '&' : '?') + 'numero=' + encodeURIComponent(numero);
    document.querySelector('.gc-valores-sugeridos').style.display = 'none';
    document.getElementById('gcFormDoacao').style.display = 'none';
    aviso.style.display = 'block';
    aviso.focus({ preventScroll: true });
    aviso.scrollIntoView({ block: 'center' });
}

function gcMarcarBotaoValor(botao) {
    document.querySelectorAll('.gc-valor-sugerido, .gc-valor-custom').forEach(btn => btn.classList.remove('selected'));
    botao.classList.add('selected');
}

function gcDefinirValorDoacao(valor, botao) {
    document.getElementById('valor_doacao').value = valor.toFixed(2);
    gcMarcarBotaoValor(botao);
    gcVerificarAnonimato(valor);
    gcMostrarValorPix(valor);
}

function gcMostrarCampoPersonalizado(botao) {
    document.getElementById('valor_doacao').focus();
    gcMarcarBotaoValor(botao);
}

// Verificar se doação pode ser anônima
function gcVerificarAnonimato(valor) {
    const grupo = document.getElementById('gc_anonimo_group');
    const helpText = document.getElementById('gc_valor_help');
    
    const limite = <?php echo wp_json_encode($limite_sem_identificacao); ?>;
    const identificada = <?php echo is_user_logged_in() ? 'true' : 'false'; ?>;
    
    if (!identificada) {
        helpText.textContent = valor > limite
            ? '⚠️ Acima de R$ ' + limite.toFixed(2).replace('.', ',') + ' é preciso entrar na sua conta ou cadastrar-se'
            : '';
        helpText.style.color = '#b32d2e';
    } else if (valor <= limite) {
        grupo.style.display = 'block';
        helpText.textContent = '💡 Esta doação pode ser marcada como anônima';
        helpText.style.color = '#28a745';
    } else {
        grupo.style.display = 'none';
        document.getElementById('doacao_anonima').checked = false;
        helpText.textContent = '💡 Doações acima de R$ ' + limite.toFixed(2).replace('.', ',') + ' são sempre identificadas';
        helpText.style.color = '#666';
    }
}

// Submissão do formulário
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('gcFormDoacao');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Mostrar loading
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = '⏳ Processando...';
            submitBtn.disabled = true;
            
            fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    gcMostrarDoacaoRegistrada(data.data.numero_unico);
                } else {
                    alert('❌ Erro: ' + data.data);
                }
            })
            .catch(error => {
                alert('❌ Erro de conexão. Tente novamente.');
            })
            .finally(() => {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            });
        });
    }
    
    // O compromisso só aparece na contribuição recorrente
    const frequencia = document.getElementById('recorrencia_doacao');
    if (frequencia) {
        const mostrarCompromisso = function() {
            const recorrente = frequencia.value !== 'unica';
            const bloco = document.querySelector('.gc-compromisso');
            bloco.style.display = recorrente ? 'block' : 'none';
            bloco.querySelectorAll('input').forEach(campo => campo.disabled = !recorrente);
        };
        frequencia.addEventListener('change', mostrarCompromisso);
        mostrarCompromisso();
    }
    
    // Atualizar valor PIX quando campo muda
    const campoValor = document.getElementById('valor_doacao');
    if (campoValor) {
        campoValor.addEventListener('input', function() {
            const valor = parseFloat(this.value) || 0;
            gcVerificarAnonimato(valor);
            gcMostrarValorPix(valor);
        });
    }
});
</script>