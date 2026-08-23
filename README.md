# Gestão Pública Lab

Sistema de Gestão Pública desenvolvido sob a arquitetura de Modular Monolith e Multi-tenancy, focado na gestão de organizações governamentales/públicas.

## Estado Atual do MVP

As seguintes funcionalidades já estão implementadas e homologadas:
- ✅ Multi-tenancy (isolamento de dados por Tenant)
- ✅ Membro (RBAC, Scopes)
- ✅ Gerenciador
- ✅ Super Admin
- ✅ Actions (Ações/Atividades)
- ✅ Processes
- ✅ Dashboard (Visões operacionais, gerenciais e organizacionais)
- ✅ Calendar
- ✅ Agenda (Regra Dia → Intervalos)
- ✅ Múltiplos dias & Múltiplos intervalos
- ✅ Kanban & Lista
- ✅ Attachments (com image preview)
- ✅ Process link
- ✅ Timezone (UTC back-end → Tenant Timezone front-end)
- ✅ Prazo Final (DATE ONLY)
- ✅ Responsividade inicial (UI compacta, dashboard mobile-first)

Este é o repositório oficial de desenvolvimento do produto Gestão Pública Lab.

## Documentação Oficial (Base de Conhecimento)
O detalhamento completo sobre a stack, arquitetura e fluxo de trabalho está concentrado no diretório de documentação. Comece sua leitura pelos links essenciais abaixo:
- **[Índice Completo de Documentação](docs/README.md)**
- [Visão Arquitetural](docs/architecture/overview.md)
- [Setup de Desenvolvimento](docs/development/getting-started.md)
- [Governança e Política para Agentes IA](AGENTS.md)
- [AWS Readiness e Deploy](docs/deployment/aws-readiness.md)

## Regras de Convivência (IA e Desenvolvedores)

O desenvolvimento deste software conta com suporte a inteligências artificiais autônomas (Agentes/Copilotos). Todo participante do processo (seja orgânico ou IA) **deve** obrigatoriamente acatar as diretrizes estipuladas no arquivo principal `AGENTS.md` e na documentação anexa na pasta `docs/agents/`..

## Como Rodar o Projeto (Ambiente Canônico)

O Docker Compose é o ambiente canônico de desenvolvimento. PHP, Node, pnpm e PostgreSQL rodam dentro do container `workspace`.

### Subir os containers:
```sh
docker compose up -d
```

### Instalar dependências:
```sh
docker compose exec workspace composer install
docker compose exec workspace pnpm install
```

### Rodar Migrations e Seeders:
```sh
docker compose exec workspace php artisan migrate:fresh --seed
```

### Rodar o Frontend em modo Dev (ou build):
```sh
docker compose exec workspace pnpm run dev
# ou para build:
docker compose exec workspace pnpm run build
```

## Quality Gates e Testes

Antes de concluir qualquer tarefa, valide a implementação com a suíte oficial:

1. **Testes PHPUnit:**
   ```sh
   docker compose exec workspace php artisan test
   ```
2. **Checagem TypeScript:**
   ```sh
   docker compose exec workspace pnpm exec tsc --noEmit
   ```
3. **Build Frontend:**
   ```sh
   docker compose exec workspace pnpm run build
   ```
4. **Verificação de Resíduos:**
   ```sh
   git diff --check
   ```

## Roadmap e Próximos Passos

As próximas frentes de desenvolvimento (pendentes) incluem:
- ⬜ Perfil pessoal
- ⬜ Organização (dados institucionais)
- ⬜ Usuários (criação, edição, desativação)
- ⬜ Membros e Administradores (vinculação a unidades)
- ⬜ Administração de unidades (se incompleta)
- ⬜ Refinamento mobile
- ⬜ CI/CD
- ⬜ AWS

Consulte `docs/development/roadmap.md` para o acompanhamento atualizado das tarefas.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Development environment

Use Docker Compose as the canonical development environment. See
[the development environment guide](docs/development-environment.md) for setup,
Dev Container usage, commands, and volume management. PHP, Composer, Node.js,
pnpm, PostgreSQL, and Valkey are provided by the workspace container.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
