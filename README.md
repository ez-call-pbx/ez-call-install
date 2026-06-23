## Arquivos necessários para instalação do ezCall

1. **/api-ezcall**: É responsável por interações do container com o host.

2. **/db**: Arquivos SQL de instalação de schema.
   - [`db/asteriskcdrdb.sql`](db/asteriskcdrdb.sql) — **fonte de verdade do schema do CDR** (banco `asteriskcdrdb`, no servidor Asterisk remoto). Papel duplo: **(a)** `ALTER TABLE` nas tabelas NATIVAS do Asterisk (`cdr`/`cel`: adiciona `id`/`eventdate`/PK + charset `utf8mb4`); **(b)** `CREATE TABLE` das tabelas do EzCall — `cdr_logs`, `cdr_recents`, `lastcall` — já com os índices de performance dos relatórios. **Pré-requisito: o Asterisk já deve estar instalado** (as tabelas `cdr`/`cel` precisam existir antes). Homologado contra `10.4.0.23` em 2026-06-10.
   - Os bancos LOCAIS (`ezcall`, `reports`) têm schema próprio em `ez-call-mysql/init-db/` — **não aqui**.

3. **/docker-compose**: Orquestração Docker — **dev e prod** no mesmo lugar.

   | Arquivo | Ambiente | Como roda |
   | --- | --- | --- |
   | `docker-compose.yaml` + `.env` | **PROD** | `docker compose up -d` (defaults) — paths absolutos `/root/ezcall/app/*` |
   | `docker-compose-dev.yaml` + `docker-compose-dev.sh` + `.env-dev` | **DEV** | `./docker-compose-dev.sh up -d` — paths relativos `../../ez-call-*` |
   | `.env.sample` | template das chaves do `.env`/`.env-dev` | — |

   **Layout esperado:** este repo fica como irmão dos microserviços (no servidor, ambos sob `/root/ezcall/app/`). Os build contexts apontam para esses dirs (prod = absoluto; dev = `../../`, que sobe da pasta `docker-compose/` até a raiz).

   **Frontend:** em prod é o container `ez-call-frontend` (Next 16, `output: standalone`; as `NEXT_PUBLIC_*` são **assadas no build** via `build.args`, lidas do `.env`). Em dev o front roda **fora do compose** (`next dev` no host).

   **Volume do banco** fica fora do projeto, em `/root/ezcall/volumes/database/mysql/${CLIENT_ID}` (protegido). Detalhes completos do padrão dev/prod: `docs/DEPLOY.md` no workspace.
