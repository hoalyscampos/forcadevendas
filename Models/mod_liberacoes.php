
<?php
/**
 * /models/mod_liberacoes.php
 * Model para Gerenciar Liberações de Pedidos
 */

class LiberacoesModel {
    
    /**
     * Criar registro de liberação na tabela LIBERACOES
     * @param array $dadosLiberacao Dados da liberação
     * @return bool|int ID da liberação criada ou false 
	 
     */
	 
	 private $codigoSessaoCache = null; // Cache para o código de sessão do pedido atual
	 
    public function criarLiberacao($dadosLiberacao) {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            // Gerar próximo código sequencial
            $codSeq = $this->obterProximoSeq();
            
            // Dados padrão
            $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
            // Extrair código do usuário corretamente
$usuarioSession = $_SESSION['FC_usuario'] ?? null;
if (is_array($usuarioSession)) {
    $codUsuario = $usuarioSession['COD_USUARIO'] ?? 'SISTEMA';
} else {
    $codUsuario = $usuarioSession ?: 'SISTEMA';
}
            $dataAtual = date('Y-m-d');
            $horaAtual = date('H:i:s');
            $codSessao = $this->obterCodigoSessao();
            
            // Montar SQL de inserção
            $sql = "INSERT INTO liberacoes (
                        cod_seq, cod_empresa, cod_usuario_solicitante, acesso,
                        data, hora, mensagem, status, data_solic, hora_solic,
                        cod_pessoa, tipo_liberacao, obs, cod_sessao, id_movimento
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $codSeq,                                        // cod_seq
                $codEmpresa,                                    // cod_empresa  
                $codUsuario,                                    // cod_usuario_solicitante
                $dadosLiberacao['cod_permissao'],            // acesso (ex: V0603)
                null,                                           // data (será preenchida quando liberado)
                null,                                           // hora (será preenchida quando liberado)
                $dadosLiberacao['descricao_liberacao'],                    // mensagem
                'A',                                            // status (A = Aguardando)
                $dataAtual,                                     // data_solic
                $horaAtual,                                     // hora_solic  
                $dadosLiberacao['cod_pessoa'] ?? null,          // cod_pessoa
                $dadosLiberacao['tipo_liberacao'],              // tipo_liberacao
                $dadosLiberacao['observacoes'] ?? null,         // obs
                $codSessao,                                     // cod_sessao
                $dadosLiberacao['id_movimento'] ?? null         // id_movimento
            ];
            
            $resultado = $db->execute($sql, $params);
            
            if ($resultado) {
                error_log("Liberação criada com sucesso: SEQ {$codSeq} - {$dadosLiberacao['cod_permissao']}");
                return $codSeq;
            } else {
                error_log("Erro ao criar liberação: " . print_r($dadosLiberacao, true));
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Erro ao criar liberação: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verificar se pedido/movimento tem liberações pendentes
     * @param int $idMovimento ID do movimento
     * @return bool
     */
    public function verificarLiberacoesPendentes($idMovimento) {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            $sql = "SELECT COUNT(*) as total_pendentes
                    FROM liberacoes 
                    WHERE id_movimento = ? 
                      AND status = 'A'
                      AND cod_empresa = ?";
                      
            $resultado = $db->selectOne($sql, [$idMovimento, $_SESSION['FC_empresa']]);
            
            return intval($resultado['TOTAL_PENDENTES']) > 0;
            
        } catch (Exception $e) {
            error_log("Erro ao verificar liberações pendentes: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obter liberações de um pedido/movimento
     * @param int $idMovimento
     * @return array Lista de liberações
     */
    public function obterLiberacoesPorMovimento($idMovimento) {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            $sql = "SELECT cod_seq, cod_empresa, cod_usuario_solicitante, 
                           cod_usuario_liberou, acesso, data, hora, mensagem,
                           status, data_solic, hora_solic, cod_pessoa,
                           tipo_liberacao, obs, cod_sessao
                    FROM liberacoes 
                    WHERE id_movimento = ? 
                      AND cod_empresa = ?
                    ORDER BY data_solic DESC, hora_solic DESC";
                    
            return $db->select($sql, [$idMovimento, $_SESSION['FC_empresa']]);
            
        } catch (Exception $e) {
            error_log("Erro ao obter liberações: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Atualizar status de uma liberação
     * @param int $codSeq Código sequencial da liberação
     * @param string $novoStatus Novo status (L=Liberado, R=Rejeitado)
     * @param string $codUsuarioLiberou Usuário que liberou
     * @return bool
     */
    public function atualizarStatusLiberacao($codSeq, $novoStatus, $codUsuarioLiberou = null) {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            $dataAtual = date('Y-m-d');
            $horaAtual = date('H:i:s');
            
            $sql = "UPDATE liberacoes 
                    SET status = ?, 
                        data = ?, 
                        hora = ?, 
                        cod_usuario_liberou = ?
                    WHERE cod_seq = ? 
                      AND cod_empresa = ?";
            
            // Extrair usuário atual corretamente
            $usuarioAtual = $codUsuarioLiberou;
            if (!$usuarioAtual) {
                $usuarioSession = $_SESSION['FC_usuario'] ?? null;
                if (is_array($usuarioSession)) {
                    $usuarioAtual = $usuarioSession['COD_USUARIO'] ?? 'SISTEMA';
                } else {
                    $usuarioAtual = $usuarioSession ?: 'SISTEMA';
                }
            }
            
            $params = [
                $novoStatus,
                $dataAtual,
                $horaAtual,
                $usuarioAtual,
                $codSeq,
                $_SESSION['FC_empresa']
            ];
            
            return $db->execute($sql, $params) > 0;
            
        } catch (Exception $e) {
            error_log("Erro ao atualizar status da liberação: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obter próximo código sequencial para liberações
     * @return int
     */
    private function obterProximoSeq() {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            // Tentar usar generator se existir, senão usar MAX + 1
            try {
                $sql = "SELECT GEN_ID(GEN_LIBERACOES, 1) AS PROXIMO FROM RDB\$DATABASE";
                $resultado = $db->selectOne($sql);
                
                if ($resultado && $resultado['PROXIMO'] > 0) {
                    return intval($resultado['PROXIMO']);
                }
            } catch (Exception $e) {
                // Generator não existe, usar MAX + 1
                error_log("Generator GEN_LIBERACOES não encontrado, usando MAX+1");
            }
            
            // Fallback: usar MAX + 1
            $sql = "SELECT COALESCE(MAX(cod_seq), 0) + 1 as PROXIMO 
                    FROM liberacoes 
                    WHERE cod_empresa = ?";
                    
            $resultado = $db->selectOne($sql, [$_SESSION['FC_empresa']]);
            
            return intval($resultado['PROXIMO'] ?? 1);
            
        } catch (Exception $e) {
            error_log("Erro ao obter próximo SEQ para liberações: " . $e->getMessage());
            return time(); // Usar timestamp como fallback
        }
    }
    
    /**
     * Obter código da sessão atual
     * @return int
     */
private function obterCodigoSessao() {
    // Se já foi gerado para este pedido, reutilizar
    if ($this->codigoSessaoCache !== null) {
        return $this->codigoSessaoCache;
    }
    
    try {
        require_once 'config/con_database.php';
        $db = getDatabase();
        
        // Usar o generator específico GNT_SESSAO_LIB
        $sql = "SELECT GEN_ID(GNT_SESSAO_LIB, 1) AS CODIGO_SESSAO FROM RDB\$DATABASE";
        $resultado = $db->selectOne($sql);
        
        if ($resultado && $resultado['CODIGO_SESSAO'] > 0) {
            $this->codigoSessaoCache = intval($resultado['CODIGO_SESSAO']);
            return $this->codigoSessaoCache;
        }
        
        // Fallback se generator não existir
        error_log("Generator GNT_SESSAO_LIB não encontrado, usando timestamp");
        $this->codigoSessaoCache = time();
        return $this->codigoSessaoCache;
        
    } catch (Exception $e) {
        error_log("Erro ao obter código de sessão: " . $e->getMessage());
        $this->codigoSessaoCache = time();
        return $this->codigoSessaoCache;
    }
}
    
    /**
     * Verificar se todas as liberações de um movimento foram processadas
     * @param int $idMovimento
     * @return array Status das liberações
     */
    public function verificarStatusLiberacoes($idMovimento) {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            $sql = "SELECT 
                        COUNT(*) as total_liberacoes,
                        SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) as aguardando,
                        SUM(CASE WHEN status = 'L' THEN 1 ELSE 0 END) as liberadas,
                        SUM(CASE WHEN status = 'R' THEN 1 ELSE 0 END) as rejeitadas
                    FROM liberacoes 
                    WHERE id_movimento = ? 
                      AND cod_empresa = ?";
                      
            $resultado = $db->selectOne($sql, [$idMovimento, $_SESSION['FC_empresa']]);
            
            return [
                'total' => intval($resultado['TOTAL_LIBERACOES']),
                'aguardando' => intval($resultado['AGUARDANDO']),
                'liberadas' => intval($resultado['LIBERADAS']),
                'rejeitadas' => intval($resultado['REJEITADAS'])
            ];
            
        } catch (Exception $e) {
            error_log("Erro ao verificar status das liberações: " . $e->getMessage());
            return ['total' => 0, 'aguardando' => 0, 'liberadas' => 0, 'rejeitadas' => 0];
        }
    }
}
?>