                <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                    <select class="form-control" id="tipoBuscaProdutos" style="flex: 0 0 140px; padding: 15px 10px 15px 15px; border: 2px solid #ecf0f1; border-radius: 12px; font-size: 16px; background: white; height: 52px;">
                        <option value="">Todos os campos</option>
                        <option value="descricao">Descrição</option>
                        <option value="codigo">Código</option>
                        <option value="grupo">Grupo</option>
                        <option value="marca">Marca</option>
                    </select>
                    <div class="search-container" style="flex: 1;">
                        <input type="text" class="search-input" placeholder="Buscar produto..." id="searchProdutos">
                        <button class="search-btn" onclick="buscarProdutos()">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <div id="produtosList">
                    <div class="empty-state">
                        <i class="fas fa-box"></i>
                        <p>Digite um termo de busca ou deixe em branco para ver todos</p>
                        <p style="font-size: 14px;">Clique em um produto para ver detalhes</p>
                    </div>
                </div>

                <div class="pagination" id="produtosPagination" style="display: none;">
                    <button onclick="buscarProdutos(paginaAtualProdutos - 1)" id="btnAnteriorProdutos" disabled>
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <div class="page-info" id="paginaInfoProdutos">
                        Página 1 de 1
                    </div>
                    <button onclick="buscarProdutos(paginaAtualProdutos + 1)" id="btnProximoProdutos">
                        Próximo <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
