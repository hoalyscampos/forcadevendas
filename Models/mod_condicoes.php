<?php
/**
 * /models/mod_condicoes.php
 * Model de Condições de Pagamento
 */

class CondicoesModel {
    
public function obterCondicoesPagamento() {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        
        // Usar a empresa da sessão
        $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
        
        $sql = "select
                  cod_cond_pgto,
                  descricao,
                  qtd_parcs as prazo_medio,
                  qtd_parcs,
                  coalesce(dias_prim_parc,0) as dias_prim_parc,
                  coalesce(dias_intervalo_parc,0) as dias_intervalo_parc,
                  coalesce(disp_vendas, 'S') as ativo
                from
                  condicao_pgto
                where
                  coalesce(disp_vendas, 'S') = 'S' and
                  cod_empresa = ? and
                  coalesce(webnao, 'N') <> 'S'
                order by
                  coalesce(ordem_consulta, 999), descricao";
        
        $condicoes = $db->select($sql, [$codEmpresa]);
        
        // Debug para verificar se está retornando dados
        error_log("Condições encontradas: " . count($condicoes) . " para empresa: " . $codEmpresa);
        if (count($condicoes) > 0) {
            error_log("Primeira condição: " . json_encode($condicoes[0]));
        }
        
        return $condicoes;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar condições de pagamento: " . $e->getMessage());
        return [];
    }
}
    
    public function obterCondicaoPorId($id) {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            $sql = "SELECT 
                        COD_COND_PGTO,
                        DESCRICAO,
                        PRAZO_MEDIO,
                        COALESCE(ATIVO, 'S') AS ATIVO
                    FROM CONDICAO_PGTO 
                    WHERE COD_COND_PGTO = ?";
            
            $condicao = $db->selectOne($sql, [$id]);
            
            return $condicao;
            
        } catch (Exception $e) {
            error_log("Erro ao buscar condição de pagamento por ID: " . $e->getMessage());
            return null;
        }
    }
}
?>