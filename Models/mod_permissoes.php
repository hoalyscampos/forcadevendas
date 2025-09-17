<?php
/**
 * /models/mod_permissoes.php  
 * Model de Permissões e Acessos de Usuários
 */

class PermissoesModel {
    
    private $permissoesCache = [];
    
    /**
     * Verificar se usuário tem permissão específica
     * @param string $codPermissao Código da permissão (ex: V0603)
     * @param string $codUsuario Código do usuário (opcional - usa sessão)
     * @param int $codEmpresa Código da empresa (opcional - usa sessão)
     * @return array Dados da permissão
     */
    public function verificarPermissao($codPermissao, $codUsuario = null, $codEmpresa = null) {
        try {
// ✅ Extrair usuário corretamente se for array
if (!$codUsuario) {
    $codUsuario = $_SESSION['FC_usuario'] ?? null;
}
if (is_array($codUsuario)) {
    $codUsuario = $codUsuario['COD_USUARIO'];
}
if (!$codEmpresa) $codEmpresa = $_SESSION['FC_empresa'] ?? null;
            
            // Validar parâmetros obrigatórios
            if (!$codPermissao || !$codUsuario || !$codEmpresa) {
                return ['tem_permissao' => false, 'erro' => 'Parâmetros inválidos'];
            }
            
            // Verificar cache primeiro para performance
            $chaveCache = "{$codPermissao}_{$codUsuario}_{$codEmpresa}";
            if (isset($this->permissoesCache[$chaveCache])) {
                return $this->permissoesCache[$chaveCache];
            }
            
            error_log("=== DEBUG VERIFICAR PERMISSÃO ===");
            error_log("Código Permissão: {$codPermissao}");
            error_log("Usuário: " . (is_array($codUsuario) ? $codUsuario['COD_USUARIO'] : $codUsuario));
            error_log("Empresa: {$codEmpresa}");
            error_log("=== FIM DEBUG ===");
            
            // Extrair componentes da permissão (ex: V0603 -> V, 06, 03)
            if (strlen($codPermissao) < 4) {
                return ['tem_permissao' => false, 'erro' => 'Código de permissão inválido'];
            }
            
            $codSistema = substr($codPermissao, 0, 1);  // V
            $codVisao = substr($codPermissao, 1, 2);    // 06  
            $codAcesso = substr($codPermissao, 3, 2);   // 03
            
            // Consultar banco de dados
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            $sql = "SELECT valor, tipo 
                    FROM acesso_usuario 
                    WHERE cod_sistema = ? 
                      AND cod_visao = ? 
                      AND cod_acesso = ? 
                      AND cod_usuario = ? 
                      AND cod_empresa = ?";
                      
            $resultado = $db->selectOne($sql, [
                $codSistema, $codVisao, $codAcesso, $codUsuario, $codEmpresa
            ]);
            
            if ($resultado) {
                $permissao = [
                    'tem_permissao' => true,
                    'valor_limite' => floatval($resultado['VALOR']),
                    'tipo_permissao' => $resultado['TIPO'],
                    'cod_sistema' => $codSistema,
                    'cod_visao' => $codVisao,
                    'cod_acesso' => $codAcesso,
                    'codigo_completo' => $codPermissao
                ];
            } else {
                $permissao = [
                    'tem_permissao' => false,
                    'valor_limite' => 0,
                    'motivo' => 'Permissão não encontrada para usuário'
                ];
            }
            
            // Salvar no cache
            $this->permissoesCache[$chaveCache] = $permissao;
            
            return $permissao;
            
        } catch (Exception $e) {
            error_log("Erro ao verificar permissão {$codPermissao}: " . $e->getMessage());
            return [
                'tem_permissao' => false, 
                'erro' => 'Erro interno ao verificar permissão'
            ];
        }
    }
    
    /**
     * Obter todas as permissões de um usuário
     * @param string $codUsuario
     * @param int $codEmpresa  
     * @return array Lista de permissões
     */
    public function obterPermissoesUsuario($codUsuario = null, $codEmpresa = null) {
        try {
            if (!$codUsuario) {
                $usuarioSession = $_SESSION['FC_usuario'] ?? null;
                if (is_array($usuarioSession)) {
                    $codUsuario = $usuarioSession['COD_USUARIO'] ?? null;
                } else {
                    $codUsuario = $usuarioSession;
                }
            }
            if (!$codEmpresa) $codEmpresa = $_SESSION['FC_empresa'];
            
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            $sql = "SELECT cod_sistema, cod_visao, cod_acesso, valor, tipo,
                           (cod_sistema || cod_visao || cod_acesso) as codigo_completo
                    FROM acesso_usuario 
                    WHERE cod_usuario = ? AND cod_empresa = ?
                    ORDER BY cod_sistema, cod_visao, cod_acesso";
                    
            $permissoes = $db->select($sql, [$codUsuario, $codEmpresa]);
            
            return $permissoes ?: [];
            
        } catch (Exception $e) {
            error_log("Erro ao obter permissões do usuário: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Verificar múltiplas permissões de uma vez
     * @param array $codigosPermissoes Array de códigos de permissão
     * @return array Array associativo com resultados
     */
    public function verificarMultiplasPermissoes($codigosPermissoes) {
        $resultados = [];
        
        foreach ($codigosPermissoes as $codigo) {
            $resultados[$codigo] = $this->verificarPermissao($codigo);
        }
        
        return $resultados;
    }
    
    /**
     * Limpar cache de permissões
     */
    public function limparCache() {
        $this->permissoesCache = [];
    }
    
    /**
     * Verificar se usuário tem pelo menos uma das permissões da lista
     * @param array $codigosPermissoes
     * @return bool
     */
    public function temQualquerPermissao($codigosPermissoes) {
        foreach ($codigosPermissoes as $codigo) {
            $permissao = $this->verificarPermissao($codigo);
            if ($permissao['tem_permissao']) {
                return true;
            }
        }
        return false;
    }
}
?>