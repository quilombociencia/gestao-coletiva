# Análise do Ecossistema Quilombo Ciência

> **Documento histórico.** O Kanboard não faz mais parte do ecossistema: projetos e tarefas ficam no plugin Quilombo Laboratório. O que este texto diz sobre o Kanboard não vale mais.

## 🌟 Visão Geral do Ecossistema

O **Quilombo Ciência** (quilombociencia.org) é uma rede de pessoas e territórios voltada para a aprendizagem de ciência, tecnologia e filosofia através de projetos comunitários em pequenos grupos. O ecossistema integra aplicações que suportam os três objetivos estratégicos: **Alfabetização Científica**, **Melhoria da Vida** e **Conhecimento Afrodiaspórico**. O plugin **Gestão Coletiva** atua como o centro financeiro e de transparência deste ecossistema, promovendo gestão coletiva e descentralizada de recursos.

## 🏗️ Arquitetura das Aplicações

### 1. **WordPress** (`/var/www/html/`)
- **Função**: Site principal e interface pública
- **Banco**: `wordpress_db`
- **Usuário**: `quilombo`
- **Responsabilidade**: 
  - Interface pública do projeto
  - Blog "Pilão de Ideias" para comunicação científica
  - Sistema de usuários centralizado
  - Host do plugin Gestão Coletiva
  - Páginas institucionais (/sobre/, /gestao/)
  - Campanha de transparência financeira

### 2. **Moodle - Escola de Projetos** (`/var/www/html/escola/`)
- **Função**: Plataforma educacional 
- **URL**: `quilombociencia.org/escola/`
- **Responsabilidade**:
  - Trilhas de aprendizado em ciência, tecnologia e filosofia
  - Cursos e certificações **100% GRATUITOS**
  - Gestão de estudantes e instrutores
  - Badges e competências
  - Metodologia de projetos comunitários em pequenos grupos
  - Trilhas existentes: Jardins feitos de ar, Preparatórios Correios, Filosofia Aprendendo Física, etc.

### 3. **Kanboard - Laboratório de Projetos** (`/var/www/html/lab/`)
- **Função**: Gestão de projetos e tarefas
- **URL**: `quilombociencia.org/lab/`
- **Banco**: `kanboard`
- **Usuário**: `quilombo`
- **Responsabilidade**:
  - Planejamento e execução de projetos
  - Controle de tempo e recursos
  - Workflow de aprovações
  - Gestão de equipes

## 💡 Plugin Gestão Coletiva - Centro do Ecossistema

### Posição Estratégica
O plugin de Gestão Coletiva atua como o **centro financeiro e de transparência** do ecossistema, integrando-se com todas as aplicações para:

1. **Transparência Financeira**: Todas as movimentações financeiras são públicas e verificáveis
2. **Gestão Multi-Projetos**: Suporte a múltiplos projetos simultâneos com descentralização total
3. **Integrações Implementadas**: APIs para conectar com Moodle e Kanboard (v2.0.0-beta)
4. **Certificação Digital**: Sistema de verificação de doações e gastos
5. **Gratuidade Total**: **NENHUM VALOR** é cobrado por inscrições, matrículas ou certificados
6. **Participação Comunitária**: Sistema de contestações aberto à comunidade
7. **Sustentabilidade**: Baseado exclusivamente em contribuições voluntárias

### Funcionalidades Implementadas (v2.0.0-beta)
- ✅ **Sistema Multi-Projetos**: Gestão independente de múltiplos projetos
- ✅ **API REST**: Endpoints para integrações externas
- ✅ **URLs Amigáveis**: Navegação estruturada
- ✅ **Configurações por Projeto**: PIX, prazos e regras específicas
- ✅ **Sistema de Doações**: Interface otimizada para captação
- ✅ **Livro-Caixa Público**: Transparência total dos recursos
- ✅ **Sistema de Contestações**: Participação comunitária na fiscalização

## 🔗 Integrações Planejadas

### 1. **Integração WordPress ↔ Moodle**
**Status**: Em desenvolvimento

#### Sincronização de Usuários
- **Single Sign-On (SSO)**: Login único entre WordPress e Moodle
- **Sincronização de perfis**: Dados de usuário mantidos consistentes
- **Roles e permissões**: Mapeamento de papéis entre sistemas

#### Gestão Financeira Educacional
```php
// Exemplo de fluxo de integração - SEM COBRANÇA DE CURSOS
$curso_moodle = get_moodle_course(18); // Trilha Gestão Coletiva
$projeto_gc = GC_Projeto::create([
    'nome' => $curso_moodle->fullname,
    'slug' => 'trilha-' . $curso_moodle->shortname,
    'objetivo_financeiro' => $curso_moodle->custom_budget, // Meta para DESPESAS, não receitas
    'moodle_course_id' => $curso_moodle->id,
    'tipo_financiamento' => 'doacao_voluntaria' // Apenas doações voluntárias
]);
```

#### Funcionalidades Implementadas - **MODELO GRATUITO**
- **Suporte Financeiro a Trilhas**: Captação de doações para custear trilhas específicas
- **Bolsas de Estudo**: Sistema de bolsas com transparência pública (para despesas dos estudantes)
- **Certificações GRATUITAS**: Todos os certificados são 100% gratuitos
- **Relatórios de Transparência**: Prestação de contas de recursos doados para educação
- **IMPORTANTE**: Não há vínculo entre lançamentos financeiros e inscrições/certificados

### 2. **Integração WordPress ↔ Kanboard**
**Status**: Em desenvolvimento

#### Sincronização de Projetos
- **Criação Automática**: Projetos do Kanboard geram projetos na Gestão Coletiva
- **Orçamento por Projeto**: Controle financeiro integrado ao planejamento
- **Status Sincronizado**: Estados dos projetos mantidos em sincronia

#### Gestão de Recursos
```php
// Exemplo de integração de orçamento
$kanboard_project = get_kanboard_project(123);
$gc_projeto = GC_Projeto::get_by_meta('kanboard_id', $kanboard_project->id);

// Vincular despesas do Kanboard
$task_expense = new GC_Lancamento([
    'projeto_id' => $gc_projeto->id,
    'tipo' => 'despesa',
    'descricao_curta' => 'Tarefa: ' . $kanboard_project->task->title,
    'valor' => $kanboard_project->task->estimated_cost,
    'kanboard_task_id' => $kanboard_project->task->id
]);
```

#### Funcionalidades Previstas
- **Controle de Custos**: Estimativas e custos reais por tarefa
- **Aprovação de Despesas**: Workflow de aprovação via Kanboard
- **Relatórios de Tempo**: Custo por hora trabalhada
- **Dashboard Integrado**: Visão unificada projeto/financeiro

## 🔌 APIs e Integrações

### API REST do Gestão Coletiva
**Base URL**: `quilombociencia.org/wp-json/gestao-coletiva/v1/`

#### Endpoints Públicos (Sem Autenticação)
- `GET /projetos` - Lista todos os projetos públicos
- `GET /projetos/{id}` - Dados específicos de um projeto
- `GET /projetos/{id}/financeiro` - Resumo financeiro público
- `GET /estatisticas` - Estatísticas gerais do ecossistema

#### Endpoints Administrativos (Com Autenticação)
- `POST /projetos` - Criar novo projeto
- `PUT /projetos/{id}` - Atualizar projeto
- `POST /projetos/{id}/lancamentos` - Criar lançamento
- `GET /projetos/{id}/lancamentos` - Lançamentos (incluindo privados)

### Integrações Externas

#### Moodle API Integration
```php
class GC_Moodle_Integration {
    public function sync_course_enrollments($course_id) {
        // Sincronizar inscrições como doações
        $enrollments = $this->moodle_api->get_enrollments($course_id);
        foreach ($enrollments as $enrollment) {
            GC_Lancamento::create_from_moodle_enrollment($enrollment);
        }
    }
    
    public function create_scholarship_project($course_id, $scholarship_amount) {
        // Criar projeto de bolsas
        return GC_Projeto::create([
            'nome' => 'Bolsas - ' . $this->get_course_name($course_id),
            'objetivo_financeiro' => $scholarship_amount,
            'tipo' => 'bolsa_estudos',
            'moodle_course_id' => $course_id
        ]);
    }
}
```

#### Kanboard API Integration
```php
class GC_Kanboard_Integration {
    public function sync_project_budget($kanboard_project_id) {
        $kb_project = $this->kanboard_api->getProject($kanboard_project_id);
        $gc_projeto = GC_Projeto::get_by_meta('kanboard_id', $kanboard_project_id);
        
        // Sincronizar orçamento
        if ($gc_projeto) {
            $gc_projeto->update([
                'objetivo_financeiro' => $kb_project['budget'],
                'status' => $this->map_kanboard_status($kb_project['status'])
            ]);
        }
    }
    
    public function create_expense_from_task($task_id) {
        $task = $this->kanboard_api->getTask($task_id);
        return GC_Lancamento::create([
            'projeto_id' => $this->get_project_by_kanboard_id($task['project_id']),
            'tipo' => 'despesa',
            'descricao_curta' => $task['title'],
            'valor' => $task['cost'],
            'kanboard_task_id' => $task_id
        ]);
    }
}
```

## 🎯 Casos de Uso do Ecossistema

### Caso 1: Trilha Educacional com Financiamento Voluntário
1. **Moodle**: Instrutor cria curso GRATUITO "Gestão Coletiva Avançada"
2. **Gestão Coletiva**: Auto-cria projeto para captar recursos voluntários para custear a trilha
3. **WordPress**: Página pública de captação de doações para apoiar a trilha
4. **Kanboard**: Planejamento das atividades do curso
5. **Integração**: Despesas do Kanboard aprovadas via Gestão Coletiva
6. **Importante**: Inscrições e certificados permanecem 100% gratuitos independente das doações

### Caso 2: Projeto de Pesquisa Colaborativa
1. **Kanboard**: Criação do projeto de pesquisa
2. **Gestão Coletiva**: Projeto financeiro com meta de captação
3. **WordPress**: Campanha pública de doações
4. **Moodle**: Curso preparatório para colaboradores
5. **Transparência**: Livro-caixa público com todas as movimentações

### Caso 3: Bolsas de Estudo Comunitárias
1. **WordPress**: Campanha de arrecadação para bolsas (apoio financeiro aos estudantes)
2. **Gestão Coletiva**: Controle transparente dos recursos das bolsas
3. **Moodle**: Inscrições GRATUITAS e distribuição das bolsas (ajuda de custo aos estudantes)
4. **Kanboard**: Gestão do processo seletivo
5. **Certificação**: Certificados GRATUITOS com verificação pública
6. **Princípio**: Bolsas financiam despesas dos estudantes, não pagamentos ao sistema

## 🛡️ Segurança e Integridade

### Compartilhamento de Dados
- **Usuário DB Unificado**: `quilombo` para todas as aplicações
- **Senhas Seguras**: Credenciais fortes em todas as aplicações
- **CORS Configurado**: APIs acessíveis entre aplicações do mesmo domínio

### Auditoria e Transparência
- **Logs Centralizados**: Todas as integrações logadas
- **Trilhas de Auditoria**: Rastreamento de mudanças entre sistemas
- **Verificação Pública**: Certificados digitais para doações
- **Sistema de Contestações**: Participação comunitária na fiscalização

## 📊 Dashboard Unificado (Planejado)

### Visão Executiva
- **Projetos Ativos**: Status de todos os projetos em andamento
- **Saúde Financeira**: Receitas, despesas e projeções
- **Indicadores Educacionais**: Estudantes, cursos, certificações
- **Produtividade**: Tarefas, prazos, entregas do Kanboard

### Métricas Integradas
- **ROI Educacional**: Retorno sobre investimento em cursos
- **Eficiência de Projetos**: Relação orçado vs. real
- **Transparência**: % de recursos com prestação de contas
- **Participação Comunitária**: Engajamento nas contestações

## 🚀 Roadmap de Integrações

### Fase 1: Fundação (Concluída - v2.0.0-beta)
- ✅ Sistema multi-projetos
- ✅ API REST básica
- ✅ URLs amigáveis
- ✅ Templates públicos completos

### Fase 2: Integrações Básicas (Em Desenvolvimento)
- 🔄 Integração com Moodle (SSO + Cursos)
- 🔄 Integração com Kanboard (Projetos + Orçamentos)
- 🔄 Dashboard unificado básico

### Fase 3: Integrações Avançadas (Planejado)
- 📋 Workflows automatizados
- 📊 Business Intelligence integrado
- 🤖 Automações com webhooks
- 📱 App móvel do ecossistema

### Fase 4: Expansão (Futuro)
- 🌐 Multi-tenancy para outras organizações (mantendo princípio da gratuidade)
- 🔗 Integrações com sistemas externos de ciência aberta
- 🎓 Catálogo público de trilhas educacionais gratuitas
- 💝 Sistema aprimorado de captação de doações voluntárias

## 🎯 Objetivos Estratégicos Alinhados ao Quilombo Ciência

1. **Transparência Total**: Toda movimentação financeira pública e verificável
2. **Eficiência Operacional**: Integração fluida entre sistemas
3. **Participação Comunitária**: Envolvimento da comunidade na gestão (sistema de contestações)
4. **Escalabilidade**: Arquitetura preparada para crescimento descentralizado
5. **Sustentabilidade**: Modelo baseado exclusivamente em doações voluntárias
6. **Alfabetização Científica**: Suporte financeiro transparente para educação gratuita
7. **Melhoria da Vida**: Recursos comunitários geridos coletivamente
8. **Conhecimento Afrodiaspórico**: Valorização através de gestão participativa
9. **Gratuidade**: **NENHUMA** cobrança por educação, inscrições ou certificados
10. **Descentralização**: Cada trilha/coletivo gerencia seus próprios recursos

---

**Conclusão**: O plugin Gestão Coletiva é o centro nervoso do ecossistema **Quilombo Ciência**, uma rede de pessoas e territórios que promove **alfabetização científica**, **melhoria da vida** e **conhecimento afrodiaspórico** através de **educação 100% gratuita**. O plugin garante **transparência total**, **gestão coletiva** e **sustentabilidade** baseada exclusivamente em **doações voluntárias**, sem **NUNCA** cobrar por inscrições, matrículas ou certificados. É um modelo pioneiro de gestão descentralizada de recursos educacionais que coloca a **participação comunitária** no centro das decisões financeiras.