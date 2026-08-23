# Calendário e Agrupamento

A visualização temporal do Gestão Pública Lab foi desenvolvida para traduzir a regra estrita de `ActionOccurrences` da API em interfaces de fácil digestão para os gerentes e membros.

## 1. Visualizações Disponíveis
- **Dashboard Central:** O Dashboard apresenta as visões consolidadas do Tenant/OrganizationUnit em blocos de Kanban, Lista de próximos vencimentos (List View) e Calendário unificado.
- **FullCalendar Integration:** O calendário é construído via plugin frontend FullCalendar, puxando os intervalos (`start_at`, `end_at`) de forma síncrona.
- **Agrupamento Local:** As visualizações sempre priorizam organizar os blocos diários de maneira clara. Não se misturam eventos que atravessam meia-noite indiscriminadamente sem a estrutura de _Day_ do Operations.

## 2. Diferenciação Visual
- Cores de eventos no Calendário e tags nos cards Kanban distinguem prioridades e o status da `Action` (Pending, In Progress, Completed).
- Timezone é renderizado localmente no browser usando a conversão gerada a partir das configurações injetadas do Tenant (via `Inertia shared props`).
