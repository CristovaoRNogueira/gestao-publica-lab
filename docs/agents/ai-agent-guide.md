# Guia de Governança para Agentes de IA

Este guia destina-se a Agentes Autônomos ou Copilotos de IA (como Antigravity, Claude, Codex, entre outros). A aplicação destas regras garante consistência e preserva o trabalho humano existente.

## 1. Princípio Fundamental
**"NÃO RECRIAR O QUE JÁ EXISTE"**

Um agente nunca deve reconstruir módulos, telas ou APIs por iniciativa própria. Se a funcionalidade (ou semelhante) já foi implementada e validada no escopo principal do projeto, sua estrutura primária deve ser estendida ou utilizada, e **não** substituída.

## 2. Auditoria e Revisão de Código Real
Os agentes devem se precaver contra "Alucinação Arquitetural":
- Não confie na intuição cega, resumos obsoletos ou planos sem base.
- Sempre rode comandos `grep_search`, `list_dir`, `view_file` para explorar o código.
- Confirme a existência de rotas, middlewares, e estruturas de Tenant antes de modificar um arquivo (e.g. `PlatformContext` e `TenantContext`).

## 3. Checklist Obrigatório do Agente
O agente de IA, antes de assumir o término da sua rotina de codificação, deve validar internamente:
- [ ] Li `AGENTS.md` e a documentação referenciada.
- [ ] Realizei a auditoria inicial e compreendi onde estou tocando (Platform vs Tenant).
- [ ] Identifiquei o fluxo de isolamento e evitei a exposição cruzada de Tenants.
- [ ] Construí a Branch com base no `git switch -c`.
- [ ] Atualizei ou criei um Plan (`implementation_plan.md`).
- [ ] Após as alterações, os testes passaram (`php artisan test`).
- [ ] O `git diff --check` apontou que o arquivo está limpo.
- [ ] Compreendo a regra "O Backend é a autoridade máxima. O Frontend não segura permissões de acesso real".
- [ ] **Não modifiquei a master.** Paralisei no estágio pedido (e.g. "READY FOR REVIEW").

## 4. Limitações de Autonomia
Agentes são proibidos de promoverem mudanças drásticas em pilares arquiteturais ou alterar/apagar componentes de raiz (como os Contextos e os Scopes) sem autorização extremamente explícita do desenvolvedor humano encarregado. Em dúvida? Pare. Gere o plano e espere avaliação humana.
