# RBAC e Autorização (Tenant)

O sistema de gestão de permissões é baseado em perfis (Roles) e privilégios específicos (Permissions).

## 1. Roles & Permissions (Backend vs Frontend)

O backend do Laravel é a autoridade máxima e o único fiador da segurança do sistema. Todas as validações ocorrem no nível de rotas, middlewares ou `Policies`.

O frontend Inertia/React recebe o pacote de autorizações através de uma prop injetada chamada `capabilities`. As capabilities são tratadas exclusivamente para ocultar ou mostrar opções na interface visual e **nunca** para impor bloqueios de segurança.

## 2. Estrutura
- **Roles (Perfis):** Perfis customizáveis vinculados a um `Tenant` (ou globais de sistema base). Um Membership pode possuir uma ou mais Roles ativas em um Tenant.
- **Permissions:** Permissões de granulação fina (`PermissionSlug`, ex: `actions.create`, `memberships.roles.manage`).
- **Gate / Policies:** Laravel resolve automaticamente o `TenantContext` e verifica o Membership ativo contra a policy solicitada.

## 3. O que NÃO FAZER
- Jamais duplicar ou espelhar a estrutura de Roles e Permissions no Platform. O PlatformContext possui sua própria stack de `PlatformRole` e `PlatformPermission`.
- Não implementar lógica de autorização baseada em nome de Role (ex: `if role == 'Admin'`), mas sim usando a permissão fina (`if can('actions.manage')`).
