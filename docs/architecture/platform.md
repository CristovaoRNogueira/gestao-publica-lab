# Administração SaaS (Platform)

O módulo Platform isola totalmente a "Super Administração" do ecossistema Gestão Pública Lab em relação à administração de uma organização específica (Tenant).

## 1. Estrutura Base
- **PlatformContext:** Serviço de contexto de singleton que valida e expõe se o usuário ativo tem papel global.
- **Middlewares & Gates:** `platform.tenants.view`, `platform.users.manage` (e demais variações).
- **Entidades Exclusivas:** `PlatformRole`, `PlatformPermission`.

## 2. Visão Global
O Administrador da Platform pode:
- Gerenciar Usuários Globais (Visualização de perfis, ativação/desativação do status de Membership nos Tenants em casos de emergência/suporte, com suporte a busca `like` via string query param).
- Gerenciar Tenants Globais (Renomear e ativar/desativar o tenant).

## 3. O Que A Platform NÃO FAZ
- A Platform **não** pode criar um novo Tenant ignorando o onboarding.
- A Platform **não** pode modificar o `slug` do Tenant, nem gerenciar seu _timezone_ ou _logo_.
- A Platform não interfere na operação local (Actions/Processes/Roles/Units) do Tenant.
- Para agir como membro, o PlatformAdmin precisa que uma conta possua uma _Membership_ explicitamente criada e aceita pelo Tenant em questão.
