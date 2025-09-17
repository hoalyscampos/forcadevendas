<?php
/**
 * /models/mod_pessoas.php
 * Model de Pessoas/Clientes
 */

class PessoasModel {
    
    public function buscarPessoas($busca = '', $tipoBusca = '', $pagina = 1, $limite = 10) {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // Script SQL fornecido
            $sql = "select
                      a.cod_pessoa,
                      a.nome,
                      a.cod_empresa,
                      a.fantasia,
                      a.cod_cid_princ,
                      a.fone_princ,
                      a.fax_princ,
                      a.cel_princ,
                      a.email_princ1,
                      coalesce(a.cod_vendedor, 0) cod_vendedor,
                      a.complemen_princ,
                      case
                        when a.cod_pessoa_tipo = 'J'
                        then
                            a.cnpj
                        else a.cpf
                      end as cpf_cgc,
                      case
                        when a.cod_pessoa_tipo = 'J'
                        then
                            a.ie
                        else a.rg
                      end as ie_rg,
                      a.limite_credito,
                      a.cod_conceito,
                      a.data_nasc,
                      a.data_recadastro,
                      a.cod_pessoa_tipo,
                      a.empresa_trabalho,
                      a.dt_admissao,
                      a.renda_mensal,
                      a.outras_rendas,
                      a.fone_trab,
                      a.cod_cargo,
                      a.data_cadastro,
                      a.atacado,
                      a.data_ult_compra,
                      a.vlr_ult_compra,
                      a.media_atraso,
                      a.numero_compras,
                      a.total_compra,
                      a.ecliente,
                      a.efornec,
                      a.evend,
                      a.cod_situacao,
                      a.fidelidade,
                      a.cod_logradouro_princ,
                      a.numero_princ,
                      a.ativo,
                      a.cep_princ,
                      a.cod_bairro_princ,
                      a.negativado,
                      a.pontos,
                      (select
                         descricao || '/' || uf
                       from
                         cidades
                       where
                         cod_cidades = a.cod_cid_princ) cidade_princ,
                      (select
                         descricao
                       from
                         logradouros
                       where
                         cod_logradouro = a.cod_logradouro_princ) logra_princip,
                      coalesce(a.cod_tabela, 0) cod_tabela,
                      (select
                         coalesce(bloqueia, 'N')
                       from
                         conceito
                       where
                         cod_conceito = a.cod_conceito) conceito,
                      (select
                         descricao
                       from
                         bairros
                       where
                         cod_bairro = a.cod_bairro_princ) bairro_principal,
                      coalesce(a.cod_cond_padrao, 0) cod_cond_padrao,
                      coalesce((select
                                  sum(coalesce(saldo_titulo, 0))
                                from
                                  receber_pagar
                                where
                                  saldo_titulo > 0 and
                                  cod_tipo_documento = 0 and
                                  vencimento < current_date and
                                  coalesce(rel_comissao, 'N') <> 'S' and
                                  cod_pessoa = a.cod_pessoa), 0) duplicatas_vencidas,
                      coalesce((select
                                  sum(saldo_cheque)
                                from
                                  cheques
                                where
                                  cod_tipo_cheque <> 'E' and
                                  data_predatado < current_date and
                                  saldo_cheque > 0 and
                                  cod_pessoa_emitente = a.cod_pessoa), 0) cheques_vencidos
                    from
                      pessoas a
                    where
                      a.ativo = 'S' and
                      a.tipo is null and
                      a.ecliente = 'S' and
                      char_length(a.nome) > 5 and
                      a.cod_pessoa > 0";
            
            $params = [];
            
            // Adicionar filtro de busca específico se fornecido
            if (!empty($busca) && !empty($tipoBusca)) {
                switch ($tipoBusca) {
                    case 'razao_social':
                        // Para razão social, cada palavra deve ter %LIKE%
                        $palavras = explode(' ', trim($busca));
                        $condicoes = [];
                        foreach ($palavras as $palavra) {
                            if (strlen(trim($palavra)) > 0) {
                                $condicoes[] = "UPPER(a.nome) like UPPER(?)";
                                $params[] = '%' . trim($palavra) . '%';
                            }
                        }
                        if (!empty($condicoes)) {
                            $sql .= " and (" . implode(" and ", $condicoes) . ")";
                        }
                        break;
                        
                    case 'fantasia':
                        // Para fantasia, cada palavra deve ter %LIKE%
                        $palavras = explode(' ', trim($busca));
                        $condicoes = [];
                        foreach ($palavras as $palavra) {
                            if (strlen(trim($palavra)) > 0) {
                                $condicoes[] = "UPPER(a.fantasia) like UPPER(?)";
                                $params[] = '%' . trim($palavra) . '%';
                            }
                        }
                        if (!empty($condicoes)) {
                            $sql .= " and (" . implode(" and ", $condicoes) . ")";
                        }
                        break;
                        
                    case 'cnpj':
                        // Para CNPJ, busca exata (removendo caracteres especiais)
                        $cnpj = preg_replace('/[^0-9]/', '', $busca);
                        $sql .= " and (a.cnpj like ? OR a.cpf like ?)";
                        $params = ['%' . $cnpj . '%', '%' . $cnpj . '%'];
                        break;
                        
                    case 'codigo':
                        // Para código, busca exata
                        if (is_numeric($busca)) {
                            $sql .= " and a.cod_pessoa = ?";
                            $params = [intval($busca)];
                        }
                        break;
                }
            }
            
            $sql .= " order by a.cod_pessoa";
            
            // Calcular offset para paginação
            $offset = ($pagina - 1) * $limite;
            
            // Aplicar paginação (Firebird usa FIRST/SKIP)
            if ($limite > 0) {
                $sql = "select first " . intval($limite) . " skip " . intval($offset) . " " . substr($sql, 6);
            }
            
            $pessoas = $db->select($sql, $params);
            
            // Adicionar campos para compatibilidade com interface existente
            foreach ($pessoas as &$pessoa) {
                $pessoa['ID'] = $pessoa['COD_PESSOA'];
                $pessoa['ENDERECO'] = trim(($pessoa['LOGRA_PRINCIP'] ?? '') . ', ' . ($pessoa['NUMERO_PRINC'] ?? '') . ', ' . ($pessoa['BAIRRO_PRINCIPAL'] ?? ''));
                $pessoa['CIDADE'] = explode('/', $pessoa['CIDADE_PRINC'] ?? '/')[0];
                $pessoa['UF'] = explode('/', $pessoa['CIDADE_PRINC'] ?? '/')[1] ?? '';
                $pessoa['CEP'] = $pessoa['CEP_PRINC'];
                $pessoa['TELEFONE'] = $pessoa['FONE_PRINC'];
                $pessoa['SALDO_DEVEDOR'] = floatval($pessoa['DUPLICATAS_VENCIDAS']) + floatval($pessoa['CHEQUES_VENCIDOS']);
				$pessoa['COD_COND_PADRAO'] = $pessoa['COD_COND_PADRAO']; // Manter o campo original				
                
                // Determinar status
                if ($pessoa['ATIVO'] !== 'S') {
                    $pessoa['STATUS'] = 'INATIVO';
                } elseif ($pessoa['CONCEITO'] === 'S' || $pessoa['NEGATIVADO'] === 'S') {
                    $pessoa['STATUS'] = 'BLOQUEADO';
                } elseif ($pessoa['SALDO_DEVEDOR'] > 0) {
                    $pessoa['STATUS'] = 'INADIMPLENTE';
                } else {
                    $pessoa['STATUS'] = 'ATIVO';
                }
            }
            
            return $pessoas;
            
        } catch (Exception $e) {
            error_log("Erro ao buscar pessoas: " . $e->getMessage());
            return [];
        }
    }
    
    public function contarPessoasFiltrado($busca = '', $tipoBusca = '') {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            $sql = "select count(*) as total from pessoas a where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S' and char_length(a.nome) > 5 and a.cod_pessoa > 0";
            
            $params = [];
            
            // Adicionar o mesmo filtro da busca principal
            if (!empty($busca) && !empty($tipoBusca)) {
                switch ($tipoBusca) {
                    case 'razao_social':
                        $palavras = explode(' ', trim($busca));
                        $condicoes = [];
                        foreach ($palavras as $palavra) {
                            if (strlen(trim($palavra)) > 0) {
                                $condicoes[] = "UPPER(a.nome) like UPPER(?)";
                                $params[] = '%' . trim($palavra) . '%';
                            }
                        }
                        if (!empty($condicoes)) {
                            $sql .= " and (" . implode(" and ", $condicoes) . ")";
                        }
                        break;
                        
                    case 'fantasia':
                        $palavras = explode(' ', trim($busca));
                        $condicoes = [];
                        foreach ($palavras as $palavra) {
                            if (strlen(trim($palavra)) > 0) {
                                $condicoes[] = "UPPER(a.fantasia) like UPPER(?)";
                                $params[] = '%' . trim($palavra) . '%';
                            }
                        }
                        if (!empty($condicoes)) {
                            $sql .= " and (" . implode(" and ", $condicoes) . ")";
                        }
                        break;
                        
                    case 'cnpj':
                        $cnpj = preg_replace('/[^0-9]/', '', $busca);
                        $sql .= " and (a.cnpj like ? OR a.cpf like ?)";
                        $params = ['%' . $cnpj . '%', '%' . $cnpj . '%'];
                        break;
                        
                    case 'codigo':
                        if (is_numeric($busca)) {
                            $sql .= " and a.cod_pessoa = ?";
                            $params = [intval($busca)];
                        }
                        break;
                }
            }
            
            $result = $db->selectOne($sql, $params);
            return $result ? $result['TOTAL'] : 0;
            
        } catch (Exception $e) {
            error_log("Erro ao contar pessoas: " . $e->getMessage());
            return 0;
        }
    }

    public function contarPessoas() {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // Contar apenas o total de clientes (método rápido)
            $sql = "select count(*) as total from pessoas a where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S' and char_length(a.nome) > 5 and a.cod_pessoa > 0";
            $result = $db->selectOne($sql);
            
            return $result ? $result['TOTAL'] : 0;
            
        } catch (Exception $e) {
            error_log("Erro ao contar pessoas: " . $e->getMessage());
            return 0;
        }
    }
    
    public function obterEstatisticas() {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // Contar total de clientes
            $sqlTotal = "select count(*) as total from pessoas a where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S'";
            $totalResult = $db->selectOne($sqlTotal);
            $totalClientes = $totalResult ? $totalResult['TOTAL'] : 0;
            
            // Contar clientes ativos (sem inadimplência)
            $sqlAtivos = "select count(*) as total from pessoas a where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S' and a.negativado = 'N' and
                         coalesce((select sum(coalesce(saldo_titulo, 0)) from receber_pagar where saldo_titulo > 0 and cod_tipo_documento = 0 and vencimento < current_date and cod_pessoa = a.cod_pessoa), 0) = 0";
            $ativosResult = $db->selectOne($sqlAtivos);
            $clientesAtivos = $ativosResult ? $ativosResult['TOTAL'] : 0;
            
            // Contar inadimplentes
            $sqlInadimplentes = "select count(*) as total from pessoas a where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S' and
                                (a.negativado = 'S' or 
                                 coalesce((select sum(coalesce(saldo_titulo, 0)) from receber_pagar where saldo_titulo > 0 and cod_tipo_documento = 0 and vencimento < current_date and cod_pessoa = a.cod_pessoa), 0) > 0)";
            $inadimpResult = $db->selectOne($sqlInadimplentes);
            $clientesInadimplentes = $inadimpResult ? $inadimpResult['TOTAL'] : 0;
            
            // Somar limites de crédito
            $sqlLimite = "select sum(coalesce(limite_credito, 0)) as total from pessoas a where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S'";
            $limiteResult = $db->selectOne($sqlLimite);
            $totalLimite = $limiteResult ? floatval($limiteResult['TOTAL']) : 0;
            
            // Somar valores em atraso
            $sqlDevedor = "select 
                            coalesce(sum(coalesce(rp.saldo_titulo, 0)), 0) as duplicatas,
                            coalesce(sum(coalesce(ch.saldo_cheque, 0)), 0) as cheques
                           from pessoas a
                           left join receber_pagar rp on (rp.cod_pessoa = a.cod_pessoa and rp.saldo_titulo > 0 and rp.cod_tipo_documento = 0 and rp.vencimento < current_date)
                           left join cheques ch on (ch.cod_pessoa_emitente = a.cod_pessoa and ch.cod_tipo_cheque <> 'E' and ch.data_predatado < current_date and ch.saldo_cheque > 0)
                           where a.ativo = 'S' and a.tipo is null and a.ecliente = 'S'";
            $devedorResult = $db->selectOne($sqlDevedor);
            $totalDevedor = 0;
            if ($devedorResult) {
                $totalDevedor = floatval($devedorResult['DUPLICATAS']) + floatval($devedorResult['CHEQUES']);
            }
            
            return [
                'total_clientes' => $totalClientes,
                'clientes_ativos' => $clientesAtivos,
                'clientes_inadimplentes' => $clientesInadimplentes,
                'total_limite' => $totalLimite,
                'total_devedor' => $totalDevedor,
                'ticket_medio' => $totalClientes > 0 ? $totalLimite / $totalClientes : 0
            ];
            
        } catch (Exception $e) {
            error_log("Erro ao obter estatísticas de pessoas: " . $e->getMessage());
            // Retornar dados padrão em caso de erro
            return [
                'total_clientes' => 0,
                'clientes_ativos' => 0,
                'clientes_inadimplentes' => 0,
                'total_limite' => 0.00,
                'total_devedor' => 0.00,
                'ticket_medio' => 0.00
            ];
        }
    }
    
public function obterPessoaPorId($id) {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        
        // SQL completo com todos os campos necessários
        $sql = "select
                  a.cod_pessoa,
                  a.nome,
                  a.cod_empresa,
                  a.fantasia,
                  a.foto,
                  a.cod_cid_princ,
                  a.fone_princ,
                  a.fax_princ,
                  a.cel_princ,
                  a.email_princ1,
                  coalesce(a.cod_vendedor, 0) cod_vendedor,
                  a.complemen_princ,
                  case
                    when a.cod_pessoa_tipo = 'J'
                    then a.cnpj
                    else a.cpf
                  end as cpf_cgc,
                  case
                    when a.cod_pessoa_tipo = 'J'
                    then a.ie
                    else a.rg
                  end as ie_rg,
                  a.limite_credito,
                  a.cod_conceito,
                  a.data_nasc,
                  a.data_recadastro,
                  a.cod_pessoa_tipo,
                  a.empresa_trabalho,
                  a.dt_admissao,
                  a.renda_mensal,
                  a.outras_rendas,
                  a.fone_trab,
                  a.cod_cargo,
                  a.data_cadastro,
                  a.atacado,
                  a.data_ult_compra,
                  a.vlr_ult_compra,
                  a.media_atraso,
                  a.numero_compras,
                  a.total_compra,
                  a.ecliente,
                  a.efornec,
                  a.evend,
                  a.cod_situacao,
                  a.fidelidade,
                  a.cod_logradouro_princ,
                  a.numero_princ,
                  a.ativo,
                  a.cep_princ,
                  a.cod_bairro_princ,
                  a.negativado,
                  a.pontos,
                  (select
                     descricao || '/' || uf
                   from
                     cidades
                   where
                     cod_cidades = a.cod_cid_princ) cidade_princ,
                  (select
                     descricao
                   from
                     logradouros
                   where
                     cod_logradouro = a.cod_logradouro_princ) logra_princip,
                  coalesce(a.cod_tabela, 0) cod_tabela,
                  (select
                     descricao
                   from
                     conceito
                   where
                     cod_conceito = a.cod_conceito) conceito,
                  (select
                     descricao
                   from
                     bairros
                   where
                     cod_bairro = a.cod_bairro_princ) bairro_principal,
                  coalesce(a.cod_cond_padrao, 0) cod_cond_padrao,
                  coalesce((select
                              sum(coalesce(saldo_titulo, 0))
                            from
                              receber_pagar
                            where
                              saldo_titulo > 0 and
                              cod_tipo_documento = 0 and
                              vencimento < current_date and
                              coalesce(rel_comissao, 'N') <> 'S' and
                              cod_pessoa = a.cod_pessoa), 0) duplicatas_vencidas,
                  coalesce((select
                              sum(saldo_cheque)
                            from
                              cheques
                            where
                              cod_tipo_cheque <> 'E' and
                              data_predatado < current_date and
                              saldo_cheque > 0 and
                              cod_pessoa_emitente = a.cod_pessoa), 0) cheques_vencidos
                from
                  pessoas a
                where
                  a.cod_pessoa = ?";
        
        $resultado = $db->selectOne($sql, [$id]);
        
        if ($resultado) {
            // Adicionar campos para compatibilidade com interface existente
            $resultado['ID'] = $resultado['COD_PESSOA'];
            $resultado['ENDERECO'] = trim(($resultado['LOGRA_PRINCIP'] ?? '') . ', ' . ($resultado['NUMERO_PRINC'] ?? '') . ', ' . ($resultado['BAIRRO_PRINCIPAL'] ?? ''));
            $resultado['CIDADE'] = explode('/', $resultado['CIDADE_PRINC'] ?? '/')[0];
            $resultado['UF'] = explode('/', $resultado['CIDADE_PRINC'] ?? '/')[1] ?? '';
            $resultado['CEP'] = $resultado['CEP_PRINC'];
            $resultado['TELEFONE'] = $resultado['FONE_PRINC'];
            $resultado['SALDO_DEVEDOR'] = floatval($resultado['DUPLICATAS_VENCIDAS']) + floatval($resultado['CHEQUES_VENCIDOS']);
            
            // Determinar status
            if ($resultado['ATIVO'] !== 'S') {
                $resultado['STATUS'] = 'INATIVO';
            } elseif ($resultado['CONCEITO'] === 'S' || $resultado['NEGATIVADO'] === 'S') {
                $resultado['STATUS'] = 'BLOQUEADO';
            } elseif ($resultado['SALDO_DEVEDOR'] > 0) {
                $resultado['STATUS'] = 'INADIMPLENTE';
            } else {
                $resultado['STATUS'] = 'ATIVO';
            }
            
// Converter foto binária para base64 se existir
if (isset($resultado['FOTO']) && !empty($resultado['FOTO'])) {
    $resultado['FOTO_BASE64'] = base64_encode($resultado['FOTO']);
    unset($resultado['FOTO']); // Remover foto binária apenas depois de converter
} else {
    $resultado['FOTO_BASE64'] = null;
}
        }
        
        return $resultado;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar pessoa por ID: " . $e->getMessage());
        return null;
    }
}
    
    public function obterPessoaPorNome($nome) {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // Usar o script SQL base com filtro por nome
            $sql = "select
                      a.cod_pessoa,
                      a.nome,
                      a.cod_empresa,
                      a.fantasia,
                      a.foto,
                      a.cod_cid_princ,
                      a.fone_princ,
                      a.fax_princ,
                      a.cel_princ,
                      a.email_princ1,
                      coalesce(a.cod_vendedor, 0) cod_vendedor,
                      a.complemen_princ,
                      case
                        when a.cod_pessoa_tipo = 'J'
                        then
                            a.cnpj
                        else a.cpf
                      end as cpf_cgc,
                      case
                        when a.cod_pessoa_tipo = 'J'
                        then
                            a.ie
                        else a.rg
                      end as ie_rg,
                      a.limite_credito,
                      a.cod_conceito,
                      a.data_nasc,
                      a.data_recadastro,
                      a.cod_pessoa_tipo,
                      a.empresa_trabalho,
                      a.dt_admissao,
                      a.renda_mensal,
                      a.outras_rendas,
                      a.fone_trab,
                      a.cod_cargo,
                      a.data_cadastro,
                      a.atacado,
                      a.data_ult_compra,
                      a.vlr_ult_compra,
                      a.media_atraso,
                      a.numero_compras,
                      a.total_compra,
                      a.ecliente,
                      a.efornec,
                      a.evend,
                      a.cod_situacao,
                      a.fidelidade,
                      a.cod_logradouro_princ,
                      a.numero_princ,
                      a.ativo,
                      a.cep_princ,
                      a.cod_bairro_princ,
                      a.negativado,
                      a.pontos,
                      (select
                         descricao || '/' || uf
                       from
                         cidades
                       where
                         cod_cidades = a.cod_cid_princ) cidade_princ,
                      (select
                         descricao
                       from
                         logradouros
                       where
                         cod_logradouro = a.cod_logradouro_princ) logra_princip,
                      coalesce(a.cod_tabela, 0) cod_tabela,
                      (select
                         coalesce(bloqueia, 'N')
                       from
                         conceito
                       where
                         cod_conceito = a.cod_conceito) conceito,
                      (select
                         descricao
                       from
                         bairros
                       where
                         cod_bairro = a.cod_bairro_princ) bairro_principal,
                      coalesce(a.cod_cond_padrao, 0) cod_cond_padrao,
                      coalesce((select
                                  sum(coalesce(saldo_titulo, 0))
                                from
                                  receber_pagar
                                where
                                  saldo_titulo > 0 and
                                  cod_tipo_documento = 0 and
                                  vencimento < current_date and
                                  coalesce(rel_comissao, 'N') <> 'S' and
                                  cod_pessoa = a.cod_pessoa), 0) duplicatas_vencidas,
                      coalesce((select
                                  sum(saldo_cheque)
                                from
                                  cheques
                                where
                                  cod_tipo_cheque <> 'E' and
                                  data_predatado < current_date and
                                  saldo_cheque > 0 and
                                  cod_pessoa_emitente = a.cod_pessoa), 0) cheques_vencidos
                    from
                      pessoas a
                    where
                      a.ativo = 'S' and
                      a.tipo is null and
                      a.ecliente = 'S' and
                      char_length(a.nome) > 5 and
                      a.cod_pessoa > 0 and
                      UPPER(a.nome) like UPPER(?)
                    order by
                      a.cod_pessoa
                    rows 1";
            
            $resultado = $db->selectOne($sql, ['%' . $nome . '%']);
            
            if ($resultado) {
                // Adicionar campos para compatibilidade
                $resultado['ID'] = $resultado['COD_PESSOA'];
                $resultado['ENDERECO'] = trim(($resultado['LOGRA_PRINCIP'] ?? '') . ', ' . ($resultado['NUMERO_PRINC'] ?? '') . ', ' . ($resultado['BAIRRO_PRINCIPAL'] ?? ''));
                $resultado['CIDADE'] = explode('/', $resultado['CIDADE_PRINC'] ?? '/')[0];
                $resultado['UF'] = explode('/', $resultado['CIDADE_PRINC'] ?? '/')[1] ?? '';
                $resultado['CEP'] = $resultado['CEP_PRINC'];
                $resultado['TELEFONE'] = $resultado['FONE_PRINC'];
                $resultado['SALDO_DEVEDOR'] = floatval($resultado['DUPLICATAS_VENCIDAS']) + floatval($resultado['CHEQUES_VENCIDOS']);
                
                // Determinar status
                if ($resultado['ATIVO'] !== 'S') {
                    $resultado['STATUS'] = 'INATIVO';
                } elseif ($resultado['CONCEITO'] === 'S' || $resultado['NEGATIVADO'] === 'S') {
                    $resultado['STATUS'] = 'BLOQUEADO';
                } elseif ($resultado['SALDO_DEVEDOR'] > 0) {
                    $resultado['STATUS'] = 'INADIMPLENTE';
                } else {
                    $resultado['STATUS'] = 'ATIVO';
                }
            }
            
            return $resultado;
            
        } catch (Exception $e) {
            error_log("Erro ao buscar pessoa por nome: " . $e->getMessage());
            return null;
        }
    }
    
    public function obterClientesAtivos($limite = 100) {
        // Usar o método buscarPessoas que já implementa a consulta real
        $pessoas = $this->buscarPessoas('', $limite);
        
        // Filtrar apenas os ativos sem inadimplência
        return array_filter($pessoas, function($pessoa) {
            return $pessoa['ATIVO'] === 'S' && 
                   $pessoa['ECLIENTE'] === 'S' && 
                   $pessoa['CONCEITO'] !== 'S' &&
                   $pessoa['NEGATIVADO'] !== 'S';
        });
    }
    
    public function obterClientesInadimplentes() {
        // Usar o método buscarPessoas que já implementa a consulta real
        $pessoas = $this->buscarPessoas('', 1000);
        
        return array_filter($pessoas, function($pessoa) {
            return ($pessoa['DUPLICATAS_VENCIDAS'] > 0 || 
                    $pessoa['CHEQUES_VENCIDOS'] > 0 || 
                    $pessoa['NEGATIVADO'] === 'S');
        });
    }
    
    public function obterClientesPorVendedor($codVendedor) {
        require_once 'config/con_database.php';
        
        try {
            $db = getDatabase();
            
            // Usar o script SQL base com filtro por vendedor
            $sql = "select
                      a.cod_pessoa,
                      a.nome,
                      a.cod_empresa,
                      a.fantasia,
                      a.cod_cid_princ,
                      a.fone_princ,
                      a.fax_princ,
                      a.cel_princ,
                      a.email_princ1,
                      coalesce(a.cod_vendedor, 0) cod_vendedor,
                      a.complemen_princ,
                      case
                        when a.cod_pessoa_tipo = 'J'
                        then
                            a.cnpj
                        else a.cpf
                      end as cpf_cgc,
                      case
                        when a.cod_pessoa_tipo = 'J'
                        then
                            a.ie
                        else a.rg
                      end as ie_rg,
                      a.limite_credito,
                      a.cod_conceito,
                      a.data_nasc,
                      a.data_recadastro,
                      a.cod_pessoa_tipo,
                      a.empresa_trabalho,
                      a.dt_admissao,
                      a.renda_mensal,
                      a.outras_rendas,
                      a.fone_trab,
                      a.cod_cargo,
                      a.data_cadastro,
                      a.atacado,
                      a.data_ult_compra,
                      a.vlr_ult_compra,
                      a.media_atraso,
                      a.numero_compras,
                      a.total_compra,
                      a.ecliente,
                      a.efornec,
                      a.evend,
                      a.cod_situacao,
                      a.fidelidade,
                      a.cod_logradouro_princ,
                      a.numero_princ,
                      a.ativo,
                      a.cep_princ,
                      a.cod_bairro_princ,
                      a.negativado,
                      a.pontos,
                      (select
                         descricao || '/' || uf
                       from
                         cidades
                       where
                         cod_cidades = a.cod_cid_princ) cidade_princ,
                      (select
                         descricao
                       from
                         logradouros
                       where
                         cod_logradouro = a.cod_logradouro_princ) logra_princip,
                      coalesce(a.cod_tabela, 0) cod_tabela,
                      (select
                         coalesce(bloqueia, 'N')
                       from
                         conceito
                       where
                         cod_conceito = a.cod_conceito) conceito,
                      (select
                         descricao
                       from
                         bairros
                       where
                         cod_bairro = a.cod_bairro_princ) bairro_principal,
                      coalesce(a.cod_cond_padrao, 0) cod_cond_padrao,
                      coalesce((select
                                  sum(coalesce(saldo_titulo, 0))
                                from
                                  receber_pagar
                                where
                                  saldo_titulo > 0 and
                                  cod_tipo_documento = 0 and
                                  vencimento < current_date and
                                  coalesce(rel_comissao, 'N') <> 'S' and
                                  cod_pessoa = a.cod_pessoa), 0) duplicatas_vencidas,
                      coalesce((select
                                  sum(saldo_cheque)
                                from
                                  cheques
                                where
                                  cod_tipo_cheque <> 'E' and
                                  data_predatado < current_date and
                                  saldo_cheque > 0 and
                                  cod_pessoa_emitente = a.cod_pessoa), 0) cheques_vencidos
                    from
                      pessoas a
                    where
                      a.ativo = 'S' and
                      a.tipo is null and
                      a.ecliente = 'S' and
                      char_length(a.nome) > 5 and
                      a.cod_pessoa > 0 and
                      coalesce(a.cod_vendedor, 0) = ?
                    order by
                      a.cod_pessoa";
            
            $pessoas = $db->select($sql, [$codVendedor]);
            
            // Adicionar campos para compatibilidade
            foreach ($pessoas as &$pessoa) {
                $pessoa['ID'] = $pessoa['COD_PESSOA'];
                $pessoa['ENDERECO'] = trim(($pessoa['LOGRA_PRINCIP'] ?? '') . ', ' . ($pessoa['NUMERO_PRINC'] ?? '') . ', ' . ($pessoa['BAIRRO_PRINCIPAL'] ?? ''));
                $pessoa['CIDADE'] = explode('/', $pessoa['CIDADE_PRINC'] ?? '/')[0];
                $pessoa['UF'] = explode('/', $pessoa['CIDADE_PRINC'] ?? '/')[1] ?? '';
                $pessoa['CEP'] = $pessoa['CEP_PRINC'];
                $pessoa['TELEFONE'] = $pessoa['FONE_PRINC'];
                $pessoa['SALDO_DEVEDOR'] = floatval($pessoa['DUPLICATAS_VENCIDAS']) + floatval($pessoa['CHEQUES_VENCIDOS']);
                
                // Determinar status
                if ($pessoa['ATIVO'] !== 'S') {
                    $pessoa['STATUS'] = 'INATIVO';
                } elseif ($pessoa['CONCEITO'] === 'S' || $pessoa['NEGATIVADO'] === 'S') {
                    $pessoa['STATUS'] = 'BLOQUEADO';
                } elseif ($pessoa['SALDO_DEVEDOR'] > 0) {
                    $pessoa['STATUS'] = 'INADIMPLENTE';
                } else {
                    $pessoa['STATUS'] = 'ATIVO';
                }
            }
            
            return $pessoas;
            
        } catch (Exception $e) {
            error_log("Erro ao buscar clientes por vendedor: " . $e->getMessage());
            return [];
        }
    }
    
    public function obterHistoricoCompras($codPessoa) {
        // Obter dados da pessoa que já contém as informações de histórico
        $pessoa = $this->obterPessoaPorId($codPessoa);
        
        if (!$pessoa) {
            return [
                'total_compras' => 0,
                'valor_total' => 0,
                'ultima_compra' => null,
                'ticket_medio' => 0,
                'frequencia_compra' => 0
            ];
        }
        
        $totalCompras = $pessoa['NUMERO_COMPRAS'] ?? 0;
        $valorTotal = $pessoa['TOTAL_COMPRA'] ?? 0;
        $ticketMedio = $totalCompras > 0 ? ($valorTotal / $totalCompras) : 0;
        
        return [
            'total_compras' => $totalCompras,
            'valor_total' => $valorTotal,
            'ultima_compra' => $pessoa['DATA_ULT_COMPRA'],
            'valor_ultima_compra' => $pessoa['VLR_ULT_COMPRA'] ?? 0,
            'ticket_medio' => $ticketMedio,
            'frequencia_compra' => $pessoa['MEDIA_ATRASO'] ?? 0 // Usando media_atraso como proxy para frequência
        ];
    }
    
    public function verificarLimiteCredito($codPessoa, $valorPedido) {
        $pessoa = $this->obterPessoaPorId($codPessoa);
        
        if (!$pessoa) {
            return ['aprovado' => false, 'motivo' => 'Cliente não encontrado'];
        }
        
        if ($pessoa['ATIVO'] !== 'S') {
            return ['aprovado' => false, 'motivo' => 'Cliente inativo'];
        }
        
        if ($pessoa['NEGATIVADO'] === 'S') {
            return ['aprovado' => false, 'motivo' => 'Cliente negativado'];
        }
        
        if ($pessoa['CONCEITO'] === 'S') {
            return ['aprovado' => false, 'motivo' => 'Cliente com conceito bloqueante'];
        }
        
        $limiteCredito = floatval($pessoa['LIMITE_CREDITO']);
        $duplicatasVencidas = floatval($pessoa['DUPLICATAS_VENCIDAS']);
        $chequesVencidos = floatval($pessoa['CHEQUES_VENCIDOS']);
        $limiteDisponivel = $limiteCredito - $duplicatasVencidas - $chequesVencidos;
        
        if ($valorPedido > $limiteDisponivel) {
            return [
                'aprovado' => false, 
                'motivo' => 'Valor excede limite disponível',
                'limite_disponivel' => $limiteDisponivel,
                'limite_total' => $limiteCredito,
                'valor_bloqueado' => $duplicatasVencidas + $chequesVencidos
            ];
        }
        
        return [
            'aprovado' => true, 
            'limite_disponivel' => $limiteDisponivel,
            'limite_total' => $limiteCredito,
            'percentual_utilizado' => $limiteCredito > 0 ? (($limiteCredito - $limiteDisponivel) / $limiteCredito * 100) : 0
        ];
    }
	
/**
 * Cadastrar novo cliente na tabela PESSOAS - VERSÃO FINAL CORRIGIDA
 * @param array $dadosCliente Dados do cliente para cadastro
 * @return array Resultado da operação
 */
public function cadastrarCliente($dadosCliente) {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        
        // VERIFICAR SE JÁ EXISTE TRANSAÇÃO ATIVA
        $transacaoIniciada = false;
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $transacaoIniciada = true;
            error_log("Nova transação iniciada para cadastro de cliente");
        } else {
            error_log("Usando transação existente para cadastro de cliente");
        }
        
        // Converter para maiúsculo (exceto email)
        $cnpjCpf = preg_replace('/[^0-9]/', '', $dadosCliente['cnpj_cpf'] ?? '');
        $nome = strtoupper(trim($dadosCliente['nome'] ?? ''));
        $fantasia = strtoupper(trim($dadosCliente['fantasia'] ?? ''));
        $inscricaoEstadual = strtoupper(trim($dadosCliente['inscricao_estadual'] ?? ''));
        $telefone = trim($dadosCliente['telefone'] ?? '');
        $celular = trim($dadosCliente['celular'] ?? '');
        $email = strtolower(trim($dadosCliente['email'] ?? ''));
        $endereco = strtoupper(trim($dadosCliente['endereco'] ?? ''));
        $numero = trim($dadosCliente['numero'] ?? '');
        $complemento = strtoupper(trim($dadosCliente['complemento'] ?? ''));
        $bairro = strtoupper(trim($dadosCliente['bairro'] ?? ''));
        $cidade = strtoupper(trim($dadosCliente['cidade'] ?? ''));
        $cep = preg_replace('/[^0-9]/', '', $dadosCliente['cep'] ?? '');
        $observacao = trim($dadosCliente['observacao'] ?? '');
// Processar foto se enviada - VERSÃO CORRIGIDA
$fotoBlob = null;

// Verificar se foto foi enviada via $_FILES
if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $fotoTemp = $_FILES['foto']['tmp_name'];
    $fotoTamanho = $_FILES['foto']['size'];
    
    // Validar tamanho (max 2MB)
    if ($fotoTamanho > 2 * 1024 * 1024) {
        throw new Exception('Foto muito grande. Máximo 2MB.');
    }
    
    // Ler arquivo como BLOB (igual seu Python)
    $fotoBlob = file_get_contents($fotoTemp);
    
    if ($fotoBlob === false || strlen($fotoBlob) < 1000) {
        throw new Exception('Erro ao processar foto.');
    }
    
    error_log("Foto processada: " . strlen($fotoBlob) . " bytes");
    
} 
// Verificar se foto foi enviada via POST data (base64)
elseif (isset($_POST['foto_base64']) && !empty($_POST['foto_base64'])) {
    $fotoBase64 = $_POST['foto_base64'];
    
    // Remover prefixo data:image/...;base64,
    if (strpos($fotoBase64, 'data:image') === 0) {
        $fotoBase64 = explode(',', $fotoBase64)[1];
    }
    
    // Decodificar base64 para BLOB
    $fotoBlob = base64_decode($fotoBase64);
    
    if ($fotoBlob === false || strlen($fotoBlob) < 1000) {
        throw new Exception('Erro ao decodificar foto base64.');
    }
    
    error_log("Foto base64 processada: " . strlen($fotoBlob) . " bytes");
}

if ($fotoBlob) {
    error_log("Foto será inserida no banco: " . strlen($fotoBlob) . " bytes");
} else {
    error_log("Nenhuma foto para inserir");
}
        
        // Obter variáveis de sessão
        $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
        $codVendedor = $_SESSION['SS_cod_repres'] ?? $_SESSION['FC_usuario']['ID_VENDEDOR_LOCAL'] ?? 1;
        $nomeUsuario = $_SESSION['FC_usuario']['NOME'] ?? 'SISTEMA';
        
        error_log("Dados obtidos - Empresa: {$codEmpresa}, Vendedor: {$codVendedor}, Usuario: {$nomeUsuario}");
        
        // Determinar tipo de pessoa (CPF ou CNPJ)
        $tipoDocumento = (strlen($cnpjCpf) == 14) ? 'J' : 'F';
        $cnpj = ($tipoDocumento == 'J') ? $cnpjCpf : null;
        $cpf = ($tipoDocumento == 'F') ? $cnpjCpf : null;
        
        error_log("Tipo documento: {$tipoDocumento}, CNPJ: {$cnpj}, CPF: {$cpf}");
        
        // 1. VERIFICAR SE JÁ EXISTE CNPJ/CPF
        $sqlVerifica = "SELECT cod_pessoa FROM PESSOAS WHERE ";
        $paramVerifica = [];
        
        if ($tipoDocumento == 'J') {
            $sqlVerifica .= "cnpj = ?";
            $paramVerifica = [$cnpj];
        } else {
            $sqlVerifica .= "cpf = ?";
            $paramVerifica = [$cpf];
        }
        
        $clienteExistente = $db->selectOne($sqlVerifica, $paramVerifica);
        
        if ($clienteExistente) {
            error_log("Cliente já existe com este documento");
            return [
                'success' => false,
                'message' => 'Cliente já está cadastrado com este ' . ($tipoDocumento == 'J' ? 'CNPJ' : 'CPF')
            ];
        }
        
        // 2. GERAR CÓDIGO DA PESSOA
        $sqlGenerator = "SELECT GEN_ID(GNT_PESSOAS, 1) FROM RDB\$DATABASE";
        $resultGen = $db->selectOne($sqlGenerator);
        $codPessoa = $resultGen['GEN_ID'];
        error_log("Código da pessoa gerado: {$codPessoa}");
        
        // 3. BUSCAR/INSERIR CIDADE
        $codCidadePrinc = null;
        if (!empty($cidade)) {
            $sqlCidade = "SELECT cod_ibge FROM CIDADES WHERE UPPER(descricao) = ?";
            $resultCidade = $db->selectOne($sqlCidade, [$cidade]);
            $codCidadePrinc = $resultCidade ? $resultCidade['COD_IBGE'] : null;
            error_log("Código da cidade encontrado: " . ($codCidadePrinc ?? 'não encontrado'));
        }
        
        // 4. BUSCAR/INSERIR LOGRADOURO
        $codLogradouroPrinc = null;
        if (!empty($endereco)) {
            $sqlLogra = "SELECT cod_logradouro FROM LOGRADOUROS WHERE UPPER(descricao) = ?";
            $resultLogra = $db->selectOne($sqlLogra, [$endereco]);
            $codLogradouroPrinc = $resultLogra ? $resultLogra['COD_LOGRADOURO'] : null;
            
            if (!$codLogradouroPrinc) {
                // Inserir novo logradouro
                $sqlGenLogra = "SELECT GEN_ID(GNT_LOGRADOUROS, 1) FROM RDB\$DATABASE";
                $resultGenLogra = $db->selectOne($sqlGenLogra);
                $codLogradouroPrinc = $resultGenLogra['GEN_ID'];
                
                $sqlInsLogra = "INSERT INTO LOGRADOUROS (cod_logradouro, descricao, cod_tipo_logra) VALUES (?, ?, ?)";
                $db->execute($sqlInsLogra, [$codLogradouroPrinc, $endereco, 'RUA']);
                error_log("Novo logradouro inserido com código: {$codLogradouroPrinc}");
            }
        }
        
        // 5. BUSCAR/INSERIR BAIRRO
        $codBairroPrinc = null;
        if (!empty($bairro)) {
            $sqlBairro = "SELECT cod_bairro FROM BAIRROS WHERE UPPER(descricao) = ?";
            $resultBairro = $db->selectOne($sqlBairro, [$bairro]);
            $codBairroPrinc = $resultBairro ? $resultBairro['COD_BAIRRO'] : null;
            
            if (!$codBairroPrinc) {
                // Inserir novo bairro
                $sqlGenBairro = "SELECT GEN_ID(GNT_BAIRROS, 1) FROM RDB\$DATABASE";
                $resultGenBairro = $db->selectOne($sqlGenBairro);
                $codBairroPrinc = $resultGenBairro['GEN_ID'];
                
                $sqlInsBairro = "INSERT INTO BAIRROS (cod_bairro, descricao, cod_situacao) VALUES (?, ?, ?)";
                $db->execute($sqlInsBairro, [$codBairroPrinc, $bairro, 0]);
                error_log("Novo bairro inserido com código: {$codBairroPrinc}");
            }
        }
        
        // 6. INSERIR PESSOA
        $dataAtual = date('Y-m-d');
        $obsCliente1 = $nomeUsuario . ' - ' . date('Y-m-d H:i:s');
        
$sqlPessoa = "INSERT INTO PESSOAS (
    cod_pessoa, cod_empresa, cnpj, ie, cpf, nome, fantasia,
    cod_cid_princ, fone_princ, cel_princ, email_princ1, sexo,
    cod_vendedor, complemen_princ, data_cadastro, ecliente,
    efornec, efunc, evend, cod_pessoa_tipo, etransportadora,
    cod_logradouro_princ, numero_princ, ativo, foto, cep_princ,
    cod_bairro_princ, obs_complemento, atacado, obs_cliente1,
    cod_conceito, negativado
) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
)";

$resultInsert = $db->execute($sqlPessoa, [
    $codPessoa,
    $codEmpresa,
    $cnpj,
    $inscricaoEstadual ?: null,
    $cpf,
    $nome,
    $fantasia,
    $codCidadePrinc,
    $telefone,
    $celular,
    $email,
    'M',
    $codVendedor,
    $complemento,
    $dataAtual,
    'S',  // ecliente
    'N',  // efornec
    'N',  // efunc
    'N',  // evend
    $tipoDocumento,
    'N',  // etransportadora
    $codLogradouroPrinc,
    $numero,
    'S',  // ativo
    $fotoBlob,  // foto
    $cep,
    $codBairroPrinc,
    $observacao,  // obs_complemento - observação do cliente
    'N',  // atacado
    $obsCliente1,  // obs_cliente1 - dados do usuário e data
    4,    // cod_conceito
    'S'   // negativado
]);
        
        if ($transacaoIniciada) {
            $db->commit();
            error_log("Transação commitada com sucesso");
        }
        
        error_log("Cliente cadastrado com sucesso - Código: {$codPessoa}, Nome: {$nome}");
        
        return [
            'success' => true,
            'message' => 'Cliente cadastrado com sucesso!',
            'cod_pessoa' => $codPessoa,
            'nome' => $nome
        ];
        
    } catch (Exception $e) {
        if ($transacaoIniciada && $db->inTransaction()) {
            $db->rollback();
            error_log("Rollback executado devido ao erro");
        }
        
        error_log("Erro ao cadastrar cliente: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erro ao cadastrar cliente: ' . $e->getMessage()
        ];
    }
}
}

?>