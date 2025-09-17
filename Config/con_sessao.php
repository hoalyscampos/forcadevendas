<?php
/**
 * /Config/con_sessao.php
 * Gerenciador de Sessão - MVC
 */

class SessaoConfig {
    
    public static function inicializar() {
        // Configurar headers
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        
        // Configurar charset para PDO
        ini_set('default_charset', 'UTF-8');
        
        // Iniciar sessão
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Debug de sessão (código temporário)
        self::debugSessao();
        
        // Recriar SS_cod_repres se necessário
        self::verificarSessaoRepresentante();
    }
    
    private static function debugSessao() {
        error_log("=== DEBUG SESSÃO ===");
        error_log("FC_empresa: " . ($_SESSION['FC_empresa'] ?? 'NÃO DEFINIDA'));
        error_log("SS_cod_repres: " . ($_SESSION['SS_cod_repres'] ?? 'NÃO DEFINIDA'));
        error_log("FC_usuario: " . print_r($_SESSION['FC_usuario'] ?? 'NÃO DEFINIDA', true));
        error_log("Todas as variáveis de sessão: " . print_r($_SESSION, true));
        error_log("=== FIM DEBUG SESSÃO ===");
    }
    
    private static function verificarSessaoRepresentante() {
        // Se SS_cod_repres não estiver definida, tentar recriar baseado no usuário
        if (empty($_SESSION['SS_cod_repres']) && !empty($_SESSION['FC_usuario'])) {
            error_log("TENTANDO RECRIAR SS_cod_repres...");
            
            $userData = $_SESSION['FC_usuario'];
            if (is_array($userData) && isset($userData['ID_VENDEDOR_LOCAL'])) {
                $_SESSION['SS_cod_repres'] = $userData['ID_VENDEDOR_LOCAL'];
                error_log("SS_cod_repres recriado: " . $_SESSION['SS_cod_repres']);
            } else {
                error_log("ERRO: Não foi possível recriar SS_cod_repres - ID_VENDEDOR_LOCAL não encontrado");
                error_log("FC_usuario atual: " . print_r($userData, true));
            }
        }
    }
    
    public static function obterVariaveisJavaScript() {
        return [
            'sessaoEmpresa' => $_SESSION["FC_empresa"] ?? "1",
            'sessaoUsuario' => $_SESSION["FC_usuario"] ?? "",
            // Adicione outras variáveis PHP que o JavaScript precisa
        ];
    }
}
?>