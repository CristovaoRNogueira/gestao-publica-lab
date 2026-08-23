# Guias e Padrões de UI/UX

O projeto prioriza consistência, navegação limpa, suporte mobile e estados contextuais.

## 1. Layouts Estruturais
- **AppLayout:** O layout principal que abarca o Dashboard e as operações do Tenant. Carrega a `Sidebar` padrão (Mobile-first, hidden by default em telas muito pequenas) e a navegação central baseada no contexto `tenant_id`.
- **PlatformLayout:** Layout segregado para a Área Administrativa global. Cor, logotipia e elementos de navegação são sutilmente separados para evitar confusão entre Contexto SaaS e Contexto Tenant.

## 2. Componentes e Padrões Reutilizáveis
- **Empty States:** Listas de usuários, tenants e membros utilizam blocos visuais (`Nenhum registro encontrado`) amigáveis para orientar e preencher áreas de fallback.
- **Tabelas / Listas:** Layout expansível (`overflow-x-auto`), com paginação server-side acoplada via Query Params no Inertia.
- **Filtros e Busca:** Input debounced com submissão sutil pela URL.
- **Branding:** A identidade obedece a configuração local do Tenant via componentização (Logo no Header e Sidebar).

## 3. O Que NÃO FAZER
- **Não** construa layouts inteiramente novos quando já houver um template React genérico de Empty State, Botão e Input homologado (ex: `Button.tsx`).
- O UI system é puramente Tailwind CSS com React. Evitar a injeção de bibliotecas massivas de design (como Material-UI ou AntDesign) quando utilitários locais suprirem a necessidade.
