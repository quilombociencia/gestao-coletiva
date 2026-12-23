# Análise de Viabilidade: Plugins Auxiliares

> **Documento histórico.** O Kanboard não faz mais parte do ecossistema: projetos e tarefas ficam no plugin Quilombo Laboratório. O que este texto diz sobre o Kanboard não vale mais.

## Quilombo Ciência - Integração Completa entre Plataformas

### 📋 **Situação Atual**
- **WordPress**: Plugin Gestão Coletiva funcionando
- **Moodle**: Integração via webhooks/API (limitada)
- **Kanboard**: Integração via API REST (básica)
- **Autenticação**: SAML2 WordPress↔Moodle (✅) | SAML2 Moodle↔Kanboard (⚠️ com problemas)

---

## 🎯 **Objetivos dos Plugins Auxiliares**

### **Plugin Gestão Coletiva para Moodle**
- **Função**: Sincronizar trilhas (cursos) com WordPress e Kanboard
- **Recursos**:
  - Detectar criação/edição/exclusão de cursos
  - Enviar dados via webhooks para WordPress
  - Criar projetos correspondentes no Kanboard
  - Gerenciar participantes entre plataformas
  - Interface administrativa integrada

### **Plugin Gestão Coletiva para Kanboard** 
- **Função**: Gerenciar projetos e recursos financeiros
- **Recursos**:
  - Receber dados de projetos do WordPress
  - Integrar dados financeiros do Gestão Coletiva
  - Relatórios de progresso de projetos
  - Interface de gestão de recursos por projeto

---

## 🔍 **Análise Técnica**

### **Plugin para Moodle**

#### **Viabilidade: ALTA** ✅
- **Estrutura**: Moodle tem sistema robusto de plugins
- **Hooks disponíveis**: Eventos nativos para cursos (course_created, course_updated, etc.)
- **API**: REST API nativa bem documentada
- **Autenticação**: Sistema de tokens e capabilities
- **Comunidade**: Ativa e bem documentada

#### **Implementação:**
```php
// Estrutura básica
moodle/
├── local/gestao_coletiva/
│   ├── version.php
│   ├── lib.php
│   ├── classes/
│   │   ├── observers.php (eventos)
│   │   ├── webservice.php (API)
│   │   └── sync_manager.php
│   ├── lang/en/local_gestao_coletiva.php
│   └── settings.php
```

#### **Eventos a Monitorar:**
- `\core\event\course_created`
- `\core\event\course_updated` 
- `\core\event\course_deleted`
- `\core\event\user_enrolment_created`
- `\core\event\user_enrolment_deleted`

#### **APIs a Criar:**
- `/webservice/rest/server.php?wstoken=XXX&wsfunction=local_gestao_coletiva_sync_course`
- `/webservice/rest/server.php?wstoken=XXX&wsfunction=local_gestao_coletiva_get_participants`

---

### **Plugin para Kanboard**

#### **Viabilidade: MÉDIA** ⚠️
- **Estrutura**: Kanboard tem sistema de plugins menos maduro
- **Hooks disponíveis**: Eventos limitados, mas suficientes
- **API**: REST API básica, necessária extensão
- **Autenticação**: Sistema de tokens simples
- **Comunidade**: Menor, documentação limitada

#### **Implementação:**
```php
// Estrutura básica  
kanboard/
├── plugins/GestaoColetiva/
│   ├── Plugin.php
│   ├── Controller/
│   │   └── GestaoController.php
│   ├── Model/
│   │   └── GestaoModel.php
│   ├── Template/
│   │   └── gestao/
│   └── Schema/
│       └── Mysql.php
```

#### **Eventos a Monitorar:**
- `project.create`
- `project.update`
- `task.create`
- `task.update`
- `task.close`

#### **APIs a Estender:**
- `getProjectFinancialSummary`
- `updateProjectBudget`
- `getProjectProgress`

---

## 📊 **Cronograma de Desenvolvimento**

### **Fase 1: Plugin Moodle** (Prioridade ALTA)
**Tempo estimado: 2-3 semanas**

- ✅ **Semana 1**: Estrutura básica e eventos
  - Setup do plugin
  - Observers para eventos de curso
  - Configurações básicas
  
- ✅ **Semana 2**: Sincronização e webhooks  
  - Webhook para WordPress
  - API para Kanboard
  - Testes de sincronização
  
- ✅ **Semana 3**: Interface e refinamentos
  - Interface administrativa
  - Logs e monitoramento
  - Documentação

### **Fase 2: Plugin Kanboard** (Prioridade MÉDIA)
**Tempo estimado: 1-2 semanas**

- ✅ **Semana 1**: Plugin básico
  - Estrutura do plugin
  - Modelos de dados
  - APIs estendidas
  
- ✅ **Semana 2**: Interface e integração
  - Templates administrativos
  - Integração com WordPress
  - Testes completos

---

## 🚀 **Benefícios da Implementação**

### **Automatização Completa**
1. **Criação de Trilha no Moodle** → 
2. **Webhook automático** → 
3. **Projeto criado no WordPress** → 
4. **Projeto criado no Kanboard** → 
5. **Gestão financeira ativada**

### **Sincronização de Participantes**
- Estudante matriculado no Moodle = Membro do projeto no Kanboard
- Roles sincronizados entre plataformas
- SSO funcionando completamente

### **Gestão Integrada de Recursos**
- Orçamento por trilha/projeto
- Relatórios consolidados
- Prestação de contas automática

---

## ⚠️ **Riscos e Limitações**

### **Plugin Moodle**
- **Baixo risco**: Estrutura bem estabelecida
- **Limitação**: Dependência das atualizações do Moodle
- **Mitigação**: Usar apenas APIs estáveis

### **Plugin Kanboard**  
- **Médio risco**: Estrutura menos madura
- **Limitação**: Documentação limitada
- **Mitigação**: Implementação incremental

### **Geral**
- **Risco**: Complexidade de manutenção de 3 plugins
- **Mitigação**: Documentação robusta e testes automatizados

---

## 🎯 **Recomendação Final**

### **IMPLEMENTAR EM FASES:**

1. **✅ IMEDIATO**: Plugin Moodle (essencial para automação)
2. **✅ MÉDIO PRAZO**: Plugin Kanboard (melhoria de UX)
3. **✅ LONGO PRAZO**: Refinamentos e features avançadas

### **Justificativa:**
- Plugin Moodle resolve 80% dos problemas de sincronização
- ROI alto com automação completa do fluxo
- Reduz significativamente trabalho manual
- Permite crescimento escalável do Quilombo Ciência

---

## 📋 **Próximos Passos**

1. **Aprovar desenvolvimento Plugin Moodle**
2. **Setup ambiente de desenvolvimento Moodle**  
3. **Implementar estrutura básica**
4. **Testes em ambiente de staging**
5. **Deploy incremental em produção**

---

*Análise realizada em: <?php echo date('d/m/Y H:i'); ?>*
*Versão: v2.0.0-beta*