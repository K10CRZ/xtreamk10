# Análise do Problema - Sistema de Filtragem de Conteúdo

## Problema Identificado

O sistema de painel permite criar clientes e associá-los a pacotes que contêm categorias específicas. No entanto, quando o aplicativo acessa os dados do cliente, ele mostra todos os conteúdos em vez de apenas as categorias permitidas pelo pacote.

## Estrutura do Sistema

### Tabelas Principais
1. **clientes** - Contém informações dos clientes, incluindo `pacote_id`
2. **pacotes** - Define os pacotes disponíveis
3. **pacote_categorias** - Relaciona pacotes com categorias (tabela de junção)
4. **categoria** - Define as categorias de conteúdo
5. **streams** - Contém os filmes, com `category_id`
6. **series** - Contém as séries, com `category_id`

### Relacionamentos
- Cliente → Pacote (via `pacote_id`)
- Pacote → Categorias (via `pacote_categorias`)
- Conteúdo (filmes/séries) → Categoria (via `category_id`)

## Problema na Implementação

### Arquivos Analisados

1. **api/filmes.php** e **api/controles/filmes.php**
   - As consultas retornam TODOS os filmes sem filtrar por pacote do cliente
   - Não há verificação do `pacote_id` do cliente nas consultas

2. **api/series.php** e **api/controles/series.php**
   - As consultas retornam TODAS as séries sem filtrar por pacote do cliente
   - Não há verificação do `pacote_id` do cliente nas consultas

3. **api/clientes.php** e **api/controles/clientes.php**
   - O sistema gerencia corretamente a atribuição de `pacote_id` aos clientes

4. **api/pacotes.php**
   - O sistema gerencia corretamente a associação de categorias aos pacotes

## Causa Raiz

O problema está na **ausência de filtragem** nos endpoints que retornam conteúdo para o aplicativo. Os arquivos `filmes.php` e `series.php` não implementam nenhuma lógica para:

1. Identificar qual cliente está fazendo a requisição
2. Buscar o `pacote_id` do cliente
3. Buscar as categorias permitidas para esse pacote
4. Filtrar o conteúdo apenas para essas categorias

## Solução Necessária

É preciso implementar uma lógica de filtragem que:

1. **Identifique o cliente** através de autenticação (token, sessão, etc.)
2. **Busque o pacote do cliente** na tabela `clientes`
3. **Busque as categorias do pacote** na tabela `pacote_categorias`
4. **Filtre o conteúdo** para mostrar apenas filmes/séries das categorias permitidas

## Arquivos que Precisam ser Modificados

1. **api/filmes.php** - Adicionar parâmetro de cliente e lógica de filtragem
2. **api/series.php** - Adicionar parâmetro de cliente e lógica de filtragem
3. **api/controles/filmes.php** - Implementar função de filtragem por pacote
4. **api/controles/series.php** - Implementar função de filtragem por pacote

## Próximos Passos

1. Criar funções auxiliares para buscar categorias permitidas por cliente
2. Modificar as consultas de filmes e séries para incluir filtragem
3. Implementar autenticação/identificação do cliente nas requisições
4. Testar a solução com diferentes clientes e pacotes

