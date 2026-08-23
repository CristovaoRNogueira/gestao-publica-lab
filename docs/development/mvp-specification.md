# MVP Specification — Fase 3: Produto Operacional

**Status:** Especificação funcional proposta após auditoria da `main`
**Fonte de verdade:** repositório oficial `CristovaoRNogueira/gestao-publica-lab`
**Referência funcional:** `CristovaoRNogueira/MAPEOS-SistemaSGP`
**Escopo desta especificação:** definir **o que** o MVP operacional deve entregar. Não define a implementação interna.

---

## 1. Objetivo

A Fase 3 transforma a fundação de governança do Gestão Pública Lab em um produto operacional utilizável.

O primeiro MVP deve permitir que usuários autenticados, dentro do contexto de sua Organização, registrem e acompanhem Ações/Atividades, anexem arquivos, iniciem Processos a partir de Ações, acompanhem Processos, tramitem Processos entre Unidades Organizacionais, consultem histórico e utilizem dashboards operacionais.

O MVP deve ser pequeno o suficiente para ser entregue e testado de ponta a ponta, mas já precisa demonstrar o valor principal do sistema: **trabalho operacional governado por Organização, Unidade Organizacional, permissões e escopo**.

---

## 2. Situação da base antes da Fase 3

A base atual já possui:

- arquitetura Modular Monolith;
- multi-tenancy estrutural;
- identidade global de usuário;
- membership N:N entre usuário e Organização;
- `TenantContext` e resolução/validação do tenant;
- seleção do tenant web por sessão;
- RBAC com Roles pertencentes ao Tenant e Permissions globais;
- Policies Laravel;
- `OrganizationUnit` hierárquica;
- `OrganizationScope`;
- separação entre autoridade SaaS e autoridade da Organização.

A `main` já recebeu a implementação da gestão hierárquica de Unidades Organizacionais no PR #36. Portanto, a Fase 3 **não deve recriar nem substituir essa fundação**.

O MVP operacional parte dessa base.

---

## 3. Princípios funcionais

### 3.1 Organização é o limite absoluto

Nenhuma Ação, Processo, Anexo ou evento operacional pode ser acessado fora da Organização definida pelo `TenantContext`.

### 3.2 Visualizar não significa atuar

O MVP separa claramente:

- **Visualizar:** ler e acompanhar um recurso quando autorizado.
- **Atuar:** criar, editar, alterar status, atribuir, concluir ou executar outra operação de negócio.
- **Administrar:** exercer autoridade administrativa sobre recursos e estrutura.

Uma permissão de visualização transversal não concede, por si só, capacidade operacional.

### 3.3 Unidade Organizacional é genérica

A solução funcional não pressupõe Secretaria, Departamento, Diretoria, Setor ou qualquer nomenclatura específica.

O recurso operacional deve apontar para `OrganizationUnit`, independentemente do nome que a Organização utilize.

### 3.4 Escopo continua sendo vertical

A autoridade operacional deve obedecer ao `OrganizationScope` existente:

- própria Unidade: permitida;
- descendentes: permitidas;
- unidade pai: proibida;
- unidade irmã: proibida;
- outra Organização: proibida.

O escopo global continua sendo uma capability explícita e não uma consequência de `organization_unit_id = NULL`.

### 3.5 Ação não depende de Processo

Uma Ação/Atividade é um objeto operacional completo por si só.

Ela pode:

1. existir isoladamente;
2. possuir anexos;
3. ser acompanhada até a conclusão;
4. posteriormente originar um Processo.

---

# 4. Ação / Atividade

## 4.1 Papel no MVP

A Ação/Atividade é o principal objeto de trabalho cotidiano.

Exemplos funcionais:

- executar uma atividade administrativa;
- registrar uma providência;
- acompanhar uma entrega;
- registrar uma ação de uma Unidade;
- reunir documentos comprobatórios;
- posteriormente formalizar a atividade como Processo.

## 4.2 Dados funcionais

A Ação deve suportar inicialmente:

| Campo | Regra funcional |
|---|---|
| Título | obrigatório |
| Descrição | opcional |
| Unidade Organizacional responsável | obrigatória |
| Responsável | usuário responsável pela execução |
| Participantes | zero ou mais usuários |
| Prazo | opcional |
| Prioridade | deve possuir um conjunto pequeno e fechado de valores |
| Status | Aberta, Em andamento ou Concluída |
| Anexos | coleção própria da Ação |
| Processo relacionado | opcional |

O formato exato de identificadores, timestamps e chaves é decisão de implementação e não faz parte desta especificação funcional.

## 4.3 Estados

Estados mínimos:

1. **Aberta**
2. **Em andamento**
3. **Concluída**

Não devem existir outros estados no primeiro MVP.

## 4.4 Operações

O MVP deve permitir:

- criar Ação;
- visualizar Ação;
- editar os dados permitidos;
- atribuir ou alterar responsável quando autorizado;
- adicionar/remover participantes quando autorizado;
- alterar prioridade quando autorizado;
- alterar status;
- definir ou alterar prazo quando autorizado;
- anexar arquivos;
- visualizar anexos;
- iniciar Processo a partir da Ação;
- visualizar o Processo relacionado quando existir.

## 4.5 Conclusão

Uma Ação concluída deve continuar disponível para consulta conforme as regras de visibilidade.

A conclusão não deve apagar dados nem anexos.

---

# 5. Anexos da Ação

## 5.1 Regra

Os anexos pertencentes a uma Ação formam uma coleção própria e independente da coleção documental do Processo.

## 5.2 Dados mínimos

Cada anexo deve permitir identificar:

- arquivo;
- nome original;
- usuário que anexou;
- data e hora;
- Ação relacionada.

## 5.3 Tipos

O MVP deve aceitar os tipos necessários ao uso administrativo comum, incluindo:

- documentos;
- imagens;
- planilhas;
- arquivos comprobatórios;
- outros formatos explicitamente permitidos pela política da aplicação.

Limites exatos de tamanho e lista definitiva de MIME types permanecem como decisão técnica de implementação.

---

# 6. Processo

## 6.1 Regra de origem

Um Processo pode ser iniciado a partir de uma Ação.

A Ação **não é dependência obrigatória para toda criação de Processo**, salvo decisão posterior do produto. O primeiro fluxo demonstrado pelo MVP deve ser, obrigatoriamente, a origem por uma Ação.

## 6.2 Dados funcionais mínimos

O Processo deve possuir:

- número/protocolo;
- Ação de origem;
- assunto;
- descrição;
- interessado;
- Unidade de origem;
- Unidade atual;
- responsável atual;
- status;
- histórico;
- documentos/anexos próprios.

## 6.3 Protocolo

O número/protocolo deve ser gerado pelo sistema e ser identificável de forma única dentro do contexto adotado pelo produto.

O formato visual definitivo do protocolo não é fixado por esta especificação.

## 6.4 Unidade atual

O Processo deve possuir sempre uma Unidade Organizacional atual enquanto estiver operacional.

Essa Unidade representa o destino corrente do Processo e é a base funcional para a tramitação seguinte.

## 6.5 Responsável atual

O Processo deve possuir um responsável atual quando houver uma atribuição individual aplicável.

O responsável atual não substitui a Unidade atual.

---

# 7. Tramitação de Processos

## 7.1 Fluxo

O processo pode circular entre Unidades:

```text
Unidade A
   ↓
Unidade B
   ↓
Unidade C
```

O histórico deve preservar todas as movimentações.

## 7.2 Dados de uma tramitação

Cada movimentação deve registrar:

- usuário que realizou a ação;
- data/hora;
- Unidade de origem;
- Unidade de destino;
- status resultante;
- observação.

## 7.3 Recebimento

A Unidade de destino deve conseguir identificar que recebeu um Processo que lhe foi encaminhado.

O recebimento deve fazer parte do histórico operacional.

## 7.4 Autorização

A tramitação deve ser governada conjuntamente por:

- `Role`;
- `Permission`;
- `OrganizationScope`;
- `Policy`;
- `TenantContext`.

Não deve ser criado um mecanismo paralelo de autorização específico para Processos.

## 7.5 Regra de transversalidade

Visualizar um Processo de outra Unidade não concede automaticamente autorização para:

- editar;
- tramitar;
- alterar status;
- alterar responsável;
- concluir;
- administrar.

---

# 8. Documentos do Processo

O Processo possui sua própria coleção documental, independente dos anexos de Ação.

Cada documento deve ser associado ao Processo e permitir identificar pelo menos:

- arquivo;
- nome;
- usuário que anexou;
- data/hora;
- Processo relacionado.

Não faz parte do primeiro MVP implementar um GED completo.

---

# 9. Histórico

## 9.1 Regra

O histórico é persistente.

Ele deve registrar eventos relevantes do ciclo de vida do objeto.

## 9.2 Eventos mínimos

Para Processos, o MVP deve registrar:

- criação;
- início/origem do Processo;
- tramitação;
- recebimento;
- alteração de status;
- observação relevante;
- conclusão.

Para Ações, o MVP deve registrar pelo menos os eventos necessários para explicar o ciclo de vida, incluindo:

- criação;
- alterações relevantes;
- mudança de status;
- conclusão;
- anexação de arquivo;
- início de Processo.

## 9.3 Contexto

Cada evento deve permitir identificar:

- usuário;
- data/hora;
- tipo/contexto do evento;
- origem e destino quando aplicável;
- observação/dados complementares quando necessários para explicar a operação.

---

# 10. Visibilidade transversal

## 10.1 Regra principal

Usuários podem visualizar Ações e Processos de outras Unidades quando possuírem a permissão de visualização necessária.

## 10.2 Limites

A visualização transversal não altera o escopo de atuação.

Exemplo:

Um usuário da Unidade B pode visualizar um Processo da Unidade A porque possui permissão transversal de consulta, mas não pode, por isso, tramitar, editar, concluir ou atribuir o Processo.

## 10.3 Prioridade de regras

A autorização funcional resulta do cruzamento de:

```text
TenantContext
+
Membership
+
Role / Permission
+
OrganizationScope
+
Policy
```

Nenhuma informação enviada pelo frontend deve substituir essas validações.

---

# 11. Dashboard do usuário

## 11.1 Objetivo

O Dashboard deve permitir ao usuário entender rapidamente o trabalho operacional relevante para ele.

## 11.2 Visões mínimas

- Minhas Ações;
- Ações da minha Unidade;
- Ações de outras Unidades que posso visualizar;
- Ações atrasadas;
- Ações em andamento;
- Ações concluídas.

## 11.3 Regra de “Minhas Ações”

“Minhas Ações” significa Ações nas quais o usuário possui participação funcional direta, especialmente como:

- responsável; ou
- participante.

Portanto, uma Ação de outra Unidade pode aparecer em “Minhas Ações” quando o usuário for responsável ou participante e estiver autorizado a acessá-la.

## 11.4 Filtros

O Dashboard do usuário deve permitir, no mínimo, filtros ou consultas por:

- status;
- prioridade;
- prazo;
- Unidade;
- responsável.

Os filtros podem ser apresentados de forma simples e incremental; não é necessário implementar um mecanismo avançado de analytics.

---

# 12. Dashboard do Administrador da Organização

## 12.1 Objetivo

O Super Admin da Organização deve possuir uma visão consolidada dos trabalhos da própria Organização.

## 12.2 Dimensões de acompanhamento

Deve conseguir consultar:

- Ações por Unidade;
- Processos por Unidade;
- responsáveis;
- status;
- prioridades;
- prazos.

## 12.3 Indicadores mínimos

- Ações abertas;
- Ações em andamento;
- Ações concluídas;
- Ações atrasadas;
- Processos em andamento;
- Processos aguardando tramitação;
- Processos concluídos;
- itens recentes.

## 12.4 Filtros mínimos

- Unidade;
- responsável;
- status;
- prioridade;
- prazo.

## 12.5 Escopo

A visão consolidada é limitada ao Tenant/Organização do administrador.

SaaS Admin é uma camada de autoridade diferente e não deve ser reinterpretado como administrador operacional de todas as Organizações.

---

# 13. Fluxo funcional principal do MVP

O fluxo mínimo que deve funcionar de ponta a ponta é:

```text
LOGIN
  ↓
DASHBOARD
  ↓
CRIAR AÇÃO
  ↓
ANEXAR ARQUIVO
  ↓
SALVAR AÇÃO
  ↓
VISUALIZAR AÇÃO
  ↓
INICIAR PROCESSO
  ↓
VISUALIZAR PROCESSO
  ↓
TRAMITAR
  ↓
OUTRA UNIDADE RECEBE
  ↓
REGISTRAR HISTÓRICO
  ↓
CONCLUIR
  ↓
DASHBOARD ATUALIZADO
```

O MVP só deve ser considerado funcional quando esse percurso puder ser executado com usuários e Unidades reais dentro do contexto de uma Organização.

---

# 14. Administração e autoridade

A Fase 3 deve reutilizar a arquitetura existente.

### Super Admin da Organização

Autoridade máxima dentro da própria Organização, obtida pela combinação existente de:

- Membership;
- Role;
- Permissions;
- capability de escopo global.

Não criar uma Role especial obrigatória chamada “SuperAdmin”.

### Administrador de Unidade

Atua dentro da sua Unidade e de suas descendentes, conforme o `OrganizationScope`.

Não pode subir, atravessar lateralmente ou acessar outra Organização.

### Membro

Opera de acordo com suas permissões e escopo.

### SaaS Admin

Permanece fora do fluxo operacional comum do Tenant.

---

# 15. Relações funcionais

O modelo funcional mínimo pode ser representado assim:

```text
Organização
└── Unidades Organizacionais
    ├── Unidade A
    │   ├── Ações
    │   └── Processos
    ├── Unidade B
    │   ├── Ações
    │   └── Processos
    └── Unidade C
        ├── Ações
        └── Processos

Ação
├── Unidade responsável
├── Responsável
├── Participantes
├── Anexos
└── Processo opcional

Processo
├── Ação de origem
├── Unidade de origem
├── Unidade atual
├── Responsável atual
├── Documentos
├── Histórico
└── Tramitações
```

Essa representação é funcional e não determina o schema físico.

---

# 16. Regras de integridade funcional

O MVP deve garantir:

1. nenhum recurso operacional atravessa Tenant;
2. Ação pode existir sem Processo;
3. Processo pode ser originado por uma Ação;
4. Ação e Processo mantêm coleções documentais independentes;
5. tramitações não apagam histórico anterior;
6. conclusão não apaga o recurso;
7. usuário pode visualizar transversalmente somente quando autorizado;
8. visualizar não concede autoridade operacional;
9. organização/unidade não deve ser inferida por nomenclatura;
10. autorização de backend é obrigatória;
11. `NULL` em lotação não concede escopo global por si só;
12. mudanças relevantes devem ser auditáveis por histórico persistente.

---

# 17. Critérios de aceite

## 17.1 Ações

O MVP é aceitável quando:

- um usuário autorizado consegue criar uma Ação;
- a Ação aparece no Dashboard conforme seu vínculo;
- a Ação possui responsável e Unidade;
- uma Ação pode possuir anexos;
- a Ação pode mudar entre os três estados definidos;
- uma Ação pode ser concluída;
- uma Ação pode originar um Processo.

## 17.2 Processos

O MVP é aceitável quando:

- um Processo é criado a partir de uma Ação;
- o Processo possui protocolo identificável;
- o Processo exibe Unidade atual e responsável atual;
- documentos podem ser associados ao Processo;
- o Processo pode ser encaminhado para outra Unidade;
- a Unidade de destino identifica o recebimento;
- cada movimentação gera histórico;
- o Processo pode ser concluído.

## 17.3 Segurança

O MVP é aceitável quando:

- acesso cross-tenant é negado;
- escopo vertical é respeitado;
- acesso a parent/sibling é negado quando fora do escopo;
- visualização transversal funciona sem conceder edição;
- todas as operações críticas passam por Policies;
- o backend não confia em `tenant_id` ou autoridade enviada pelo frontend.

## 17.4 Dashboard

O MVP é aceitável quando:

- o usuário encontra suas Ações;
- o usuário encontra Ações de sua Unidade;
- o usuário encontra itens transversais autorizados;
- atrasos são identificáveis;
- status são identificáveis;
- o administrador da Organização consegue consolidar o trabalho por Unidade.

---

# 18. Referência funcional do MAPEOS

O MAPEOS deve ser utilizado para referência de experiência e fluxo, especialmente nos seguintes pontos:

- criação de Processo;
- detalhe do Processo;
- visualização de status;
- documentos;
- histórico/timeline;
- encaminhamento;
- dashboard.

O MAPEOS atualmente concentra Processos em Departamentos, utiliza autorização baseada na relação do usuário com Departamentos e mantém histórico e documentos vinculados ao Processo.

Essas soluções ajudam a validar a experiência, mas **não devem ser reproduzidas como arquitetura**, porque o Gestão Pública Lab possui:

- TenantContext;
- Membership;
- Role/Permission;
- OrganizationUnit;
- OrganizationScope;
- Policies.

---

# 19. Fora do primeiro MVP

Não implementar nesta fase:

- workflow visual;
- aprovação multinível;
- SLA;
- automações;
- notificações avançadas;
- assinatura digital;
- GED completo;
- analytics avançado;
- integrações externas;
- aplicativo mobile;
- Kanban complexo;
- engine genérica de workflow;
- motor ABAC;
- ACL genérica;
- impersonation;
- nova arquitetura de autorização.

---

# 20. Pontos em aberto

Os seguintes pontos não são fixados por esta especificação e devem permanecer explícitos para evitar decisões implícitas durante a implementação:

1. formato definitivo do número/protocolo;
2. catálogo definitivo de prioridades;
3. tipos e limites finais de anexos;
4. regra definitiva para criação de Processo independente de Ação;
5. conjunto final de Permissions/capabilities do domínio operacional;
6. regra de atribuição individual em casos em que a autoridade esteja limitada à Unidade;
7. estratégia técnica de armazenamento de arquivos;
8. desenho visual definitivo das telas.

Esses pontos devem ser decididos por documentação técnica ou decisão explícita antes de qualquer implementação que dependa deles.

---

# 21. Regra de implementação decorrente desta especificação

Esta especificação define **o que construir**.

A implementação deve reutilizar a infraestrutura já existente e seguir as decisões arquiteturais aceitas no repositório.

Não devem ser introduzidos, antecipadamente, camadas genéricas ou mecanismos não necessários ao fluxo do MVP.

A forma de implementação será documentada separadamente em:

`docs/development/mvp-implementation-plan.md`
