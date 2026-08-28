DIRETRIZES FUNDAMENTAIS
========================

FOCO: Diretrizes imprescindíveis para desenvolver sites com CMSs personalizados/exclusivos e aplicações.

STACK DE DESENVOLVIMENTO
------------------------
* PHP 8+
* HTML 5+
* CSS 5+ (BOOTSTRAP)
* JAVASCRIPT (JQUERY LIBRARY)
* MYSQL 5+

PADRÕES A SEREM SEGUIDOS
---------------------------
* POO - Programação Orientada à Objetos
* MVC - Padão Model, View e Controller
* Design Patterns

REGRAS A SEREM SEGUIDAS
--------------------------
1. JAMAIS implementar a inclusão de imagens diretamente em banco de dados. Deve ser salvo o caminho da imagem.
2. JAMAIS implementar a inclusão de imagens diretamente no html em formato base64 ou qualquer outra criptografia.
3. É OBRIGATÓRIO que todas as URLs sejam "amigáveis", ou seja, NUNCA apresentar no navegador parâmetros de sistema.
4. É OBRIGATÓRIA a implementação de recursos de segurança avançada de navegação, contra hackers e ataques de acesso a arquivos e banco de dados.
5.


ESTRUTURA BASE DO SITE/CMS
-----------------------------
* Sistema de autenticação com ao menos dois níveis de usuários básico (Administrador e editor).
* Sistema de roteamento para criar as URLs amigáveis.
* Sistema de SEO para o site para que seja altamente indexado nos sistemas de buscas.
* Sistema de página temporária e site em manutenção para serem usados durante o desenvolvimento e manutenção do site/sistema.
* Sistema de permissões de usuários, onde se configura as ações que cada usuário pode realizar. O usuário administrador não pode ter suas permissões editáveis via aplicação.
* Menu de navegação integrado ao sistema de permissões de usuários para controlar as ações do usuário logado.
* Sistema de debug que deve apresentar mensagens claras dos erros ocorridos. Os erros devem ser enumerados de forma que não se repitam e devem ser gravados em um arquivo de texto/configuração exclusivo.
* Sistema de migração para manter um arquivo com o schema completo do banco de dados e para envio e execução de alterações na estrutura de banco de dados durante o desenvolvimento e manutenção do site.
