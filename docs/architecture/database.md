# Banco de Dados

O modelo relacional do projeto concentra os relacionamentos centrais nas entidades: `User`, `Tenant` e `OrganizationUnit`.

## 1. Entidades Centrais (Mapa Lógico)
```text
User
  |
  +-- Membership (Status, User, Tenant)
        |
        +-- Role (Tenant, Membership_Role_Pivot)
              |
              +-- Permission (Role_Permission_Pivot)

Tenant
  |
  +-- OrganizationUnit (Parent, Name, Tenant)
  |     |
  |     +-- UnitManager (User)
  |
  +-- Process (Tenant, OrganizationUnit)
  |     |
  |     +-- Action (Tenant, Process)
  |           |
  |           +-- ActionOccurrence (Action, Date, Timestamps)
```

## 2. Chaves Estrangeiras (Constraints)
- O UUID global (`tenant_id`) deve existir em toda entidade sensível pertencente a uma organização.
- O campo `is_active` (boolean) é comum em entidades raiz para possibilitar desativações limpas sem _hard delete_.

## 3. Migrations
O projeto evita migrations isoladas repetitivas e foca em uma estruturação clara baseada em diretórios por módulo (quando aplicável). Evite criar novas migrations a não ser que uma fase exija obrigatoriamente um refinamento do schema ou a construção de uma nova feature core validada em planejamento.
