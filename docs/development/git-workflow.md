# Fluxo de Trabalho (Git Workflow)

O fluxo de trabalho estabelece passos exatos para garantir um desenvolvimento protegido por Quality Gates.

## 1. Padrão de Branching
- **`main`**: Branch de produção e homologação estável. Alterações nunca ocorrem diretamente aqui.
- **Branches de Funcionalidade**: Criadas com prefixos padronizados (ex: `feat/`, `fix/`, `chore/`).

## 2. O Ciclo Oficial (Para Agentes e Humanos)
1. **Nova Branch:** `git switch -c feat/nomedafase main`
2. **Auditoria:** Inspeção rigorosa no código-fonte, checando se a funcionalidade já não existe ou se há base reaproveitável (Regra: "Nunca recriar").
3. **Plano de Implementação:** Planejamento e validação das rotas e componentes afetados.
4. **Implementação Incremental:** Código escrito progressivamente.
5. **Testes Automatizados:** Criação ou adequação dos Feature Tests ou Unit Tests.
6. **Quality Gates Local:**
   - `docker compose exec workspace php artisan test`
   - `docker compose exec workspace pnpm exec tsc --noEmit`
   - `docker compose exec workspace pnpm run build`
   - `git diff --check`
7. **Homologação Manual (Crucial):** Verificação em UI/navegador do fluxo alterado.
8. **Commit & Push:** Ocorre apenas quando todos os passos anteriores garantem a sanidade do projeto.
9. **Pull Request & Merge:** O código segue para code review antes de ser incorporado à `main`.
