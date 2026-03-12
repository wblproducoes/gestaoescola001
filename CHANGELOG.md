# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Versionamento Semântico](https://semver.org/lang/pt-BR/).

---

## [2.0.0] - 2026-03-11

### 🎉 Lançamento Inicial - Sistema de Gestão Escolar

Primeira versão completa do sistema MVC profissional com arquitetura moderna e foco em segurança.

### ✨ Adicionado

#### 🏗️ Arquitetura Core
- **Front Controller Pattern** - Ponto único de entrada via `public/index.php`
- **Dependency Injection Container** - Gerenciamento de dependências com singleton pattern
- **Router Avançado** - Suporte a rotas dinâmicas (`/users/{id}`), grupos e middleware pipeline
- **Request/Response Abstractions** - Objetos imutáveis para manipulação HTTP
- **Environment Loader** - Carregamento seguro de variáveis de ambiente com validação
- **Session Manager** - Gerenciamento de sessão com hardening completo
- **Database Layer** - Abstração PDO com prepared statements nativos
- **Twig Integration** - Motor de templates com auto-escape e extensões customizadas

#### 🔐 Segurança
- **CSRF Protection** - Token Synchronizer Pattern com validação timing-safe
- **Session Security**
  - HttpOnly e SameSite cookies
  - Regeneração de ID após login (previne Session Fixation)
  - Fingerprint validation (IP + User-Agent)
  - Regeneração periódica automática (15 minutos)
- **Password Hashing** - Argon2id com parâmetros otimizados (64MB memory, 4 iterations)
- **SQL Injection Prevention** - Prepared statements reais (não emulados)
- **XSS Protection** - Auto-escape em templates Twig + sanitização de inputs
- **Rate Limiting** - Proteção contra brute force em endpoints sensíveis
- **Security Headers Middleware**
  - X-Content-Type-Options: nosniff
  - X-Frame-Options: DENY
  - X-XSS-Protection: 1; mode=block
  - Referrer-Policy: strict-origin-when-cross-origin
  - Cache-Control: no-store (dados sensíveis)
  - Permissions-Policy: restrições de APIs do navegador

#### 🔑 Sistema de Autenticação
- **Registro de Usuários**
  - Validação de e-mail e senha forte (mínimo 8 caracteres)
  - Hash Argon2id com rehashing automático
  - Proteção contra e-mails duplicados
  - Rate limiting no endpoint de registro
- **Login Seguro**
  - Proteção contra timing attacks
  - Regeneração de token CSRF após login
  - Rehashing transparente de senhas antigas
  - Flash messages para feedback ao usuário
- **Logout**
  - Destruição completa da sessão
  - Remoção de cookies
- **Middleware de Autenticação** - Proteção de rotas privadas

#### 📊 Dashboard
- Área protegida para usuários autenticados
- Exibição de dados do usuário logado
- Sistema de temas (dark/light) por usuário

#### 📄 Sistema de PDF
- **Geração de PDF**
  - Conversão de templates Twig para PDF
  - Suporte a múltiplos tamanhos de papel (A4, Letter, etc.)
  - Orientação portrait/landscape
  - Proteção contra remote code execution (PHP e URLs remotas desabilitadas)
- **Parser de PDF**
  - Extração de texto de arquivos PDF
  - Extração de metadados
  - Validação de tipo MIME real (não apenas extensão)
  - Limite de tamanho de arquivo (10MB)
  - Proteção contra upload de arquivos maliciosos

#### 🎨 Templates
- **Layouts Base** - Sistema de herança de templates
- **Páginas de Autenticação**
  - Login form com CSRF protection
  - Registro form com validação client-side
- **Dashboard** - Interface responsiva
- **Páginas de Erro**
  - 404 - Página não encontrada
  - 500 - Erro interno do servidor

#### 🗄️ Camada de Dados
- **Model Base** - Active Record pattern simplificado
  - Proteção contra Mass Assignment (fillable attributes)
  - Métodos CRUD seguros (find, where, create, update, delete)
  - Validação de nomes de colunas (previne SQL injection)
- **User Model**
  - Busca por e-mail
  - Criação com hash automático de senha
  - Verificação de senha com password_verify

#### 🛣️ Sistema de Rotas
- **Rotas Públicas**
  - `GET /` - Página inicial (redireciona para login)
  - `GET /login` - Formulário de login
  - `POST /login` - Processar login
  - `GET /register` - Formulário de registro
  - `POST /register` - Processar registro (com rate limiting)
- **Rotas Protegidas** (requerem autenticação)
  - `GET /dashboard` - Dashboard do usuário
  - `POST /logout` - Logout
  - `GET /pdf/generate` - Gerar PDF de exemplo
  - `POST /pdf/parse` - Upload e parsing de PDF

#### 📦 Dependências
- **PHP 8.4+** - Requisito mínimo
- **Twig 3.17** - Motor de templates
- **PHPMailer 6.9** - Envio de e-mails SMTP
- **Dompdf 3.1** - Geração de PDF
- **Smalot PDF Parser 2.11** - Parsing de PDF
- **vlucas/phpdotenv 5.6** - Gerenciamento de variáveis de ambiente

#### ⚙️ Configuração
- **Autoload PSR-4** - Namespace `App\` mapeado para diretório `App/`
- **Otimização de Autoloader** - Composer otimizado para produção
- **Arquivo .env** - Configuração de ambiente com validação
  - Variáveis de aplicação (APP_NAME, APP_ENV, APP_KEY, APP_URL)
  - Configuração de banco de dados MariaDB
  - Configuração SMTP para envio de e-mails
  - Configuração de sessão (lifetime, secure, name)

#### 🔧 Middleware System
- **Pipeline Pattern** - Execução em cadeia de middlewares
- **Middlewares Disponíveis**
  - `SecurityHeadersMiddleware` - Headers de segurança globais
  - `CsrfMiddleware` - Validação de token CSRF em POST
  - `AuthMiddleware` - Verificação de autenticação
  - `RateLimitMiddleware` - Limitação de taxa de requisições
- **Grupos de Middleware** - Aplicação de múltiplos middlewares em rotas

#### 📧 Sistema de E-mail
- **Mailer Service** - Wrapper seguro do PHPMailer
- **Suporte SMTP** - TLS/SSL
- **Templates Twig** - Envio de e-mails com templates renderizados
- **Anexos** - Suporte a múltiplos anexos
- **Timeout** - Proteção contra travamento (10s)

#### 🎯 Recursos de Desenvolvimento
- **Modo Debug** - Exibição detalhada de erros em desenvolvimento
- **Error Handling** - Tratamento centralizado de exceções
- **Strict Types** - Declaração strict_types em todos os arquivos
- **Type Hints** - Tipagem forte em todos os métodos
- **PHPDoc** - Documentação completa de classes e métodos

### 🔒 Segurança Implementada

#### Proteções Contra Vulnerabilidades OWASP Top 10
1. **Injection** - Prepared statements + validação de colunas
2. **Broken Authentication** - Session hardening + Argon2id + timing-safe comparison
3. **Sensitive Data Exposure** - HTTPS enforcement + secure cookies + no-cache headers
4. **XML External Entities (XXE)** - N/A (não usa XML)
5. **Broken Access Control** - AuthMiddleware + CSRF protection
6. **Security Misconfiguration** - Security headers + strict mode + error handling
7. **Cross-Site Scripting (XSS)** - Auto-escape Twig + input sanitization
8. **Insecure Deserialization** - N/A (não usa serialização)
9. **Using Components with Known Vulnerabilities** - Dependências atualizadas
10. **Insufficient Logging & Monitoring** - Error logging + exception tracking

### 🐛 Corrigido
- **Container.php** - Corrigido operador de atribuição faltando na linha 48
- **Application.php** - Corrigido caminho para `Config/routes.php` (capitalização)
- **Arquivo .env** - Criado arquivo de configuração a partir do exemplo
- **Rota raiz** - Adicionada rota para `/` redirecionando para login

### 📝 Documentação
- README.md com data de início do projeto
- Comentários inline em todas as classes
- PHPDoc completo para métodos públicos
- Documentação de segurança em headers de classes críticas

### 🏗️ Estrutura de Diretórios
```
├── App/
│   ├── Controllers/      # Controladores MVC
│   ├── Core/            # Classes fundamentais do framework
│   ├── Middleware/      # Middlewares HTTP
│   ├── Models/          # Models de dados
│   └── Services/        # Serviços de negócio
├── Config/              # Arquivos de configuração
├── public/              # Document root (único diretório público)
│   ├── assets/         # CSS, JS, imagens
│   └── index.php       # Front controller
├── templates/           # Templates Twig
│   ├── auth/           # Templates de autenticação
│   ├── dashboard/      # Templates do dashboard
│   ├── errors/         # Páginas de erro
│   └── layouts/        # Layouts base
└── vendor/              # Dependências Composer
```

### 🎯 Próximos Passos Sugeridos
- [ ] Implementar sistema de permissões (RBAC)
- [ ] Adicionar autenticação de dois fatores (2FA)
- [ ] Implementar sistema de recuperação de senha
- [ ] Adicionar logs de auditoria
- [ ] Implementar cache (Redis/Memcached)
- [ ] Adicionar testes automatizados (PHPUnit)
- [ ] Implementar API REST
- [ ] Adicionar documentação Swagger/OpenAPI
- [ ] Implementar sistema de notificações
- [ ] Adicionar suporte a múltiplos idiomas (i18n)

---

## Tipos de Mudanças
- `✨ Adicionado` - Novas funcionalidades
- `🔄 Modificado` - Mudanças em funcionalidades existentes
- `❌ Depreciado` - Funcionalidades que serão removidas
- `🗑️ Removido` - Funcionalidades removidas
- `🐛 Corrigido` - Correções de bugs
- `🔒 Segurança` - Correções de vulnerabilidades

---

[2.0.0]: https://github.com/wblproducoes/gestaoescolar/releases/tag/v2.0.0
