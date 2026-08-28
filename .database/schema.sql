-- ============================================================
-- cmssaas — Schema do banco de dados
--
-- ATENÇÃO: este script APAGA e recria todas as tabelas listadas
-- abaixo (DROP TABLE + CREATE TABLE), garantindo que a estrutura
-- final bata exatamente com este arquivo, mesmo que o banco já
-- tenha alguma dessas tabelas de uma tentativa de importação
-- anterior com estrutura desatualizada. NÃO rode isso num banco
-- de produção que já tenha dados reais que você queira manter —
-- nesse caso, peça uma migração incremental em vez deste arquivo.
--
-- Este arquivo NÃO cria o banco de dados em si — o banco (nos dois
-- ambientes, local e produção) já foi criado separadamente; este
-- script só cria as tabelas dentro do banco selecionado.
--
-- Como importar:
--   1. No phpMyAdmin (ou cliente equivalente), selecione o banco
--      de dados correto (local ou produção) ANTES de importar —
--      isso define o contexto de qual banco vai receber as tabelas.
--   2. Vá em Importar, escolha este arquivo e confirme.
--   3. Confira admin/config/config.php: os dados de conexão (nome do
--      banco, usuário e senha) de cada ambiente já devem estar
--      preenchidos lá antes de rodar este script.
--
-- Este é o ESQUELETO inicial do CMS — só a estrutura genérica de
-- framework (autenticação, permissões, configurações do site/contato,
-- SEO e log de migrations). Nenhuma tabela de módulo de conteúdo de
-- negócio existe ainda — elas entram depois, via migration própria em
-- .database/migrations/.
--
-- Todas as tabelas são criadas VAZIAS. O único INSERT é o do usuário
-- administrador padrão/de desenvolvimento (abaixo). Os singletons
-- (configuracoes_seo, configuracoes_site, configuracoes_contato) não
-- têm INSERT: cada um é criado sob demanda em runtime pelo respectivo
-- Model (garantirRegistro()).
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Apaga as tabelas na ordem certa (dependentes antes das
-- referenciadas), pra funcionar mesmo que o importador não
-- mantenha o FOREIGN_KEY_CHECKS=0 entre uma instrução e outra.
DROP TABLE IF EXISTS usuario_permissoes;
DROP TABLE IF EXISTS reset_senha_tokens;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS permissoes;
DROP TABLE IF EXISTS seo_paginas;
DROP TABLE IF EXISTS configuracoes_seo;
DROP TABLE IF EXISTS configuracoes_site;
DROP TABLE IF EXISTS configuracoes_contato;
DROP TABLE IF EXISTS migracoes_log;

-- ------------------------------------------------------------
-- Tabela: usuarios
-- Dois papéis: administrador (acesso total, permissões fixas e não
-- editáveis pelo app) e editor (acesso controlado pela tabela de
-- permissões abaixo — cada editor pode ter um conjunto diferente).
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome                  VARCHAR(150)        NOT NULL,
  apelido               VARCHAR(80)         NULL,
  nome_usuario          VARCHAR(60)         NULL,
  email                 VARCHAR(190)        NOT NULL,
  telefone              VARCHAR(30)         NULL,
  foto_url              VARCHAR(255)        NULL,
  senha_hash            VARCHAR(255)        NOT NULL,
  senha_provisoria      TINYINT(1)          NOT NULL DEFAULT 1,
  tentativas_falhas     INT UNSIGNED        NOT NULL DEFAULT 0,
  bloqueado_ate         DATETIME            NULL,
  pin_hash              VARCHAR(255)        NULL,
  pin_tentativas_falhas INT UNSIGNED        NOT NULL DEFAULT 0,
  pin_bloqueado_ate     DATETIME            NULL,
  papel                 ENUM('administrador', 'editor') NOT NULL DEFAULT 'editor',
  ativo                 TINYINT(1)          NOT NULL DEFAULT 1,
  criado_em             DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em         DATETIME            NULL     ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_usuarios_email (email),
  UNIQUE KEY uk_usuarios_nome_usuario (nome_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Usuário administrador padrão / de desenvolvimento.
-- Acesso total ao admin (papel = 'administrador' — as permissões do
-- administrador são fixas no código, ver AuthController; a tabela
-- permissoes/usuario_permissoes não se aplica a ele).
--
-- E-mail: snfotoesportes@gmail.com
-- Senha:  SnFoto@Dev2026!
--
-- senha_provisoria = 0: por ser um admin de desenvolvimento, não força
-- a troca de senha no primeiro login. Em produção, troque a senha (ou
-- recrie este usuário com senha_provisoria = 1) assim que possível.
--
-- O hash abaixo foi gerado com password_hash($senha, PASSWORD_DEFAULT)
-- do PHP (bcrypt, compatível com password_verify()). Para gerar outro:
--   echo password_hash('sua_senha_aqui', PASSWORD_DEFAULT);
-- ------------------------------------------------------------
INSERT IGNORE INTO usuarios (nome, apelido, email, senha_hash, senha_provisoria, papel, ativo)
VALUES (
  'Administrador',
  NULL,
  'snfotoesportes@gmail.com',
  '$2y$10$6mkMKOEsMgRF6eSyVnU5VupjaSfwZNUOc8HMyoJ8IhsI/uS/Vtkvi',
  0,
  'administrador',
  1
);

-- ------------------------------------------------------------
-- Permissões — catálogo de módulos do admin que podem ser
-- concedidos individualmente a um usuário "editor". O usuário
-- "administrador" sempre tem acesso total, de forma fixa no
-- código (AuthController) — nunca é controlado por esta tabela
-- e não é editável pela tela de permissões.
--
-- Começa vazia de propósito: hoje todas as telas do admin deste
-- projeto (Configurações do Site, SEO, Usuários, Permissões) são
-- restritas a 'administrador' (ver $gruposMenu em
-- admin/views/partials/header.php, itens 'role_admin') — nenhum
-- módulo ainda usa AuthController::requirePermission('chave'). As
-- linhas desta tabela são cadastradas pela própria tela de
-- Permissões, conforme novos módulos com acesso de editor forem
-- construídos (ex.: um futuro módulo de Portfólio).
-- ------------------------------------------------------------
CREATE TABLE permissoes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chave      VARCHAR(40)   NOT NULL,
  rotulo     VARCHAR(100)  NOT NULL,
  descricao  VARCHAR(255)  NULL,
  UNIQUE KEY uk_permissoes_chave (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Vínculo usuário <-> permissão (só é consultado para usuários
-- com papel = 'editor'; para 'administrador' é ignorado).
-- ------------------------------------------------------------
CREATE TABLE usuario_permissoes (
  usuario_id    INT UNSIGNED NOT NULL,
  permissao_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (usuario_id, permissao_id),
  CONSTRAINT fk_up_usuario   FOREIGN KEY (usuario_id)   REFERENCES usuarios (id)   ON DELETE CASCADE,
  CONSTRAINT fk_up_permissao FOREIGN KEY (permissao_id) REFERENCES permissoes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tokens de recuperação de senha. O token em si (string aleatória
-- que vai na URL) NUNCA é gravado em texto puro — só o hash SHA-256
-- dele. Cada token vale por 15 minutos e só pode ser usado uma vez.
-- ------------------------------------------------------------
CREATE TABLE reset_senha_tokens (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT UNSIGNED NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  expira_em   DATETIME     NOT NULL,
  usado       TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_reset_token_hash (token_hash),
  CONSTRAINT fk_reset_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- SEO por página fixa do site. Linhas fixas, só edição — sem tela de
-- criar/excluir no admin. Criada VAZIA: as linhas (uma por página
-- pública real) entram por migration quando as páginas do site forem
-- definidas — devem bater com as chaves de $paginasFixas em sitemap.php.
-- ------------------------------------------------------------
CREATE TABLE seo_paginas (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chave          VARCHAR(40)   NOT NULL,
  rotulo         VARCHAR(100)  NOT NULL,
  seo_titulo     VARCHAR(70)   NULL,
  seo_descricao  VARCHAR(200)  NULL,
  seo_imagem     VARCHAR(255)  NULL,
  seo_noindex    TINYINT(1)    NOT NULL DEFAULT 0,
  atualizado_em  DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_seo_paginas_chave (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Configurações gerais de SEO e Analytics (registro único, id = 1).
-- Sem coluna de robots.txt de propósito: o conteúdo fica fixo no
-- código (robots.php), pra não correr o risco de um erro de digitação
-- no admin bloquear o site inteiro de ser indexado. Sem INSERT aqui —
-- ConfiguracaoSeoModel::garantirRegistro() cria a linha (id=1) sob
-- demanda, na primeira leitura/gravação.
-- ------------------------------------------------------------
CREATE TABLE configuracoes_seo (
  id                        TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  meta_descricao_padrao     VARCHAR(200)  NOT NULL DEFAULT '',
  og_imagem_padrao          VARCHAR(255)  NULL,
  twitter_usuario           VARCHAR(50)   NULL,
  google_site_verification  VARCHAR(255)  NULL,
  facebook_domain_verification VARCHAR(255) NULL,
  facebook_app_id           VARCHAR(50)   NULL,
  google_analytics_id       VARCHAR(50)   NULL,
  atualizado_em             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_configuracoes_seo_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Configurações gerais do site (registro único, id sempre = 1).
-- Controla a identidade (nome/slogan/descrição/logo/favicon) e a
-- página temporária/manutenção que substitui a home quando ativada.
-- Sem INSERT aqui — ConfiguracaoSiteModel::garantirRegistro() cria a
-- linha (id=1) sob demanda, usando o DEFAULT 'cmssaas' de nome_site.
-- ------------------------------------------------------------
CREATE TABLE configuracoes_site (
  id                        TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  nome_site                 VARCHAR(150) NOT NULL DEFAULT 'cmssaas',
  slogan                    VARCHAR(150) NOT NULL DEFAULT '',
  descricao                 VARCHAR(255) NOT NULL DEFAULT '',
  logo_url                  VARCHAR(255) NULL,
  favicon_url               VARCHAR(255) NULL,
  pagina_temporaria_ativa   TINYINT(1)   NOT NULL DEFAULT 0,
  pagina_temporaria_titulo  VARCHAR(150) NOT NULL DEFAULT '',
  pagina_temporaria_texto   TEXT         NULL,
  atualizado_em             DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_configuracoes_site_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Configurações institucionais de contato (registro único, id = 1):
-- endereço, telefones, e-mails e redes sociais. Editável pelo CRUD do
-- admin (ConfiguracaoContatoController / /admin/configuracoes-contato).
-- Sem INSERT aqui — ConfiguracaoContatoModel::garantirRegistro() cria a
-- linha (id=1) vazia sob demanda; os campos são preenchidos pelo admin.
-- whatsapp_url guarda só o número principal.
-- ------------------------------------------------------------
CREATE TABLE configuracoes_contato (
  id               TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  endereco         VARCHAR(255) NOT NULL DEFAULT '',
  telefone         VARCHAR(40)  NOT NULL DEFAULT '',
  email_diretoria  VARCHAR(150) NOT NULL DEFAULT '',
  email_imprensa   VARCHAR(150) NOT NULL DEFAULT '',
  instagram_url    VARCHAR(255) NOT NULL DEFAULT '',
  facebook_url     VARCHAR(255) NOT NULL DEFAULT '',
  whatsapp_url     VARCHAR(255) NOT NULL DEFAULT '',
  mapa_url         VARCHAR(255) NOT NULL DEFAULT '',
  atualizado_em    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_configuracoes_contato_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Histórico de migrations executadas neste banco (registro só
-- informativo, não controla o que pode ser reenviado — ver
-- admin/model/MigracaoModel.php). Também é auto-criada sob demanda
-- pelo model, então esta tabela é opcional numa importação fresca.
-- ------------------------------------------------------------
CREATE TABLE migracoes_log (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  arquivo       VARCHAR(255) NOT NULL,
  executado_em  DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
