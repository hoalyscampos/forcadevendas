<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fire Sistemas - Força de Vendas</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
	<link href="Views/assets/css/vie_estilos_principais.css" rel="stylesheet">
</head>
<body>
    <!-- Loading spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>

    <div class="app-container">
        <header class="header">
            <div class="header-content">
                <button class="back-btn" id="backBtn" onclick="goBack()">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <div class="header-title">
                    <h1 id="headerTitle">Vendas</h1>
                </div>
                <div class="header-actions">
                    <div class="user-info">
                        <i class="fas fa-user-circle"></i>
                        <span><?php echo htmlspecialchars($userName); ?></span>
                    </div>
                    <button class="logout-btn" onclick="logout()">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </button>
                </div>
            </div>
        </header>

        <main class="main-content">
			<!-- Screen: Dashboard -->
		<div class="screen active" id="dashboard">
			<?php require_once 'Views/vie_dashboard.php'; ?>
		</div>

		<!-- Screen: Pessoas -->  
		<div class="screen" id="pessoas">
			<?php require_once 'Views/vie_pessoas.php'; ?>
		</div>

		<!-- Screen: Produtos -->
		<div class="screen" id="produtos">
			<?php require_once 'Views/vie_produtos.php'; ?>
		</div>

		<!-- Screen: Catálogo Produtos -->
		<div class="screen" id="catalogoProdutos">
			<?php require_once 'Views/vie_catalogo_produto.php'; ?>
		</div>

		<!-- Screen: Pedidos -->
		<div class="screen" id="pedidos">
			<?php require_once 'Views/vie_pedidos.php'; ?>
		</div>

		<!-- Screen: Novo Pedido -->
		<div class="screen" id="novoPedido">
			<?php require_once 'Views/vie_novo_pedido.php'; ?>
		</div>

		<!-- Screen: Relatórios -->
		<div class="screen" id="relatorios">
			<?php require_once 'Views/vie_relatorios.php'; ?>
		</div>

		<!-- Incluir Modais -->
		<?php require_once 'Views/vie_modais.php'; ?>
        </main>

        <!-- Bottom Navigation -->
        <nav class="bottom-nav">
            <div class="nav-item active" onclick="showScreen('dashboard')">
                <div class="nav-icon"><i class="fas fa-home"></i></div>
                <div class="nav-text">Início</div>
            </div>
            <div class="nav-item" onclick="showScreen('pessoas')">
                <div class="nav-icon"><i class="fas fa-users"></i></div>
                <div class="nav-text">Pessoas</div>
            </div>
            <div class="nav-item" onclick="showScreen('produtos')">
                <div class="nav-icon"><i class="fas fa-box"></i></div>
                <div class="nav-text">Produtos</div>
            </div>
            <div class="nav-item" onclick="showScreen('pedidos')">
                <div class="nav-icon"><i class="fas fa-shopping-cart"></i></div>
                <div class="nav-text">Pedidos</div>
            </div>
        </nav>
    </div>

    <!-- Modals -->
    <div id="clienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Detalhes do Cliente</h3>
                <button class="close-btn" onclick="closeModal('clienteModal')">&times;</button>
            </div>
            <div id="clienteDetails">
                <!-- ConteÃºdo serÃ¡ preenchido dinamicamente -->
            </div>
        </div>
    </div>

    <div id="produtoModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 class="modal-title">Detalhes do Produto</h3>
                <button class="close-btn" onclick="closeModal('produtoModal')">&times;</button>
            </div>
            <div id="produtoDetails">
                <!-- ConteÃºdo serÃ¡ preenchido dinamicamente -->
            </div>
        </div>
    </div>

    <div id="cartModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Carrinho de Compras</h3>
                <button class="close-btn" onclick="closeModal('cartModal')">&times;</button>
            </div>
            <div id="cartItems">
                <!-- Itens do carrinho -->
            </div>
            <div id="cartTotal" class="total-section">
                <div class="total-row total-final">
                    <span>Total:</span>
                    <span id="cartTotalValue">R$ 0,00</span>
                </div>
                <button class="btn btn-success" style="width: 100%; margin-top: 15px;" onclick="addCartToPedido()">
                    <i class="fas fa-plus"></i> Adicionar ao Pedido
                </button>
            </div>
        </div>
    </div>
<div id="seletorClienteModal" class="modal">
        <div class="modal-content" style="max-width: 90%; max-height: 90%;">
            <div class="modal-header">
                <h3 class="modal-title">Selecionar Cliente</h3>
                <button class="close-btn" onclick="closeModal('seletorClienteModal')">&times;</button>
            </div>
            
            <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                <select class="form-control" id="tipoBuscaClienteSelector" style="flex: 0 0 140px; padding: 15px 10px 15px 15px; border: 2px solid #ecf0f1; border-radius: 12px; font-size: 16px; background: white; height: 52px;">
                    <option value="">Todos os campos</option>
                    <option value="razao_social">Razão Social</option>
                    <option value="fantasia">Nome Fantasia</option>
                    <option value="cnpj">CNPJ/CPF</option>
                    <option value="codigo">Codigo</option>
                </select>
                <div class="search-container" style="flex: 1;">
                    <input type="text" class="search-input" placeholder="Digite para buscar clientes..." id="searchClienteSelector">
                    <button class="search-btn" onclick="buscarClientesSelector()">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>

            <div id="clientesSelectorList" style="max-height: 400px; overflow-y: auto;">
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>Digite um termo de busca para encontrar clientes</p>
                </div>
            </div>

            <div class="pagination" id="clientesSelectorPagination" style="display: none;">
                <button onclick="buscarClientesSelector(paginaAtualClientesSelector - 1)" id="btnAnteriorClientesSelector" disabled>
                    <i class="fas fa-chevron-left"></i> Anterior
                </button>
                <div class="page-info" id="paginaInfoClientesSelector">
                    Página 1 de 1
                </div>
                <button onclick="buscarClientesSelector(paginaAtualClientesSelector + 1)" id="btnProximoClientesSelector">
                    Próximo <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>

    <div id="quantidadeModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h3 class="modal-title">Selecionar Quantidade</h3>
                <button class="close-btn" onclick="closeModal('quantidadeModal')">&times;</button>
            </div>
            
            <div id="produtoQuantidadeInfo">
                <!-- Informações do produto serão preenchidas aqui -->
            </div>
            
            <div style="text-align: center; margin: 20px 0;">
                <div style="display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 15px;">
                    <button class="quantity-btn" onclick="alterarQuantidade(-1)" style="background: #e74c3c;">
                        <i class="fas fa-minus"></i>
                    </button>
                    <div>
                        <label style="font-size: 12px; color: #7f8c8d;">Quantidade</label>
                        <input type="number" id="quantidadeProduto" value="1" min="1" step="1" 
                               style="width: 80px; text-align: center; font-size: 18px; font-weight: bold; border: 2px solid #3498db; border-radius: 8px; padding: 8px;"
                               onchange="calcularTotal()">
                    </div>
                    <button class="quantity-btn" onclick="alterarQuantidade(1)" style="background: #27ae60;">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="font-size: 12px; color: #7f8c8d;">PM</label>
                        <input type="number" id="pmProduto" step="0.001" min="0" 
       style="width: 100%; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 8px; background-color: #f8f9fa;"
       onchange="calcularTotal()" readonly>
                    </div>
                    <div>
                        <label style="font-size: 12px; color: #7f8c8d;">R$</label>
                       <input type="number" id="precoProduto" step="0.01" min="0" 
       style="width: 100%; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"
       onchange="calcularDescontoReverso()">
                    </div>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 12px; color: #7f8c8d;">Desconto %</label>
                    <input type="number" id="descontoProduto" value="0" step="0.01" min="0" max="100"
                           style="width: 100%; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"
                           onchange="calcularTotal()">
                </div>
                
                <div style="background: #3498db; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="font-size: 12px; opacity: 0.8;">R$ Total</div>
                    <div id="totalProduto" style="font-size: 24px; font-weight: bold;">R$ 0,00</div>
                </div>
                
                <button class="btn btn-success" style="width: 100%; padding: 15px;" onclick="adicionarProdutoCarrinho()">
                    <i class="fas fa-shopping-cart"></i> SELECIONAR A QUANTIDADE
                </button>
            </div>
        </div>
    </div>
<!-- Modal de Cadastro de Cliente -->
<div id="cadastroClienteModal" class="modal">
    <div class="modal-content" style="max-width: 95%; max-height: 95%; width: 100%;">
        <div class="modal-header">
            <h3 class="modal-title">Cadastro de Novo Cliente</h3>
            <button class="close-btn" onclick="closeModal('cadastroClienteModal')">&times;</button>
        </div>
        
        <div style="max-height: 70vh; overflow-y: auto; padding: 10px;">
            <form id="formCadastroCliente">
                <!-- Dados Básicos -->
                <div class="card" style="margin-bottom: 15px;">
                    <div class="card-header">
                        <div class="card-title">Dados Básicos</div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label class="form-label">Nome/Razão Social *</label>
                            <input type="text" class="form-control" id="nomeCliente" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nome Fantasia</label>
                            <input type="text" class="form-control" id="fantasiaCliente">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label class="form-label">Tipo de Documento *</label>
                            <select class="form-control" id="tipoDocumento" onchange="alterarTipoDocumento()" required>
                                <option value="">Selecione</option>
                                <option value="cpf">CPF</option>
                                <option value="cnpj">CNPJ</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" id="labelDocumento">CPF/CNPJ *</label>
                            <input type="text" class="form-control" id="documentoCliente" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" id="labelRgInscricao">RG/Inscrição</label>
                            <input type="text" class="form-control" id="rgInscricaoCliente">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label">Sexo</label>
                            <select class="form-control" id="sexoCliente">
                                <option value="">Selecione</option>
                                <option value="M">Masculino</option>
                                <option value="F">Feminino</option>
                                <option value="O">Outro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="emailCliente">
                        </div>
                    </div>
                </div>

                <!-- Endereço -->
                <div class="card" style="margin-bottom: 15px;">
                    <div class="card-header">
                        <div class="card-title">Endereço</div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label class="form-label">Endereço *</label>
                            <input type="text" class="form-control" id="enderecoCliente" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número *</label>
                            <input type="text" class="form-control" id="numeroCliente" required>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label class="form-label">Bairro *</label>
                            <input type="text" class="form-control" id="bairroCliente" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cidade *</label>
                            <input type="text" class="form-control" id="cidadeCliente" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estado *</label>
                            <select class="form-control" id="estadoCliente" required>
                                <option value="">Selecione</option>
                                <option value="AC">Acre</option>
                                <option value="AL">Alagoas</option>
                                <option value="AP">Amapá</option>
                                <option value="AM">Amazonas</option>
                                <option value="BA">Bahia</option>
                                <option value="CE">Ceará</option>
                                <option value="DF">Distrito Federal</option>
                                <option value="ES">Espírito Santo</option>
                                <option value="GO">Goiás</option>
                                <option value="MA">Maranhão</option>
                                <option value="MT">Mato Grosso</option>
                                <option value="MS">Mato Grosso do Sul</option>
                                <option value="MG">Minas Gerais</option>
                                <option value="PA">Pará</option>
                                <option value="PB">Paraíba</option>
                                <option value="PR">Paraná</option>
                                <option value="PE">Pernambuco</option>
                                <option value="PI">Piauí</option>
                                <option value="RJ">Rio de Janeiro</option>
                                <option value="RN">Rio Grande do Norte</option>
                                <option value="RS">Rio Grande do Sul</option>
                                <option value="RO">Rondônia</option>
                                <option value="RR">Roraima</option>
                                <option value="SC">Santa Catarina</option>
                                <option value="SP">São Paulo</option>
                                <option value="SE">Sergipe</option>
                                <option value="TO">Tocantins</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">CEP</label>
                        <input type="text" class="form-control" id="cepCliente" maxlength="9" placeholder="00000-000">
                    </div>
                </div>

                <!-- Contato -->
                <div class="card" style="margin-bottom: 15px;">
                    <div class="card-header">
                        <div class="card-title">Contato</div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label">Telefone 1</label>
                            <input type="tel" class="form-control" id="telefone1Cliente">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Celular 1</label>
                            <input type="tel" class="form-control" id="celular1Cliente">
                        </div>
                    </div>
                </div>

                <!-- Foto -->
                <div class="card" style="margin-bottom: 15px;">
                    <div class="card-header">
                        <div class="card-title">Foto do Cliente</div>
                    </div>
                    
                    <div style="text-align: center;">
                        <div id="previewFoto" style="width: 150px; height: 150px; border: 2px dashed #ddd; border-radius: 8px; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                            <i class="fas fa-user" style="font-size: 48px; color: #ccc;"></i>
                        </div>
                        
                        <div style="display: flex; gap: 10px; justify-content: center;">
                            <button type="button" class="btn btn-primary" onclick="selecionarFoto()">
                                <i class="fas fa-folder-open"></i> Selecionar Foto
                            </button>
                            <button type="button" class="btn btn-info" onclick="tirarFoto()">
                                <i class="fas fa-camera"></i> Tirar Foto
                            </button>
                            <button type="button" class="btn btn-danger" onclick="excluirFoto()" id="btnExcluirFoto" style="display: none;">
                                <i class="fas fa-trash"></i> Excluir
                            </button>
                        </div>
                        
                        <input type="file" id="inputFoto" accept="image/*" style="display: none;" onchange="processarFoto(this)">
                    </div>
                </div>
            </form>
        </div>
        
        <div class="modal-footer" style="padding: 15px; border-top: 1px solid #eee; display: flex; gap: 10px; justify-content: flex-end;">
            <button class="btn btn-secondary" onclick="closeModal('cadastroClienteModal')">
                <i class="fas fa-times"></i> Cancelar
            </button>
            <button class="btn btn-success" onclick="salvarCliente()">
                <i class="fas fa-save"></i> Salvar Cliente
            </button>
        </div>
    </div>
</div>

<script>
// Variáveis PHP para JavaScript
const PHP_VARS = {
    sessaoEmpresa: '<?php echo $_SESSION["FC_empresa"] ?? "1"; ?>',
    sessaoUsuario: '<?php echo json_encode($_SESSION["FC_usuario"] ?? ""); ?>',  // ✅ CORREÇÃO: usar json_encode
    // Adicione outras variáveis PHP que o JavaScript precisa
};
</script>
<script src="Views/assets/js/vie_scripts_principais.js"></script>

</body>
</html>		