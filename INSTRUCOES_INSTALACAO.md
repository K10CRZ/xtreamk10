# Instruções de Instalação - Solução de Filtragem por Pacote

## Visão Geral

Esta solução corrige o problema onde o aplicativo mostrava todos os conteúdos para todos os clientes, independente do pacote contratado. Agora cada cliente verá apenas o conteúdo das categorias incluídas no seu pacote.

## Arquivos da Solução

### Novos Arquivos (Adicionar ao servidor)

1. **`api/controles/filtros.php`** - Funções auxiliares para filtragem
2. **`api/filmes_filtrado.php`** - Endpoint de filmes com filtragem
3. **`api/series_filtrado.php`** - Endpoint de séries com filtragem
4. **`api/controles/filmes_filtrado.php`** - Controle de filmes filtrados
5. **`api/controles/series_filtrado.php`** - Controle de séries filtradas

### Arquivos Existentes (Manter inalterados)

- `api/filmes.php` - Mantido para compatibilidade com o painel
- `api/series.php` - Mantido para compatibilidade com o painel
- Todos os outros arquivos do sistema permanecem inalterados

## Passo a Passo da Instalação

### 1. Backup dos Arquivos Existentes

```bash
# Faça backup dos arquivos importantes
cp -r api/ api_backup_$(date +%Y%m%d_%H%M%S)/
```

### 2. Upload dos Novos Arquivos

Faça upload dos seguintes arquivos para o servidor:

```
api/
├── controles/
│   ├── filtros.php                 (NOVO)
│   ├── filmes_filtrado.php         (NOVO)
│   └── series_filtrado.php         (NOVO)
├── filmes_filtrado.php             (NOVO)
└── series_filtrado.php             (NOVO)
```

### 3. Configuração de Permissões

```bash
# Defina as permissões corretas
chmod 644 api/controles/filtros.php
chmod 644 api/controles/filmes_filtrado.php
chmod 644 api/controles/series_filtrado.php
chmod 644 api/filmes_filtrado.php
chmod 644 api/series_filtrado.php
```

### 4. Verificação da Estrutura do Banco

Certifique-se de que as seguintes tabelas existem e estão populadas:

```sql
-- Verificar se as tabelas existem
SHOW TABLES LIKE 'clientes';
SHOW TABLES LIKE 'pacotes';
SHOW TABLES LIKE 'pacote_categorias';
SHOW TABLES LIKE 'categoria';
SHOW TABLES LIKE 'streams';
SHOW TABLES LIKE 'series';

-- Verificar se há dados nas tabelas de relacionamento
SELECT COUNT(*) FROM pacote_categorias;
SELECT * FROM pacote_categorias LIMIT 5;
```

### 5. Teste da Instalação

Execute um teste simples para verificar se a API está funcionando:

```bash
# Teste básico (substitua pelos dados reais)
curl -X POST http://seudominio.com/api/filmes_filtrado.php \
  -d "listar_categorias_cliente=1&usuario=cliente_teste"
```

## Atualização do Aplicativo

### Para Aplicativos Existentes

1. **Altere as URLs dos endpoints:**
   - `api/filmes.php` → `api/filmes_filtrado.php`
   - `api/series.php` → `api/series_filtrado.php`

2. **Atualize as chamadas da API:**
   - Adicione o parâmetro `usuario` ou `cliente_id` em todas as requisições
   - Use os novos endpoints específicos (veja documentação completa)

### Exemplo de Migração

**Antes:**
```javascript
fetch('api/filmes.php', {
    method: 'POST',
    body: 'listar_filmes=1'
})
```

**Depois:**
```javascript
fetch('api/filmes_filtrado.php', {
    method: 'POST',
    body: 'listar_filmes_cliente=1&usuario=cliente123'
})
```

## Novos Endpoints Disponíveis

### Filmes Filtrados

- `listar_filmes_cliente` - Lista todos os filmes permitidos
- `listar_filmes_por_categoria` - Lista filmes de uma categoria específica
- `listar_categorias_cliente` - Lista categorias permitidas

### Séries Filtradas

- `listar_series_cliente` - Lista todas as séries permitidas
- `listar_series_por_categoria` - Lista séries de uma categoria específica
- `listar_episodios_serie` - Lista episódios com verificação de acesso

## Verificação de Funcionamento

### 1. Teste Manual

1. Acesse o painel administrativo
2. Crie dois clientes com pacotes diferentes
3. Teste as chamadas da API para cada cliente
4. Verifique se cada um vê apenas o conteúdo do seu pacote

### 2. Teste Automatizado

Execute o script de teste incluído:

```bash
php teste_api.php
```

### 3. Logs de Erro

Monitore os logs do servidor para identificar possíveis problemas:

```bash
tail -f /var/log/apache2/error.log
# ou
tail -f /var/log/nginx/error.log
```

## Solução de Problemas

### Problema: "Função não encontrada"

**Causa:** Arquivo `filtros.php` não foi carregado corretamente.

**Solução:**
1. Verifique se o arquivo existe em `api/controles/filtros.php`
2. Verifique as permissões do arquivo
3. Certifique-se de que o `require_once` está correto

### Problema: "Nenhuma categoria permitida"

**Causa:** Cliente não tem pacote associado ou pacote não tem categorias.

**Solução:**
1. Verifique se o cliente tem `pacote_id` definido na tabela `clientes`
2. Verifique se existem registros na tabela `pacote_categorias`
3. Execute: `SELECT * FROM pacote_categorias WHERE pacote_id = X`

### Problema: "Erro de conexão com banco"

**Causa:** Configuração de banco incorreta.

**Solução:**
1. Verifique as credenciais em `api/controles/db.php`
2. Teste a conexão manualmente
3. Verifique se o servidor MySQL está rodando

## Rollback (Se Necessário)

Se houver problemas, você pode fazer rollback facilmente:

1. **Remova os novos arquivos:**
```bash
rm api/controles/filtros.php
rm api/controles/filmes_filtrado.php
rm api/controles/series_filtrado.php
rm api/filmes_filtrado.php
rm api/series_filtrado.php
```

2. **Restaure o aplicativo para usar os endpoints originais:**
   - `api/filmes_filtrado.php` → `api/filmes.php`
   - `api/series_filtrado.php` → `api/series.php`

## Suporte

Se encontrar problemas durante a instalação:

1. Verifique os logs de erro do servidor
2. Execute o script de teste para identificar o problema
3. Consulte a documentação completa da API
4. Verifique se todas as dependências estão instaladas

## Próximos Passos Recomendados

1. **Implementar autenticação por token** para maior segurança
2. **Adicionar cache** para melhorar performance
3. **Implementar rate limiting** para prevenir abuso
4. **Monitorar logs** para identificar padrões de uso
5. **Criar testes automatizados** para validação contínua

## Conclusão

Esta solução resolve completamente o problema original, mantendo compatibilidade com o sistema existente e fornecendo uma base sólida para futuras melhorias.

