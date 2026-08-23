# Administração da Organização (Fase 4.2)

O módulo de Tenant Settings permite que Administradores locais ajustem o comportamento básico de suas Organizações sem qualquer intervenção externa do SaaS global.

## 1. Dados Editáveis (Tenant Scope)
- **Nome:** Alteração em tempo real do identificador visual do tenant nas telas.
- **Timezone:** Define o fuso horário utilizado para conversão e processamento visual de `start_at` e `end_at` no front-end. O banco de dados salva DateTime UTC nativamente.
- **Logo (Identidade Visual):** Caminho `logo_path` via public storage para renderizar marcações locais. Subir um novo logo deleta automaticamente o logo substituído ou o exibe fallback ("GPLab").

## 2. Dados Protegidos
- **Slug:** Criado no momento do onboarding, o slug da organização não é editável sob nenhuma circunstância via interface administrativa para não quebrar links públicos/internos nem ferir integridade semântica.
- **Migrações e Configurações de Servidor:** Nenhuma tabela dinâmica é injetada para Tenants individuais, o banco relacional segue fixo para multitenancy de software.

## 3. Isolamento da Platform
- O Platform (Administração SaaS) não substitui o Admin do Tenant na gerência do timezone ou da logo.
- Qualquer alteração destrutiva que o Platform tenta impor à integridade local é bloqueada pelos Middlewares e Policies de proteção mútua.
