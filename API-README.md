# API REST - Gestão Coletiva

A API REST do plugin Gestão Coletiva permite integração externa com os dados dos projetos, oferecendo endpoints públicos e administrativos para criar soluções personalizadas.

## Informações Gerais

- **Base URL**: `{site_url}/wp-json/gestao-coletiva/v1/`
- **Versão**: 1.0
- **Namespace**: `gestao-coletiva/v1`
- **Formatos**: JSON
- **CORS**: Habilitado por padrão

## Autenticação

### Endpoints Públicos
Não requerem autenticação:
- `GET /projetos`
- `GET /projetos/{id}`
- `GET /projetos/{slug}`
- `GET /projetos/{id}/financeiro`
- `GET /estatisticas`
- `GET /info`

### Endpoints Administrativos
Requerem autenticação WordPress:
- **Cookie + Nonce**: Para uso interno em temas/plugins
- **Application Password**: Para integrações externas
- **Basic Auth**: Com plugins específicos

Endpoints que requerem autenticação:
- `POST /projetos`
- `PUT /projetos/{id}`
- `DELETE /projetos/{id}`
- `GET /projetos/{id}/lancamentos` (projetos privados)

## Endpoints

### 1. Informações da API
```
GET /info
```
Retorna informações sobre a API, versões e endpoints disponíveis.

**Exemplo de resposta:**
```json
{
  "name": "Gestão Coletiva API",
  "version": "1.0",
  "namespace": "gestao-coletiva/v1",
  "plugin_version": "2.0.0-beta",
  "endpoints": {
    "projetos": {
      "GET /projetos": "Lista projetos públicos",
      "GET /projetos/{id}": "Dados de um projeto"
    }
  }
}
```

### 2. Listar Projetos
```
GET /projetos
```
Lista projetos públicos com filtros opcionais.

**Parâmetros de consulta:**
- `status` (string): ativo, rascunho, pausado, finalizado
- `visibilidade` (string): publico, privado (padrão: publico)
- `page` (int): Página atual (padrão: 1)
- `per_page` (int): Itens por página (padrão: 10, máximo: 100)
- `orderby` (string): nome, data_criacao, arrecadacao (padrão: data_criacao)
- `order` (string): asc, desc (padrão: desc)
- `search` (string): Busca nos nomes e descrições

**Headers de resposta:**
- `X-Total-Count`: Total de projetos
- `X-Total-Pages`: Total de páginas
- `X-Current-Page`: Página atual
- `X-Per-Page`: Itens por página

**Exemplo de requisição:**
```bash
curl "https://site.com/wp-json/gestao-coletiva/v1/projetos?status=ativo&per_page=5"
```

**Exemplo de resposta:**
```json
[
  {
    "id": 1,
    "nome": "Projeto Exemplo",
    "slug": "projeto-exemplo",
    "status": "ativo",
    "visibilidade": "publico",
    "data_criacao": "2024-01-15 10:30:00",
    "objetivo_financeiro": 5000.00
  }
]
```

### 3. Obter Projeto Individual
```
GET /projetos/{id}
GET /projetos/{slug}
```
Retorna dados detalhados de um projeto específico.

**Exemplo de requisição:**
```bash
curl "https://site.com/wp-json/gestao-coletiva/v1/projetos/1"
curl "https://site.com/wp-json/gestao-coletiva/v1/projetos/projeto-exemplo"
```

**Exemplo de resposta:**
```json
{
  "id": 1,
  "nome": "Projeto Exemplo",
  "slug": "projeto-exemplo",
  "status": "ativo",
  "visibilidade": "publico",
  "data_criacao": "2024-01-15 10:30:00",
  "objetivo_financeiro": 5000.00,
  "descricao": "Descrição completa do projeto...",
  "resumo_financeiro": {
    "total_receitas": 3500.00,
    "total_despesas": 1200.00,
    "saldo_atual": 2300.00,
    "percentual_atingido": 70.00
  },
  "configuracoes": {
    "permite_doacao_anonima": true,
    "permite_contestacao": true
  },
  "membros_count": 3,
  "url_publica": "https://site.com/projeto/projeto-exemplo/"
}
```

### 4. Resumo Financeiro
```
GET /projetos/{id}/financeiro
```
Retorna apenas o resumo financeiro de um projeto.

**Exemplo de resposta:**
```json
{
  "projeto_id": 1,
  "projeto_nome": "Projeto Exemplo",
  "resumo_financeiro": {
    "total_receitas": 3500.00,
    "total_despesas": 1200.00,
    "saldo_atual": 2300.00,
    "objetivo_financeiro": 5000.00,
    "percentual_atingido": 70.00
  },
  "data_consulta": "2024-01-20 14:25:30"
}
```

### 5. Lançamentos do Projeto
```
GET /projetos/{id}/lancamentos
```
Lista lançamentos (receitas e despesas) de um projeto. Requer permissão de leitura do projeto.

**Parâmetros de consulta:**
- `page` (int): Página atual (padrão: 1)
- `per_page` (int): Itens por página (padrão: 20, máximo: 100)
- `tipo` (string): receita, despesa
- `data_inicio` (date): Data inicial (formato: YYYY-MM-DD)
- `data_fim` (date): Data final (formato: YYYY-MM-DD)

### 6. Estatísticas Gerais
```
GET /estatisticas
```
Retorna estatísticas gerais de todos os projetos públicos.

**Exemplo de resposta:**
```json
{
  "projetos_por_status": {
    "ativo": 15,
    "finalizado": 8,
    "pausado": 2
  },
  "totais": {
    "projetos_total": 25,
    "projetos_ativos": 15,
    "total_arrecadado": 125000.00,
    "media_arrecadacao": 5000.00
  },
  "data_consulta": "2024-01-20 14:25:30"
}
```

## Endpoints Administrativos

### 1. Criar Projeto
```
POST /projetos
```
Cria um novo projeto. Requer permissão de administrador.

**Body JSON:**
```json
{
  "nome": "Novo Projeto",
  "descricao": "Descrição do projeto...",
  "objetivo_financeiro": 10000.00,
  "status": "rascunho",
  "visibilidade": "privado"
}
```

**Headers necessários:**
```
Content-Type: application/json
X-WP-Nonce: {nonce}
```

### 2. Atualizar Projeto
```
PUT /projetos/{id}
```
Atualiza um projeto existente. Requer permissão de administrador do projeto.

### 3. Deletar Projeto
```
DELETE /projetos/{id}
```
Remove um projeto. Requer permissão de administrador do projeto.

## Códigos de Status HTTP

- `200 OK`: Requisição bem-sucedida
- `201 Created`: Recurso criado com sucesso
- `400 Bad Request`: Parâmetros inválidos
- `401 Unauthorized`: Autenticação necessária
- `403 Forbidden`: Permissão insuficiente
- `404 Not Found`: Recurso não encontrado
- `500 Internal Server Error`: Erro interno do servidor

## Exemplos de Integração

### JavaScript (Frontend)
```javascript
// Listar projetos ativos
async function getProjetosAtivos() {
  try {
    const response = await fetch('/wp-json/gestao-coletiva/v1/projetos?status=ativo');
    const projetos = await response.json();
    return projetos;
  } catch (error) {
    console.error('Erro ao buscar projetos:', error);
  }
}

// Obter estatísticas
async function getEstatisticas() {
  const response = await fetch('/wp-json/gestao-coletiva/v1/estatisticas');
  return await response.json();
}
```

### PHP (WordPress)
```php
// Criar projeto via API interna
$request = new WP_REST_Request('POST', '/gestao-coletiva/v1/projetos');
$request->set_body_params(array(
    'nome' => 'Projeto via API',
    'descricao' => 'Criado programaticamente',
    'objetivo_financeiro' => 5000,
    'status' => 'ativo',
    'visibilidade' => 'publico'
));

$response = rest_do_request($request);
if ($response->is_error()) {
    $error = $response->as_error();
    wp_die($error->get_error_message());
}

$data = $response->get_data();
echo "Projeto criado com ID: " . $data['id'];
```

### cURL (Terminal)
```bash
# Listar projetos
curl "https://site.com/wp-json/gestao-coletiva/v1/projetos"

# Obter projeto específico
curl "https://site.com/wp-json/gestao-coletiva/v1/projetos/1"

# Criar projeto (com Application Password)
curl -X POST \
  -H "Content-Type: application/json" \
  -u "usuario:application_password" \
  -d '{"nome":"Novo Projeto","objetivo_financeiro":5000}' \
  "https://site.com/wp-json/gestao-coletiva/v1/projetos"
```

## Rate Limiting

A API herda as configurações de rate limiting do WordPress. Por padrão, não há limites específicos, mas recomenda-se implementar cache e evitar requisições desnecessárias.

## Versionamento

A API segue versionamento semântico:
- **v1.0**: Versão inicial estável
- **v1.x**: Melhorias compatíveis
- **v2.0**: Mudanças que quebram compatibilidade (futuro)

## Filtros WordPress

Desenvolvedores podem customizar a API usando filtros:

```php
// Desabilitar CORS
add_filter('gc_api_enable_cors', '__return_false');

// Customizar dados do projeto na API
add_filter('gc_api_projeto_data', function($data, $projeto) {
    $data['custom_field'] = get_option('projeto_' . $projeto->id . '_custom');
    return $data;
}, 10, 2);

// Modificar permissões
add_filter('gc_api_projeto_permission', function($allowed, $projeto_id) {
    // Lógica customizada de permissão
    return $allowed;
}, 10, 2);
```

## Suporte e Feedback

Para reportar bugs ou solicitar recursos da API:
- **GitHub**: Issues no repositório do plugin
- **WordPress.org**: Fórum de suporte do plugin

---

**Última atualização**: Janeiro 2025  
**Versão do Plugin**: 2.0.0-beta