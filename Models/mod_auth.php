<?php
/**
 * /models/mod_auth.php
 * Model de Autenticação - CORRIGIDO para usar código do representante
 */

class AuthModel {
    private $pdo;
    
    public function __construct() {
        $this->pdo = $this->conectarFirebird();
    }
    
    public function isLogged() {
        return isset($_SESSION['FC_usuario']) && !empty($_SESSION['FC_usuario']);
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    // Função de descriptografia (baseada no arquivo original)
    public function descriptografa($mStr, $mChave) {
        $Result = $mStr;
        $TamanhoString = strlen($mStr);
        $TamanhoChave = strlen($mChave);
        
        for ($i = 0; $i < $TamanhoString; $i++) {
            $pos = $i % $TamanhoChave;
            $posLetra = ord($Result[$i]) ^ ord($mChave[$pos]);
            if ($posLetra == 0) {
                $posLetra = ord($Result[$i]);
            }
            $Result[$i] = chr($posLetra);
        }
        return $Result;
    }
    
    // Validação de usuário - CORRIGIDA
    public function validarUsuario($username, $password) {
        // Login provisório admin - CORRIGIDO
        if ($username === 'admin' && $password === '123') {
            return [
                'success' => true,
                'user' => [
                    'COD_USUARIO' => 'admin',
                    'COD_EMPRESA' => 2,  // Usar empresa 2
                    'COD_TABELA' => null,
                    'ID_VENDEDOR_LOCAL' => 1623,  // CORREÇÃO: Admin usa representante 1623
                    'NOME' => 'Administrador'
                ]
            ];
        }
        
        // Login provisório WESLEY - ADICIONADO para testes
        if (strtoupper($username) === 'WESLEY' && $password === '123') {
            return [
                'success' => true,
                'user' => [
                    'COD_USUARIO' => 'WESLEY',
                    'COD_EMPRESA' => 2,
                    'COD_TABELA' => 1,
                    'ID_VENDEDOR_LOCAL' => 1623,  // CORREÇÃO: WESLEY usa representante 1623
                    'NOME' => 'WESLEY'
                ]
            ];
        }
        
        if (!$this->pdo) {
            return ['success' => false, 'message' => 'Erro de conexão com banco de dados'];
        }
        
        try {
            // Verificar se usuário existe
            $query = "SELECT COUNT(*) AS QTD FROM USUARIOS WHERE COD_USUARIO = ?";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$username]);
            $row = $stmt->fetch(PDO::FETCH_OBJ);
            
            if ($row->QTD <= 0) {
                return ['success' => false, 'message' => 'Usuário não cadastrado.'];
            }
            
            // Buscar dados do usuário - CORRIGIDO com LEFT JOIN
            $query = "select
                        a.cod_usuario,
                        a.cod_empresa,
                        a.pass,
                        a.cod_situacao,
                        b.cod_tabela,
                        b.id_vendedor_local
                      from
                        usuarios a
                        left join mb_usuario b on (a.cod_usuario = b.cod_usuario)
                      where
                        a.cod_usuario = ?";
                        
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_OBJ);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Usuário não encontrado.'];
            }
            
            if ($user->COD_SITUACAO == 1) {
                return ['success' => false, 'message' => 'Usuário desativado. Verifique!'];
            }
            
            // Descriptografar senha usando a chave MOCAIS
            $senhaDescriptografada = $this->descriptografa($user->PASS, 'MOCAIS');
            
            if ($password !== $senhaDescriptografada) {
                return ['success' => false, 'message' => 'Senha incorreta. Verifique!'];
            }
            
            // CORREÇÃO: Buscar código do representante se não estiver na mb_usuario
            $idVendedorLocal = $user->ID_VENDEDOR_LOCAL;
            
            // Se não encontrou o ID_VENDEDOR_LOCAL, tentar buscar na tabela pessoas
            if (!$idVendedorLocal) {
                $queryRepre = "select cod_pessoa from pessoas 
                              where upper(nome) like upper(?) 
                                 or upper(fantasia) like upper(?)
                              limit 1";
                
                $stmtRepre = $this->pdo->prepare($queryRepre);
                $stmtRepre->execute(['%' . $username . '%', '%' . $username . '%']);
                $repre = $stmtRepre->fetch(PDO::FETCH_OBJ);
                
                if ($repre) {
                    $idVendedorLocal = $repre->COD_PESSOA;
                }
            }
            
            // Fallback específico para WESLEY
            if (strtoupper($user->COD_USUARIO) === 'WESLEY' && !$idVendedorLocal) {
                $idVendedorLocal = 1623;
            }
            
            // CORRIGIDO - incluindo ID_VENDEDOR_LOCAL no retorno
            return [
                'success' => true,
                'user' => [
                    'COD_USUARIO' => $user->COD_USUARIO,
                    'COD_EMPRESA' => $user->COD_EMPRESA,
                    'COD_TABELA' => $user->COD_TABELA,
                    'ID_VENDEDOR_LOCAL' => $idVendedorLocal,  // CORREÇÃO: Incluir código do representante
                    'NOME' => $user->COD_USUARIO
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Erro na validação do usuário: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro interno do sistema'];
        }
    }
    
    // Fazer login - CORRIGIDO para armazenar código do representante
    public function fazerLogin($userData) {
        // CÓDIGO TEMPORÁRIO DE DEBUG
        error_log("=== DEBUG FAZER LOGIN ===");
        error_log("Dados do usuário recebidos: " . print_r($userData, true));
        
        $_SESSION['FC_usuario'] = $userData;
        $_SESSION['FC_empresa'] = $userData['COD_EMPRESA'];
        $_SESSION['FC_cod_tabela'] = $userData['COD_TABELA'];
        
        // CORREÇÃO: Armazenar código numérico do representante
        $_SESSION['SS_cod_repres'] = $userData['ID_VENDEDOR_LOCAL'] ?? null;
        
        // Manter user_id para compatibilidade com outros códigos
        $_SESSION['user_id'] = $userData['COD_USUARIO'];
        $_SESSION['user_name'] = $userData['NOME'];
        $_SESSION['logged_in'] = true;
        
        // Log para debug
        error_log("Sessão criada:");
        error_log("FC_empresa: " . $_SESSION['FC_empresa']);
        error_log("SS_cod_repres: " . ($_SESSION['SS_cod_repres'] ?? 'NULL'));
        error_log("FC_usuario: " . print_r($_SESSION['FC_usuario'], true));
        error_log("=== FIM DEBUG FAZER LOGIN ===");
        
        return true;
    }
    
    private function conectarFirebird() {
        $db_path = 'D:\bd_sistemas\bd_tgcarnes.fdb';
        $username = 'SYSDBA';
        $password = 'masterkey';
        
        try {
            if (!file_exists($db_path)) {
                error_log("Arquivo do banco não encontrado: " . $db_path);
                return false;
            }
            
            $dsn = "firebird:dbname=$db_path;charset=UTF8";
            $pdo = new PDO($dsn, $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            return $pdo;
        } catch (PDOException $e) {
            error_log("Erro de conexão Firebird: " . $e->getMessage());
            return false;
        }
    }
}
?>