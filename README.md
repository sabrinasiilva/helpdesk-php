# Helpdesk

Sistema de chamados de suporte em PHP e MySQL. O usuário abre um chamado, um técnico assume, os dois conversam pelo histórico e o técnico muda o status até resolver.

Fiz sem framework para praticar PHP puro: PDO, sessões, controle de acesso e consultas SQL com filtros e agregações.

**No ar:** https://sabrinasiilva.alwaysdata.net

Para testar como técnico, entre com `tecnico@helpdesk.local` / `tecnico123`. Como usuário, crie uma conta ou use `ana@helpdesk.local` / `usuario123`.

![Lista de chamados vista pelo técnico](docs/lista.png)

## Funcionalidades

- Cadastro e login
- Dois perfis: **usuário** (abre e acompanha os próprios chamados) e **técnico** (vê todos, assume e muda o status)
- Chamados com categoria, prioridade e status (aberto, em andamento, resolvido)
- Histórico com comentários e registro automático de cada mudança
- Reabertura de chamado resolvido pelo solicitante
- Busca e filtros por status, prioridade e "só os meus"
- Resumo para o técnico com total por status e tempo médio de resolução

Também tem senhas com `password_hash`, prepared statements em todas as consultas, token CSRF nos formulários e transação ao mudar status e gravar o histórico.

## Tecnologias

PHP 8.1+, MySQL/MariaDB, HTML e CSS.

## Como rodar

```bash
mysql -u root -e "CREATE DATABASE helpdesk CHARACTER SET utf8mb4"
mysql -u root helpdesk < database/schema.sql
php database/seed.php
php -S localhost:8000 -t public
```

Depois é só abrir http://localhost:8000. O seed cria usuários e chamados de exemplo e mostra os logins no terminal.

A conexão padrão é `root` sem senha em `127.0.0.1`, como no XAMPP. Para mudar, use as variáveis `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`, ou crie um `config/config.local.php` no mesmo formato do `config.php` (ele fica fora do git).

## Estrutura

```
config/      conexão com o banco
database/    schema e dados de exemplo
src/         sessão, login, funções auxiliares e layout
public/      páginas (única pasta exposta pelo servidor)
```

## Próximos passos

- Anexos nos chamados
- Paginação
- Testes com PHPUnit
