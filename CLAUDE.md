# snfotoesportes / cmssaas — CMS (esqueleto)

## Visão geral

Este diretório contém **apenas o esqueleto genérico de um CMS** em PHP 8 + MySQL
(padrão MVC simples), sem nenhuma página pública de conteúdo e sem identidade de
negócio própria ainda.

O esqueleto foi **copiado do projeto `crinstalacoeseletricas`** (que por sua vez
o herdou do projeto `tpmfc`). O nome de marca foi trocado para **`cmssaas`**
(fallback em `helpers.php` / `ConfiguracaoSiteModel.php` e DEFAULT do
`schema.sql`), os seeds do projeto de origem foram removidos e as credenciais de
produção limpas de `config.php`. Falta o site público e os arquivos estáticos
(ver "Pendências" abaixo).

Estado atual:

- Admin (`/admin`) — estrutura de arquivos completa: autenticação, permissões,
  usuários, perfil, configurações do site, configurações de contato e SEO.
- Banco de dados — **não configurado e não importado**. `admin/config/config.php`
  ainda tem credenciais do projeto de origem; `.database/schema.sql` existe mas
  nunca foi rodado em nenhum banco. Enquanto isso, qualquer tela do admin que
  dependa do banco não funciona de verdade.
- Site público — **não existe**. Não há `index.php` nem páginas internas nem
  `partials/` nem `assets/`.

## Stack

- **PHP 8** (Apache / Laragon em desenvolvimento), sem framework, sem build.
- **MySQL 5+** via PDO (`admin/model/Database.php`, conexão singleton).
- **Bootstrap 5.3.8** local em `libs/bootstrap/` (CSS + bundle JS).
- **jQuery** (`libs/jquery/jquery.min.js`), **SweetAlert2** (`libs/sweetalert2/`)
  e **Summernote** (`libs/summernote/`, ainda sem nenhuma tela que o use).
- Padrões: POO, MVC (model / controller / view), URLs amigáveis via `.htaccess`.

## Estrutura de pastas (real, hoje)

```
/
├── .gitignore                config.php, mídia de upload e uploads_pendentes/*
├── .htaccess                 roteamento de URL amigável + bloqueios de segurança
├── CLAUDE.md                 este arquivo
├── README.md                 diretrizes fundamentais do desenvolvedor (NÃO editar)
├── manutencao.php            tela "site em manutenção" (pública, /manutencao)
├── robots.php                robots.txt dinâmico (servido em /robots.txt)
├── sitemap.php               sitemap.xml dinâmico (servido em /sitemap.xml)
│
├── assets/                   estáticos próprios do projeto (vazio por enquanto)
│   ├── css/                  (previsto: style.css)
│   ├── img/                  (previsto: favicon.jpg, logo…)
│   └── js/                   (previsto: admin.js)
│
├── .database/
│   ├── schema.sql            schema completo do CMS (só estrutura genérica) — NÃO importado ainda
│   ├── migrations/           histórico de migrations aplicadas (vazio; convenção NNN_descricao.sql)
│   └── uploads_pendentes/    estágio temporário de migrations enviadas pelo admin
│
├── libs/
│   ├── bootstrap/            Bootstrap 5.3.8 (css/ + js/)
│   ├── jquery/               jquery.min.js
│   ├── summernote/           editor rich-text (sem uso atual)
│   └── sweetalert2/          alertas/confirmações do admin
│
└── admin/
    ├── config/
    │   ├── base_url.php       define BASE_URL (detecta subpasta automaticamente)
    │   └── config.php         credenciais do banco + papéis (ROLE_ADMIN/ROLE_EDITOR) + CMS_AMBIENTE_LOCAL
    │
    ├── model/
    │   ├── Database.php               conexão PDO única
    │   ├── helpers.php                funções cms_* (assets versionados, config do site, SEO, flash/SweetAlert, senha forte, PIN, ícones SVG…)
    │   ├── UserModel.php              usuários, hash de senha, bloqueio por tentativas
    │   ├── PermissaoModel.php         catálogo de permissões e vínculo usuário↔permissão
    │   ├── ResetSenhaModel.php        tokens de recuperação de senha (hash SHA-256, 15 min, uso único)
    │   ├── UploadHelper.php           salvar arquivo enviado (grava caminho, nunca o binário no banco)
    │   ├── ConfiguracaoSiteModel.php  registro único: nome/slogan/logo/favicon + página de manutenção
    │   ├── ConfiguracaoContatoModel.php  registro único: endereço, telefones, e-mails, redes sociais
    │   ├── ConfiguracaoSeoModel.php   registro único: meta padrão, Open Graph, verificações, Analytics
    │   ├── SeoPaginaModel.php         SEO por página fixa do site
    │   └── MigracaoModel.php          execução/registro de migrations enviadas pelo admin
    │
    ├── controllers/
    │   ├── AuthController.php               login/logout, CSRF, bloqueio por tentativas, política de senha, requireRole/requirePermission
    │   ├── UsuarioController.php            CRUD de usuários
    │   ├── PermissaoController.php          CRUD de permissões
    │   ├── SenhaController.php              recuperação e troca de senha
    │   ├── PerfilController.php             edição do próprio perfil
    │   ├── ConfiguracaoSiteController.php   salvar Configurações do Site
    │   ├── ConfiguracaoContatoController.php salvar Configurações de Contato (só a config; sem inbox de mensagens)
    │   ├── ConfiguracaoSeoController.php    salvar Configurações de SEO
    │   ├── SeoPaginaController.php          editar SEO de uma página fixa
    │   └── MigracaoController.php           enviar/executar migration no banco de produção
    │
    ├── views/
    │   ├── partials/header.php   layout do admin: <head>, sidebar sanfona (grupos Configurações / Usuário), badges de ambiente
    │   ├── partials/footer.php   scripts (jQuery, Bootstrap, SweetAlert2, assets/js/admin.js), confirmação js-confirm, flash
    │   ├── dashboard.php         painel pós-login (praticamente vazio, ponto de extensão)
    │   ├── login.php             formulário de login
    │   ├── unauthorized.php      tela 403
    │   ├── configuracoes-site/form.php
    │   ├── configuracoes-contato/form.php
    │   ├── seo/form.php · seo/pagina-form.php
    │   ├── perfil/form.php
    │   ├── permissoes/list.php · permissoes/form.php
    │   ├── senha/ (recuperar-identidade, recuperar-token, recuperar-invalido, trocar-inicial)
    │   └── usuarios/list.php · usuarios/form.php
    │
    └── (entry-points na raiz de admin/)
        dashboard.php, login.php, logout.php, perfil.php,
        permissoes.php, permissoes-form.php,
        usuarios.php, usuarios-form.php,
        seo.php, seo-paginas-form.php,
        configuracoes-site.php, configuracoes-contato.php,
        recuperar-senha.php, recuperar-senha-token.php, trocar-senha-inicial.php,
        remover-imagem-ajax.php
```

## Padrão dos entry-points do admin

Cada arquivo `.php` na raiz de `admin/` é um controlador de página fino: faz
`require` do controller, chama a checagem de acesso e, no fim, `require` da view
correspondente em `admin/views/`.

```php
require_once __DIR__ . '/controllers/AuthController.php';
AuthController::requireRole( array( ROLE_ADMIN, ROLE_EDITOR ) );   // ou ::requirePermission('chave')
// ... trata GET/POST ...
require __DIR__ . '/views/<pasta>/<arquivo>.php';
```

- Telas restritas hoje usam `requireRole` com `ROLE_ADMIN` — **nenhum controller
  chama `requirePermission()` ainda**. As linhas da tabela `permissoes` só
  passam a existir quando um módulo com acesso de editor for construído.
- Views incluem `partials/header.php` (define `$page_title` antes) e
  `partials/footer.php`.

## Banco de dados

`.database/schema.sql` recria (DROP + CREATE) só as tabelas genéricas do CMS:

| Tabela | Função |
|---|---|
| `usuarios` | contas; papéis `administrador` / `editor`; bloqueio por tentativas; PIN |
| `permissoes` + `usuario_permissoes` | permissões concedidas a editores (vazia) |
| `reset_senha_tokens` | recuperação de senha (só hash do token) |
| `seo_paginas` | SEO por página fixa (vazia; linhas entram por migration junto com as páginas do site) |
| `configuracoes_seo` | registro único (sem seed — `garantirRegistro()` cria em runtime) |
| `configuracoes_site` | registro único (sem seed — criado em runtime com `nome_site` = `cmssaas` via DEFAULT) |
| `configuracoes_contato` | registro único (sem seed — criado vazio em runtime; preenchido pelo CRUD do admin) |
| `migracoes_log` | histórico informativo de migrations |

**Todas as tabelas são criadas vazias.** O único `INSERT` do `schema.sql` é o do
usuário administrador padrão / de desenvolvimento:

- **E-mail:** `snfotoesportes@gmail.com`
- **Senha:** `SnFoto@Dev2026!` (hash bcrypt no arquivo; `senha_provisoria = 0`,
  não força troca no primeiro login — trocar em produção)
- Papel `administrador` = acesso total (fixo no `AuthController`, não usa a
  tabela `permissoes`).

Migrations: convenção `NNN_descricao_curta.sql` em `.database/migrations/`,
numeração sequencial sem reaproveitar números. O arquivo é histórico/backup, não
é lido em runtime.

## Roteamento (`.htaccess`)

- `/admin/entrar`, `/admin/sair`, `/admin/painel`, `/admin/acesso-negado`,
  `/admin/recuperar-senha[/{token}]`, `/admin/trocar-senha-inicial`.
- CRUDs `(usuarios|permissoes)`: `/admin/{e}`, `/{e}/novo`, `/{e}/editar/{id}`,
  `/{e}/excluir/{id}`, `/{e}/ativar/{id}`.
- `/admin/seo`, `/admin/seo/paginas/editar/{id}`, `/admin/configuracoes-site`,
  `/admin/configuracoes-contato`, `/admin/perfil`, `/admin/usuarios/desbloquear/{id}`.
- Público: `/sitemap.xml` → `sitemap.php`, `/robots.txt` → `robots.php`, e
  remoção do `.php` de qualquer página da raiz (só se o arquivo existir).
- Bloqueios: acesso direto a `admin/(model|controllers|config)/` e a `.database/`
  retorna 403.

## Páginas utilitárias públicas

- **`manutencao.php`** — tela "site em manutenção", fora do layout do site.
  Exibida no lugar da home quando a página temporária está ativada em
  Configurações do Site. Usa `cms_bloquear_se_manutencao()` (em `helpers.php`)
  para redirecionar visitantes não logados; usuário logado no admin continua
  navegando para pré-visualizar.
- **`robots.php`** — conteúdo fixo no código de propósito (um erro de digitação
  no admin poderia desindexar o site inteiro); só a linha `Sitemap:` é dinâmica.
- **`sitemap.php`** — gera `<url>` para as páginas de `$paginasFixas`, pulando as
  marcadas `noindex` em SEO por Página. Toda leitura ao banco em `try/catch`.

## Convenções importantes

- **`BASE_URL`** (`admin/config/base_url.php`): prefixo de pasta (`''` ou
  `/subpasta`), detectado automaticamente. **Todo** link/redirect/form do admin
  usa `BASE_URL . '/...'` na frente. Não confundir com `cms_url_absoluta()` em
  `helpers.php`, que monta URL completa com esquema+host (canonical, og:url,
  sitemap).
- **`cms_asset_url('assets/...')`**: versiona CSS/JS pelo `filemtime` (`?v=…`)
  para furar cache após deploy por FTP.
- **`config.php` detecta ambiente sozinho** (`localhost`/`127.0.0.1` → local,
  senão produção) e escolhe as credenciais — nunca voltar a manter dois blocos
  de `define()` comentados manualmente. `CMS_AMBIENTE_LOCAL` alimenta os badges
  "Dev / Test" vs "Produção" na sidebar.
- **Imagens**: sempre gravar o caminho do arquivo (via `UploadHelper`), nunca o
  binário no banco nem base64 no HTML (regra do `README.md`).
- **Ações destrutivas no admin**: `<form class="js-confirm" data-confirm-*>` —
  nunca `confirm()` nativo. Mensagens pós-redirect via `cms_flash_definir()` /
  `cms_flash_renderizar()` (SweetAlert2).
- **Segurança do login** (`AuthController`): CSRF, `session_regenerate_id` no
  login, bloqueio de 15 min após 5 tentativas, mensagem genérica sem revelar se
  o e-mail existe, política de senha forte (`cms_senha_forte()`: 12+ caracteres,
  maiúscula/minúscula/número/especial), troca obrigatória de senha provisória.
- **Páginas públicas nunca quebram por causa do banco**: leitura sempre em
  `try/catch`, com fallback para valor vazio/padrão.

## Pendências (o que falta para virar um projeto de verdade)

1. **`assets/js/admin.js` ausente** — a pasta `assets/` (`img/`, `js/`, `css/`)
   já existe (vazia). Falta criar `assets/js/admin.js` (tabela avançada,
   `data-label`, botão remover imagem — referenciado em
   `admin/views/partials/footer.php`); `manutencao.php` também referencia
   `assets/css/style.css` e `helpers.php` cai para `assets/img/favicon.jpg`.
2. **Site público inexistente** — `.htaccess` e `sitemap.php` já apontam para
   `index.php`, `quem-somos.php`, `servicos.php`, `cases.php`,
   `fale-conosco.php` e um `partials/` que ainda não existem. Definir as páginas
   reais do site e ajustar `$paginasFixas` / `seo_paginas`. (`sitemap.php` só é
   revisto quando essas páginas existirem.)
3. **Banco de dados** — será criado manualmente, importando `.database/schema.sql`.
   `admin/config/config.php`: bloco local aponta para o banco `snfotoesportes`
   (usuário `root`, sem senha — padrão Laragon); **bloco de produção zerado**,
   preencher ao configurar a hospedagem. Depois de importar, criar `001_*.sql`
   como primeira migration.

*(Feito: marca → `cmssaas`; `assets/{img,js,css}/` criadas; `schema.sql` sem
seeds (só o admin de desenvolvimento); credenciais de produção do projeto de
origem removidas de `config.php`; repositório git inicializado com `.gitignore`
— `admin/config/config.php`, mídia de upload e `.database/uploads_pendentes/*`
ignorados.)*
