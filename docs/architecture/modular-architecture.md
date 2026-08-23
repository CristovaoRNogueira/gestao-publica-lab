# Arquitetura Modular

O projeto segue uma estrutura de Monólito Modular, abandonando a abordagem de pastas padrão do Laravel em prol de contextos ricos de negócio isolados sob `app/Modules`.

## Módulos Existentes

### 1. `Tenancy`
- **Responsabilidade:** Controle de Organizações (Tenants), Associações de Usuários (Memberships), Convites (Invitations), Perfis (Roles, Permissions) e Unidades Organizacionais (Organization Units).
- **Relação Externa:** O Tenancy é o módulo base. Módulos subjacentes dependem do contexto dele (ex: todo registro de `Operations` pertence a um `Tenant`).

### 2. `Operations`
- **Responsabilidade:** O núcleo do Gestão Pública Lab.
- Gerencia `Processes` e `Actions`.
- Contém a regra de calendário e agendas, estruturando ações, ocorrências (Occurrences), dias, participantes, prioridades e históricos de movimentações.

### 3. `Platform`
- **Responsabilidade:** A camada de "Super Administração" do SaaS, permitindo à equipe do Gestão Pública Lab governar os tenants globalmente e administrar a plataforma em si (PlatformAdmin).
- **Isolamento:** Extremamente isolado do `Tenancy` via `PlatformContext`. Nenhuma role do Tenant pode acessar a Platform, e um admin do Platform não acessa dados arbitrários do Tenant sem Membership válido.
