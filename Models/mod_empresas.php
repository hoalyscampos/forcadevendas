<?php
/**
 * /models/mod_empresas.php
 * Model de Empresas
 */

class EmpresasModel {
    
    public function obterParametroBloqueiaForma() {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // Usar a empresa da sessão
            $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
            
            $sql = "SELECT COALESCE(BLOQUEIA_FORMA, 'N') AS BLOQUEIA_FORMA 
                    FROM EMPRESAS 
                    WHERE COD_EMPRESA = ?";
            
            $resultado = $db->selectOne($sql, [$codEmpresa]);
            
            return $resultado ? $resultado['BLOQUEIA_FORMA'] : 'N';
            
        } catch (Exception $e) {
            error_log("Erro ao buscar parâmetro BLOQUEIA_FORMA: " . $e->getMessage());
            return 'N'; // Default: permitir alteração
        }
    }
}
?>