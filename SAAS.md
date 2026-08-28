# Pesquisa — Transformar o CMS `cmssass` num produto SaaS multi-cliente

> Documento de estudo. Não é plano de implementação fechado — é o levantamento
> técnico para decidirmos, com calma, qual arquitetura adotar e em que ordem.
> Escrito a partir do estado atual do projeto (esqueleto PHP 8 + MySQL, MVC
> simples, deploy manual por FTP) e de pesquisa sobre arquitetura de SaaS
> multi-tenant (fontes no fim).

---

## 1. Ponto de partida e o que você descreveu

Hoje o `cmssass` é um **CMS single-tenant**: um código, um banco, um site. Para
atender vários clientes, o modelo implícito na sua pergunta é:

> "Manipular vários clientes em contas FTP diferentes."

Ou seja: **uma instância isolada por cliente** — cada cliente tem sua pasta,
sua conta FTP, seu banco, sua cópia do código. É o mesmo modelo de quem hospeda
vários WordPress em contas de hospedagem compartilhada separadas.

Esse modelo **funciona e é legítimo para começar**, mas *não é o que a indústria
chama de "arquitetura SaaS"* — é **"multi-instância"** (às vezes "single-tenant
replicado"). A diferença importa porque define quanto trabalho operacional você
vai ter por cliente. Este documento cobre os dois caminhos e como evoluir de um
para o outro.

### O trade-off central

| | Multi-instância (conta FTP por cliente) | SaaS multi-tenant (1 app, N clientes) |
|---|---|---|
| Isolamento | Máximo (tudo separado) | Lógico (por `tenant_id` / schema / banco) |
| Custo por cliente | Cresce linear (hospedagem, deploy, update) | Quase zero depois de pronto |
| Deploy de correção | N deploys (um por cliente) | 1 deploy |
| Migração de banco | N execuções manuais | 1 pipeline sobre a "frota" |
| Onboarding de cliente | Manual (criar conta, FTP, banco, subir código) | Automático (formulário → provisiona em segundos) |
| Escala realista | Dezenas de clientes | Centenas/milhares |
| Complexidade inicial | Baixa | Média/alta |

**Conclusão da pesquisa:** ~70% dos SaaS começam no modelo mais simples de
multi-tenancy (banco/schema compartilhado) e só migram para isolamento forte
quando pressão contratual/regulatória exige. Para o seu caso — agência que
entrega sites para clientes — o caminho recomendado é um **híbrido faseado**
(seção 4).

---

## 2. Os modelos de multi-tenancy (do mais isolado ao mais compartilhado)

### 2.1. Instância por tenant ("silo" / multi-instância)

Cada cliente = deploy completo separado (código + banco + subdomínio/domínio +
conta FTP). É o seu modelo atual estendido.

- **Prós:** isolamento total; "blast radius" de um bug/vazamento é 1 cliente;
  fácil de raciocinar; cliente pode ter versão própria do código; fácil de
  "desligar" ou migrar um cliente.
- **Contras:** cada cliente é um alvo separado de deploy, backup, migração,
  monitoramento e patch de segurança. 30 clientes = 30 execuções de tudo.
  Onboarding manual. Uso de recursos ineficiente (30 pools de conexão, 30
  cópias do mesmo código em disco).
- **Quando faz sentido:** poucos clientes (< ~20-30), exigência forte de
  isolamento, ou clientes que pagam caro o suficiente para justificar o custo
  operacional individual.

### 2.2. Banco por tenant (código compartilhado, N bancos)

Uma instância do app, que escolhe **a qual banco conectar** conforme o domínio
da requisição. Cada cliente tem seu MySQL database (`cli_acme`, `cli_beta`…).

- **Prós:** isolamento de dados forte (backup, restore e export por cliente são
  triviais); um código só para manter; limites de recurso por banco.
- **Contras:** cada banco é um alvo de migração e um pool de conexão. Migrações
  precisam rodar em todos os bancos (gerenciável em dezenas, doloroso em
  centenas). Conexões podem esgotar o MySQL se não houver pooling (ProxySQL /
  `mysqlnd_ms`).
- **É o "próximo passo" natural do seu projeto** — o `config.php` já detecta
  ambiente sozinho; a mesma ideia se estende para "detectar tenant pelo host".

### 2.3. Schema por tenant

Um banco MySQL, mas cada cliente tem seu conjunto de tabelas (prefixo ou schema
lógico). Meio-termo. Menos usado com MySQL do que com PostgreSQL (onde `SCHEMA`
é um conceito de primeira classe). Em MySQL "schema" = "database", então na
prática 2.3 ≈ 2.2.

### 2.4. Schema compartilhado (uma tabela, coluna `tenant_id`)

Todos os clientes nas mesmas tabelas, separados por `tenant_id`. Modelo mais
barato e rápido de escalar.

- **Prós:** 1 banco, 1 migração, 1 backup, densidade máxima (milhares de
  tenants numa instância modesta).
- **Contras:** **maior risco** — um `WHERE tenant_id = ?` esquecido vaza dados
  entre clientes. Mitiga-se com *Row-Level Security* (o banco recusa linhas fora
  do tenant atual) e um "repository" central que injeta o filtro sempre.
  Backup/restore de **um** cliente é chato (precisa filtrar). "Noisy neighbor":
  um cliente pesado degrada os outros.
- **Quando:** produto com muitos clientes pequenos de baixo ticket.

### 2.5. Híbrido (recomendado para agência)

- Clientes comuns → **banco por tenant** (2.2), vários bancos no mesmo servidor.
- Cliente grande/exigente → **instância dedicada** (2.1), provisionada quando
  faz upgrade.
- A camada de roteamento olha o "tier" do cliente e manda para a fonte certa.

---

## 3. Análise honesta do modelo "conta FTP por cliente"

Você já sabe fazer isso. Os pontos de atrito que vão aparecer conforme cresce:

1. **Patch de segurança vira projeto.** Achou um bug no `AuthController`? Precisa
   subir em todos os clientes. Sem automação, é hora × N.
2. **Migração de banco não tem "frota".** O `MigracaoModel` atual executa um
   `.sql` num banco. Com N clientes, você precisa de um *runner* que aplica a
   migração pendente em todos os bancos e registra em cada `migracoes_log` — e
   lida com o caso "cliente 7 falhou no meio".
3. **Onboarding manual.** Criar conta FTP + criar banco + subir ZIP + editar
   `config.php` + importar `schema.sql` + criar admin. 20-30 min por cliente,
   sujeito a erro humano.
4. **Sem visão de conjunto.** Qual cliente está fora do ar? Qual está com disco
   cheio? Qual não faz login há 3 meses? Sem um painel central, você não sabe.
5. **Backup por conta.** Depende do que a hospedagem oferece; normalmente não dá
   *point-in-time recovery* nem retenção longa.
6. **Custo de hospedagem linear.** Cada conta compartilhada tem um preço; 50
   contas = 50 mensalidades.

### O que dá para fazer para viver bem nesse modelo por mais tempo

- **Um repositório Git + script de deploy** (`rsync`/`lftp`/`git-ftp`/CI) que
  publica a mesma versão em cada alvo a partir de uma lista (`clientes.yml` com
  host/pasta/credenciais — fora do Git).
- **`config.php` já é multi-ambiente** — manter a regra "nunca dois blocos
  manuais": o arquivo é o mesmo em todos os clientes, só as credenciais mudam
  (e ele já está no `.gitignore`).
- **Runner de migrações em lote** — evolução do `MigracaoModel`: lê a lista de
  clientes, conecta em cada banco, aplica `.database/migrations/NNN_*.sql`
  ainda não registrado, grava em `migracoes_log`, para no primeiro erro e
  reporta.
- **Endpoint de health check** por instância (`/status.php` → JSON com versão do
  schema, versão do código, espaço em disco, último login admin) + um cron
  central que varre todos e alerta.
- **Backup próprio**: cron por instância que faz `mysqldump` + tar dos uploads,
  criptografa e manda para um bucket S3-compatível (Backblaze B2, Wasabi,
  Cloudflare R2 — baratos).

Isso já é "meio-SaaS": código único versionado, deploy e migração automatizados,
observabilidade básica. O passo seguinte é parar de ter N bancos em N contas e
passar a ter **1 app + N bancos** num servidor que você controla.

---

## 4. Arquitetura-alvo recomendada (faseada)

### Fase 0 — Higiene (onde estamos)
Código único no Git, `config.php` fora do versionamento, `schema.sql` limpo,
convenção de migrations `NNN_descricao.sql`. **Feito.**

### Fase 1 — Deploy e migração em frota (ainda multi-instância / FTP)
- Repo Git central + pipeline de deploy para lista de alvos.
- Runner de migrações em lote.
- Health check + painel simples de status (pode ser um `cmssass` "mestre").
- Backup automatizado por instância para storage externo.
- **Ganho:** para de doer manter 10-20 clientes. Sem mudar hospedagem.

### Fase 2 — Consolidar num servidor próprio (VPS) com banco-por-tenant
- 1 VPS (ou 2 para HA) com Nginx + PHP-FPM + MySQL.
- 1 checkout do código, servido para todos os hosts (vhost com `server_name`
  curinga ou lista).
- **Resolução de tenant pelo domínio**: middleware no boot lê `$_SERVER['HTTP_HOST']`,
  procura numa tabela `tenants` (no "banco de controle"), descobre qual banco
  usar, e injeta isso onde hoje está o `define('DB_NAME', ...)`.
- Provisionamento automatizado: criar tenant = inserir em `tenants` + `CREATE
  DATABASE` + rodar `schema.sql` + semear admin. Segundos, via painel.
- ProxySQL na frente do MySQL para pooling de conexões.
- **Ganho:** onboarding automático, 1 deploy, 1 pipeline de migração, densidade
  muito maior, custo por cliente despenca.

### Fase 3 — Escala e resiliência
- MySQL primário + réplica(s) de leitura; read/write splitting via ProxySQL.
- 2+ nós de aplicação atrás de um load balancer; sessões fora do disco local
  (Redis).
- Domínios próprios de cliente com SSL automático (Let's Encrypt/ACME ou
  Cloudflare for SaaS).
- Backups com *point-in-time recovery* (binlog), restore por tenant testado.
- Observabilidade por tenant, métricas de uso (metering) para cobrança.
- Opcional: empacotar em contêiner (Docker) e orquestrar (Kubernetes/Nomad) se
  o volume justificar — não antes.

### Fase 4 — Híbrido
Clientes enterprise ganham instância/banco/servidor dedicado, provisionado pelo
mesmo pipeline, roteado pelo "tier" na tabela `tenants`.

---

## 5. Stack de desenvolvimento

Mantendo a base atual (PHP/MySQL) e adicionando o que um SaaS pede:

| Camada | Hoje | Alvo SaaS |
|---|---|---|
| Linguagem | PHP 8 | PHP 8.3+ (LTS), `declare(strict_types=1)` |
| Banco | MySQL 5+ | MySQL 8.0+ ou MariaDB 10.11+ (RLS parcial, CTEs, melhor otimizador) |
| Web server | Apache (Laragon) | Nginx + PHP-FPM (menos memória por conexão, melhor sob carga) |
| Padrão | MVC caseiro | Manter MVC; extrair um `TenantContext` + `ConnectionManager` |
| Dependências | nenhuma | Composer (autoload PSR-4, libs de terceiros auditáveis) |
| Migrations | `.sql` + `MigracaoModel` | Manter formato `.sql`, mas runner idempotente sobre a frota (ou Phinx) |
| Cache/sessão | sessão em disco | Redis (sessão compartilhada entre nós, cache de config de tenant, rate limit) |
| Fila (jobs) | nenhuma | Fila simples (banco ou Redis) para provisionamento, e-mail, thumbnails, backup |
| Front-end admin | Bootstrap 5 + jQuery + SweetAlert | Manter — é adequado |
| Build | nenhum | Continua sem build no front; só Composer no back |
| Testes | Playwright ad hoc | PHPUnit (unit dos models/controllers) + Playwright (E2E do admin) |
| CI/CD | manual | GitHub Actions / GitLab CI: lint (`php -l`, PHPStan), testes, deploy |
| Infra as code | nenhuma | Ansible (provisionar VPS) — opcional mas recomendado |

**Princípio:** não reescrever. O código atual já segue boas práticas (PDO com
prepared statements, CSRF, política de senha, `try/catch` nas páginas públicas,
BASE_URL portável). O trabalho de SaaS é **em volta**: roteamento de tenant,
provisionamento, frota de migrações, observabilidade.

### Peças novas de código a introduzir

1. **Banco de controle** (`cmssass_control`): tabelas `tenants`, `dominios`,
   `planos`, `uso_mensal`, `jobs`, `admins_plataforma`. É o "cérebro" — nunca
   contém dado de cliente, só metadados.
2. **`TenantContext`**: resolvido uma vez no boot a partir do host. Carrega
   `tenant_id`, banco, plano, status (ativo/suspenso/manutenção), limites.
3. **`ConnectionManager`**: substitui o `define('DB_NAME')` fixo. Dá a conexão
   PDO do tenant atual (do cache, com pooling por baixo).
4. **`Provisioner`**: cria/suspende/remove tenant (DDL + seed + DNS/vhost).
5. **`FleetMigrator`**: aplica migrations pendentes em todos os bancos de tenant.
6. **Painel da plataforma** (super-admin): lista de tenants, status, uso,
   billing, botões de suspender/impersonar/forçar manutenção. Separado do
   `/admin` (que é o painel *do cliente*).

---

## 6. Infraestrutura e recursos de servidor

### 6.1. O que cada fase precisa

| Fase | Servidor | Especificação inicial (ordem de grandeza) | Observações |
|---|---|---|---|
| 1 (FTP) | hospedagem compartilhada atual | — | + storage de backup externo (R2/B2, ~US$5/mês) |
| 2 (VPS único) | 1 VPS | 4 vCPU / 8 GB RAM / 80 GB NVMe | Nginx + PHP-FPM + MySQL + Redis + ProxySQL juntos. Aguenta dezenas a ~100 tenants leves. |
| 3 (HA) | 2 app + 1 LB + DB primário + réplica | app 2×(2 vCPU/4 GB); DB 4 vCPU/16 GB + réplica igual | LB pode ser gerenciado (nuvem) ou HAProxy/Nginx. Redis dedicado. |
| 4 (híbrido) | + VPS dedicado por cliente enterprise | conforme o cliente | mesmo pipeline provisiona |

Provedores típicos: Hetzner, DigitalOcean, Vultr, Linode, OVH, Contabo (custo);
AWS/GCP/Azure (serviços gerenciados: RDS/Aurora, ElastiCache, ALB — mais caro,
menos ops).

### 6.2. Dimensionamento — como pensar

- **PHP-FPM:** cada worker ≈ 30-80 MB. `pm.max_children` = RAM disponível ÷
  memória por worker. 8 GB, deixando 2 GB pro MySQL/SO → ~4 GB / 60 MB ≈ 60-70
  workers. Cada worker atende 1 request por vez; requests PHP são curtos
  (dezenas de ms), então 60 workers ≈ centenas de req/s.
- **MySQL:** `innodb_buffer_pool_size` ≈ 50-70% da RAM dedicada ao banco. O
  gargalo em banco-por-tenant costuma ser **número de conexões** (cada
  `max_connections` consome RAM) e **número de tabelas abertas**
  (`table_open_cache`) — N tenants × M tabelas.
- **Disco:** uploads dos clientes são o que cresce. Separar `/var/www` (código)
  de `/data/uploads` (montado, fácil de expandir) e `/var/lib/mysql`.
- **Rede:** irrelevante nessa escala, exceto egress de backup.

### 6.3. Componentes de plataforma

- **Reverse proxy / TLS termination:** Nginx ou Caddy (Caddy = HTTPS automático
  embutido). Ou Cloudflare na frente (WAF grátis, cache, SSL, "Cloudflare for
  SaaS" para domínios de cliente).
- **WAF / rate limiting:** Cloudflare, ou `ngx_http_limit_req` + fail2ban, ou
  ModSecurity.
- **Redis:** sessões (para o app rodar em >1 nó), cache do `TenantContext`,
  filas, locks de provisionamento/migração.
- **Object storage** (S3-compatível): uploads dos tenants (opcional — tira I/O
  do servidor e simplifica backup), e destino dos backups.
- **SMTP transacional:** Postmark, SES, Resend, Brevo — para recuperação de
  senha, avisos de plataforma, alertas. Não usar o `mail()` do PHP em produção.

---

## 7. Roteamento de tenants

### 7.1. Formas de identificar o tenant na requisição

1. **Subdomínio da plataforma:** `acme.cmssass.app` → wildcard DNS `*.cmssass.app`
   + wildcard TLS. Zero configuração por cliente. Melhor default.
2. **Path:** `cmssass.app/acme/...` — mais simples de TLS (um cert), mas polui
   URLs e complica cookies/base href. Menos usado.
3. **Domínio próprio do cliente:** `www.clientedocliente.com.br` → cliente aponta
   um CNAME/A para você; você emite o cert (ACME) e mapeia o host → tenant.
   Essencial para site institucional público (o cliente quer o domínio dele).
4. **Header/token:** só para APIs.

Para o `cmssass` (sites institucionais), o normal é: **subdomínio interno para o
/admin** e **domínio próprio para o site público**, ambos apontando pro mesmo
tenant.

### 7.2. SSL em escala

- Wildcard cert para `*.cmssass.app` (um cert, cobre todos os subdomínios).
- Domínios próprios: **um cert DV por domínio**, emitido e renovado
  automaticamente via Let's Encrypt/ACME (`certbot`, `lego`, ou Caddy/Traefik
  que fazem sozinho). Alternativa gerenciada: **Cloudflare for SaaS / Custom
  Hostnames** (eles emitem e renovam; você chama a API deles ao provisionar).

### 7.3. Onde isso entra no código

No boot, antes de qualquer coisa (é o novo "primeiro require"):

```
$host   = $_SERVER['HTTP_HOST'];
$tenant = TenantResolver::porHost($host);   // consulta cache Redis → banco de controle
if (!$tenant)              -> página "site não encontrado"
if ($tenant->suspenso)     -> página "conta suspensa"
if ($tenant->manutencao)   -> manutencao.php do tenant
ConnectionManager::usar($tenant);           // a partir daqui, Database::getConnection() é o banco certo
```

O `BASE_URL` e a lógica de `config.php` já são portáveis — o que muda é a origem
do `DB_NAME`.

---

## 8. Provisionamento e onboarding automatizado

Fluxo "criar cliente" no painel da plataforma:

1. Formulário: nome, subdomínio desejado, plano, e-mail do admin do cliente.
2. Validação: subdomínio livre? (tabela `tenants`).
3. **Job de provisionamento** (assíncrono, numa fila — não travar o request):
   - `CREATE DATABASE cli_<slug>` com charset/collation padrão.
   - Aplicar `.database/schema.sql` no banco novo.
   - Rodar todas as migrations já existentes e registrar em `migracoes_log`.
   - `INSERT` do usuário admin do cliente com **senha provisória aleatória** e
     `senha_provisoria = 1` (forçar troca no 1º login).
   - Semear `configuracoes_site` (nome = nome do cliente).
   - Criar registro em `tenants` + `dominios` (o subdomínio).
   - DNS/proxy: com wildcard, nada a fazer; com domínio próprio, disparar ACME.
   - Enviar e-mail de boas-vindas com link de definição de senha.
4. Marcar tenant como `ativo`. Tempo total: segundos.

Operações irmãs: **suspender** (bloqueia acesso, mantém dados), **reativar**,
**exportar** (dump do banco + uploads, entregar ao cliente), **remover** (após
período de carência + backup final), **impersonar** (super-admin entra no /admin
do cliente para suporte — com trilha de auditoria).

---

## 9. Camada de dados — "balanceamento de dados", réplicas, pooling

Termos que a pesquisa mapeia para o que você chamou de "balanceamento de dados":

### 9.1. Read/write splitting + réplicas de leitura

- **Primário (write):** recebe `INSERT/UPDATE/DELETE/DDL`.
- **Réplica(s) (read):** cópia assíncrona; recebe os `SELECT`. Aumenta throughput
  de leitura e dá redundância.
- **Como rotear:** ProxySQL ou MySQL Router na frente — o app conecta num
  endpoint só, o proxy manda `SELECT` para réplicas e o resto para o primário.
  Alternativa no cliente: `mysqlnd_ms` (extensão PHP), menos usada hoje.
- **Cuidado:** *replication lag* — logo após um write, a réplica pode não ter o
  dado. Para telas "salvou → lê de volta", forçar leitura no primário.

### 9.2. Connection pooling (crítico em banco-por-tenant)

- PHP é *shared-nothing*: cada request abre conexão nova. Com N tenants e M
  workers, o MySQL vê picos de centenas/milhares de conexões e engasga.
- **ProxySQL** mantém um pool para o MySQL e multiplexa as conexões dos workers
  → o banco vê poucas conexões reais, estáveis.
- Impor **limite de conexões por tenant** (um cliente não derruba os outros).
- Vigiar *connection leak* (conexão não devolvida) — no PHP é raro porque o
  processo morre no fim do request, mas persistent connections (`PDO::ATTR_PERSISTENT`)
  reintroduzem o problema; usar com ProxySQL, não direto.

### 9.3. Sharding (só lá na frente)

Quando um servidor de banco não dá conta de todos os tenants: distribuir os
bancos de tenant por **vários servidores MySQL** (shards). O `ConnectionManager`
olha em `tenants.shard_id` e conecta no servidor certo. Cada shard tem seu
primário + réplica. É a evolução natural do modelo banco-por-tenant e escala
"infinitamente" na horizontal. Não implementar antes de precisar.

### 9.4. "Noisy neighbor"

- Banco-por-tenant já isola bem.
- Reforço: limites por tenant (conexões, queries/s via ProxySQL, tamanho de
  upload, linhas por tabela) definidos pelo `plano`.
- Monitorar consumo por tenant (seção 11) e mover cliente pesado para shard/
  instância dedicada.

### 9.5. Índices e schema

- Toda tabela de conteúdo com os filtros certos (o schema atual já tem UNIQUE
  KEYs adequadas).
- No modelo schema-compartilhado (se um dia): `tenant_id` como **primeira coluna
  de todo índice composto** e RLS ligado.

---

## 10. Backup e Disaster Recovery

### 10.1. Vocabulário

- **RPO** (Recovery Point Objective): quanto de dado você aceita perder. "RPO de
  15 min" = backup/replicação a cada ≤15 min.
- **RTO** (Recovery Time Objective): quanto tempo você aceita ficar fora do ar
  até restaurar.

### 10.2. Metas sugeridas por criticidade (referência da pesquisa)

| Classe | RTO | RPO |
|---|---|---|
| Crítico | < minutos | < 1 min |
| Importante | < 1 h | < 15 min |
| Não crítico | < 4-8 h | < 1 h |

Site institucional de cliente ≈ "importante". Meta realista inicial: **RTO ~1h,
RPO ~15-60 min.**

### 10.3. Estratégia de backup (camadas)

1. **Réplica de leitura** — não é backup (replica o erro humano na hora), mas dá
   *failover* rápido (RTO baixo) se o primário morrer.
2. **Snapshot/full diário** — `mysqldump` ou `xtrabackup` (físico, mais rápido
   para bancos grandes) de cada banco de tenant, ou do servidor inteiro.
3. **Incremental / binlog shipping** — os binlogs do MySQL enviados
   continuamente para storage externo → **Point-In-Time Recovery**: restaurar
   para "3 minutos antes do cliente apagar tudo".
4. **Uploads** — sync incremental (`rclone`, `restic`) do diretório de mídia
   para object storage, versionado.
5. **Off-site + imutável** — cópias em outra região/provedor, com
   *object lock* / retenção (protege contra ransomware e contra você mesmo).

### 10.4. Regras de ouro

- **3-2-1:** 3 cópias, 2 mídias, 1 fora do site.
- **Backup criptografado** em repouso e em trânsito (dados de cliente).
- **Restore testado** — backup não testado não existe. Rotina trimestral:
  restaurar um tenant aleatório num ambiente limpo e validar.
- **Retenção**: ex. diários por 30 dias, semanais por 3 meses, mensais por 1 ano
  (ajustar a contrato/LGPD).
- **Runbook de DR** escrito: passo a passo de "primário caiu", "um tenant pediu
  restore", "datacenter inteiro caiu".
- **Restore granular por tenant** é a grande vantagem do banco-por-tenant sobre
  o schema-compartilhado — manter esse modelo facilita muito o DR.

---

## 11. Segurança e isolamento

- **Isolamento por design:** `tenant_id` nos dados, `TenantContext` no runtime,
  auth ciente do tenant. Nunca confiar só no `WHERE` da aplicação.
- **Row-Level Security** (se um dia for schema-compartilhado): política no banco
  que recusa linhas fora do tenant atual. MySQL não tem RLS nativo como o
  PostgreSQL — simula-se com VIEWs + `CONNECTION_ID`/variável de sessão, ou
  garante-se no repositório central. **É mais um motivo para preferir
  banco-por-tenant.**
- **Segredos:** `config.php` fora do Git (já está). Em produção, credenciais em
  variável de ambiente ou cofre (Vault, SOPS, secrets do provedor), não em
  arquivo no webroot. Bloquear acesso HTTP a `admin/config`, `admin/model`,
  `.database` (o `.htaccess` já faz; replicar no Nginx).
- **Autenticação:** o `AuthController` já tem CSRF, bloqueio por tentativas,
  regeneração de sessão, política de senha forte. Adicionar para SaaS: 2FA/MFA
  (TOTP) ao menos para admin da plataforma; opcional SSO por tenant.
- **Superfície:** Composer com `composer audit`; PHP e libs sempre em versão
  suportada; headers de segurança (CSP, HSTS, X-Frame-Options); WAF na borda.
- **LGPD / privacidade:** contrato de tratamento de dados com o cliente
  (você é *operador*, o cliente é *controlador*); registro de onde os dados
  ficam; processo de exclusão/portabilidade; **não vazar PII de um tenant nos
  logs/dashboards de observabilidade** (erro comum citado na pesquisa).
- **Auditoria:** trilha de ações sensíveis (login admin, impersonação da
  plataforma, mudança de permissão, exclusão de conteúdo).
- **Isolamento de processo (opcional, forte):** PHP-FPM *pool por tenant* rodando
  como usuário Unix distinto, ou contêiner por tenant — impede que um upload PHP
  malicioso de um cliente leia arquivos de outro. Custo: mais RAM.

---

## 12. Observabilidade, métricas e billing

### 12.1. Três pilares + dimensão tenant

- **Logs** centralizados (Loki/Grafana, ELK, ou um serviço — Betterstack,
  Papertrail). Todo log carrega `tenant_id`.
- **Métricas** (Prometheus + Grafana): latência, taxa de erro, workers PHP-FPM,
  conexões MySQL, replication lag, fila de jobs — **e por tenant**: requests/s,
  erros, tempo de query, tamanho do banco, uso de disco.
- **Tracing** (opcional nessa escala): OpenTelemetry se as requisições ficarem
  complexas.
- **Uptime externo:** UptimeRobot / Betterstack pingando os domínios.
- **Alertas:** primário de banco fora, disco > 85%, réplica atrasada > X,
  taxa de erro de um tenant subindo, provisionamento falhando, backup não
  concluído.

### 12.2. Metering (medição de uso para cobrança)

Registrar por tenant/mês em `uso_mensal`: nº de páginas/conteúdos, armazenamento
(banco + uploads), pageviews do site público, envios de e-mail, chamadas de API.
Um cron diário agrega. Isso alimenta:

- **Enforcement de plano:** bloquear criação acima do limite, avisar em 80%.
- **Faturamento:** integração com gateway (Stripe, ou no Brasil Pagar.me,
  Iugu, Asaas, Vindi) — assinatura recorrente + cobrança por excedente.
- **Dashboard do cliente:** "você usou 3.2 GB de 5 GB".

---

## 13. CI/CD e migrações em frota

- **Pipeline** (push na `main`): `php -l` em tudo → PHPStan/Psalm → PHPUnit →
  build do pacote → deploy.
- **Deploy** atômico: subir nova versão para um diretório novo, trocar o
  symlink `current`, recarregar PHP-FPM. Rollback = trocar o symlink de volta.
  (`Deployer` faz isso pronto para PHP.)
- **Migrações:** o deploy **não** roda migração automática em N bancos sem
  cuidado. Padrão seguro:
  1. Deploy do código novo, retrocompatível com o schema antigo.
  2. `FleetMigrator` roda as migrations pendentes, tenant a tenant, em janela
     controlada, com trava (Redis lock) e relatório (quais passaram, qual
     falhou, onde parou).
  3. Migrations **expand/contract**: primeiro adiciona coluna/tabela (nada
     quebra), deploy usa, depois remove o antigo numa migration seguinte.
- **Ambientes:** `dev` (Laragon) → `staging` (1 tenant de teste no servidor
  real) → `prod`.
- **Feature flags** por tenant/plano na tabela de controle (liga módulo novo só
  para quem testou).

---

## 14. Painel da plataforma vs painel do cliente

Dois "admins" diferentes:

| | `/admin` (existe hoje) | Painel da plataforma (novo) |
|---|---|---|
| Quem usa | admin/editor **do cliente** | você e sua equipe |
| Escopo | um tenant (o do host atual) | todos os tenants |
| Onde roda | subdomínio/domínio do tenant | domínio próprio seu (`console.cmssass.app`), IP restrito / VPN / 2FA |
| Funções | conteúdo, SEO, usuários, config do site | criar/suspender/exportar tenant, planos, billing, uso, saúde da frota, rodar migrações, impersonar, ver logs |
| Banco | banco do tenant | banco de controle |

O `/admin` atual praticamente não muda — ele já é "o painel de um site". O
trabalho novo é o painel da plataforma.

---

## 15. Custos — ordem de grandeza (mensal, USD)

| Item | Fase 1 (FTP) | Fase 2 (VPS) | Fase 3 (HA) |
|---|---|---|---|
| Hospedagem/servidores | N × compartilhada | 1 VPS ~US$20-40 | ~US$150-300 |
| Object storage (backup+mídia) | ~US$5 | ~US$5-15 | ~US$20-50 |
| SMTP transacional | grátis-US$15 | US$15 | US$15-50 |
| CDN/WAF | grátis (Cloudflare) | grátis-US$20 | US$20-200 |
| Monitoramento | grátis | grátis-US$20 | US$20-100 |
| **Total aprox.** | cresce com N | **~US$50-90 fixo** | **~US$250-700** |

O ponto de virada: a partir de ~10-15 clientes, o VPS único (Fase 2) já sai mais
barato **e** menos trabalhoso que N contas de hospedagem.

---

## 16. Roadmap concreto para este projeto

1. **Repo + deploy em frota** — Git central, script/CI que publica em vários
   alvos FTP a partir de uma lista.
2. **`FleetMigrator`** — evoluir o `MigracaoModel` para rodar `.database/migrations/`
   em N bancos com registro e relatório.
3. **Backup próprio** — cron `mysqldump` + mídia → R2/B2, criptografado,
   retenção definida, **teste de restore**.
4. **Health check + painel de status** — `/status.php` por instância + varredura
   central.
5. **Banco de controle** — modelar `tenants`, `dominios`, `planos`, `uso_mensal`,
   `jobs`, `admins_plataforma`.
6. **`TenantResolver` + `ConnectionManager`** — resolver tenant por host,
   trocar a origem do `DB_NAME`. Testar com 2 tenants no Laragon.
7. **VPS de staging** — Nginx + PHP-FPM + MySQL + Redis + ProxySQL; subir o
   código uma vez; 1 tenant real de teste.
8. **`Provisioner` + painel da plataforma** — criar/suspender/exportar tenant.
9. **Migrar clientes existentes** um a um para o VPS (import do banco, apontar
   DNS), mantendo o FTP antigo como fallback até validar.
10. **Fase 3** conforme volume: réplica de leitura, 2º nó de app + LB, PITR,
    domínios próprios com ACME, observabilidade por tenant, metering + billing.

Cada item entrega valor sozinho — dá para parar em qualquer ponto.

---

## 17. Glossário rápido

- **Tenant** — um cliente/instância lógica dentro do SaaS.
- **Multi-tenant** — uma aplicação serve vários tenants.
- **Multi-instância / silo** — uma cópia da aplicação por tenant.
- **Provisionar** — criar toda a infra de um tenant novo, automaticamente.
- **RPO / RTO** — perda de dado aceitável / tempo de indisponibilidade aceitável.
- **PITR** — Point-In-Time Recovery, restaurar para um instante exato.
- **Read replica** — cópia somente-leitura do banco, atualizada por replicação.
- **Connection pool** — conjunto de conexões de banco reaproveitadas.
- **Sharding** — dividir os dados por vários servidores de banco.
- **Noisy neighbor** — tenant que consome recursos e prejudica os outros.
- **Expand/contract** — migração em duas fases (adiciona, usa, remove) sem
  downtime.
- **RLS (Row-Level Security)** — o banco filtra linhas por tenant sozinho.
- **Metering** — medir uso por tenant para cobrar.
- **Blast radius** — quantos tenants um incidente afeta.

---

## 18. Fontes

- [Multi-Tenant Architecture: Database Per Tenant vs Shared Schema — Pros and Cons (DEV Community)](https://dev.to/young_gao/multi-tenant-architecture-database-per-tenant-vs-shared-schema-1n2e)
- [Multi-Tenant SaaS Architecture: Shared DB vs Database-per-Tenant (Acquaint Softtech)](https://acquaintsoft.com/blog/multi-tenant-saas-architecture-guide)
- [Multi-Tenant Architecture: How It Works, Pros, and Cons (Frontegg)](https://frontegg.com/guides/multi-tenant-architecture)
- [Multi-Tenant Database Architecture Patterns Explained (Bytebase)](https://www.bytebase.com/blog/multi-tenant-database-architecture-patterns-explained/)
- [Building SaaS with PostgreSQL — Multi-Tenancy Patterns Compared (Aditya Agrawal)](https://www.adiagr.com/blog/07-saas-postgres-multitenancy-patterns/)
- [Designing Multi-Tenancy Applications in PHP (Medium / TechTrends Digest)](https://medium.com/techtrends-digest/designing-multi-tenancy-applications-in-php-c96ed6ea33b1)
- [The developer's guide to SaaS multi-tenant architecture (WorkOS)](https://workos.com/blog/developers-guide-saas-multi-tenant-architecture)
- [Multi-Tenant SaaS Architecture: Complete Guide, Models, Design Patterns, and Scaling Strategy (Codeboxr)](https://codeboxr.com/multi-tenant-saas-architecture-complete-guide-models-design-patterns-and-scaling-strategy/)
- [RTO vs RPO: What They Mean and How To Set Targets (Veeam)](https://www.veeam.com/blog/recovery-time-recovery-point-objectives.html)
- [Building a SaaS data disaster recovery plan (Eficode)](https://www.eficode.com/blog/building-a-saas-data-disaster-recovery-plan)
- [Disaster Recovery for SaaS – A Complete 2025 Strategy Guide (AtoZdebug)](https://atozdebug.com/disaster-recovery-for-saas/)
- [High Availability Read-Write Splitting with php-mysqlnd, MySQL Replication and HAProxy (Severalnines)](https://severalnines.com/blog/high-availability-read-write-splitting-php-mysqlnd-mysql-replication-and-haproxy/)
- [MySQL High Availability: Techniques to Ensure Uptime (ProxySQL Blog)](https://proxysql.com/blog/mysql-high-availability/)
- [MySQL Router: Optimise Read/Write Splitting & Load Balancing (Mafiree)](https://www.mafiree.com/blog/mysql-router-load-balancing)
- [Enhancing Your Database Connection Pooling for Improved Performance (ProxySQL Blog)](https://proxysql.com/blog/database-connection-pool/)
- [Effective Strategies for Managing Database Connection Limits in Multi-Tenant Microservices (Medium)](https://medium.com/@vikrantdheer/managing-max-global-connection-limits-per-tenant-in-scalable-microservices-789b4540cf81)
- [PgBouncer at Scale: 10K+ Connections Multi-Tenant Postgres (DZone)](https://dzone.com/articles/database-connection-pooling-at-scale-pgbouncer-mul)
- [How to Build a Multi-Tenant SaaS Application with Azure App Service and tenant-specific custom domains (OneUptime)](https://oneuptime.com/blog/post/2026-02-16-how-to-build-a-multi-tenant-saas-application-with-azure-app-service-and-tenant-specific-custom-domains/view)
- [Demystifying Cloudflare for SaaS: Automating Custom Hostnames and SSL at Scale (Medium / Silversky)](https://medium.com/@silverskytechnology/demystifying-cloudflare-for-saas-automating-custom-hostnames-and-ssl-at-scale-74db747291a4)
- [Practical Multi-Tenant SaaS Provisioning and Automated Onboarding (Medium / Kodekx)](https://kodekx-solutions.medium.com/practical-multi-tenant-saas-provisioning-and-automated-onboarding-3bb6fdd3e84f)
- [Custom Domains And Subdomains For Multi-Tenant SaaS (DCHost)](https://www.dchost.com/blog/en/custom-domains-and-subdomains-for-multi-tenant-saas/)
- [Tenant routing strategies for SaaS applications on AWS (AWS Networking & Content Delivery Blog)](https://aws.amazon.com/blogs/networking-and-content-delivery/tenant-routing-strategies-for-saas-applications-on-aws)
- [Multisite CMS Tradeoffs Every Team Should Know (Pantheon)](https://pantheon.io/learning-center/cms/multisite)
- [Modern SaaS architecture: A practical guide for growth (AWS)](https://aws.amazon.com/isv/resources/modern-saas-architecture/)
- [SaaS Multi-Tenancy Explained: Pros, Cons & Best Practices (Frontegg)](https://frontegg.com/blog/saas-multitenancy)

*Pesquisa compilada em 2026-08-27. Revisar links e números de dimensionamento/custo antes de decisões de compra.*
