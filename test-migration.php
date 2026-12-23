<?php
/**
 * Script de teste para verificar migração multi-projetos
 * Executar apenas para desenvolvimento/teste
 */

// Prevenir execução direta
if (PHP_SAPI !== 'cli') {
    exit;
}

if (!defined('ABSPATH')) {
    define('ABSPATH', '/var/www/html/');
}

require_once ABSPATH . 'wp-config.php';
require_once ABSPATH . 'wp-settings.php';

// Verificar se plugin está ativo
if (!class_exists('GestaoColetiva')) {
    die('Plugin Gestão Coletiva não está ativo');
}

echo "=== TESTE DE MIGRAÇÃO MULTI-PROJETOS ===\n\n";

// 1. Verificar se tabelas existem
global $wpdb;

echo "1. Verificando estrutura do banco...\n";

$tables_to_check = [
    'gc_projetos',
    'gc_projeto_membros',
    'gc_lancamentos',
    'gc_configuracoes'
];

foreach ($tables_to_check as $table) {
    $full_table_name = $wpdb->prefix . $table;
    $exists = $wpdb->get_var("SHOW TABLES LIKE '$full_table_name'") === $full_table_name;
    echo "  - $table: " . ($exists ? "✓ Existe" : "✗ Não existe") . "\n";
}

// 2. Verificar se projeto padrão existe
echo "\n2. Verificando projeto padrão...\n";
$projeto_padrao = GC_Projeto::get_default_project();
if ($projeto_padrao) {
    echo "  ✓ Projeto padrão encontrado: ID {$projeto_padrao->id} - {$projeto_padrao->nome}\n";
} else {
    echo "  ✗ Projeto padrão não encontrado\n";
}

// 3. Verificar campos projeto_id nas tabelas
echo "\n3. Verificando campos projeto_id...\n";
$tables_with_projeto_id = ['gc_lancamentos', 'gc_contestacoes', 'gc_relatorios', 'gc_configuracoes'];

foreach ($tables_with_projeto_id as $table) {
    $full_table_name = $wpdb->prefix . $table;
    $columns = $wpdb->get_results("DESCRIBE $full_table_name");
    $has_projeto_id = false;
    
    foreach ($columns as $column) {
        if ($column->Field === 'projeto_id') {
            $has_projeto_id = true;
            break;
        }
    }
    
    echo "  - $table.projeto_id: " . ($has_projeto_id ? "✓ Existe" : "✗ Não existe") . "\n";
}

// 4. Verificar migração de dados
echo "\n4. Verificando dados migrados...\n";

$count_lancamentos = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gc_lancamentos");
$count_com_projeto = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gc_lancamentos WHERE projeto_id IS NOT NULL");

echo "  - Total lançamentos: $count_lancamentos\n";
echo "  - Com projeto_id: $count_com_projeto\n";

// 5. Testar criação de projeto
echo "\n5. Testando criação de projeto...\n";

$resultado = GC_Projeto::create([
    'nome' => 'Projeto Teste',
    'descricao' => 'Projeto criado durante teste de migração',
    'slug' => 'projeto-teste-' . time(),
    'status' => 'ativo'
]);

if (is_wp_error($resultado)) {
    echo "  ✗ Erro ao criar projeto: " . $resultado->get_error_message() . "\n";
} else {
    echo "  ✓ Projeto teste criado com ID: $resultado\n";
    
    // Limpar projeto de teste
    $wpdb->delete($wpdb->prefix . 'gc_projetos', ['id' => $resultado]);
    $wpdb->delete($wpdb->prefix . 'gc_projeto_membros', ['projeto_id' => $resultado]);
    echo "  ✓ Projeto teste removido\n";
}

// 6. Verificar compatibilidade de funções
echo "\n6. Testando compatibilidade...\n";

// Testar função get_setting com projeto
$setting_global = GC_Database::get_setting('prazo_efetivacao_horas');
$setting_projeto = GC_Database::get_setting_by_project('prazo_efetivacao_horas', 1);

echo "  - get_setting (global): " . ($setting_global ?: 'null') . "\n";
echo "  - get_setting_by_project: " . ($setting_projeto ?: 'null') . "\n";
echo "  - Compatibilidade: " . ($setting_global == $setting_projeto ? "✓ OK" : "⚠ Diferente") . "\n";

echo "\n=== TESTE CONCLUÍDO ===\n";