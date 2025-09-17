<?php
/**
 * Script de teste básico para funcionalidades multi-projetos
 * Execute este script apenas em ambiente de desenvolvimento
 * Remova após testes
 */

// Evitar execução direta
if (!defined('ABSPATH')) {
    // Se não está no WordPress, simular para testes
    define('ABSPATH', '/var/www/html/');
}

echo "<h1>Teste do Sistema Multi-Projetos v2.0.0</h1>\n";

// Carregar o WordPress se não estiver carregado
if (!function_exists('wp_create_nonce')) {
    require_once ABSPATH . 'wp-load.php';
}

// Verificar se as classes estão carregadas
$classes_requeridas = [
    'GC_Database' => 'includes/class-gc-database.php',
    'GC_Projeto' => 'includes/class-gc-projeto.php',
    'GC_Lancamento' => 'includes/class-gc-lancamento.php'
];

echo "<h2>1. Verificação de Classes</h2>\n";

foreach ($classes_requeridas as $classe => $arquivo) {
    $caminho = plugin_dir_path(__FILE__) . $arquivo;
    
    if (file_exists($caminho)) {
        require_once $caminho;
        if (class_exists($classe)) {
            echo "✅ $classe: OK<br>\n";
        } else {
            echo "❌ $classe: Classe não definida<br>\n";
        }
    } else {
        echo "❌ $classe: Arquivo não encontrado ($arquivo)<br>\n";
    }
}

// Verificar estrutura do banco
echo "<h2>2. Verificação de Banco de Dados</h2>\n";

global $wpdb;
$tabelas_requeridas = [
    $wpdb->prefix . 'gc_projetos',
    $wpdb->prefix . 'gc_lancamentos',
    $wpdb->prefix . 'gc_configuracoes',
    $wpdb->prefix . 'gc_contestacoes'
];

foreach ($tabelas_requeridas as $tabela) {
    $resultado = $wpdb->get_var("SHOW TABLES LIKE '$tabela'");
    if ($resultado === $tabela) {
        echo "✅ Tabela $tabela: Existe<br>\n";
    } else {
        echo "❌ Tabela $tabela: Não existe<br>\n";
    }
}

// Verificar templates
echo "<h2>3. Verificação de Templates</h2>\n";

$templates_requeridos = [
    'projeto-lancamentos.php',
    'projeto-livro-caixa.php', 
    'projeto-doar.php',
    'projetos-lista.php',
    'projeto-painel.php'
];

foreach ($templates_requeridos as $template) {
    $caminho = plugin_dir_path(__FILE__) . 'public/views/' . $template;
    if (file_exists($caminho)) {
        echo "✅ Template $template: Existe<br>\n";
    } else {
        echo "❌ Template $template: Não encontrado<br>\n";
    }
}

// Verificar shortcodes
echo "<h2>4. Verificação de Shortcodes</h2>\n";

$shortcodes_requeridos = [
    'gc_projetos_lista',
    'gc_projeto_painel', 
    'gc_projeto_lancamentos',
    'gc_projeto_livro_caixa'
];

global $shortcode_tags;
foreach ($shortcodes_requeridos as $shortcode) {
    if (array_key_exists($shortcode, $shortcode_tags)) {
        echo "✅ Shortcode [$shortcode]: Registrado<br>\n";
    } else {
        echo "❌ Shortcode [$shortcode]: Não registrado<br>\n";
    }
}

// Teste básico de funções se as classes existem
if (class_exists('GC_Projeto') && class_exists('GC_Database')) {
    echo "<h2>5. Testes Funcionais</h2>\n";
    
    try {
        // Testar método get_all
        echo "Testando GC_Projeto::get_all()...<br>\n";
        $projetos = GC_Projeto::get_all();
        echo "✅ Método get_all(): " . count($projetos) . " projetos encontrados<br>\n";
        
        // Testar configuração por projeto
        echo "Testando configurações por projeto...<br>\n";
        $valor_teste = GC_Database::get_setting_by_project('prazo_efetivacao_horas', 1);
        echo "✅ get_setting_by_project(): " . ($valor_teste !== null ? "OK ($valor_teste)" : "Padrão") . "<br>\n";
        
    } catch (Exception $e) {
        echo "❌ Erro nos testes funcionais: " . $e->getMessage() . "<br>\n";
    }
}

// Verificar regras de rewrite
echo "<h2>6. Verificação de URLs</h2>\n";

$rewrite_rules = get_option('rewrite_rules', []);
$urls_requeridas = [
    '^projetos/?$',
    '^projeto/([^/]+)/?$',
    '^projeto/([^/]+)/livro-caixa/?$',
    '^projeto/([^/]+)/lancamentos/?$',
    '^projeto/([^/]+)/doar/?$'
];

foreach ($urls_requeridas as $regra) {
    if (isset($rewrite_rules[$regra])) {
        echo "✅ Regra URL $regra: Configurada<br>\n";
    } else {
        echo "⚠️ Regra URL $regra: Não configurada (execute flush_rewrite_rules())<br>\n";
    }
}

echo "<h2>✅ Teste Concluído</h2>\n";
echo "<p><strong>Status Geral:</strong> ";

$erros = substr_count(ob_get_contents(), '❌');
$avisos = substr_count(ob_get_contents(), '⚠️');

if ($erros == 0 && $avisos == 0) {
    echo "🎉 Sistema multi-projetos funcionando perfeitamente!</p>\n";
} elseif ($erros == 0) {
    echo "⚠️ Sistema funcionando com $avisos avisos menores.</p>\n";
} else {
    echo "❌ Sistema com $erros erros que precisam ser corrigidos.</p>\n";
}

echo "<p><em>Este script deve ser removido em produção.</em></p>\n";
?>