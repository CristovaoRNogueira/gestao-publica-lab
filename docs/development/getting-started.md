# Setup e Desenvolvimento Local

Bem-vindo ao desenvolvimento do Gestão Pública Lab. A estrutura base conta com Docker e ferramentas padronizadas.

## 1. Requisitos
- Docker e Docker Compose instalados.
- Não é necessária a instalação nativa do PHP, Node, PostgreSQL ou Redis na máquina Host. Tudo rodará nos containers.

## 2. Inicializando o Ambiente (Docker)
Todo o ambiente é mantido sob o alias do container `workspace`.
1. Suba os containers:
   ```bash
   docker compose up -d
   ```
2. Instale dependências Backend e Frontend (pnpm):
   ```bash
   docker compose exec workspace composer install
   docker compose exec workspace pnpm install
   ```
3. Crie o arquivo `.env` (baseado no `.env.example`) e gere a key:
   ```bash
   docker compose exec workspace php artisan key:generate
   ```

## 3. Banco de Dados e Migrações
Execute as migrações e popule o banco (isso trará os perfis e permissions padrões via Seeders):
```bash
docker compose exec workspace php artisan migrate --seed
```

## 4. Frontend e Build
O ambiente utiliza Vite em modo watch:
```bash
docker compose exec workspace pnpm run dev
```

## 5. Serviços e Ferramentas Auxiliares
- **Banco de Dados:** Exposto na porta `5432` no Host, acesse usando seu SGBD de preferência.
- **E-mails Locais:** O Laravel envia e-mails falsos interceptados pelo Mailpit (acesse no painel `http://localhost:8025`).

## 6. Criação de Platform Admin Local
Para fins de teste e desenvolvimento das áreas SaaS, gere um admin global com:
```bash
docker compose exec workspace php artisan platform:make-admin {email}
```
