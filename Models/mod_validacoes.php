<?php
/**
 * /models/mod_validacoes.php
 * Model Principal de Validações de Vendas
 */

require_once 'models/mod_permissoes.php';
require_once 'models/mod_liberacoes.php';

class ValidacoesModel {
    
    private $permissoesModel;
    private $liberacoesModel;
    private $configValidacoes;
    
    public function __construct() {
        $this->permissoesModel = new PermissoesModel();
        $this->liberacoesModel = new LiberacoesModel();
        $this->configValidacoes = require 'config/con_validacoes_config.php';
    }
    
    /**
     * VALIDAÇÃO V0603: Cliente com Inadimplência
     * Verificar se cliente tem títulos em atraso e se usuário pode vender
     * 
     * @param int $codPessoa Código do cliente
     * @param string $codUsuario Código do usuário (opcional)
     * @return array Resultado da validação
     */
    public function validarClienteInadimplencia($codPessoa, $codUsuario = null) {
        try {
            error_log("=== INICIANDO VALIDAÇÃO V0603 ===");
            
            // Extrair código do usuário corretamente
            $usuarioAtual = $codUsuario;
            if (!$usuarioAtual) {
                $usuarioSession = $_SESSION['FC_usuario'] ?? null;
                if (is_array($usuarioSession)) {
                    $usuarioAtual = $usuarioSession['COD_USUARIO'] ?? null;
                } else {
                    $usuarioAtual = $usuarioSession;
                }
            }
            
            error_log("Cliente: {$codPessoa}, Usuário: {$usuarioAtual}");
            
            // 1. Verificar se usuário tem permissão V0603
            $permissao = $this->permissoesModel->verificarPermissao('V0603', $codUsuario);
            error_log("Permissão V0603: " . ($permissao['tem_permissao'] ? 'SIM' : 'NÃO'));
            
            // 2. Obter dias da inadimplência mais antiga do cliente
            $dadosInadimplencia = $this->obterDadosInadimplencia($codPessoa);
            $diasInadimplencia = $dadosInadimplencia['dias_atraso'];
            $valorTotal = $dadosInadimplencia['valor_total'];
            $qtdTitulos = $dadosInadimplencia['qtd_titulos'];
            
            error_log("Dias inadimplência: {$diasInadimplencia}");
            error_log("Valor total em atraso: R$ {$valorTotal}");
            error_log("Quantidade títulos: {$qtdTitulos}");
            
            // 3. Se cliente não tem inadimplência
            if ($diasInadimplencia <= 0) {
                return [
                    'status' => 'aprovado',
                    'motivo' => 'Cliente sem títulos em atraso',
                    'requer_liberacao' => false
                ];
            }
            
            // 4. Se usuário tem permissão e está dentro do limite
            if ($permissao['tem_permissao'] && $diasInadimplencia <= $permissao['valor_limite']) {
                error_log("Aprovado: Dentro do limite de {$permissao['valor_limite']} dias");
                return [
                    'status' => 'aprovado',
                    'motivo' => "Cliente com {$diasInadimplencia} dias de atraso (limite: {$permissao['valor_limite']} dias)",
                    'requer_liberacao' => false,
                    'dados_inadimplencia' => $dadosInadimplencia
                ];
            }
            
// 5. Requer liberação: sem permissão ou fora do limite
$config = $this->configValidacoes['V0603'];
$mensagemCompleta = str_replace(
    ['{dias_atraso}', '{limite_dias}'],
    [$diasInadimplencia, $permissao['valor_limite'] ?? 0],
    $config['mensagem']
);

// ✅ SEPARAR: mensagem para banco (sem pergunta) vs mensagem para usuário (com pergunta)
$mensagemParaBanco = str_replace('. Confirma venda mesmo assim?', '', $mensagemCompleta);

error_log("Requer liberação: {$mensagemCompleta}");

return [
    'status' => 'requer_liberacao',
    'codigo_permissao' => 'V0603',
    'mensagem' => $mensagemParaBanco,  // ✅ SEM A PERGUNTA para o banco
    'mensagem_usuario' => $mensagemCompleta,  // ✅ COM A PERGUNTA para o usuário
    'tipo_liberacao' => $config['tipo_liberacao'],
                'dados_validacao' => [
                    'dias_inadimplencia' => $diasInadimplencia,
                    'limite_permitido' => $permissao['valor_limite'] ?? 0,
                    'valor_total_atraso' => $valorTotal,
                    'qtd_titulos_atraso' => $qtdTitulos,
                    'tem_permissao' => $permissao['tem_permissao']
                ],
                'requer_liberacao' => true,
                'observacoes' => "Cliente {$codPessoa} com {$qtdTitulos} título(s) em atraso totalizando R$ {$valorTotal}"
            ];
            
        } catch (Exception $e) {
            error_log("Erro na validação V0603: " . $e->getMessage());
            return [
                'status' => 'erro',
                'motivo' => 'Erro interno na validação',
                'requer_liberacao' => false,
                'erro' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Obter dados completos da inadimplência do cliente
     * USANDO A MESMA QUERY QUE FUNCIONA NA TELA DE PESSOAS
     * @param int $codPessoa
     * @return array Dados da inadimplência
     */
    private function obterDadosInadimplencia($codPessoa) {
        try {
            require_once 'config/con_database.php';
            $db = getDatabase();
            
            // USAR A MESMA QUERY DA TELA DE PESSOAS (mod_pessoas.php)
            // Esta query já está testada e funcionando
            $sql = "SELECT 
                        MAX(CURRENT_DATE - rp.vencimento) as dias_atraso_max,
                        COUNT(*) as qtd_titulos_atraso,
                        SUM(COALESCE(rp.saldo_titulo, 0)) as valor_total_atraso
                    FROM receber_pagar rp
                    WHERE rp.saldo_titulo > 0 
                      AND rp.cod_tipo_documento = 0 
                      AND rp.vencimento < CURRENT_DATE
                      AND COALESCE(rp.rel_comissao, 'N') <> 'S' 
                      AND rp.cod_pessoa = ?";
            
            error_log("=== DEBUG INADIMPLÊNCIA V0603 ===");
            error_log("SQL: {$sql}");
            error_log("Parâmetros: codPessoa={$codPessoa}");
            
            $resultado = $db->selectOne($sql, [$codPessoa]);
            
            error_log("Resultado query: " . print_r($resultado, true));
            
            $dadosInadimplencia = [
                'dias_atraso' => intval($resultado['DIAS_ATRASO_MAX'] ?? 0),
                'qtd_titulos' => intval($resultado['QTD_TITULOS_ATRASO'] ?? 0), 
                'valor_total' => floatval($resultado['VALOR_TOTAL_ATRASO'] ?? 0)
            ];
            
            error_log("Dados processados: " . print_r($dadosInadimplencia, true));
            error_log("=== FIM DEBUG INADIMPLÊNCIA ===");
            
            return $dadosInadimplencia;
            
        } catch (Exception $e) {
            error_log("Erro ao obter dados de inadimplência: " . $e->getMessage());
            return [
                'dias_atraso' => 0,
                'qtd_titulos' => 0,
                'valor_total' => 0
            ];
        }
    }
    
    /**
     * Validar pedido completo - todas as validações necessárias
     * @param array $dadosPedido Dados do pedido
     * @return array Resultado consolidado das validações
     */
    public function validarPedidoCompleto($dadosPedido) {
        $resultadoFinal = [
            'status' => 'aprovado',
            'restricoes_encontradas' => [],
            'requer_liberacao' => false,
            'mensagens' => []
        ];
        
        try {
            // VALIDAÇÃO V0603: Cliente com inadimplência
            if (isset($dadosPedido['cliente']['COD_PESSOA'])) {
                $validacaoCliente = $this->validarClienteInadimplencia($dadosPedido['cliente']['COD_PESSOA']);
                
                if ($validacaoCliente['requer_liberacao']) {
                    $resultadoFinal['restricoes_encontradas']['V0603'] = $validacaoCliente;
                    $resultadoFinal['requer_liberacao'] = true;
                    $resultadoFinal['status'] = 'requer_liberacao';
                    $resultadoFinal['mensagens'][] = $validacaoCliente['mensagem'];
                }
            }
            
            // TODO: Outras validações aqui (V0109 - estoque, V0301 - desconto, etc)
            
            error_log("Validação completa finalizada. Status: {$resultadoFinal['status']}");
            error_log("Restrições encontradas: " . count($resultadoFinal['restricoes_encontradas']));
            
            return $resultadoFinal;
            
        } catch (Exception $e) {
            error_log("Erro na validação completa do pedido: " . $e->getMessage());
            return [
                'status' => 'erro',
                'restricoes_encontradas' => [],
                'requer_liberacao' => false,
                'mensagens' => ['Erro interno na validação'],
                'erro' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Processar liberações após confirmação do usuário
     * @param array $restricoes Lista de restrições que requerem liberação
     * @param int $idMovimento ID do movimento/pedido
     * @return bool Sucesso na criação das liberações
     */
    public function processarLiberacoes($restricoes, $idMovimento = null) {
        $sucessoGeral = true;
        $liberacoesCriadas = [];
        
        try {
            foreach ($restricoes as $codigoValidacao => $restricao) {
                if ($restricao['requer_liberacao']) {
                    
                    $dadosLiberacao = [
                        'codigo_permissao' => $restricao['codigo_permissao'],
                        'mensagem' => $restricao['mensagem'],
                        'tipo_liberacao' => $restricao['tipo_liberacao'],
                        'cod_pessoa' => $_SESSION['pedido_atual']['cliente']['COD_PESSOA'] ?? null,
                        'observacoes' => $restricao['observacoes'] ?? '',
                        'id_movimento' => $idMovimento
                    ];
                    
                    $codSeq = $this->liberacoesModel->criarLiberacao($dadosLiberacao);
                    
                    if ($codSeq) {
                        $liberacoesCriadas[] = $codSeq;
                        error_log("Liberação {$codigoValidacao} criada com sucesso: SEQ {$codSeq}");
                    } else {
                        $sucessoGeral = false;
                        error_log("Falha ao criar liberação para {$codigoValidacao}");
                    }
                }
            }
            
            error_log("Processamento liberações finalizado. Sucesso: " . ($sucessoGeral ? 'SIM' : 'NÃO'));
            error_log("Liberações criadas: " . implode(', ', $liberacoesCriadas));
            
            return $sucessoGeral;
            
        } catch (Exception $e) {
            error_log("Erro ao processar liberações: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Determinar status do pedido baseado nas validações
     * @param array $resultadoValidacao
     * @return string Status para PEDIDOS_CAB.COMPRA_VENDA
     */
    public function determinarStatusPedido($resultadoValidacao) {
        if ($resultadoValidacao['requer_liberacao']) {
            return 'A'; // Aguardando liberação
        }
        
        return 'P'; // Processado normalmente
    }

/**
 * VALIDAÇÃO V0606: Cliente Negativado
 */
public function validarClienteNegativado($codPessoa, $codUsuario = null) {
    try {
        error_log("=== INICIANDO VALIDAÇÃO V0606 ===");
        
        // Extrair código do usuário corretamente
        $usuarioAtual = $codUsuario;
        if (!$usuarioAtual) {
            $usuarioSession = $_SESSION['FC_usuario'] ?? null;
            if (is_array($usuarioSession)) {
                $usuarioAtual = $usuarioSession['COD_USUARIO'] ?? null;
            } else {
                $usuarioAtual = $usuarioSession;
            }
        }
        
        // 1. Verificar se cliente está negativado
        $clienteNegativado = $this->verificarClienteNegativado($codPessoa);
        
        if (!$clienteNegativado) {
            return [
                'status' => 'aprovado',
                'motivo' => 'Cliente não está negativado',
                'requer_liberacao' => false
            ];
        }
        
        // 2. Verificar se usuário tem permissão V0606
        $permissao = $this->permissoesModel->verificarPermissao('V0606', $codUsuario);
        
        if ($permissao['tem_permissao']) {
            // Usuário tem permissão - permitir mas com alerta
            $config = $this->configValidacoes['V0606'];
            return [
                'status' => 'aprovado_com_restricao',
                'motivo' => 'Cliente negativado - usuário tem permissão',
                'mensagem' => $config['mensagem'],
                'requer_liberacao' => false,
                'tem_permissao' => true
            ];
        }
        
        // Usuário sem permissão - bloquear
        return [
            'status' => 'bloqueado',
            'motivo' => 'Cliente negativado - usuário sem permissão',
            'mensagem' => 'Cliente Negativado pela Empresa.',
            'requer_liberacao' => false,
            'tem_permissao' => false
        ];
        
    } catch (Exception $e) {
        error_log("Erro na validação V0606: " . $e->getMessage());
        return [
            'status' => 'erro',
            'motivo' => 'Erro interno na validação',
            'requer_liberacao' => false
        ];
    }
}

private function verificarClienteNegativado($codPessoa) {
    require_once 'config/con_database.php';
    
    try {
        $db = getDatabase();
        $sql = "SELECT negativado FROM pessoas WHERE cod_pessoa = ?";
        $resultado = $db->selectOne($sql, [$codPessoa]);
        
        return $resultado && ($resultado['NEGATIVADO'] === 'S');
        
    } catch (Exception $e) {
        error_log("Erro ao verificar cliente negativado: " . $e->getMessage());
        return false;
    }
}

/**
 * VALIDAÇÃO V0406: Desconto Superior ao Permitido
 */
public function validarDescontoItem($dadosItem, $codUsuario = null) {
    try {
        error_log("=== INICIANDO VALIDAÇÃO V0406 ===");
        
        $percentualDesconto = floatval($dadosItem['percentual_desconto'] ?? 0);
        $precoVenda = floatval($dadosItem['preco_venda'] ?? 0);
        $precoMinimo = floatval($dadosItem['preco_minimo'] ?? 0);
        
        // Verificar se usuário tem permissão V0406
        $permissao = $this->permissoesModel->verificarPermissao('V0406', $codUsuario);
        
        $limitePadrao = $permissao['tem_permissao'] ? $permissao['valor_limite'] : 0;
        
        error_log("Desconto aplicado: {$percentualDesconto}%");
        error_log("Limite permitido: {$limitePadrao}%");
        
        // 1. Validar preço mínimo se definido
        if ($precoMinimo > 0 && $precoVenda < $precoMinimo) {
            return [
                'status' => 'preco_minimo_violado',
                'motivo' => 'Preço de venda menor que o mínimo permitido',
                'mensagem' => 'Preço de venda está menor que o mínimo permitido',
                'preco_minimo' => $precoMinimo,
                'preco_atual' => $precoVenda,
                'requer_liberacao' => false
            ];
        }
        
        // 2. Se desconto está dentro do limite
        if ($percentualDesconto <= $limitePadrao) {
            return [
                'status' => 'aprovado',
                'motivo' => 'Desconto dentro do limite permitido',
                'requer_liberacao' => false
            ];
        }
        
        // 3. Desconto superior ao limite - requer liberação
        $config = $this->configValidacoes['V0406'];
        $mensagem = str_replace(
            ['{perc_desconto}', '{limite_desconto}'],
            [$percentualDesconto, $limitePadrao],
            $config['mensagem']
        );
        
        return [
            'status' => 'requer_liberacao',
            'codigo_permissao' => 'V0406',
            'mensagem' => str_replace('. Confirma mesmo assim?', '', $mensagem),
            'mensagem_usuario' => $mensagem,
            'tipo_liberacao' => $config['tipo_liberacao'],
            'dados_validacao' => [
                'percentual_desconto' => $percentualDesconto,
                'limite_permitido' => $limitePadrao,
                'tem_permissao' => $permissao['tem_permissao']
            ],
            'requer_liberacao' => true,
            'observacoes' => "Desconto {$percentualDesconto}% superior ao limite {$limitePadrao}%"
        ];
        
    } catch (Exception $e) {
        error_log("Erro na validação V0406: " . $e->getMessage());
        return [
            'status' => 'erro',
            'erro' => $e->getMessage(),
            'requer_liberacao' => false
        ];
    }
}

/**
 * Obter limite de desconto do usuário
 * 
 * @param string $codigoPermissao Código da permissão (ex: V0406)
 * @param string $usuario Código do usuário
 * @param int $empresa Código da empresa
 * @return float Limite encontrado ou 0
 */
public function obterLimitePermissao($codigoPermissao, $usuario, $empresa) {
    error_log("=== BUSCAR LIMITE PERMISSÃO ===");
    error_log("Código: {$codigoPermissao}, Usuário: {$usuario}, Empresa: {$empresa}");
    
    try {
        // Usar o PermissoesModel que já existe na classe
        $permissao = $this->permissoesModel->verificarPermissao($codigoPermissao, $usuario, $empresa);
        
        error_log("Resultado permissão: " . print_r($permissao, true));
        
        if ($permissao && isset($permissao['valor'])) {
            $limite = floatval($permissao['valor']);
            error_log("Limite encontrado: {$limite}");
            return $limite;
        }
        
        // Se não encontrou, retornar 0 como padrão
        error_log("Permissão não encontrada, retornando 0");
        return 0;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar limite: " . $e->getMessage());
        return 0;
    }
}

}
?>
