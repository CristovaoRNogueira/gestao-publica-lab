# Armadilhas / O Que NÃO Fazer

Este documento serve como a principal barreira contra erros arquiteturais fatais e regressões críticas. A aderência a estas proibições deve ser absoluta, valendo tanto para Humanos quanto para Agentes de IA.

## Proibições de Segurança & Isolamento
1. **NÃO USE** o ID do tenant (ou nome do tenant) oriundo da requisição (`POST`, `PUT`) para ditar inserções em banco, caso este deva herdar a Organização. **Sempre** extraia o Tenant do `TenantContext`.
2. **NÃO DESATIVE** o `OrganizationScope` no model (usando `withoutGlobalScopes`) indiscriminadamente em Controladores/Serviços. Use-o com extrema parcimônia.
3. **NÃO DUPLIQUE** as tabelas do `User` ou recrie as validações base de e-mail. A entidade de usuário é **global**. O vínculo do tenant se dá sempre pelo `Membership`.

## Proibições Administrativas (Platform vs Tenant)
4. **NÃO CONCEDA** permissão a um usuário local (Tenant Admin) para acessar as áreas da Platform (`/platform`). As permissões de SaaS e da Organização não se sobrepõem e os contextos são independentes.
5. **NÃO TORNE O SLUG EDITÁVEL**. O `slug` garante estabilidade nos roteamentos e identidade primária. Editá-lo quebraria URLs e históricos.
6. **NÃO PERMITA** a configuração global da Logo/Timezone através do Platform. Essas propriedades pertencem à gestão exclusiva do Tenant e seu painel local (`/settings/organization`).
7. **NÃO CRIE** fluxos secundários de "Novo Tenant" através da interface do Platform que ignorem o processo consolidado de Onboarding/Convite.

## Proibições de Regras de Negócio e UX
8. **NÃO QUEBRE O MODELO "DIA → INTERVALOS"** da agenda. Ações/Processos devem ser instanciadas em dias específicos com seus intervalos (`start_at` e `end_at`). Ignorar isso gera desordem temporal e conflitos visuais no FullCalendar.
9. **NÃO COLOQUE A AUTORIZAÇÃO APENAS NO FRONTEND**. Inertia (React) injeta o objeto de `auth.user.capabilities` para guiar a renderização visual de botões e atalhos, e não para impor barreiras intransponíveis. Todos os checks rígidos dependem do `backend` (Policies/Gates).
10. **NÃO REESCREVA** fluxos inteiros ou UI states vazios/existentes (como botões e listas paginadas). Procure reutilizar os componentes React padronizados da base.
