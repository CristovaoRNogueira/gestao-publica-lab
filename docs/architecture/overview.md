# Overview Arquitetural

## 1. Stack
- **Backend:** PHP 8.5 / Laravel 13
- **Frontend:** React, TypeScript, Inertia.js, Vite
- **Estilização:** Tailwind CSS (Vanilla utilities)
- **Banco de Dados:** PostgreSQL 18
- **Cache/Filas:** Redis (Valkey)
- **Node.js:** Node 24.19.0 / pnpm 11.21.0
- **Ambiente Local:** Docker (via Laravel Sail ou docker-compose nativo) / Mailpit para e-mail

## 2. Padrões Core
O sistema é um Modular Monolith onde cada módulo atende um bounded context de negócio:
- `Tenancy`
- `Operations`
- `Platform`

A persistência utiliza Eloquent. O Frontend é construído em SSR-like approach usando Inertia.js (evitando API externa REST explícita e gerenciando estados e roteamento via controllers Laravel).

Para mais detalhes sobre as restrições e divisões, leia [Arquitetura Modular](./modular-architecture.md).
