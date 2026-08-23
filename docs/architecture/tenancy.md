# Tenancy Architecture

## 1. O Fluxo de Tenancy
O sistema Gestão Pública Lab adota um esquema de banco de dados único com isolamento de Tenant no nível do software, gerenciado pelo `TenantContext`.

```mermaid
graph TD
    U[User] -->|Possui| M[Membership]
    M -->|Pertence a| T[Tenant]
    T -->|Injeta no| TC[TenantContext]
    TC -->|Aplica Escopo| O[OrganizationScope]
```

## 2. Componentes Críticos
- **User:** Identidade Global. O usuário se autentica na plataforma.
- **Tenant:** A entidade da Organização (prefeitura, agência, etc.).
- **Membership:** A relação `N:M` (comumente tratada como um pivô rico). Determina qual permissão o usuário tem em qual Tenant (ativo, inativo, pendente).
- **TenantContext:** Um singleton ou serviço instanciado a cada request HTTP (tenant-scoped) que guarda o Tenant ativo daquela sessão.
- **OrganizationScope:** Trait/Global Scope aplicado em queries Eloquent para forçar cláusulas `WHERE tenant_id = X` e impedir dados cruzados.

## 3. Seleção de Tenant
O usuário, após o login, é redirecionado para uma tela para escolher em qual Tenant deseja entrar (se possuir múltiplos memberships aprovados e ativos). Apenas após essa seleção, o `tenant_id` é registrado em sessão de maneira protegida, e o middleware de Tenancy é superado.

## 4. O que NÃO FAZER (Armadilhas)
- Nunca confie no `tenant_id` enviado via payload `POST/PUT` livremente pelo usuário. Sempre deduza do `TenantContext`.
- Nunca remova o `OrganizationScope` (ex: `withoutGlobalScopes`) sem extrema justificativa.
- Não duplique a tabela de Usuários por tenant. O User é global.
