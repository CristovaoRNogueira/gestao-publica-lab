# Current State (Fotografia Arquitetural)

Este documento representa a fotografia arquitetural do projeto no commit `edaf1f2`.

## 1. Stack e Infraestrutura Local
O projeto utiliza um ambiente Docker (`docker compose` com o serviço `workspace`) para garantir isolamento e consistência.
- **Backend:** PHP 8.5, Laravel 13
- **Frontend:** React, TypeScript, Inertia.js, Vite, Tailwind CSS
- **Banco de Dados:** PostgreSQL 18
- **Cache/Filas:** Redis (Valkey)
- **Node.js / Package Manager:** Node 24.19.0 / pnpm 11.21.0
- **E-mail (local):** Mailpit
- **Infraestrutura Local:** Docker (ambiente canônico de desenvolvimento)
- **Estado de Deploy / AWS:** Nenhum recurso AWS implantado atualmente. A infraestrutura roda exclusivamente local em Docker.

## 2. Módulos do Sistema
A arquitetura é um **Modular Monolith**. Os seguintes módulos principais estão implementados em `app/Modules/`:
- **Tenancy:** Gerencia as Organizações (Tenants), Membros, Convites, Unidades Organizacionais e RBAC interno.
- **Operations:** Gerencia Processos e Ações (`Action`, `ActionOccurrence`, `Process`), com suporte à regra central "DIA → INTERVALOS" para a agenda.
- **Platform:** Gerencia a Administração SaaS global (usuários globais, visão geral de tenants) com isolamento rigoroso de permissões (`PlatformContext`).

## 3. Tenancy e Isolamento
- **Multi-tenancy Rigoroso:** O sistema é fortemente isolado por Tenant.
- **TenantContext:** Resolve e protege a organização ativa, injetando o contexto no container de DI e aplicando o `OrganizationScope` nas queries globais.
- A seleção de Tenant ocorre de forma explícita na UI. Acesso a rotas `tenant-scoped` valida rigorosamente se o usuário é um membro ativo.

## 4. Autorização (RBAC)
- A autorização no Tenant utiliza `Role`, `Permission`, `Policy` e `capabilities` (via Inertia para o Frontend).
- O RBAC no Backend é a autoridade final. O Frontend apenas controla a visibilidade (ex: botões, menus).

## 5. Platform (Administração SaaS)
- **Isolamento da Platform:** `PlatformContext` e `PlatformRole` são estritamente separados do contexto Tenant.
- Administradores do Tenant não podem acessar a Platform. Administradores da Platform não ganham acesso automático aos Tenants.
- A Platform permite gerenciar/pesquisar usuários e tenants globais. A Platform pode alterar **apenas** o nome do Tenant (não edita slug, timezone ou logo).

## 6. Operações (Actions & Processes)
- Estrutura baseada em ocorrências de ações vinculadas a dias e intervalos específicos, evitando abstrações como eventos multi-dia artificiais.
- UI com visões em Kanban, Lista, e Calendário (FullCalendar).
- Agrupamento organizacional e filtros.

## 7. Configurações da Organização (Tenant Administration)
- O Tenant gerencia seu Nome, Timezone e Logo.
- Slug não é editável para garantir integridade.
- A identidade visual (Logo) fica em `storage/app/public/tenants/{id}/logo/`, pertencendo exclusivamente ao Tenant. Atualmente é utilizada no branding autenticado interno, possuindo um fallback visual ("Gestão Pública Lab"). Usos adicionais (como áreas puramente públicas) poderão ser avaliados futuramente.

## 8. Testes e Qualidade
- Suíte de testes abrangente cobrindo segurança, RBAC, Platform, Tenancy, isolamento e operações.
- A estratégia de testes e a quantidade total de asserções/testes devem ser obtidas executando a suíte atual (`php artisan test`). A baseline atual conta com ampla cobertura de testes Feature e Unit, mas sem quantidade fixa inventada.
- Quality gates integrados via `tsc`, `php artisan test` e `vite build`.

---
*Fotografia tirada a partir do baseline da main, confirmando a estabilidade da Fase 5 e fases anteriores.*
