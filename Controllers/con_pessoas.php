<?php
/**
 * /controllers/con_pessoas.php
 * Controller de Pessoas/Clientes - Atualizado com Filtros
 */

require_once 'models/mod_pessoas.php';

class PessoasController {
    private $model;
    
    public function __construct() {
        $this->model = new PessoasModel();
    }
    
    public function index($busca = '', $tipoBusca = '', $pagina = 1) {
        $limite = 10; // 10 registros por página
        
        // Buscar pessoas com filtros
        $pessoas = $this->model->buscarPessoas($busca, $tipoBusca, $pagina, $limite);
        
        // Contar total de registros para paginação
        $totalRegistros = $this->model->contarPessoasFiltrado($busca, $tipoBusca);
        $totalPaginas = ceil($totalRegistros / $limite);
        
        return [
            'pessoas' => $pessoas,
            'busca' => $busca,
            'tipo_busca' => $tipoBusca,
            'pagina_atual' => $pagina,
            'total_paginas' => $totalPaginas,
            'total_registros' => $totalRegistros,
            'tem_anterior' => $pagina > 1,
            'tem_proxima' => $pagina < $totalPaginas,
            'limite_por_pagina' => $limite
        ];
    }
    
    public function buscar() {
        $busca = trim($_GET['busca'] ?? '');
        $tipoBusca = trim($_GET['tipo_busca'] ?? '');
        $pagina = intval($_GET['pagina'] ?? 1);
        
        if ($pagina < 1) $pagina = 1;
        
        $resultado = $this->index($busca, $tipoBusca, $pagina);
        
        header('Content-Type: application/json');
		
		// Verificar uma vez se usuário tem permissão V0606
		require_once 'Models/mod_permissoes.php';
		$permissoesModel = new PermissoesModel();
		$temPermissaoV0606 = $permissoesModel->verificarPermissao('V0606')['tem_permissao'] ?? false;
		
		echo json_encode([
			'success' => true,
			'pessoas' => $resultado['pessoas'],
			'tem_permissao_v0606' => $temPermissaoV0606,  // ← ADICIONAR ESTA LINHA
			'pagina_atual' => $resultado['pagina_atual'],
			'total_paginas' => $resultado['total_paginas'],
			'total_registros' => $resultado['total_registros'],
			'tem_anterior' => $resultado['tem_anterior'],
			'tem_proxima' => $resultado['tem_proxima'],
			'busca' => $resultado['busca'],
			'tipo_busca' => $resultado['tipo_busca']
		]);
        exit;
    }
    
public function detalhes($id) {
    if (!$id) {
        return ['success' => false, 'message' => 'ID não informado'];
    }
    
    try {
        $pessoa = $this->model->obterPessoaPorId($id);
        
        if (!$pessoa) {
            return ['success' => false, 'message' => 'Pessoa não encontrada'];
        }
        
        // Buscar condição de pagamento padrão
        $condicaoPagamento = 'Não definida';
        if ($pessoa['COD_COND_PADRAO']) {
            require_once 'config/con_database.php';
            $db = getDatabase();
            $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
            
            $sqlCond = "SELECT descricao FROM condicao_pgto 
                       WHERE cod_cond_pgto = ? AND cod_empresa = ?";
            $condResult = $db->selectOne($sqlCond, [$pessoa['COD_COND_PADRAO'], $codEmpresa]);
            
            if ($condResult) {
                $condicaoPagamento = $condResult['DESCRICAO'];
            }
        }
        
        // Formatar última compra
        $dataUltimaCompra = null;
        if ($pessoa['DATA_ULT_COMPRA']) {
            try {
                $dataUltimaCompra = date('d/m/Y', strtotime($pessoa['DATA_ULT_COMPRA']));
            } catch (Exception $e) {
                $dataUltimaCompra = $pessoa['DATA_ULT_COMPRA'];
            }
        }
        
$pessoaFormatada = [
    'COD_PESSOA' => $pessoa['COD_PESSOA'],
    'NOME' => $pessoa['NOME'],
    'FANTASIA' => $pessoa['FANTASIA'] ?? '',
    'ENDERECO' => trim(($pessoa['LOGRA_PRINCIP'] ?? '') . ', ' . ($pessoa['NUMERO_PRINC'] ?? '')),
    'CIDADE' => explode('/', $pessoa['CIDADE_PRINC'] ?? '/')[0] ?? '',
    'UF' => explode('/', $pessoa['CIDADE_PRINC'] ?? '/')[1] ?? '',
    'CEP' => $pessoa['CEP_PRINC'] ?? '',
    'TELEFONE' => $pessoa['FONE_PRINC'] ?? '',
    'CELULAR' => $pessoa['CEL_PRINC'] ?? '',
    'EMAIL' => $pessoa['EMAIL_PRINC1'] ?? '',
    'LIMITE_CREDITO' => $pessoa['LIMITE_CREDITO'] ?? 0,
    'SALDO_DEVEDOR' => ($pessoa['DUPLICATAS_VENCIDAS'] ?? 0) + ($pessoa['CHEQUES_VENCIDOS'] ?? 0),
    'STATUS' => $pessoa['ATIVO'] === 'S' ? 'ATIVO' : 'INATIVO',
    'FOTO' => $pessoa['FOTO_BASE64'] ?? null,
    'DATA_ULTIMA_COMPRA' => $dataUltimaCompra,
    'VALOR_ULTIMA_COMPRA' => $pessoa['VLR_ULT_COMPRA'] ?? 0,
    'CONDICAO_PAGAMENTO' => $condicaoPagamento
];
        
        return [
            'success' => true,
            'pessoa' => $pessoaFormatada
        ];
        
    } catch (Exception $e) {
        error_log("Erro ao buscar detalhes da pessoa: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erro interno do servidor'];
    }
}
    
    public function obterParaModal($nome) {
        $pessoa = $this->model->obterPessoaPorNome($nome);
        
        if (!$pessoa) {
            // Se não encontrar pelo nome, buscar pelo código/ID
            $pessoa = $this->model->obterPessoaPorId($nome);
        }
        
        return $pessoa;
    }
    
    public function listarClientesAtivos() {
        $clientes = $this->model->obterClientesAtivos();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'clientes' => $clientes,
            'total' => count($clientes)
        ]);
        exit;
    }
    
    public function listarInadimplentes() {
        $inadimplentes = $this->model->obterClientesInadimplentes();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'inadimplentes' => $inadimplentes,
            'total' => count($inadimplentes)
        ]);
        exit;
    }
    
    public function verificarCredito() {
        if ($_POST) {
            $codPessoa = $_POST['cod_pessoa'] ?? null;
            $valorPedido = floatval($_POST['valor_pedido'] ?? 0);
            
            if (!$codPessoa || $valorPedido <= 0) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Parâmetros inválidos'
                ]);
                exit;
            }
            
            $resultado = $this->model->verificarLimiteCredito($codPessoa, $valorPedido);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'aprovado' => $resultado['aprovado'],
                'motivo' => $resultado['motivo'] ?? null,
                'limite_disponivel' => $resultado['limite_disponivel'] ?? 0
            ]);
            exit;
        }
    }
    
    public function obterPorVendedor() {
        $codVendedor = $_GET['cod_vendedor'] ?? null;
        
        if (!$codVendedor) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Código do vendedor não informado']);
            exit;
        }
        
        $clientes = $this->model->obterClientesPorVendedor($codVendedor);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'clientes' => $clientes,
            'total' => count($clientes)
        ]);
        exit;
    }
    
    private function obterHistoricoCliente($codPessoa) {
        $historico = $this->model->obterHistoricoCompras($codPessoa);
        
        // Buscar dados específicos da pessoa
        $pessoa = $this->model->obterPessoaPorId($codPessoa);
        
        return [
            'pedidos_realizados' => $pessoa['NUMERO_COMPRAS'] ?? 0,
            'ultimo_pedido' => $pessoa['DATA_ULT_COMPRA'] ?? null,
            'valor_ultimo_pedido' => $pessoa['VLR_ULT_COMPRA'] ?? 0,
            'valor_total_compras' => $pessoa['TOTAL_COMPRA'] ?? 0,
            'ticket_medio' => $pessoa['NUMERO_COMPRAS'] > 0 ? 
                             ($pessoa['TOTAL_COMPRA'] / $pessoa['NUMERO_COMPRAS']) : 0,
            'media_atraso' => $pessoa['MEDIA_ATRASO'] ?? 0,
            'fidelidade' => $pessoa['FIDELIDADE'] ?? 0,
            'pontos_acumulados' => $pessoa['PONTOS'] ?? 0,
            'data_cadastro' => $pessoa['DATA_CADASTRO'] ?? null,
            'data_recadastro' => $pessoa['DATA_RECADASTRO'] ?? null
        ];
    }
    
    private function calcularLimiteDisponivel($pessoa) {
        $limiteTotal = floatval($pessoa['LIMITE_CREDITO']);
        $duplicatasVencidas = floatval($pessoa['DUPLICATAS_VENCIDAS']);
        $chequesVencidos = floatval($pessoa['CHEQUES_VENCIDOS']);
        $limiteDisponivel = $limiteTotal - $duplicatasVencidas - $chequesVencidos;
        
        return [
            'limite_total' => $limiteTotal,
            'duplicatas_vencidas' => $duplicatasVencidas,
            'cheques_vencidos' => $chequesVencidos,
            'limite_disponivel' => max(0, $limiteDisponivel),
            'percentual_utilizado' => $limiteTotal > 0 ? 
                                    (($duplicatasVencidas + $chequesVencidos) / $limiteTotal * 100) : 0
        ];
    }
	
public function buscarPendencias() {
    // Limpar qualquer saída anterior
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    try {
        // Receber parâmetros tanto por GET quanto por POST
        $codPessoa = $_GET['cod_pessoa'] ?? $_POST['cod_pessoa'] ?? null;
        $codEmpresa = $_SESSION['FC_empresa'] ?? 1;
        
        error_log("=== BUSCAR PENDÊNCIAS DEBUG ===");
        error_log("Código da pessoa: " . ($codPessoa ?: 'NÃO INFORMADO'));
        error_log("Empresa da sessão: " . $codEmpresa);
        
        if (!$codPessoa) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false, 
                'message' => 'Código da pessoa não informado',
                'pendencias' => [],
                'total_pendencias' => '0,00',
                'count' => 0
            ]);
            exit;
        }
        
        require_once 'config/con_database.php';
        $db = getDatabase();
        
        // SQL usando os métodos da classe customizada
        $sql = "
            SELECT
              a.nr_nota,
              a.cod_pessoa,
              'D' as tipo,
              a.parcela,
              a.data_emissao,
              a.vencimento,
              a.valor_titulo,
              a.saldo_titulo
            FROM
              receber_pagar a
            WHERE
              a.cod_tipo_documento = 0 AND
              a.cod_pessoa = ? AND
              a.cod_empresa = ? AND
              a.saldo_titulo > 0.01
            ORDER BY a.vencimento ASC
            ROWS 20
        ";
        
        error_log("SQL: " . $sql);
        error_log("Parâmetros: codPessoa=$codPessoa, codEmpresa=$codEmpresa");
        
        // Usar método select da classe customizada
        $pendencias = $db->select($sql, [$codPessoa, $codEmpresa]);
        
        error_log("Pendências encontradas: " . count($pendencias));
        
        // Processar dados
        $total = 0;
        $pendenciasProcessadas = [];
        
        foreach ($pendencias as $pendencia) {
            // Formatar data
            $vencimentoFormatado = 'N/I';
            if ($pendencia['VENCIMENTO']) {
                try {
                    $vencimentoFormatado = date('d/m/Y', strtotime($pendencia['VENCIMENTO']));
                } catch (Exception $e) {
                    $vencimentoFormatado = $pendencia['VENCIMENTO'];
                }
            }
            
            // Formatar valores  
            $valorFormatado = number_format(floatval($pendencia['VALOR_TITULO']), 2, ',', '.');
            $saldoFormatado = number_format(floatval($pendencia['SALDO_TITULO']), 2, ',', '.');
            
            // Somar total
            $total += floatval($pendencia['SALDO_TITULO']);
            
            // Documento
            $documento = $pendencia['NR_NOTA'];
            if (intval($pendencia['PARCELA']) > 1) {
                $documento .= '/' . $pendencia['PARCELA'];
            }
            
            $pendenciasProcessadas[] = [
                'TIPO' => 'D',
                'NR_NOTA' => $pendencia['NR_NOTA'],
                'DOCUMENTO' => $documento,
                'PARCELA' => $pendencia['PARCELA'],
                'VENCIMENTO' => $pendencia['VENCIMENTO'],
                'VENCIMENTO_FORMATADO' => $vencimentoFormatado,
                'VALOR_TITULO' => $pendencia['VALOR_TITULO'],
                'SALDO_TITULO' => $pendencia['SALDO_TITULO'],
                'VALOR_FORMATADO' => $valorFormatado,
                'SALDO_FORMATADO' => $saldoFormatado
            ];
        }
        
        $resultado = [
            'success' => true,
            'pendencias' => $pendenciasProcessadas,
            'total_pendencias' => number_format($total, 2, ',', '.'),
            'count' => count($pendenciasProcessadas)
        ];
        
        error_log("Resultado: " . json_encode($resultado, JSON_UNESCAPED_UNICODE));
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        error_log("Erro ao buscar pendências: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno: ' . $e->getMessage(),
            'pendencias' => [],
            'total_pendencias' => '0,00',
            'count' => 0
        ]);
    }
    
    exit;
}
    
    private function analisarSituacaoFinanceira($pessoa) {
        $situacao = 'NORMAL';
        $observacoes = [];
        
        // Verificar negativação
        if ($pessoa['NEGATIVADO'] === 'S') {
            $situacao = 'BLOQUEADO';
            $observacoes[] = 'Cliente negativado';
        }
        
        // Verificar duplicatas vencidas
        if ($pessoa['DUPLICATAS_VENCIDAS'] > 0) {
            if ($situacao !== 'BLOQUEADO') {
                $situacao = 'PENDENTE';
            }
            $observacoes[] = 'Duplicatas em atraso: R$ ' . number_format($pessoa['DUPLICATAS_VENCIDAS'], 2, ',', '.');
        }
        
        // Verificar cheques vencidos
        if ($pessoa['CHEQUES_VENCIDOS'] > 0) {
            if ($situacao !== 'BLOQUEADO') {
                $situacao = 'PENDENTE';
            }
            $observacoes[] = 'Cheques em atraso: R$ ' . number_format($pessoa['CHEQUES_VENCIDOS'], 2, ',', '.');
        }
        
        // Verificar conceito
        if ($pessoa['CONCEITO'] === 'S') {
            $situacao = 'BLOQUEADO';
            $observacoes[] = 'Cliente com conceito bloqueante';
        }
        
        // Verificar se está ativo
        if ($pessoa['ATIVO'] !== 'S') {
            $situacao = 'INATIVO';
            $observacoes[] = 'Cliente inativo no sistema';
        }
        
        // Verificar média de atraso
        if ($pessoa['MEDIA_ATRASO'] > 10) {
            $observacoes[] = 'Média de atraso elevada: ' . number_format($pessoa['MEDIA_ATRASO'], 1) . ' dias';
        }
        
        return [
            'situacao' => $situacao,
            'observacoes' => $observacoes,
            'pode_vender' => $situacao === 'NORMAL',
            'requer_aprovacao' => $situacao === 'PENDENTE'
        ];
    }
    
    public function obterEstatisticas() {
        return $this->model->obterEstatisticas();
    }
    
	public function carregar() {
    $pagina = intval($_GET['pagina'] ?? 1);
    $resultado = $this->index('', '', $pagina);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'pessoas' => $resultado['pessoas'],
        'total' => $resultado['total_registros'],
        'pagina' => $pagina,
        'tem_mais' => $resultado['tem_proxima']
    ]);
    exit;
}

    public function exportarClientes() {
        $formato = $_GET['formato'] ?? 'json';
        $filtro = $_GET['filtro'] ?? 'todos'; // todos, ativos, inadimplentes
        
        switch ($filtro) {
            case 'ativos':
                $pessoas = $this->model->obterClientesAtivos();
                break;
            case 'inadimplentes':
                $pessoas = $this->model->obterClientesInadimplentes();
                break;
            default:
                $pessoas = $this->model->buscarPessoas('', '', 1, 1000);
                break;
        }
        
        switch ($formato) {
            case 'csv':
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="clientes_' . date('Y-m-d') . '.csv"');
                $this->exportarCSV($pessoas);
                break;
            case 'json':
            default:
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="clientes_' . date('Y-m-d') . '.json"');
                echo json_encode($pessoas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                break;
        }
        
        exit;
    }
    
    private function exportarCSV($dados) {
        $output = fopen('php://output', 'w');
        
        if (!empty($dados)) {
            // Cabeçalhos principais para CSV
            $headers = [
                'COD_PESSOA', 'NOME', 'FANTASIA', 'CPF_CGC', 'TELEFONE',
                'EMAIL', 'ENDERECO', 'CIDADE', 'LIMITE_CREDITO', 'STATUS'
            ];
            
            fputcsv($output, $headers);
            
            foreach ($dados as $pessoa) {
                $row = [
                    $pessoa['COD_PESSOA'],
                    $pessoa['NOME'],
                    $pessoa['FANTASIA'],
                    $pessoa['CPF_CGC'],
                    $pessoa['FONE_PRINC'],
                    $pessoa['EMAIL_PRINC1'],
                    $pessoa['ENDERECO'],
                    $pessoa['CIDADE_PRINC'],
                    $pessoa['LIMITE_CREDITO'],
                    $pessoa['STATUS']
                ];
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
    }
	
	
	/**
 * Processar cadastro de novo cliente
 */
public function salvarCliente() {
    // Verificar se é requisição POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Método não permitido'
        ]);
        exit;
    }
    
    try {
        // Validar campos obrigatórios
        $camposObrigatorios = ['cnpj_cpf', 'nome', 'cidade'];
        $dadosRecebidos = $_POST;
        
        foreach ($camposObrigatorios as $campo) {
            if (empty($dadosRecebidos[$campo])) {
                throw new Exception("Campo obrigatório não informado: " . $campo);
            }
        }
        
        // Validar CNPJ/CPF
        $cnpjCpf = preg_replace('/[^0-9]/', '', $dadosRecebidos['cnpj_cpf']);
        if (strlen($cnpjCpf) != 11 && strlen($cnpjCpf) != 14) {
            throw new Exception('CNPJ/CPF deve ter 11 ou 14 dígitos');
        }
        
        // Chamar o model para cadastrar
        $resultado = $this->model->cadastrarCliente($dadosRecebidos);
        
        header('Content-Type: application/json');
        echo json_encode($resultado);
        exit;
        
    } catch (Exception $e) {
        error_log("Erro no controller salvarCliente: " . $e->getMessage());
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit;
    }
}
	
	
	
}




?>