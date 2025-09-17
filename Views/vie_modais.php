<!-- Modal de Detalhes do Pedido -->
<div id="detalhesPedidoModal" class="modal">
    <div class="modal-content" style="max-width: 95%; max-height: 95%; width: 100%;">
        <div class="modal-header">
            <h3 class="modal-title">Detalhes do Pedido</h3>
            <button class="close-btn" onclick="closeModal('detalhesPedidoModal')">&times;</button>
        </div>
        
        <div id="detalhesPedidoContent">
            <!-- ConteÃºdo serÃ¡ carregado via JavaScript -->
        </div>
        
        <div class="modal-footer" style="padding: 15px; border-top: 1px solid #eee; display: flex; gap: 10px; justify-content: flex-end;">
            <button class="btn btn-secondary" onclick="closeModal('detalhesPedidoModal')">
                <i class="fas fa-times"></i> Fechar
            </button>
            <button class="btn btn-info" onclick="imprimirPedido()" style="display: none;" id="btnImprimirPedido">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <button class="btn btn-success" onclick="compartilharWhatsApp()" style="display: none;" id="btnWhatsAppPedido">
                <i class="fab fa-whatsapp"></i> WhatsApp
            </button>
        </div>
    </div>
</div>

<!-- Modal Seletor Cliente para Filtro -->
<div id="seletorClienteFiltroModal" class="modal">
    <div class="modal-content" style="max-width: 95%; max-height: 95%; width: 100%;">
        <div class="modal-header">
            <h3 class="modal-title">Filtrar por Cliente</h3>
            <button class="close-btn" onclick="closeModal('seletorClienteFiltroModal')">&times;</button>
        </div>
        
        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
            <select class="form-control" id="tipoBuscaClienteFiltro" style="flex: 0 0 140px; padding: 15px 10px 15px 15px; border: 2px solid #ecf0f1; border-radius: 12px; font-size: 16px; background: white; height: 52px;">
                <option value="">Todos os campos</option>
                <option value="razao_social">Razão Social</option>
                <option value="fantasia">Nome Fantasia</option>
                <option value="cnpj">CNPJ/CPF</option>
                <option value="codigo">Codigo</option>
            </select>
            <div class="search-container" style="flex: 1;">
                <input type="text" class="search-input" placeholder="Digite para buscar clientes..." id="searchClienteFiltro">
                <button class="search-btn" onclick="buscarClientesFiltro()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>

        <div id="clientesFiltroList" style="max-height: 400px; overflow-y: auto;">
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <p>Digite um termo de busca para encontrar clientes</p>
            </div>
        </div>

        <div class="pagination" id="clientesFiltropagination" style="display: none;">
            <button onclick="buscarClientesFiltro(paginaAtualClientesFiltro - 1)" id="btnAnteriorClientesFiltro" disabled>
                <i class="fas fa-chevron-left"></i> Anterior
            </button>
            <div class="page-info" id="paginaInfoClientesFiltro">
                Página 1 de 1
            </div>
            <button onclick="buscarClientesFiltro(paginaAtualClientesFiltro + 1)" id="btnProximoClientesFiltro">
                Próximo <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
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
					
					<!-- CPF/CNPJ PRIMEIRO -->
					<div style="display: grid; grid-template-columns: 1fr auto; gap: 10px; margin-bottom: 15px; align-items: end;">
						<div class="form-group">
							<label class="form-label">CPF/CNPJ *</label>
							<input type="text" class="form-control" id="documentoCliente" name="cnpj_cpf" required 
       placeholder="Digite CPF ou CNPJ" onblur="validarDocumento()" maxlength="18">
							<small id="statusDocumento" style="font-size: 11px;"></small>
						</div>
						<button type="button" id="btnBuscarCNPJ" class="btn btn-info" 
								style="display: none; height: 42px; padding: 8px 12px;" 
								onclick="buscarDadosCNPJ()" title="Buscar dados do CNPJ">
							<i class="fas fa-search"></i>
						</button>
					</div>
					
					<!-- NOME/RAZÃO SOCIAL -->
					<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
						<div class="form-group">
							<label class="form-label">Nome/Razão Social *</label>
							<input type="text" class="form-control" id="nomeCliente" name="nome" required>
						</div>
						<div class="form-group">
							<label class="form-label">Nome Fantasia</label>
							<input type="text" class="form-control" id="fantasiaCliente" name="fantasia">
						</div>
					</div>
					
					<!-- OUTROS CAMPOS -->
					<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
						<div class="form-group">
							<label class="form-label" id="labelRgInscricao">RG/Inscrição</label>
							<input type="text" class="form-control" id="rgInscricaoCliente" name="inscricao_estadual">
						</div>
						<div class="form-group">
							<label class="form-label">Email</label>
							<input type="email" class="form-control" id="emailCliente" name="email">
						</div>
						<div class="form-group">
							<label class="form-label">Observação</label>
							<input type="text" class="form-control" id="observacaoCliente" name="observacao">
						</div>						
					</div>
				</div>

				<!-- Endereço -->
				<div class="card" style="margin-bottom: 15px;">
					<div class="card-header">
						<div class="card-title">Endereço</div>
					</div>
					
					<!-- CEP PRIMEIRO -->
					<div style="display: grid; grid-template-columns: 1fr auto; gap: 10px; margin-bottom: 15px; align-items: end;">
						<div class="form-group">
							<label class="form-label">CEP</label>
							<input type="text" class="form-control" id="cepCliente" name="cep"
       maxlength="9" placeholder="00000-000" onblur="buscarCEP()">
						</div>
						<button type="button" id="btnBuscarCEP" class="btn btn-info" 
								style="height: 42px; padding: 8px 12px;" 
								onclick="buscarCEP()" title="Buscar endereço pelo CEP">
							<i class="fas fa-map-marker-alt"></i>
						</button>
					</div>
					
					<!-- ENDEREÇO E NÚMERO -->
					<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 15px;">
						<div class="form-group">
							<label class="form-label">Endereço *</label>
							<input type="text" class="form-control" id="enderecoCliente" name="endereco" required>
						</div>
						<div class="form-group">
							<label class="form-label">Número *</label>
							<input type="text" class="form-control" id="numeroCliente" name="numero" required>
						</div>
						<div class="form-group">
							<label class="form-label">Complemento *</label>
							<input type="text" class="form-control" id="complementoCliente" name="complemento" required>
						</div>						
					</div>
					
					<!-- BAIRRO, CIDADE, ESTADO -->
					<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
						<div class="form-group">
							<label class="form-label">Bairro *</label>
							<input type="text" class="form-control" id="bairroCliente" name="bairro" required>
						</div>
						<div class="form-group">
							<label class="form-label">Cidade *</label>
							<input type="text" class="form-control" id="cidadeCliente" name="cidade" required>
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
				</div>

                <!-- Contato -->
                <div class="card" style="margin-bottom: 15px;">
                    <div class="card-header">
                        <div class="card-title">Contato</div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label">Telefone 1</label>
                            <input type="tel" class="form-control" id="telefoneCliente" name="telefone">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Celular 1</label>
                            <input type="tel" class="form-control" id="celularCliente" name="celular">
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
<button type="button" class="btn btn-success" onclick="salvarCliente()">
    <i class="fas fa-save"></i> Salvar Cliente
</button>
        </div>
    </div>
</div>