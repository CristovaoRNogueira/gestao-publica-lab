# Estratégia de Testes

O Gestão Pública Lab prioriza extrema segurança, especialmente devido ao formato multi-tenant (SaaS).

## 1. Separação de Contexto nos Testes
A suíte está estruturada (Feature/Unit) de modo a isolar cenários. Todo novo módulo e endpoint **deve** cobrir:
- Acesso Negado (Guest, Usuário Sem Permissão no Tenant, Permissão Global no Tenant Errado).
- Acesso Autorizado (Acesso concedido adequadamente).
- N+1 Prevention: Prevenir o clássico vazamento de queries não-cacheadas ou não-relacionadas por default usando logs ativos de banco em testes específicos (`DB::enableQueryLog()`).

## 2. Quality Gate Obrigatório
Antes de finalizar qualquer branch (Commit ready), o desenvolvedor / Agente IA deve executar a suíte padrão para atestar que as modificações no `Tenancy` ou `Platform` não quebram o restante.

```bash
docker compose exec workspace php artisan test
```

## 3. Estado Atual da Suíte (Baseline)
O projeto atual (Fase 5 concluída) conta com um framework de testes cobrindo todo o pilar arquitetural.
- São dezenas de cenários passando sem falhas, totalizando mais de 180 asserções apenas no módulo crítico de "Platform Administration", e outras centenas nos fluxos primários de Tenant.
- Testes usam o banco em memória (SQLite via Memory Connection) no CI / ambiente local por padrão, necessitando compatibilidade em _raw queries_ e cláusulas _Like/Ilike_ entre Postgres/SQLite.
