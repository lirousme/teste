# Neo4j Schema Configurator

Aplicação em **PHP**, **JavaScript puro**, **Bolt**, **laudis/neo4j-php-client** e **TailwindCSS Dark Mode** para listar e configurar a estrutura atual de um banco Neo4j.

## Requisitos

- PHP 8.1 ou superior
- Composer
- Neo4j disponível em `bolt://neo4j:75351595@localhost:7687`

A conexão padrão pode ser sobrescrita pela variável de ambiente `NEO4J_CONNECTION`.

## Instalação

```bash
composer install
php -S 0.0.0.0:8000 index.php
```

Depois acesse `http://localhost:8000`.

## Estrutura

- `index.php`: controlador principal, roteia a view e expõe a API `/api/schema`.
- `view/configurar_estrutura_do_banco.php`: primeira página com três colunas para Labels, Relationships e Property keys.
- `src/Neo4jSchemaService.php`: serviço PHP responsável pelas operações no Neo4j via Bolt.
- `public/app.js`: JavaScript puro para carregar, criar, renomear e excluir itens sem recarregar a página inteira.

## Observação sobre criação de tokens

Neo4j cria labels, tipos de relacionamento e property keys quando eles são usados. Para permitir a criação pela interface, a aplicação usa nós internos com o label `__SchemaToken__`, que são ocultados da listagem exibida ao usuário.
