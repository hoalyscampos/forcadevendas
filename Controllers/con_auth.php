<?php
/**
 * /controllers/con_auth.php
 * Controller de Autenticação
 */

require_once 'models/mod_auth.php';

class AuthController {
    private $model;
    
    public function __construct() {
        $this->model = new AuthModel();
    }
    
    public function login() {
        if ($_POST && isset($_POST['usuario']) && isset($_POST['senha'])) {
            $usuario = trim($_POST['usuario']);
            $senha = trim($_POST['senha']);
            
            if (!empty($usuario) && !empty($senha)) {
                $resultado = $this->model->validarUsuario($usuario, $senha);
                
                if ($resultado['success']) {
                    $this->model->fazerLogin($resultado['user']);
                    
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'redirect' => 'app.php']);
                    exit;
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $resultado['message']]);
                    exit;
                }
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Usuário ou senha inválidos']);
            exit;
        }
        
        // Se não é POST, mostrar formulário de login
        $this->showLoginForm();
    }
    
    public function logout() {
        $this->model->logout();
        header('Location: login.php');
        exit;
    }
    
    public function isLogged() {
        return $this->model->isLogged();
    }
    
    public function requireLogin() {
        // CÓDIGO TEMPORÁRIO DE DEBUG
        error_log("=== DEBUG REQUIRE LOGIN ===");
        error_log("Verificando se está logado...");
        
        if (!$this->model->isLogged()) {
            error_log("Usuário NÃO logado - redirecionando para login");
            header('Location: login.php');
            exit;
        }
        
        // DEBUG: Verificar estado da sessão após verificação de login
        error_log("Usuário LOGADO - verificando sessão:");
        error_log("FC_empresa: " . ($_SESSION['FC_empresa'] ?? 'NÃO DEFINIDA'));
        error_log("SS_cod_repres: " . ($_SESSION['SS_cod_repres'] ?? 'NÃO DEFINIDA'));
        error_log("FC_usuario: " . print_r($_SESSION['FC_usuario'] ?? 'NÃO DEFINIDA', true));
        
        // Se SS_cod_repres estiver vazio, tentar recuperar
        if (empty($_SESSION['SS_cod_repres'])) {
            error_log("ALERTA: SS_cod_repres vazio após login válido!");
            
            // Tentar recriar a partir dos dados do usuário
            $userData = $_SESSION['FC_usuario'] ?? null;
            if (is_array($userData) && isset($userData['ID_VENDEDOR_LOCAL'])) {
                $_SESSION['SS_cod_repres'] = $userData['ID_VENDEDOR_LOCAL'];
                error_log("SS_cod_repres recuperado: " . $_SESSION['SS_cod_repres']);
            }
        }
        
        error_log("=== FIM DEBUG REQUIRE LOGIN ===");
    }
    
private function showLoginForm() {
    // Se não é POST, redirecionar para form de login direto
    header('Location: login.php');
    exit;
}
    
    public function getUserData() {
        if ($this->model->isLogged()) {
            return $_SESSION['FC_usuario'];
        }
        return null;
    }
}
?>