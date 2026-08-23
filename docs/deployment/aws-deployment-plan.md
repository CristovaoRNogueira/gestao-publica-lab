# AWS Initial Deployment Plan

## 1. Arquitetura AWS Inicial ⏳
A arquitetura aprovada para o primeiro estágio de produção (foco em Menor Custo Razoável) baseia-se em uma única instância no Amazon Lightsail:
- **Instância**: Amazon Lightsail (Linux).
- **Orquestração**: Docker Compose (Single Node).
- **Serviços no Compose**:
  - `nginx`: Proxy reverso interno.
  - `workspace`: Aplicação Laravel (PHP 8.5.5).
  - `postgres`: PostgreSQL 18.
  - `valkey`: Cache/Sessões/Fila (Compatível com Redis).
  - `worker`: Consumer de filas do Laravel.
  - `scheduler`: Cron do Laravel.

> [!NOTE]
> Não adicionaremos inicialmente serviços gerenciados como RDS, ECS, Fargate, ALB, ElastiCache ou CloudFront. O foco é manter o menor custo razoável para o MVP. Serviços exclusivos de desenvolvimento como `mailpit` ou montagens de diretório locais não serão levados ao servidor de produção.

## 2. Requisitos Prévios ✅
- [x] O ambiente de desenvolvimento via Docker (`workspace`) é capaz de reproduzir o setup de produção localmente.
- [x] Variáveis de ambiente sensíveis e de conexão unificadas.
- [x] Backups (com `pg_dump` e `gzip` isolados) implementados localmente.
- [x] Qualidade assegurada por CI Actions.

## 3. Configuração do Servidor (Lightsail Instance) ⏳
Determinação do tamanho da instância considerando o ecossistema (PHP/Laravel, Nginx, PostgreSQL, Valkey, Worker, Scheduler):
- **Mínimo Razoável**: 2 GB de RAM. Instâncias de 512 MB ou 1 GB apresentam altíssimo risco de Out of Memory (OOM) ao rodar banco de dados e aplicação no mesmo host.
- **Recomendado**: 4 GB de RAM, garantindo folga para picos de processamento no PostgreSQL e no FPM.
- **Software Base**: Ubuntu 24.04 LTS, Docker Engine e Docker Compose.

## 4. Persistência de Dados ⏳
Mapeamento de persistência e sobrevivência a ciclo de vida (`restart`, `reboot`, `recreate`, `rebuild`):
- `postgres_data` (Volume Docker): Sobrevive a tudo. Armazena os dados do PostgreSQL.
- `valkey_data` (Volume Docker): Sobrevive a tudo. Armazena o cache e as sessões ativas.
- `storage/app/public` (Uploads): Atualmente no disco local da instância. Sobrevive a tudo, mas está acoplado ao servidor. Recomenda-se snapshots periódicos do disco.
- `storage/logs` (Logs do Laravel): Sobrevive no host, mas tem natureza efêmera e pode ser rotacionado.
- `storage/app/private/backups`: Temporário para gerar dumps que serão despachados externamente.

## 5. Firewall (Security Groups) ⏳
- **PUBLIC (Aberto à Internet)**:
  - `TCP 80` (HTTP - Apenas redirecionamento Let's Encrypt).
  - `TCP 443` (HTTPS - Tráfego real da aplicação).
  - `TCP 22` (SSH - Uso administrativo. Preferencialmente limitado ao IP do administrador ou console web da AWS).
- **PRIVATE (Restrito à rede interna do Docker `application`)**:
  - `TCP 5432` (PostgreSQL).
  - `TCP 6379` (Valkey).
  > **Atenção**: Estes serviços jamais terão portas publicadas externamente.

## 6. Domínio, HTTPS e TrustProxies ⏳
A configuração de rede seguirá o fluxo:
**DNS → Porta 80 → Certbot/Let's Encrypt → Porta 443 → Nginx → Laravel**

- **DNS**: Registro A apontando para o IP Fixo do Lightsail.
- **TLS**: Certificado emitido e renovado automaticamente via Certbot.
- **Laravel Env**:
  - `APP_URL` = https://seudominio.com
  - `SESSION_DOMAIN` = seudominio.com
  - `SESSION_SECURE_COOKIE` = true
- **TrustProxies**: Configurar Nginx para passar o `X-Forwarded-Proto`. O Laravel deve confiar no proxy local da rede Docker.

## 7. Gerenciamento de Secrets ⏳
Variáveis estão divididas entre **Configuração** (`APP_ENV`, `APP_DEBUG=false`, `DB_HOST=postgres`) e **Secrets** (`APP_KEY`, `DB_PASSWORD`, credenciais AWS/SES).

Alternativas para o MVP:
- **A. `.env` protegido no servidor** (Permissão 600, injetado no Docker).
- **B. AWS SSM Parameter Store**.
- **C. AWS Secrets Manager**.

**Recomendação**: Para o primeiro deployment barato, usaremos a opção **A (`.env` no servidor)** devido à simplicidade absoluta e custo zero. O trade-off é a necessidade de gerenciar o arquivo via SSH. Secrets não devem ser versionados no Git.

## 8. Storage Externo (Backups e Assets) ⏳
As duas opções nativas da AWS para armazenamento externo são:
- **Lightsail Object Storage**: Custo previsível (ex: plano inicial de US$ 1/mês para 5 GB e 25 GB de transferência).
- **Amazon S3**: Sem cobrança mínima (pay-as-you-go), com cobrança detalhada por armazenamento (GB), requests e transferência externa.

**Veredito**: Decisão financeira pendente de volume e retenção. Se a quantidade de dados for ínfima, S3 custará centavos e oferece melhor facilidade futura de integração de assets. Para o primeiro deployment, o **S3** é recomendado pela integração nativa e elasticidade ilimitada, desde que monitorado, ou o **Lightsail Object Storage** se o limite de orçamento for rigorosamente fixo.

## 9. Backup ⏳
- **Mecânica Diária**: `php artisan app:backup-db` via Scheduler do Laravel, realizando dump comprimido com `pg_dump` e `gzip`.
- **Retenção**: A definir com base na capacidade de storage (recomenda-se retenção de 7 a 30 dias com lifecycle rules no bucket).
- **Testes**: Restore em ambiente isolado testado localmente. Necessário validar periodicamente o arquivo armazenado externamente.

## 10. E-mail (Amazon SES) ⏳
Procedimento necessário no momento do deploy (não configurar agora):
- Verificar o domínio na AWS SES.
- Configurar autenticação de remetente (SPF, DKIM, e alinhamento DMARC no DNS).
- Solicitar saída do modo Sandbox (para envio a destinatários arbitrários).
- Configurar usuário IAM com política restrita de envio para obter credenciais SMTP ou API.

## 11. Estratégia de Deploy (MVP) ⏳
Para o primeiro estágio, preferiremos o deploy **manual e controlado** (CD automatizado é uma evolução futura). Fluxo:
1. GitHub (Merge na Main) → CI (Build/Test aprovado).
2. Conectar na instância Lightsail via SSH.
3. `git checkout main && git pull origin main` no commit exato.
4. Validar o `.env`.
5. `docker compose build workspace worker scheduler`.
6. `docker compose --profile worker up -d`.
7. `docker compose exec workspace php artisan migrate --force`.
8. Executar Smoke Tests e validação visual.

## 12. Rollback ⏳
Procedimento seguro em caso de falha crítica:
- **Rollback de Código/Container**: Retornar ao commit anterior (`git checkout <hash_estavel>`), seguido de rebuild e restart dos containers.
- **Rollback de Banco (Migrations)**: **NÃO** utilizar `migrate:rollback` cegamente em produção. Se houver perda de estrutura:
  1. Interromper o sistema (`docker compose stop workspace`).
  2. Dropar o banco / recriar.
  3. Restaurar o banco a partir do backup feito imediatamente antes do deploy.

## 13. Custos Iniciais (Estimativa Estrutural) ⏳
| Recurso | Necessário agora? | Obrigatório? | Custo modelo |
| --- | --- | --- | --- |
| Lightsail Instance (2GB+ RAM) | Sim | Sim | Mensal fixo |
| Domínio | Sim | Sim | Anual (Registrar) |
| Storage (S3 / Lightsail OS) | Sim | Sim | Depende da opção e uso |
| Amazon SES | Provavelmente | Não (1º boot) | Pay-as-you-go |
| Snapshots do Disco | Recomendado | Não | Mensal (por GB) |
| Amazon RDS | Não | Não | Futuro |

## 14. Checklist Final (MVP)
**PRE-DEPLOY** ⏳
- [ ] Conta AWS e Região definidas.
- [ ] Domínio registrado e apontado para AWS.
- [ ] Lightsail Instance provisionada (IP estático).
- [ ] Regras de Firewall (Security Group) ajustadas.
- [ ] Docker e Git instalados no host.
- [ ] Arquivo `.env` construído no host com secrets e DB configs.
- [ ] Bucket de Storage/Backup configurado.
- [ ] HTTPS (Certbot) resolvido.
- [ ] SES configurado e autenticado (se aplicável).

**DEPLOY** ⏳
- [ ] `git clone` e checkout do commit aprovado.
- [ ] `docker compose build`.
- [ ] `docker compose exec workspace php artisan migrate --force`.
- [ ] Confirmar containers `worker` e `scheduler` ativos.
- [ ] Executar Smoke tests.

**PÓS-DEPLOY** ⏳
- [ ] Validar Login e sessões.
- [ ] Validar isolamento de TenantContext.
- [ ] Validar plataforma e configurações organizacionais.
- [ ] Validar upload de logo (salvamento em disco local).
- [ ] Validar execução de jobs assíncronos (Queue/Worker).
- [ ] Validar logs do Scheduler.
- [ ] Validar disparo e upload de backup.
- [ ] Validar logs de acesso via HTTPS.

## 15. Decisões Futuras (Evolução) 🔮
- CD Totalmente Automatizado via GitHub Actions.
- Separação do Banco de Dados para um serviço AWS RDS gerenciado.
- AWS ElastiCache para Valkey/Redis em cluster.
- Substituição total do disco local para assets usando Amazon S3 nativamente.
- Balanceador de Carga (ALB) caso haja necessidade de scaling out (múltiplas instâncias Lightsail ou ECS).
