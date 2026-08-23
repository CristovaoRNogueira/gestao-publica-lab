# AGENTS.md

## Projeto

Repositório oficial de desenvolvimento do Gestão Pública Lab.

A aplicação está em desenvolvimento ativo e não deve ser tratada como
produção, mas toda a base de código deve seguir padrão de produção.

O desenvolvimento é conduzido colaborativamente por agentes de IA,
sob supervisão do responsável pelo projeto.

## Objetivo

Desenvolver o produto Gestão Pública Lab com qualidade de produção.

Como objetivo secundário, o projeto serve de referência para avaliação
comparativa de agentes de desenvolvimento implementando a mesma
especificação técnica.

Os agentes participantes são:

- OpenAI Codex
- Google Antigravity
- Claude
- Modelos Gemini disponibilizados pelo Antigravity

Cada agente deve receber a especificação da tarefa e trabalhar
em uma branch própria.

## Agentes de desenvolvimento

O projeto é desenvolvido colaborativamente pelos seguintes agentes:

- OpenAI Codex
- Google Antigravity
- Claude
- Modelos Gemini disponibilizados pelo Antigravity

Todos são agentes principais de desenvolvimento.
Nenhum agente possui autoridade superior aos demais.

A autoridade do projeto é definida pelo responsável pelo projeto,
por este `AGENTS.md`, pelas decisões arquiteturais registradas em
`docs/architecture/` e pelas especificações técnicas do projeto.

### Regras de convivência entre agentes

- **Regra Explícita:** Nunca confiar apenas no relatório de outro agente. Ler e verificar o código real antes de continuar.

- Todo agente deve ler e seguir integralmente este arquivo (`AGENTS.md`) antes de iniciar qualquer tarefa.
- Nenhum agente pode alterar silenciosamente uma decisão arquitetural.
- Mudanças arquiteturais relevantes devem ser propostas e aprovadas antes da implementação.
- Decisões arquiteturais permanentes devem ser registradas em `docs/architecture/`.
- Agentes diferentes não devem editar simultaneamente o mesmo checkout.
- Cada tarefa deve utilizar uma branch própria, independentemente do agente responsável.
- Commit, push e merge exigem autorização explícita do responsável pelo projeto.
- Docker Compose (`workspace`) continua sendo o ambiente canônico de desenvolvimento.
- `pnpm` continua sendo o package manager oficial para dependências JavaScript/Node.js.

## Regras gerais

- Leia a documentação relevante antes de implementar.
- Não altere arquivos fora do escopo.
- Não adicione dependências sem necessidade.
- Não altere a arquitetura definida sem justificativa.
- Não implemente funcionalidades não solicitadas.
- Código deve ser simples, legível e testável.
- Segurança deve ser tratada no backend.
- Dados de diferentes tenants nunca podem ser misturados.
- Criar testes para comportamentos críticos.
- Executar testes antes de concluir.
- Informar comandos executados.
- Informar testes executados.
- Informar arquivos criados e modificados.
- O agente revisor não deve modificar a implementação durante a revisão,
  salvo autorização explícita.


## Regras de Domínio e Arquitetura

- **Arquitetura:** Modular Monolith (sem microserviços).
- **Multi-tenancy:** O sistema possui isolamento total por Tenant. O TenantContext resolve e protege o tenant ativo. Membros veem suas ações e de sua unidade; Gerenciadores veem o painel da unidade com transversalidade permitida; Super Admins veem a organização inteira.
- **Autorização (RBAC):** Baseada em policies e scopes atrelados ao Tenant e à OrganizationUnit.
- **Timezone:**
  - DATE ONLY (`due_date` / Prazo Final): Salvo e lido como `YYYY-MM-DD` (sem conversão de timezone).
  - DATETIME (`start_at`, `end_at`): Salvo no banco em UTC, processado na API e formatado no Frontend usando o timezone do Tenant (armazenado/informado).
- **Ações e Agenda (Regra Dia → Intervalos):**
  - O modelo mental e estrutural é `Ação -> Dia -> Intervalos`.
  - A UI agrupa os `ActionOccurrences` por data, sem duplicação do dia.
  - O formulário "Adicionar dia" cria o grupo vazio; "Adicionar intervalo" insere um intervalo restrito àquele grupo de data.
  - Não usar data atual como fallback. Não usar 18:00 como fallback. Não usar horários artificiais. Não forçar ocorrências inter-dias (multi-dia) a menos que explicitamente solicitado.

## Quality Gates e Scripts Temporários

- **Testes e Validação:** Antes de concluir uma tarefa, executar a suíte oficial:
  - `docker compose exec workspace php artisan test`
  - `docker compose exec workspace pnpm exec tsc --noEmit`
  - `docker compose exec workspace pnpm run build`
  - `git diff --check`
- **Scripts Temporários:** Não criar e largar no repositório scripts temporários (ex: `patch_*.py`, `query_test.php`). Remover todos eles antes de relatar a conclusão.
- **Commit/Push:** Commit, push e deploy (merge) exigem autorização explícita do responsável pelo projeto.

## Stack do teste

- PHP 8.5
- Laravel 13
- PostgreSQL 18
- Modular Monolith
- Multi-tenancy

## Arquitetura

O projeto deve seguir inicialmente uma arquitetura
Modular Monolith.

Não utilizar microserviços.

Decisões arquiteturais com impacto sobre múltiplos módulos ou
infrastrutura central devem ser documentadas em `docs/architecture/`
antes ou junto da implementação.

## Git

- `main` representa a linha estável do projeto. Desenvolvimento e
  experimentação devem ocorrer em branches de tarefa. Alterações em
  `main` devem ocorrer por Pull Request ou processo explicitamente
  autorizado.
- Cada tarefa deve utilizar uma branch própria, nomeada de acordo com
  a tarefa, independentemente do agente responsável.
- Agentes não devem criar commits automaticamente.
- Agentes não devem fazer push automaticamente.
- Não realizar merge automaticamente.

## Branches

Cada tarefa deve utilizar uma branch própria, nomeada de acordo com
a tarefa, independentemente do agente responsável.

Não existem branches permanentes por agente.

## Critério de qualidade

O objetivo não é produzir a maior quantidade de código.

O objetivo é produzir a solução mais:

1. correta;
2. segura;
3. simples;
4. testável;
5. manutenível;
6. aderente à especificação.

## Regra fundamental

Quando uma decisão arquitetural não estiver especificada,
não criar uma solução complexa por iniciativa própria.

Preferir a solução mais simples que satisfaça os requisitos.

Se uma decisão importante não puder ser tomada com segurança,
interromper a implementação e solicitar orientação.

## Regra de Preservação de Funcionalidades Existentes

> NÃO RECRIAR O QUE JÁ EXISTE.

Antes de alterar qualquer funcionalidade, o agente DEVE:

1. auditar a implementação real existente;
2. localizar rotas, controllers, models, policies, componentes e testes;
3. determinar se a funcionalidade está:
   - completa;
   - parcial;
   - com bug;
   - com problema de UX;
   - inexistente;
4. reutilizar o que já funciona;
5. alterar somente o necessário.

### Matriz Obrigatória

| Situação | Ação |
|---|---|
| Existente e funcionando | NÃO ALTERAR |
| Existente com bug comprovado | Corrigir somente o bug |
| Existente com problema de UX | Refinar sem reconstruir |
| Parcialmente implementada | Completar apenas a lacuna |
| Inexistente | Implementar |
| Estado incerto | Investigar antes de alterar |

### Proibições

Agentes não devem:

- reescrever módulos funcionais sem necessidade;
- substituir controllers/models/componentes por preferência pessoal;
- criar segunda implementação da mesma funcionalidade;
- criar arquitetura paralela;
- duplicar regras de negócio;
- duplicar RBAC;
- duplicar tenancy;
- duplicar utilitários existentes;
- alterar comportamento homologado sem evidência de problema.

### Regra de Continuidade entre Agentes

"Nunca confiar apenas no relatório de outro agente."

Relatórios, walkthroughs, commits e documentação anterior são CONTEXTO,
não prova do estado atual.

O agente deve verificar o código real antes de continuar uma implementação.

### Perguntas Obrigatórias Antes de Alterar

O agente deve verificar:

"Isso já existe?"

Se SIM:

"Por que preciso alterar?"

Se a resposta for apenas preferência arquitetural, estética ou gosto do
agente:

NÃO ALTERAR.

### Relatório Obrigatório

Antes de finalizar qualquer tarefa futura, o agente deve ser capaz de
informar:

- o que já existia;
- o que foi reutilizado;
- o que foi alterado;
- por que era necessário;
- o que deliberadamente NÃO foi alterado.


## Ambiente de desenvolvimento

O projeto utiliza:

- Node.js 24.19.0
- pnpm 11.21.0

O arquivo `.node-version` define a versão oficial do Node.js.

Antes de executar comandos relacionados ao frontend:

1. Verifique a versão do Node com `node -v`.
2. Verifique a versão do pnpm com `pnpm --version`.
3. Se o ambiente estiver utilizando outra versão, não altere ou instale versões automaticamente.
4. Não instalar Node, npm, pnpm ou gerenciadores de versões globalmente.
5. Não modificar `.node-version` sem autorização.

Package manager oficial:

`pnpm`

Nunca usar `npm install` para instalar dependências do projeto quando uma operação equivalente com `pnpm` existir.

## Ambiente canônico

Docker Compose é o ambiente canônico de desenvolvimento. Ferramentas do projeto
devem ser executadas no serviço `workspace`; não depender de PHP, Composer,
Node.js, pnpm, PostgreSQL ou Valkey instalados no host.

Comandos típicos:

```sh
docker compose exec workspace php artisan test
docker compose exec workspace composer install
docker compose exec workspace pnpm --version
```
