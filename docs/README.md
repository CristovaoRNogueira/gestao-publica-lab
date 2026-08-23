# Documentação Oficial: Gestão Pública Lab

Bem-vindo à central de documentação oficial do Gestão Pública Lab. Este índice foi atualizado a partir de um baseline arquitetural (Phase 5 SaaS Administration) e reflete a exata realidade estrutural do projeto. O objetivo primário deste repositório é servir como base fundamental tanto para o time técnico humano quanto para copilotagem por Agentes Autônomos de IA.

## Índice da Documentação

### 1. Arquitetura
A visão técnica geral da solução e do modelo de dados.
- [Overview da Stack & Infraestrutura](architecture/overview.md)
- [Estado Atual (Fotografia Baseline)](architecture/current-state.md)
- [Arquitetura Modular (Monólito)](architecture/modular-architecture.md)
- [Tenancy e Isolamento Base](architecture/tenancy.md)
- [Autorização e RBAC](architecture/authorization.md)
- [Administração SaaS (Platform)](architecture/platform.md)
- [Banco de Dados (Modelo de Entidades)](architecture/database.md)

### 2. Produto e Regras de Negócio
O detalhamento funcional do SaaS e a lógica aplicada nos processos centrais.
- [Visão Sistêmica e Perfis](product/system-overview.md)
- [Administração Local (Configurações do Tenant)](product/administration.md)
- [Operações e a Regra do Intervalo](product/operations.md)
- [Calendário, UI e UX](product/calendar.md)
- [Padrões de UI e Componentes](product/ui-ux-guidelines.md)

### 3. Desenvolvimento e Ciclo de Vida
Como preparar o ambiente de trabalho e o pipeline diário da codificação.
- [Setup e Getting Started (Docker)](development/getting-started.md)
- [Git Workflow (Ciclo Obrigatório)](development/git-workflow.md)
- [Estratégia de Testes](development/testing.md)
- [Roadmap Atual do Projeto](development/roadmap.md)

### 4. Governança para Agentes de IA
Regras absolutas para a convivência harmoniosa do desenvolvimento assistido.
- [Guia de Agentes de IA](agents/ai-agent-guide.md)
- [Armadilhas & O que NÃO Fazer](agents/common-pitfalls.md)

### 5. Deployment e Decisões Críticas
Planos de ida à Produção e o histórico do porquê o sistema foi concebido dessa maneira.
- [AWS Readiness (Planejamento Cloud)](deployment/aws-readiness.md)
- [Decisões Arquiteturais (ADR)](decisions/architectural-decisions.md)

---
> **Nota para Novos Desenvolvedores (Humanos ou IA):** Leia sempre primeiro o [Estado Atual (Current State)](architecture/current-state.md) para compreender a fotografia real do que está na branch principal antes de sugerir novas features, e **revise de antemão** o guia das [Armadilhas Comuns](agents/common-pitfalls.md) para evitar regressões estruturais destrutivas.
