<?php
/**
 * /config/con_database.php
 * Configuração de Conexão com Banco Firebird
 */

class DatabaseConnection {
    
    // Configurações do banco
    private $db_path = 'D:\bd_sistemas\bd_tgcarnes.fdb';
    private $username = 'SYSDBA';
    private $password = 'masterkey';
    private $charset = 'UTF8';
    private static $instance = null;
    private $connection = null;
    
    private function __construct() {
        // Singleton - impede instanciação direta
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Conectar ao banco Firebird
     */
    public function connect() {
        if ($this->connection === null) {
            try {
                // Verificar se o arquivo do banco existe
                if (!file_exists($this->db_path)) {
                    throw new Exception("Arquivo do banco não encontrado: " . $this->db_path);
                }
                
                $dsn = "firebird:dbname={$this->db_path};charset={$this->charset}";
                $this->connection = new PDO($dsn, $this->username, $this->password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
                
                // Testar conexão
                $this->connection->query("SELECT CURRENT_TIMESTAMP FROM RDB\$DATABASE");
                
            } catch (PDOException $e) {
                error_log("Erro de conexão: " . $e->getMessage());
                throw new Exception("Erro ao conectar com o banco de dados: " . $e->getMessage());
            }
        }
        
        return $this->connection;
    }
    
    /**
     * Desconectar do banco
     */
    public function disconnect() {
        $this->connection = null;
    }
    
    /**
     * Executar consulta SELECT
     */
    public function select($sql, $params = []) {
        try {
            $conn = $this->connect();
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erro na consulta SELECT: " . $e->getMessage());
            throw new Exception("Erro na consulta: " . $e->getMessage());
        }
    }
    
    /**
     * Executar consulta SELECT retornando apenas um registro
     */
    public function selectOne($sql, $params = []) {
        try {
            $conn = $this->connect();
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erro na consulta SELECT: " . $e->getMessage());
            throw new Exception("Erro na consulta: " . $e->getMessage());
        }
    }
    
    /**
     * Executar INSERT, UPDATE ou DELETE
     */
    public function execute($sql, $params = []) {
        try {
            $conn = $this->connect();
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute($params);
            
            // Para INSERT, retorna o ID gerado se possível
            if (stripos($sql, 'INSERT') === 0) {
                try {
                    return $conn->lastInsertId();
                } catch (Exception $e) {
                    // Firebird pode não suportar lastInsertId
                    return $result;
                }
            }
            
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Erro na execução: " . $e->getMessage());
            throw new Exception("Erro na execução: " . $e->getMessage());
        }
    }
    
    /**
     * Iniciar transação
     */
    public function beginTransaction() {
        return $this->connect()->beginTransaction();
    }
    
    /**
     * Confirmar transação
     */
    public function commit() {
        return $this->connect()->commit();
    }
    
    /**
     * Cancelar transação
     */
    public function rollback() {
        return $this->connect()->rollback();
    }
    
    /**
     * Verificar se está em transação
     */
    public function inTransaction() {
        return $this->connect()->inTransaction();
    }
    
    /**
     * Escapar strings para evitar SQL injection (backup)
     */
    public function quote($string) {
        return $this->connect()->quote($string);
    }
    
    /**
     * Obter último erro
     */
    public function getLastError() {
        if ($this->connection) {
            $errorInfo = $this->connection->errorInfo();
            return $errorInfo[2] ?? 'Erro desconhecido';
        }
        return 'Conexão não estabelecida';
    }
    
    /**
     * Testar conexão
     */
    public function testConnection() {
        try {
            $this->connect();
            $result = $this->selectOne("SELECT CURRENT_TIMESTAMP AS NOW FROM RDB\$DATABASE");
            return $result !== false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Obter informações do banco
     */
    public function getServerInfo() {
        try {
            $conn = $this->connect();
            return [
                'server_version' => $conn->getAttribute(PDO::ATTR_SERVER_VERSION),
                'client_version' => $conn->getAttribute(PDO::ATTR_CLIENT_VERSION),
                'connection_status' => $conn->getAttribute(PDO::ATTR_CONNECTION_STATUS),
                'server_info' => $conn->getAttribute(PDO::ATTR_SERVER_INFO)
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}

/**
 * Função auxiliar para obter instância única do banco
 */
function getDatabase() {
    return DatabaseConnection::getInstance();
}

/**
 * Funções de conveniência
 */
function dbSelect($sql, $params = []) {
    return getDatabase()->select($sql, $params);
}

function dbSelectOne($sql, $params = []) {
    return getDatabase()->selectOne($sql, $params);
}

function dbExecute($sql, $params = []) {
    return getDatabase()->execute($sql, $params);
}

function dbTestConnection() {
    return getDatabase()->testConnection();
}

// Para compatibilidade com código legado
function getDB() {
    return getDatabase();
}
?>