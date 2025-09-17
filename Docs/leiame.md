# Fire Sistemas - Força de Vendas (MVC)

Sistema de vendas mobile desenvolvido em PHP seguindo o padrão MVC (Model-View-Controller).

## 📁 Estrutura do Projeto

```
fire-vendas/
├── index.php                      # Ponto de entrada principal
├── login.php                      # Página de login
├── logout.php                     # Página de logout
├── app.php                        # Aplicação principal (View + Router)
├── .htaccess                      # Configurações Apache
│
├── models/                        # Camada de Dados (Models)
│   ├── mod_auth.php              # Autenticação
│   ├── mod_pessoas.php           # Clientes/Pessoas
│   ├── mod_produtos.php          # Produtos
│   ├── mod_pedidos.php           # Pedidos
│   └── mod_relatorios.php        # Relatórios
│
├── controllers/                   # Camada de Controle (Controllers)
│   ├── con_auth.php              # Controle de autenticação
│   ├── con_dashboard.php         # Controle do dashboard
│   ├── con_pessoas.php           # Controle de pessoas
│   ├── con_produtos.php          # Controle de produtos
│   ├── con_pedidos.php           # Controle de pedidos
│   └── con_relatorios.php        # Controle de relatórios
│
└── config/                       # Configurações
    └── con_database.php          # Conexão com banco
```

## 🔄 Arquitetura MVC

### Models (Camada de Dados)
- **mod_auth.php**: Gerencia autenticação, login, logout e descriptografia
- **mod_pessoas.php**: CRUD de clientes e fornecedores (dados fictícios)
- **mod_produtos.php**: CRUD de produtos (dados fictícios)
- **mod_pedidos.php**: CRUD de pedidos (dados fictícios)
- **mod_relatorios.php**: Geração de relatórios e estatísticas (dados fictícios)

### Controllers (Camada de Controle)
- **con_auth.php**: Processa login, logout e validações de sessão
- **con_dashboard.php**: Gerencia dados do dashboard principal
- **con_pessoas.php**: Processa ações de clientes (busca, detalhes, etc.)
- **con_produtos.php**: Processa ações de produtos e carrinho
- **con_pedidos.php**: Processa criação e gestão de pedidos
- **con_relatorios.php**: Processa geração de relatórios

### Views (Camada de Apresentação)
- **app.php**: Interface principal com todas as telas
- **login.php**: Formulário de login
- Modais e componentes integrados no app.php

## 🗄️ Banco de Dados

### Configuração
- **Firebird**: Banco de dados principal
- **Caminho**: `D:\bd_sistemas\bd_tgcarnes.fdb`
- **Usuário**: SYSDBA / masterkey

### Tabelas Utilizadas
```sql
USUARIOS
├── COD_USUARIO (varchar)
├── COD_EMPRESA (integer) 
├── PASS (varchar)
└── COD_SITUACAO (integer)
```

**Nota**: Apenas o módulo de autenticação acessa o banco real. Os demais módulos usam dados fictícios para demonstração.

## 🚀 Funcionalidades

### ✅ Implementadas
- **Autenticação**: Login com banco Firebird + dados fictícios
- **Dashboard**: Visão geral com estatísticas
- **Pessoas**: Listagem de clientes com dados fictícios
- **Produtos**: Catálogo de produtos com carrinho
- **Pedidos**: Sistema de criação de pedidos
- **Relatórios**: Dashboard com métricas fictícias

### 🔄 Sistema de Carrinho/Pedidos
1. Usuário adiciona produtos ao carrinho
2. Carrinho é transferido para o pedido
3. Seleção de cliente para o pedido
4. Finalização do pedido

## 💻 Como Usar

### 1. Login
```
Usuário: admin
Senha: 123
```

### 2. Navegação
- **Dashboard**: Tela inicial com métricas
- **Pessoas**: Gerenciar clientes
- **Produtos**: Catálogo e carrinho
- **Pedidos**: Criar e gerenciar pedidos
- **Relatórios**: Visualizar estatísticas

### 3. Fluxo de Pedido
1. Ir para "Produtos"
2. Adicionar itens ao carrinho
3. Ir para "Pedidos" → "Novo Pedido"
4. Selecionar cliente
5. Adicionar carrinho ao pedido
6. Finalizar pedido

## 🔧 Configuração

### Banco de Dados
Editar arquivo `config/con_database.php`:
```php
private $db_path = 'CAMINHO_DO_BANCO.fdb';
private $username = 'USUARIO';
private $password = 'SENHA';
```

### Servidor Web
- **Apache** com mod_rewrite habilitado
- **PHP 7.2+** com extensão PDO_FIREBIRD
- **Firebird 3.0+**

## 📱 Interface

- **Responsiva**: Adaptada para mobile e desktop
- **PWA Ready**: Estrutura preparada para Progressive Web App
- **Modern UI**: Interface moderna com animações CSS

## 🧹 Código Limpo

### Convenções
- **Models**: Prefixo `mod_`
- **Controllers**: Prefixo `con_`
- **Config**: Prefixo `con_`
- **Comentários**: Caminho do arquivo no cabeçalho
- **PSR-4**: Estrutura organizacional clara

### Segurança
- **PDO Prepared Statements**: Proteção contra SQL Injection
- **Session Management**: Controle de sessões seguro
- **XSS Protection**: Escape de dados de saída
- **CSRF**: Headers de segurança no .htaccess

## 🚧 Desenvolvimento

### Para adicionar novo módulo:
1. Criar `models/mod_novomodulo.php`
2. Criar `controllers/con_novomodulo.php`
3. Adicionar rota no `app.php`
4. Implementar tela na interface

### Para conectar com banco real:
1. Substituir dados fictícios nos models
2. Implementar queries SQL reais
3. Ajustar estrutura de dados conforme banco

## 📄 Licença

Sistema desenvolvido para Fire Sistemas - Automação Comercial.

---

**Versão**: 1.0.0  
**Data**: Agosto/2025  
**Arquitetura**: MVC + PHP + Firebird  
**Interface**: Mobile-First Responsive