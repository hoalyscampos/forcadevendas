# 🚀 Guia de Instalação - Fire Vendas MVC

## 📋 Pré-requisitos

### Servidor
- **Apache 2.4+** com mod_rewrite
- **PHP 7.2+** com extensões:
  - PDO
  - PDO_FIREBIRD
  - JSON
  - MBString
  - Session
- **Firebird 3.0+**

### Configurações PHP (php.ini)
```ini
extension=pdo_firebird
extension=pdo
memory_limit = 128M
upload_max_filesize = 10M
post_max_size = 10M
session.auto_start = 0
```

## 📁 Instalação

### 1. Estrutura de Diretórios
Criar a seguinte estrutura no servidor:

```
/var/www/html/fire-vendas/
├── index.php
├── login.php
├── logout.php
├── app.php
├── .htaccess
├── models/
│   ├── mod_auth.php
│   ├── mod_pessoas.php
│   ├── mod_produtos.php
│   ├── mod_pedidos.php
│   └── mod_relatorios.php
├── controllers/
│   ├── con_auth.php
│   ├── con_dashboard.php
│   ├── con_pessoas.php
│   ├── con_produtos.php
│   ├── con_pedidos.php
│   └── con_relatorios.php
└── config/
    └── con_database.php
```

### 2. Permissões
```bash
# Definir proprietário
chown -R www-data:www-data /var/www/html/fire-vendas/

# Definir permissões
find /var/www/html/fire-vendas/ -type d -exec chmod 755 {} \;
find /var/www/html/fire-vendas/ -type f -exec chmod 644 {} \;
```

### 3. Configuração do Apache

#### Virtual Host (Opcional)
```apache
<VirtualHost *:80>
    ServerName fire-vendas.local
    DocumentRoot /var/www/html/fire-vendas
    
    <Directory /var/www/html/fire-vendas>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/fire-vendas_error.log
    CustomLog ${APACHE_LOG_DIR}/fire-vendas_access.log combined
</VirtualHost>
```

#### Habilitar mod_rewrite
```bash
a2enmod rewrite
systemctl restart apache2
```

### 4. Configuração do Banco

#### Editar config/con_database.php
```php
class DatabaseConnection {
    
    private $db_path = '/caminho/para/seu/banco.fdb';
    private $username = 'SYSDBA';
    private $password = 'suasenha';
    private $charset = 'UTF8';
    
    // ... resto do código
}
```

#### Verificar Conectividade
```php
// Teste de conexão
<?php
require_once 'config/con_database.php';

$db = getDatabase();
if ($db->testConnection()) {
    echo "✅ Conexão com banco OK";
} else {
    echo "❌ Erro na conexão: " . $db->getLastError();
}
?>
```

## 🗄️ Estrutura do Banco

### Tabela USUARIOS (Obrigatória)
```sql
CREATE TABLE USUARIOS (
    COD_USUARIO VARCHAR(50) NOT NULL PRIMARY KEY,
    COD_EMPRESA INTEGER,
    PASS VARCHAR(255) NOT NULL,
    COD_SITUACAO INTEGER DEFAULT 0
);

-- Inserir usuário de teste
INSERT INTO USUARIOS (COD_USUARIO, COD_EMPRESA, PASS, COD_SITUACAO) 
VALUES ('admin', 1, 'YWRtaW4=', 0);
-- Senha: admin (base64 descriptografado com chave MOCAIS)
```

### Verificar Estrutura
```sql
-- Verificar se tabela existe
SELECT COUNT(*) FROM RDB$RELATIONS 
WHERE RDB$RELATION_NAME = 'USUARIOS';

-- Listar campos da tabela
SELECT RDB$FIELD_NAME 
FROM RDB$RELATION_FIELDS 
WHERE RDB$RELATION_NAME = 'USUARIOS';
```

## 🔧 Configurações Avançadas

### 1. Logs de Erro
Criar diretório de logs:
```bash
mkdir /var/www/html/fire-vendas/logs
chown www-data:www-data /var/www/html/fire-vendas/logs
chmod 755 /var/www/html/fire-vendas/logs
```

### 2. Cache (Opcional)
```bash
mkdir /var/www/html/fire-vendas/cache
chown www-data:www-data /var/www/html/fire-vendas/cache
chmod 755 /var/www/html/fire-vendas/cache
```

### 3. Uploads (Futuro)
```bash
mkdir /var/www/html/fire-vendas/uploads
chown www-data:www-data /var/www/html/fire-vendas/uploads
chmod 755 /var/www/html/fire-vendas/uploads
```

## ✅ Verificações Pós-Instalação

### 1. Teste de Acesso
```
http://seu-servidor/fire-vendas/
```
Deve redirecionar automaticamente para login.php

### 2. Teste de Login
```
Usuário: admin
Senha: 123
```
Deve acessar o sistema e mostrar o dashboard.

### 3. Verificar Logs
```bash
# Verificar logs do Apache
tail -f /var/log/apache2/error.log

# Verificar logs do PHP
tail -f /var/log/apache2/error.log | grep PHP
```

### 4. Teste de Funcionalidades
- ✅ Login/Logout
- ✅ Navegação entre telas
- ✅ Carrinho de produtos
- ✅ Criação de pedidos
- ✅ Responsividade mobile

## 🐛 Resolução de Problemas

### Erro: PDO_FIREBIRD não encontrado
```bash
# Ubuntu/Debian
apt-get install php-interbase
apt-get install firebird3.0-dev

# CentOS/RHEL
yum install php-pdo_firebird
```

### Erro: Arquivo do banco não encontrado
1. Verificar caminho no `config/con_database.php`
2. Verificar permissões do arquivo `.fdb`
3. Verificar se usuário www-data tem acesso

### Erro: Session não funciona
1. Verificar `session.save_path` no PHP
2. Verificar permissões do diretório de sessões
3. Verificar se `session.auto_start = 0`

### Erro 500 - Internal Server Error
1. Verificar logs do Apache
2. Verificar sintaxe PHP: `php -l arquivo.php`
3. Verificar permissões dos arquivos
4. Verificar se mod_rewrite está ativo

### Performance Lenta
1. Verificar conexão com banco Firebird
2. Otimizar consultas SQL
3. Implementar cache se necessário
4. Verificar logs de erro

## 📱 PWA (Progressive Web App)

Para transformar em PWA (futuro):
1. Criar `manifest.json`
2. Implementar Service Worker
3. Adicionar ícones da aplicação
4. Configurar cache offline

## 🔒 Segurança Adicional

### 1. HTTPS (Recomendado)
```apache
# No .htaccess - descomentar as linhas
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### 2. Firewall
```bash
# Permitir apenas HTTP/HTTPS
ufw allow 80/tcp
ufw allow 443/tcp
```

### 3. Backup Automático
```bash
# Crontab para backup do banco
0 2 * * * gbak -b -user SYSDBA -password senha /path/banco.fdb /backup/banco_$(date +\%Y\%m\%d).fbk
```

## 📞 Suporte

Em caso de problemas:

1. **Verificar logs** primeiro
2. **Testar conexão** com banco
3. **Validar estrutura** das tabelas
4. **Conferir permissões** dos arquivos

---

**Instalação Completa** ✅  
**Sistema Operacional** ✅  
**Banco de Dados** ✅  
**Aplicação MVC** ✅