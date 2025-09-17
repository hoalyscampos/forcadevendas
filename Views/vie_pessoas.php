                <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                    <select class="form-control" id="tipoBuscaPessoas" style="flex: 0 0 140px; padding: 15px 10px 15px 15px; border: 2px solid #ecf0f1; border-radius: 12px; font-size: 16px; background: white; height: 52px;">
                        <option value="">Todos os campos</option>
                        <option value="razao_social">Razão Social</option>
                        <option value="fantasia">Nome Fantasia</option>
                        <option value="cnpj">CNPJ/CPF</option>
                        <option value="codigo">Codigo</option>
                    </select>
                    <div class="search-container" style="flex: 1;">
                        <input type="text" class="search-input" placeholder="Digite para buscar..." id="searchPessoas">
                        <button class="search-btn" onclick="buscarPessoas()">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <div id="pessoasList">
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>Digite um termo de busca ou deixe em branco para ver todos</p>
                        <p style="font-size: 14px;">A busca é limitada a 10 registros por página</p>
                    </div>
                </div>

                <div class="pagination" id="pessoasPagination" style="display: none;">
                    <button onclick="buscarPessoas(paginaAtualPessoas - 1)" id="btnAnterior" disabled>
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <div class="page-info" id="paginaInfo">
                        Página 1 de 1
                    </div>
                    <button onclick="buscarPessoas(paginaAtualPessoas + 1)" id="btnProximo">
                        Próximo <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
				<button class="floating-btn" onclick="abrirCadastroCliente()" style="bottom: 150px; background: #27ae60;">
    <i class="fas fa-user-plus"></i>
</button>
