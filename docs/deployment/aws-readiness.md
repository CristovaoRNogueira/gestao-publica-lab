# AWS Readiness

Este documento detalha o planejamento inicial de infraestrutura e deployment para o SaaS Gestão Pública Lab na AWS.

> [!WARNING]
> **ESTADO ATUAL:** A AWS ainda **NÃO** está implantada. Nenhum recurso AWS (RDS, ElastiCache, Fargate, etc.) deve ser tratado como existente. Toda a infraestrutura atual roda localmente via Docker.

## 1. Arquitetura Inicial de Menor Custo (Planejamento)
O plano inicial visa uma relação de "Menor Custo Razoável" para validar o SaaS, mantendo simplicidade:
- **Amazon Lightsail**: A aplicação será hospedada inicialmente usando containers no Lightsail, garantindo previsibilidade de custos.
- **Docker Compose**: Será a base do ambiente, garantindo que a transição de dev local para prod inicial seja suave.
- **Stack provisionada**:
  - Laravel App
  - PostgreSQL (via container persistente ou banco gerenciado de baixo custo)
  - Redis/Valkey
- **Object Storage**: A decisão inicial para armazenamento de arquivos persistentes (Logos e Anexos) será avaliada entre o Object Storage do próprio Lightsail ou AWS S3, priorizando o custo e volume para a primeira implantação. Nenhum serviço AWS está provisionado atualmente.

## 2. Caminhos Futuros (Scale-out)
Os recursos abaixo **NÃO fazem parte do escopo atual** e serão introduzidos apenas quando o crescimento do SaaS exigir escalabilidade horizontal:
- **ECS/Fargate:** Para orquestração severless dos containers.
- **RDS:** Banco de dados PostgreSQL totalmente gerenciado e distribuído.
- **ElastiCache:** Para gerenciamento do cluster Redis.
- **ALB (Application Load Balancer):** Para tráfego HTTP/HTTPS distribuído futuramente.

## 3. Segurança e Dados
- **HTTPS:** Obrigatório. A arquitetura inicial de baixo custo avaliará Let's Encrypt / Certbot configurado diretamente na instância Lightsail. O uso de ALB para terminação SSL é apenas uma evolução futura.
- **Secrets:** Proteção de variáveis de ambiente de produção (usando serviços compatíveis com a arquitetura final).
- **Backups:** Necessário plano de backup diário para o banco de dados.
