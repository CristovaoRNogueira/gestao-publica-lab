# AWS Readiness Audit / Pré-Produção

Este documento consolida a auditoria técnica de prontidão para a nuvem da aplicação Gestão Pública Lab, definindo a arquitetura inicial recomendada para a AWS.

## Estado atual
A aplicação encontra-se inteiramente funcional no ambiente local (Docker Compose), suportada pelas implementações maduras do MVP (Tenancy, RBAC, Operações e Administração SaaS). As versões atuais operacionais são:
- PHP ^8.3 (Laravel ^13.8)
- Node 24.19.0 (React 19, Inertia 3, Vite, Tailwind CSS 4)
- PostgreSQL 18.4 (imagem Trixie)
- Valkey 9.1.1
- Mailpit para spoofing local de e-mails.

## Arquitetura local
O desenvolvimento utiliza a stack conteinerizada através do `compose.yaml`:
- Serviço `workspace`: Contêiner central rodando PHP-FPM, extensões e o Vite para assets.
- `postgres`: Banco local com volume persistente.
- `valkey`: Alternativa ao Redis com volume persistente.
- `nginx`: Servidor web reverso de desenvolvimento.
- `worker`: Instância secundária do workspace focada em `php artisan queue:work`.

## Lacunas de produção
O sistema **ainda não está pronto para o deploy imediato** e existem fatores bloqueantes (P0) e altamente recomendados (P1):
- **[P0] Redis:** Variáveis de ambiente configuradas no `.env.example` utilizam driver `database` para Sessions, Queue e Cache. É imperativo corrigir para usar o Valkey/Redis provisionado.
- **[P0] Queue:** Necessário documentar e configurar a supervisão/restart do worker de produção.
- **[P0] Scheduler:** Necessário documentar a forma de execução em produção no Lightsail.
- **[P0] HTTPS:** Obrigatório para primeira implantação avaliar Let's Encrypt/Certbot diretamente no host/proxy.
- **[P0] Backup:** O backup do PostgreSQL deve ser externo ao filesystem principal da instância.
- **[P1] CI/CD:** A ausência não é impedimento absoluto, porém CI é altamente recomendado antes do primeiro deploy. CD classificado como P1 para evolução ágil.

## Arquitetura AWS recomendada
A opção que reflete o **menor custo razoável** para o primeiro deploy é a implantação via **Amazon Lightsail (Single ou Multi-Instance) + Docker**.

A aplicação migrará sua stack atual do `compose.yaml` (aprimorado para produção) diretamente para uma máquina virtual no Lightsail.
Neste cenário, a instância no Lightsail orquestrará a mesma pilha conteinerizada, garantindo estabilidade ao custo mais baixo possível da AWS sem introduzir severless neste momento.

## Alternativas
1. **Lightsail + Managed Database (Postgres):** Separa o estado (DB) do processamento. Maior resiliência e backup nativo automático. Opção preferível em custo médio.
2. **ECS/Fargate + RDS + ElastiCache + ALB:** A evolução madura. Garante alta disponibilidade, balanceamento e escalabilidade massiva de processamento.

## Custos
Os preços e taxas reais devem ser consultados diretamente na calculadora oficial da AWS no momento da contratação e para a respectiva região.
- **Custo mínimo provável (All-in-One Lightsail):** Arquitetura mais em conta contendo servidor único aglutinando app e serviços.
- **Custo confortável (App Lightsail + DB Managed):** Intermediário. Agrega resiliência de banco com custo ainda controlado.
- **Custo de crescimento (ECS + RDS):** Pula significativamente a ordem de grandeza do orçamento (adicionando custos de Load Balancers, Gateways, instâncias de computação dedicada e cluster de banco), mas suporta milhões de requests.

## Segurança
- Firewalls limitados no AWS Lightsail Security Group abrindo estritamente as portas `80` (HTTP), `443` (HTTPS) e `22` (SSH restrito a IPs conhecidos, se possível).
- Portas `5432` (Postgres) e `6379` (Valkey) permanecem fechadas na rede pública, existindo exclusivamente na bridge interna do Docker.
- O Laravel lidará com a autorização, e `.env` armazenará segredos locais sem a necessidade de um AWS Secrets Manager neste primeiro momento.

## Backup [P0]
- **PostgreSQL:** Snapshots da máquina Lightsail não devem ser o único mecanismo de backup. É obrigatório gerar dumps regulares e movê-los externamente para um Object Storage fora do filesystem principal, possuindo script de restauração ativamente testado.

## Storage
O filesystem local da instância **não pode ser tratado como storage durável de produção**.
A estratégia inicial deve comparar:
- **Lightsail Object Storage**
- **Amazon S3**
Ambos atendem à demanda, e a escolha se dará por custo/volume no provisionamento.

## Mail
Manter **Amazon SES** (Simple Email Service) como opção recomendada para envio transacional em produção por sua alta confiabilidade. Preços atuais devem ser consultados diretamente na AWS antes da contratação.

## Redis [P0]
**Correção obrigatória:** A configuração `CACHE`, `SESSION` e `QUEUE` deve apontar para o driver do redis, garantindo que o Valkey hospedado na instância seja aproveitado plenamente para I/O em memória.

## PostgreSQL
Manter o PostgreSQL no Lightsail é a opção inicial de menor custo razoável, **desde que**: possua volume persistente isolado, backup diário, cópia externa (S3/Object Storage) e processo de _restore_ periodicamente testado. Migração para o Amazon RDS permanece como evolução futura.

## Queue [P0]
O `compose.yaml` possui um worker. Para produção, é crítico formalizar e documentar a política de supervisão (restart automático caso o processo morra, usando Docker restart policies ou supervisor) apontando corretamente o _driver_.

## Scheduler [P0]
É mandatório documentar a forma de execução (Crontab do host injetando `docker exec ... schedule:run` ou serviço sidecar de cron) para que disparos automáticos funcionem de forma silenciosa e precisa.

## CI/CD [P1]
Inexistente atualmente. Sua ausência não trava o primeiro deploy artesanal, mas CI é fortemente recomendado antes dele para buildar assets (Vite) e rodar testes isolados (`php artisan test`). O CD automatizado entra na fase subsequente de maturação (P1).

## HTTPS [P0]
Não depender de ALB no início. Avaliar a injeção do Let's Encrypt/Certbot diretamente no Nginx (proxy) do host ou do container no Lightsail.

## Riscos
- **Single Point of Failure (SPOF):** Uma instância única rodando App e Banco pode causar perda total em caso de corrupção sistêmica que escape do plano de backup.
- **Limitações de Memória:** O Docker com Vite (Build local), PHP-FPM, Postgres e Valkey simultâneos vai asfixiar uma máquina base. É recomendável separar a etapa de build estático.

## Rollback
- Alterações com quebra devem ser desfeitas revertendo o commit na `main` e disparando um rebuild imediato.
- Se ocorrer falha estrutural, o restore dependerá do dump gerado atrelado ao Object Storage ou snapshot validado.

## Smoke Tests
Checklist mínima mandatória após o primeiro deploy HTTPS e DNS apontado:
- [ ] O domínio carrega a tela de login.
- [ ] Login e Logout funcionam perfeitamente sem falhas de Sessão.
- [ ] Recuperação de senha dispara e entrega o e-mail real via SES.
- [ ] Convite para a plataforma (`Invitations`) chega na caixa.
- [ ] Seleção de Tenant carrega com sucesso.
- [ ] Dashboard exibe visualizações no timezone esperado.
- [ ] Criação de uma Ação envia anexos.
- [ ] Queue Worker capta jobs pendentes sem congelar.

## Decisão final

**NÃO PROVISIONAR AWS AINDA.**

**Justificativa:**
Primeiro corrigir as lacunas P0 de produção localmente e validar um ambiente *production-like*. A estrutura atual ainda esconde dívidas de configuração em `.env` e supervisão (Workers, Schedulers e Drivers).

Após essas correções, a trilha oficial deverá ser:
`Production Readiness → CI → Smoke Tests → Provisionamento Lightsail → Deploy.`
