# Architectural Decisions (ADR)

Este documento registra as decisões essenciais tomadas na fundação da arquitetura e as razões por trás delas.

## 1. User é Global, Membership é a Bússola (Tenant)
**Decisão:** Usuários são entidades globais únicas, e o vínculo com os múltiplos Tenants é definido pela tabela `Membership`.
**Consequência:** O e-mail e senha são consolidados num único login (Single Sign-On Global). Reduz-se enormemente a duplicação, e o usuário pode migrar entre ambientes caso participe de mais de uma organização.

## 2. A Camada Platform é Inteiramente Isolada (Super Admin SaaS)
**Decisão:** O módulo `Platform` (Administração Global) e `Tenancy` usam lógicas de RBAC (PlatformRoles vs Roles) independentes e roteamentos protegidos via `PlatformContext` e middlewares separados.
**Consequência:** Impede que um "Administrador do Tenant", mesmo o mais elevado, escale seus privilégios até as configurações gerais de SaaS. A equipe técnica (Platform Admin) não tem, automaticamente, acesso local de membro sem ser explicitamente convidada.

## 3. Abordagem Temporal ("DIA → INTERVALOS")
**Decisão:** Em `Operations`, um evento macro não estica um `start_at` na segunda e um `end_at` na quinta. Ao invés disso, uma Ação Macro gera Ocorrências (`ActionOccurrence`) para cada dia, definindo os intervalos daquela fatia específica.
**Consequência:** Simplicidade de agrupamento temporal em views como List e FullCalendar. Facilita muito lidar com a alocação de participantes por janela, sem lidar com cálculos densos de timezone e overlaps de semana.

## 4. O Slug do Tenant e Suas Propriedades Editáveis (Settings)
**Decisão:** O `slug` local serve como âncora fixa. Nome, Timezone e Logo (`logo_path` via filesystem public isolado) podem ser moldados pelo local Admin, mas a Platform só pode forçar redefinição do Nome do Tenant e seu status (ativo/inativo).
**Consequência:** Garante autonomia local de identidade do cliente (branding/timezone) com segurança (slug indexável inalterável), enquanto o provedor do SaaS retém apenas controles críticos.

## 5. Docker Local como Regra Ouro (Ambiente Canônico)
**Decisão:** O desenvolvimento da aplicação é feito integralmente no ambiente orquestrado via `Docker / docker-compose`. Tudo depende do container `workspace`. Nenhum recurso extra de host (como Redis nativo ou npm) é obrigatório.
**Consequência:** Diminui a fricção de entrada e onboarding, unifica o setup entre os Engenheiros, Agentes IA e Pipeline, evitando o infame caso "na minha máquina funciona".
