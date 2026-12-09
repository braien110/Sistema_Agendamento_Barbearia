# Sistema de Agendamento para Barbearias

Aplicação web de gestão operacional de barbearias em PHP e MySQL, distinta da proposta SaaS multiempresa do [BarberFlow](https://github.com/braien110/barberflow).

## Módulos
- Agenda e agendamentos.
- Clientes e detalhes de atendimento.
- Colaboradores e serviços.
- Financeiro e movimentações.
- Login, registro, perfil e administração.

## Tecnologias
PHP, MySQL/MariaDB, HTML, CSS e JavaScript.

## Estrutura
- `config/`: conexão, segurança e esquema SQL.
- `backend/`: autenticação.
- `layouts/` e `assets/`: interface.
- Arquivos PHP na raiz: módulos de gestão.

## Instalação local
1. Clone o repositório.
2. Configure PHP com mysqli e MySQL/MariaDB.
3. Crie um banco local e importe `config/database_production.sql`.
4. Crie um arquivo .env local com DB_HOST, DB_USER, DB_PASS e DB_NAME.
5. Sirva a raiz do projeto e acesse index.php.

Não publique o .env nem utilize dados reais em demonstrações.

**Status:** projeto de portfólio. Os módulos foram identificados no código; execução e segurança ainda precisam de validação.
