# Documentação da API Corrigida - Sistema de Filtragem

## Visão Geral

A API foi corrigida para implementar filtragem de conteúdo baseada no pacote do cliente. Agora o aplicativo receberá apenas o conteúdo das categorias permitidas pelo pacote do cliente.

## Novos Endpoints

### 1. Listar Filmes Filtrados por Cliente

**Endpoint:** `api/filmes_filtrado.php`
**Método:** POST
**Parâmetros:**
- `listar_filmes_cliente` (obrigatório)
- `cliente_id` (opcional) - ID do cliente
- `usuario` (opcional) - Usuário do cliente

**Exemplo de uso:**
```javascript
// Por ID do cliente
fetch('api/filmes_filtrado.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'listar_filmes_cliente=1&cliente_id=123'
})

// Por usuário
fetch('api/filmes_filtrado.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'listar_filmes_cliente=1&usuario=cliente123'
})
```

**Resposta de sucesso:**
```json
{
    "title": "Sucesso!",
    "msg": "Filmes carregados com sucesso.",
    "icon": "success",
    "total": 25,
    "categorias_permitidas": [1, 3, 5],
    "filmes": [
        {
            "id": 1,
            "name": "Nome do Filme",
            "stream_icon": "url_da_capa",
            "link": "url_do_filme",
            "category_id": 1,
            "categoria_nome": "Ação",
            "director": "Diretor",
            "genre": "Ação, Aventura",
            "plot": "Descrição do filme",
            "rating": "8.5",
            "year": "2023"
        }
    ]
}
```

### 2. Listar Filmes por Categoria

**Endpoint:** `api/filmes_filtrado.php`
**Método:** POST
**Parâmetros:**
- `listar_filmes_por_categoria` (obrigatório)
- `cliente_id` (opcional) - ID do cliente
- `usuario` (opcional) - Usuário do cliente
- `categoria_id` (opcional) - ID da categoria específica

**Exemplo de uso:**
```javascript
fetch('api/filmes_filtrado.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'listar_filmes_por_categoria=1&usuario=cliente123&categoria_id=1'
})
```

### 3. Listar Categorias Permitidas

**Endpoint:** `api/filmes_filtrado.php`
**Método:** POST
**Parâmetros:**
- `listar_categorias_cliente` (obrigatório)
- `cliente_id` (opcional) - ID do cliente
- `usuario` (opcional) - Usuário do cliente

**Exemplo de uso:**
```javascript
fetch('api/filmes_filtrado.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'listar_categorias_cliente=1&usuario=cliente123'
})
```

**Resposta de sucesso:**
```json
{
    "title": "Sucesso!",
    "msg": "Categorias carregadas com sucesso.",
    "icon": "success",
    "total": 3,
    "categorias": [
        {
            "id": 1,
            "nome": "Ação",
            "type": "movie",
            "total_filmes": 15,
            "total_series": 8
        },
        {
            "id": 3,
            "nome": "Comédia",
            "type": "movie",
            "total_filmes": 10,
            "total_series": 5
        }
    ]
}
```

### 4. Listar Séries Filtradas por Cliente

**Endpoint:** `api/series_filtrado.php`
**Método:** POST
**Parâmetros:**
- `listar_series_cliente` (obrigatório)
- `cliente_id` (opcional) - ID do cliente
- `usuario` (opcional) - Usuário do cliente

### 5. Listar Episódios de uma Série

**Endpoint:** `api/series_filtrado.php`
**Método:** POST
**Parâmetros:**
- `listar_episodios_serie` (obrigatório)
- `cliente_id` (opcional) - ID do cliente
- `usuario` (opcional) - Usuário do cliente
- `serie_id` (obrigatório) - ID da série
- `temporada` (opcional) - Número da temporada

## Implementação no Aplicativo

### Fluxo Recomendado

1. **Autenticação:** O aplicativo deve identificar o cliente (por ID ou usuário)
2. **Listar Categorias:** Buscar as categorias permitidas para o cliente
3. **Listar Conteúdo:** Buscar filmes/séries filtrados por categoria
4. **Verificação de Acesso:** Sempre verificar se o cliente tem acesso antes de reproduzir

### Exemplo de Implementação

```javascript
class StreamingAPI {
    constructor(baseUrl) {
        this.baseUrl = baseUrl;
        this.usuario = null;
    }
    
    setUsuario(usuario) {
        this.usuario = usuario;
    }
    
    async getCategoriasPermitidas() {
        const response = await fetch(`${this.baseUrl}/filmes_filtrado.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `listar_categorias_cliente=1&usuario=${this.usuario}`
        });
        return await response.json();
    }
    
    async getFilmesFiltrados(categoriaId = null) {
        let body = `listar_filmes_cliente=1&usuario=${this.usuario}`;
        if (categoriaId) {
            body = `listar_filmes_por_categoria=1&usuario=${this.usuario}&categoria_id=${categoriaId}`;
        }
        
        const response = await fetch(`${this.baseUrl}/filmes_filtrado.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: body
        });
        return await response.json();
    }
    
    async getSeriesFiltradas(categoriaId = null) {
        let body = `listar_series_cliente=1&usuario=${this.usuario}`;
        if (categoriaId) {
            body = `listar_series_por_categoria=1&usuario=${this.usuario}&categoria_id=${categoriaId}`;
        }
        
        const response = await fetch(`${this.baseUrl}/series_filtrado.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: body
        });
        return await response.json();
    }
    
    async getEpisodiosSerie(serieId, temporada = null) {
        let body = `listar_episodios_serie=1&usuario=${this.usuario}&serie_id=${serieId}`;
        if (temporada) {
            body += `&temporada=${temporada}`;
        }
        
        const response = await fetch(`${this.baseUrl}/series_filtrado.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: body
        });
        return await response.json();
    }
}

// Uso da API
const api = new StreamingAPI('https://seudominio.com/api');
api.setUsuario('cliente123');

// Carregar categorias permitidas
const categorias = await api.getCategoriasPermitidas();

// Carregar filmes filtrados
const filmes = await api.getFilmesFiltrados();

// Carregar filmes de uma categoria específica
const filmesAcao = await api.getFilmesFiltrados(1);
```

## Tratamento de Erros

A API retorna diferentes tipos de resposta:

### Sucesso
```json
{
    "title": "Sucesso!",
    "msg": "Dados carregados com sucesso.",
    "icon": "success",
    "data": []
}
```

### Aviso (sem conteúdo)
```json
{
    "title": "Aviso!",
    "msg": "Nenhuma categoria permitida para este cliente.",
    "icon": "warning",
    "data": []
}
```

### Erro
```json
{
    "title": "Erro!",
    "msg": "Cliente não tem acesso a esta categoria.",
    "icon": "error"
}
```

## Migração dos Endpoints Antigos

Os endpoints antigos (`api/filmes.php` e `api/series.php`) continuam funcionando para o painel administrativo. Para o aplicativo, use os novos endpoints filtrados:

- `api/filmes.php` → `api/filmes_filtrado.php`
- `api/series.php` → `api/series_filtrado.php`

## Segurança

- Sempre valide o cliente antes de retornar conteúdo
- Use HTTPS em produção
- Implemente rate limiting se necessário
- Considere implementar tokens de autenticação para maior segurança

