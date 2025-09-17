<?php
/**
 * /models/mod_produtos.php
 * Model de Produtos - Atualizado com consulta real
 */

class ProdutosModel {
    
 public function buscarProdutos($busca = '', $tipoBusca = '', $pagina = 1, $limite = 12) {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        
        // Obter empresa da sessão - usar FC_empresa
$codEmpresa = $_SESSION['FC_empresa'] ?? 1;
$codTabela = $_SESSION['FC_cod_tabela'] ?? null;
        
// Se não tem tabela específica, usar apenas preço padrão
if ($codTabela === null) {
    // Consulta original sem JOIN da tabela de preços
    $sql = "select
              a.cod_item,
              a.descricao,
              a.cod_unidade,
              (select descricao from estrutura where cod_estrutura = a.cod_estrutura) grupo,
              (select descricao from marca where cod_marca = a.cod_marca) marca,
              a.cod_situacao,
              a.img_web foto,
              a.limite_min_producao as peso_medio,
              coalesce(x.qtd, 0) qtd,
              x.preco_venda,
			  0 as preco_minimo,
              a.aplicacao,
              a.ref_fornec,
              coalesce(a.data_cadastro, current_date) data_cadastro
            from
              itens_estoque x, itens a
            where
              x.cod_item = a.cod_item and
              x.cod_empresa = ? and
              x.preco_venda > 0 and
              a.cod_tipo_prod = 'P' and
              a.cod_situacao = 0 and
              (a.mobilenao = 'N' or a.mobilenao is null)";
    
    $params = [$codEmpresa];
} else {
    // Consulta com tabela de preços específica
    $sql = "select
              a.cod_item,
              a.descricao,
              a.cod_unidade,
              (select descricao from estrutura where cod_estrutura = a.cod_estrutura) grupo,
              (select descricao from marca where cod_marca = a.cod_marca) marca,
              a.cod_situacao,
              a.img_web foto,
              a.limite_min_producao as peso_medio,
              coalesce(x.qtd, 0) qtd,
              coalesce(tp.preco_unit, x.preco_venda) preco_venda,
			  coalesce(tp.preco_minimo, 0) as preco_minimo,
              a.aplicacao,
              a.ref_fornec,
              coalesce(a.data_cadastro, current_date) data_cadastro
            from
              itens_estoque x, 
              itens a
              left join tbl_precos_itens tp on (tp.cod_item = a.cod_item and tp.cod_tabela = ?)
            where
              x.cod_item = a.cod_item and
              x.cod_empresa = ? and
              coalesce(tp.preco_unit, x.preco_venda) > 0 and
              a.cod_tipo_prod = 'P' and
              a.cod_situacao = 0 and
              (a.mobilenao = 'N' or a.mobilenao is null)";
    
    $params = [$codTabela, $codEmpresa];
}
        
        // Adicionar filtro de busca específico se fornecido
        if (!empty($busca) && !empty($tipoBusca)) {
            switch ($tipoBusca) {
                case 'descricao':
                    $palavras = explode(' ', trim($busca));
                    $condicoes = [];
                    foreach ($palavras as $palavra) {
                        if (strlen(trim($palavra)) > 0) {
                            $condicoes[] = "UPPER(a.descricao) like UPPER(?)";
                            $params[] = '%' . trim($palavra) . '%';
                        }
                    }
                    if (!empty($condicoes)) {
                        $sql .= " and (" . implode(" and ", $condicoes) . ")";
                    }
                    break;
                    
                case 'codigo':
                    if (is_numeric($busca)) {
                        $sql .= " and a.cod_item = ?";
                        $params[] = intval($busca);
                    }
                    break;
                    
                case 'grupo':
                    $sql .= " and EXISTS (select 1 from estrutura where cod_estrutura = a.cod_estrutura and UPPER(descricao) like UPPER(?))";
                    $params[] = '%' . trim($busca) . '%';
                    break;
                    
                case 'marca':
                    $sql .= " and EXISTS (select 1 from marca where cod_marca = a.cod_marca and UPPER(descricao) like UPPER(?))";
                    $params[] = '%' . trim($busca) . '%';
                    break;
            }
        } elseif (!empty($busca)) {
            // Busca geral em vários campos
            $sql .= " and (UPPER(a.descricao) like UPPER(?) OR a.cod_item = ? OR a.ref_fornec like ?)";
            $params[] = '%' . trim($busca) . '%';
            $params[] = is_numeric($busca) ? intval($busca) : 0;
            $params[] = '%' . trim($busca) . '%';
        }
        
        $sql .= " order by a.cod_item";
        
        // Calcular offset para paginação
        $offset = ($pagina - 1) * $limite;
        
        // Aplicar paginação (Firebird usa FIRST/SKIP)
        if ($limite > 0) {
            $sql = "select first " . intval($limite) . " skip " . intval($offset) . " " . substr($sql, 6);
        }
        
        $produtos = $db->select($sql, $params);
        
        // Log para debug
        error_log("Consulta produtos: encontrados " . count($produtos) . " produtos para empresa $codEmpresa");

        // Processar produtos para compatibilidade com interface existente
// Processar produtos para compatibilidade com interface existente
foreach ($produtos as &$produto) {
    $produto['ID'] = $produto['COD_ITEM'];
    $produto['CODIGO'] = $produto['COD_ITEM'];
    $produto['DESCRICAO'] = $produto['DESCRICAO'];
    $produto['UNIDADE'] = $produto['COD_UNIDADE'];
    
    // CORREÇÃO: Garantir conversão correta para números
    $produto['PRECO_VENDA'] = floatval($produto['PRECO_VENDA'] ?? 0);
    $produto['ESTOQUE_ATUAL'] = floatval($produto['QTD'] ?? 0);
    $produto['QTD'] = floatval($produto['QTD'] ?? 0); // Manter as duas por compatibilidade
    
    $produto['GRUPO'] = $produto['GRUPO'] ?? 'SEM GRUPO';
    $produto['MARCA'] = $produto['MARCA'] ?? 'SEM MARCA';
	$produto['PESO_MEDIO'] = floatval($produto['PESO_MEDIO'] ?? 1);
    
         
            // Converter imagem BLOB para base64 se existir
            if (!empty($produto['FOTO'])) {
                $produto['FOTO_BASE64'] = 'data:image/jpeg;base64,' . base64_encode($produto['FOTO']);
            } else {
                $produto['FOTO_BASE64'] = null;
            }
            
            // Gerar emoji baseado no grupo/nome do produto
            $produto['EMOJI'] = $this->gerarEmojiProduto($produto['DESCRICAO'], $produto['GRUPO']);
        }
        
        return $produtos;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar produtos: " . $e->getMessage());
        return [];
    }
}

public function contarProdutosFiltrado($busca = '', $tipoBusca = '') {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        
        // Usar FC_empresa
        $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
$codTabela = $_SESSION['FC_cod_tabela'] ?? null;
$params = [$codTabela, $codEmpresa];
        
        // Usar a mesma consulta base que funciona em contarProdutos
        $sql = "select count(*) as total 
        from itens_estoque x, 
             itens a
             left join tbl_precos_itens tp on (tp.cod_item = a.cod_item and tp.cod_tabela = ?)
        where x.cod_item = a.cod_item and
              x.cod_empresa = ? and
              coalesce(tp.preco_unit, x.preco_venda) > 0 and
              a.cod_tipo_prod = 'P' and
              a.cod_situacao = 0 and
              (a.mobilenao = 'N' or a.mobilenao is null)";
        
        $params = [$codEmpresa];
        
        // Aplicar filtros de busca (mesmo código dos filtros em buscarProdutos)
        if (!empty($busca) && !empty($tipoBusca)) {
            switch ($tipoBusca) {
                case 'descricao':
                    $palavras = explode(' ', trim($busca));
                    $condicoes = [];
                    foreach ($palavras as $palavra) {
                        if (strlen(trim($palavra)) > 0) {
                            $condicoes[] = "UPPER(a.descricao) like UPPER(?)";
                            $params[] = '%' . trim($palavra) . '%';
                        }
                    }
                    if (!empty($condicoes)) {
                        $sql .= " and (" . implode(" and ", $condicoes) . ")";
                    }
                    break;
                    
                case 'codigo':
                    if (is_numeric($busca)) {
                        $sql .= " and a.cod_item = ?";
                        $params[] = intval($busca);
                    }
                    break;
                    
                case 'grupo':
                    $sql .= " and EXISTS (select 1 from estrutura where cod_estrutura = a.cod_estrutura and UPPER(descricao) like UPPER(?))";
                    $params[] = '%' . trim($busca) . '%';
                    break;
                    
                case 'marca':
                    $sql .= " and EXISTS (select 1 from marca where cod_marca = a.cod_marca and UPPER(descricao) like UPPER(?))";
                    $params[] = '%' . trim($busca) . '%';
                    break;
            }
        } elseif (!empty($busca)) {
            $sql .= " and (UPPER(a.descricao) like UPPER(?) OR a.cod_item = ? OR a.ref_fornec like ?)";
            $params[] = '%' . trim($busca) . '%';
            $params[] = is_numeric($busca) ? intval($busca) : 0;
            $params[] = '%' . trim($busca) . '%';
        }
        
        $result = $db->selectOne($sql, $params);
        return $result ? $result['TOTAL'] : 0;
        
    } catch (Exception $e) {
        error_log("Erro ao contar produtos: " . $e->getMessage());
        return 0;
    }
}
    
    public function contarProdutos() {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // AJUSTE: usar FC_empresa
            $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
            
            // Contar apenas o total de produtos (método rápido)
            $sql = "select count(*) as total 
                    from itens_estoque x, itens a
                    where x.cod_item = a.cod_item and
                          x.cod_empresa = ? and
                          x.preco_venda > 0 and
                          a.cod_tipo_prod = 'P' and
                          a.cod_situacao = 0 and
                          (a.mobilenao = 'N' or a.mobilenao is null)";
            
            $result = $db->selectOne($sql, [$codEmpresa]);
            
            return $result ? $result['TOTAL'] : 0;
            
        } catch (Exception $e) {
            error_log("Erro ao contar produtos: " . $e->getMessage());
            return 0;
        }
    }
    
public function obterProdutoPorId($id) {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        
        error_log("obterProdutoPorId: Buscando ID $id");
        
        $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
        $codTabela = $_SESSION['FC_cod_tabela'] ?? null;
        
        // Consulta expandida INCLUINDO o campo de foto
        if ($codTabela === null) {
            $sql = "select
                      a.cod_item,
                      a.descricao,
                      a.cod_unidade,
                      (select descricao from estrutura where cod_estrutura = a.cod_estrutura) grupo,
                      (select descricao from marca where cod_marca = a.cod_marca) marca,
                      a.limite_min_producao as peso_medio,
                      a.img_web foto,
                      coalesce(x.qtd, 0) qtd,
                      x.preco_venda,
                      a.aplicacao,
                      a.ref_fornec,
                      coalesce(a.data_cadastro, current_date) data_cadastro
                    from
                      itens_estoque x, itens a
                    where
                      x.cod_item = a.cod_item and
                      x.cod_empresa = ? and
                      a.cod_item = ?";
            
            $params = [$codEmpresa, intval($id)];
        } else {
            $sql = "select
                      a.cod_item,
                      a.descricao,
                      a.cod_unidade,
                      (select descricao from estrutura where cod_estrutura = a.cod_estrutura) grupo,
                      (select descricao from marca where cod_marca = a.cod_marca) marca,
                      a.limite_min_producao as peso_medio,
                      a.img_web foto,
                      coalesce(x.qtd, 0) qtd,
                      coalesce(tp.preco_unit, x.preco_venda) preco_venda,
                      a.aplicacao,
                      a.ref_fornec,
                      coalesce(a.data_cadastro, current_date) data_cadastro
                    from
                      itens_estoque x, 
                      itens a
                      left join tbl_precos_itens tp on (tp.cod_item = a.cod_item and tp.cod_tabela = ?)
                    where
                      x.cod_item = a.cod_item and
                      x.cod_empresa = ? and
                      a.cod_item = ?";
            
            $params = [$codTabela, $codEmpresa, intval($id)];
        }
        
        $resultado = $db->selectOne($sql, $params);
        
        if (!$resultado) {
            error_log("obterProdutoPorId: Produto não encontrado");
            return null;
        }
        
        // Função para limpar strings mas preservar dados
        $limparString = function($str) {
            if (is_null($str)) return null;
            $str = (string)$str;
            
            // Converter para UTF-8 de forma segura
            $str = mb_convert_encoding($str, 'UTF-8', 'UTF-8');
            
            // Remover apenas caracteres de controle perigosos
            $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $str);
            
            return trim($str);
        };
        
        // Processar dados preservando os valores reais
        $produto_processado = [
            'COD_ITEM' => intval($resultado['COD_ITEM']),
            'ID' => intval($resultado['COD_ITEM']),
            'CODIGO' => intval($resultado['COD_ITEM']),
            'DESCRICAO' => $limparString($resultado['DESCRICAO']),
            'COD_UNIDADE' => $limparString($resultado['COD_UNIDADE']),
            'UNIDADE' => $limparString($resultado['COD_UNIDADE']),
            'PRECO_VENDA' => floatval($resultado['PRECO_VENDA'] ?? 0),
            'QTD' => floatval($resultado['QTD'] ?? 0),
            'ESTOQUE_ATUAL' => floatval($resultado['QTD'] ?? 0),
            'PESO_MEDIO' => floatval($resultado['PESO_MEDIO'] ?? 0),
            
            // Campos reais do banco, mas limpos
            'GRUPO' => $limparString($resultado['GRUPO']) ?: 'SEM GRUPO',
            'MARCA' => $limparString($resultado['MARCA']) ?: 'SEM MARCA',
            'APLICACAO' => $limparString($resultado['APLICACAO']),
            'REF_FORNEC' => $limparString($resultado['REF_FORNEC']),
            
            // Formatar data
            'DATA_CADASTRO_FORMATTED' => !empty($resultado['DATA_CADASTRO']) ? 
                date('d/m/Y', strtotime($resultado['DATA_CADASTRO'])) : 'N/I'
        ];
        
        // Processar foto IGUAL ao buscarProdutos
        if (!empty($resultado['FOTO'])) {
            try {
                $produto_processado['FOTO_BASE64'] = 'data:image/jpeg;base64,' . base64_encode($resultado['FOTO']);
                error_log("obterProdutoPorId: Foto processada com sucesso");
            } catch (Exception $e) {
                error_log("obterProdutoPorId: Erro ao processar foto: " . $e->getMessage());
                $produto_processado['FOTO_BASE64'] = null;
            }
        } else {
            $produto_processado['FOTO_BASE64'] = null;
        }
        
        // Gerar emoji igual ao buscarProdutos
        $produto_processado['EMOJI'] = $this->gerarEmojiProduto($produto_processado['DESCRICAO'], $produto_processado['GRUPO']);
        
        error_log("obterProdutoPorId: Produto processado - Foto: " . ($produto_processado['FOTO_BASE64'] ? 'SIM' : 'NÃO'));
        
        // Teste JSON antes de retornar
        $teste_json = json_encode($produto_processado, JSON_UNESCAPED_UNICODE);
        if ($teste_json === false) {
            error_log("obterProdutoPorId: ERRO no JSON: " . json_last_error_msg());
            return null;
        }
        
        return $produto_processado;
            
    } catch (Exception $e) {
        error_log("obterProdutoPorId: ERRO: " . $e->getMessage());
        return null;
    }
}
    
    public function obterEstatisticas() {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // AJUSTE: usar FC_empresa
            $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
            
            // Contar total de produtos
            $sqlTotal = "select count(*) as total 
                        from itens_estoque x, itens a
                        where x.cod_item = a.cod_item and
                              x.cod_empresa = ? and
                              x.preco_venda > 0 and
                              a.cod_tipo_prod = 'P' and
                              a.cod_situacao = 0 and
                              (a.mobilenao = 'N' or a.mobilenao is null)";
            
            $totalResult = $db->selectOne($sqlTotal, [$codEmpresa]);
            $totalProdutos = $totalResult ? $totalResult['TOTAL'] : 0;
            
            // Contar produtos com estoque baixo (menos de 10)
            $sqlEstoqueBaixo = "select count(*) as total 
                               from itens_estoque x, itens a
                               where x.cod_item = a.cod_item and
                                     x.cod_empresa = ? and
                                     x.preco_venda > 0 and
                                     x.qtd < 10 and
                                     a.cod_tipo_prod = 'P' and
                                     a.cod_situacao = 0 and
                                     (a.mobilenao = 'N' or a.mobilenao is null)";
            
            $estoqueBaixoResult = $db->selectOne($sqlEstoqueBaixo, [$codEmpresa]);
            $produtosEstoqueBaixo = $estoqueBaixoResult ? $estoqueBaixoResult['TOTAL'] : 0;
            
            // Calcular valor total do estoque
            $sqlValorEstoque = "select sum(x.qtd * x.preco_venda) as total 
                               from itens_estoque x, itens a
                               where x.cod_item = a.cod_item and
                                     x.cod_empresa = ? and
                                     x.preco_venda > 0 and
                                     a.cod_tipo_prod = 'P' and
                                     a.cod_situacao = 0 and
                                     (a.mobilenao = 'N' or a.mobilenao is null)";
            
            $valorEstoqueResult = $db->selectOne($sqlValorEstoque, [$codEmpresa]);
            $valorTotalEstoque = $valorEstoqueResult ? floatval($valorEstoqueResult['TOTAL']) : 0;
            
            // Contar produtos sem estoque
            $sqlSemEstoque = "select count(*) as total 
                             from itens_estoque x, itens a
                             where x.cod_item = a.cod_item and
                                   x.cod_empresa = ? and
                                   x.preco_venda > 0 and
                                   (x.qtd <= 0 or x.qtd is null) and
                                   a.cod_tipo_prod = 'P' and
                                   a.cod_situacao = 0 and
                                   (a.mobilenao = 'N' or a.mobilenao is null)";
            
            $semEstoqueResult = $db->selectOne($sqlSemEstoque, [$codEmpresa]);
            $produtosSemEstoque = $semEstoqueResult ? $semEstoqueResult['TOTAL'] : 0;
            
            return [
                'total_produtos' => $totalProdutos,
                'produtos_estoque_baixo' => $produtosEstoqueBaixo,
                'produtos_sem_estoque' => $produtosSemEstoque,
                'valor_total_estoque' => $valorTotalEstoque,
                'ticket_medio' => $totalProdutos > 0 ? $valorTotalEstoque / $totalProdutos : 0
            ];
            
        } catch (Exception $e) {
            error_log("Erro ao obter estatísticas de produtos: " . $e->getMessage());
            // Retornar dados padrão em caso de erro
            return [
                'total_produtos' => 0,
                'produtos_estoque_baixo' => 0,
                'produtos_sem_estoque' => 0,
                'valor_total_estoque' => 0.00,
                'ticket_medio' => 0.00
            ];
        }
    }
    
    private function gerarEmojiProduto($descricao, $grupo = '') {
        $descricao = strtoupper($descricao);
        $grupo = strtoupper($grupo ?? '');
        
        // Mapeamento baseado em palavras-chave
        $emojis = [
            // Carnes
            'BACON' => '🥓',
            'CARNE' => '🥩', 
            'BISTECA' => '🥩',
            'BARRIGA' => '🥩',
            'CARCACA' => '🥩',
            'SUINA' => '🐷',
            'BOVINA' => '🐄',
            'FRANGO' => '🐔',
            'PEIXE' => '🐟',
            
            // Laticínios
            'LEITE' => '🥛',
            'QUEIJO' => '🧀',
            'MANTEIGA' => '🧈',
            'IOGURTE' => '🥛',
            
            // Gorduras
            'BANHA' => '🥛',
            'OLEO' => '🛢️',
            
            // Bebidas
            'AGUA' => '💧',
            'REFRIGERANTE' => '🥤',
            'SUCO' => '🧃',
            
            // Default por grupo
            'BEBIDAS' => '🥤',
            'LATICINIOS' => '🥛',
            'CARNES' => '🥩',
            'GORDURAS' => '🥛',
            'EMBUTIDOS' => '🌭'
        ];
        
        // Procurar por palavras-chave na descrição
        foreach ($emojis as $palavra => $emoji) {
            if (strpos($descricao, $palavra) !== false) {
                return $emoji;
            }
        }
        
        // Procurar por grupo
        if (isset($emojis[$grupo])) {
            return $emojis[$grupo];
        }
        
        // Emoji padrão
        return '📦';
    }
}
?>