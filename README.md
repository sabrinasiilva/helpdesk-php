# Helpdesk

Sistema simples de chamados de suporte em PHP e MySQL. A pessoa abre um chamado, um técnico assume, conversa pelo histórico e muda o status até resolver.

Fiz este projeto para praticar PHP sem framework: conexão com PDO, sessões, controle de acesso e consultas SQL com filtros e agregações.

## Funcionalidades

- Cadastro e login com senha criptografada (`password_hash`).
- Dois perfis:
  - **usuário**: abre chamados e vê só os próprios;
  - **técnico**: vê todos, assume chamados e muda o status.
- Chamado com categoria, prioridade e status (aberto → em andamento → resolvido).
- Histórico de cada chamado com comentários e registros automáticos ("Carla assumiu o chamado", "Status alterado de X para Y").
- O solicitante pode reabrir um chamado resolvido.
- Lista com busca e filtros por status, prioridade e "só os meus".
- Painel do técnico com total por status e tempo médio até a resolução.

## Tecnologias

- PHP 8.1+ (sem framework e sem Composer)
- MySQL ou MariaDB
- HTML e CSS puros

## Segurança

- **SQL injection:** todas as consultas usam prepared statements com PDO. Até os filtros da lista são montados com `?` e os valores vão separados.
- **XSS:** todo texto que vem do usuário passa por `htmlspecialchars` antes de aparecer na tela.
- **CSRF:** todo formulário POST leva um token da sessão, conferido com `hash_equals`.
- **Sessão:** o id da sessão é renovado no login e o cookie é `HttpOnly`.
- **Acesso:** um usuário comum que tenta abrir o chamado de outra pessoa pela URL recebe "chamado não encontrado".
- **Transações:** mudar o status e registrar isso no histórico acontecem juntos, ou nenhum dos dois acontece.

## Como rodar

Pré-requisitos: PHP 8.1+ e MySQL. O jeito mais fácil no Windows é o [XAMPP](https://www.apachefriends.org/).

1. Crie o banco e as tabelas:

   ```bash
   mysql -u root < database/schema.sql
   ```

   Pelo phpMyAdmin também funciona: **Importar** → `database/schema.sql`.

2. Popule com dados de exemplo:

   ```bash
   php database/seed.php
   ```

3. Suba o servidor:

   ```bash
   php -S localhost:8000 -t public
   ```

4. Abra http://localhost:8000/login.php

O banco padrão é `root` sem senha em `127.0.0.1`, como no XAMPP. Para mudar, defina as variáveis `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS` ou edite `config/config.php`.

### Contas de teste

| Perfil  | E-mail                   | Senha      |
|---------|--------------------------|------------|
| Técnico | `tecnico@helpdesk.local` | tecnico123 |
| Usuária | `ana@helpdesk.local`     | usuario123 |
| Usuário | `bruno@helpdesk.local`   | usuario123 |

## Estrutura

```
config/config.php        conexão com o banco
database/schema.sql      tabelas
database/seed.php        dados de exemplo
src/bootstrap.php        sessão e includes
src/db.php               conexão PDO
src/auth.php             login, logout e perfis
src/helpers.php          escape, CSRF, mensagens e constantes
src/views/               cabeçalho e rodapé
public/                  páginas (a única pasta exposta pelo servidor)
```

Só a pasta `public/` fica acessível pelo navegador. Configuração e código ficam fora dela.

## Banco de dados

```
usuarios (id, nome, email, senha_hash, perfil)
chamados (id, titulo, descricao, categoria, prioridade, status,
          solicitante_id → usuarios, tecnico_id → usuarios,
          criado_em, atualizado_em, resolvido_em)
comentarios (id, chamado_id → chamados, autor_id → usuarios, texto, tipo, criado_em)
```

Uma consulta que vale olhar é o resumo do painel do técnico, em `public/index.php`. Ela usa `SUM` com condição para contar cada status numa passada só e `TIMESTAMPDIFF` para calcular o tempo médio até resolver.

## Próximos passos

- Anexar arquivos (print do erro) no chamado.
- Paginação na lista.
- Testes automatizados com PHPUnit.
