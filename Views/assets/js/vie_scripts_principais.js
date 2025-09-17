        // Estado da aplicaÃ§Ã£o
        let currentScreen = 'dashboard';
        let screenHistory = ['dashboard'];
        let paginaAtualPessoas = 1;
        let paginaAtualProdutos = 1;
        let paginaAtualCatalogo = 1;
		let paginaAtualClientesSelector = 1;
		let produtoSelecionado = null;		
		let salvandoPedido = false;
		
		// VariÃ¡veis globais para pedidos
		let paginaAtualPedidos = 1;
		let paginaAtualClientesFiltro = 1;
		let pedidoDetalheAtual = null;

        // FunÃ§Ãµes de navegaÃ§Ã£o
        function showScreen(screenName) {
            // Esconder todas as telas
            document.querySelectorAll('.screen').forEach(screen => {
                screen.classList.remove('active');
            });
            
            // Mostrar tela solicitada
            document.getElementById(screenName).classList.add('active');
            
            // Atualizar navegaÃ§Ã£o
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            const navItem = document.querySelector(`[onclick="showScreen('${screenName}')"]`);
            if (navItem) {
                navItem.classList.add('active');
            }
            
            // Atualizar histÃ³rico
            if (currentScreen !== screenName) {
                screenHistory.push(currentScreen);
            }
            currentScreen = screenName;
            
            // Atualizar header
            updateHeader(screenName);
			
			// Na funÃ§Ã£o showScreen(), depois do switch que atualiza o header, adicionar:
			if (screenName === 'catalogoProdutos') {
				// Carregar produtos automaticamente quando abrir o catÃ¡logo
				setTimeout(function() {
					buscarCatalogo();
				}, 100);
			}
        }

        function updateHeader(screenName) {
            const titles = {
                'dashboard': 'Vendas',
                'pessoas': 'Pessoas',
                'produtos': 'Produtos',
                'catalogoProdutos': 'Adicionar Produtos',
                'pedidos': 'Pedidos',
                'novoPedido': 'Novo Pedido',
                'relatorios': 'RelatÃ³rios'
            };
            
            document.getElementById('headerTitle').textContent = titles[screenName] || 'Vendas';
            
            const backBtn = document.getElementById('backBtn');
            if (screenName === 'dashboard') {
                backBtn.style.display = 'none';
            } else {
                backBtn.style.display = 'block';
            }
        }

        function goBack() {
            if (screenHistory.length > 1) {
                screenHistory.pop(); // Remove atual
                const previousScreen = screenHistory.pop(); // Pega anterior
                showScreen(previousScreen);
            } else {
                showScreen('dashboard');
            }
        }

        // FunÃ§Ã£o para mostrar/esconder loading
        function showLoading() {
            document.getElementById('loadingSpinner').style.display = 'block';
        }

        function hideLoading() {
            document.getElementById('loadingSpinner').style.display = 'none';
        }

        // FunÃ§Ãµes de pessoas (com filtros avanÃ§ados)
        function buscarPessoas(pagina = 1) {
            const busca = document.getElementById('searchPessoas').value.trim();
            const tipoBusca = document.getElementById('tipoBuscaPessoas').value;
            
            showLoading();
            
            const params = new URLSearchParams({
                action: 'buscar_pessoas',
                busca: busca,
                tipo_busca: tipoBusca,
                pagina: pagina
            });
            
            fetch(`app.php?${params}`)
            .then(response => response.json())
            .then(data => {
                hideLoading();
                
                if (data.success) {
                    const pessoasList = document.getElementById('pessoasList');
                    const pagination = document.getElementById('pessoasPagination');
                    
                    if (data.pessoas.length === 0) {
                        pessoasList.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-search"></i>
                                <p>Nenhuma pessoa encontrada</p>
                                <p style="font-size: 14px;">Tente ajustar os filtros de busca</p>
                            </div>
                        `;
                        pagination.style.display = 'none';
                        return;
                    }
                    
                    let html = '';
                    data.pessoas.forEach(pessoa => {
                        const statusClass = pessoa.STATUS.toLowerCase().replace(' ', '-');
                        
                        html += `
                            <div class="card" style="--card-color: ${getStatusColor(pessoa.STATUS)};" onclick="showClienteDetails('${pessoa.COD_PESSOA}')">
                                <div class="card-header">
                                    <div class="card-title">${pessoa.NOME}</div>
                                    <span class="status-badge status-${statusClass}">${pessoa.STATUS}</span>
                                </div>
                                <div style="color: #7f8c8d; font-size: 14px; margin-bottom: 5px;">
                                    <strong>Fantasia:</strong> ${pessoa.FANTASIA || 'Não informado'}
                                </div>
                                <div style="color: #7f8c8d; font-size: 14px; margin-bottom: 10px;">
                                    ${pessoa.ENDERECO || 'Endereço não informado'}
                                </div>
                                <div style="display: flex; gap: 10px; font-size: 12px;">
                                    <span><strong>Codigo:</strong> ${pessoa.COD_PESSOA}</span>
                                    <span><strong>CNPJ/CPF:</strong> ${pessoa.CPF_CGC || 'N/I'}</span>
                                </div>
                                <div class="card-actions" style="margin-top: 15px;">
                                    ${pessoa.STATUS === 'ATIVO' ? `
                                        <button class="btn btn-success" onclick="event.stopPropagation(); novoPedidoCliente('${pessoa.NOME}')">
                                            <i class="fas fa-plus"></i> Novo Pedido
                                        </button>
                                    ` : `
                                        <button class="btn btn-danger" disabled>
                                            <i class="fas fa-exclamation-triangle"></i> Bloqueado
                                        </button>
                                    `}
                                    <button class="btn btn-info" onclick="event.stopPropagation(); showClienteDetails('${pessoa.COD_PESSOA}')">
                                        <i class="fas fa-eye"></i> Detalhes
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    
                    pessoasList.innerHTML = html;
                    
                    // Atualizar paginaÃ§Ã£o
                    paginaAtualPessoas = data.pagina_atual;
                    
                    document.getElementById('paginaInfo').textContent = `Página ${data.pagina_atual} de ${data.total_paginas} (${data.total_registros} pessoas)`;
                    document.getElementById('btnAnterior').disabled = !data.tem_anterior;
                    document.getElementById('btnProximo').disabled = !data.tem_proxima;
                    
                    pagination.style.display = data.total_registros > 0 ? 'flex' : 'none';
                } else {
                    showAlert('Erro ao buscar pessoas', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Erro:', error);
                showAlert('Erro de conexão', 'error');
            });
        }
		
		
		
// Inicializar datas ao carregar a tela de pedidos
function inicializarFiltrosPedidos() {
    const hoje = new Date().toISOString().split('T')[0];
    
    const dataInicio = document.getElementById('dataInicioPedidos');
    const dataFim = document.getElementById('dataFimPedidos');
    
    if (dataInicio) {
        dataInicio.value = hoje;
    }
    
    if (dataFim) {
        dataFim.value = hoje;
    }
    
    console.log('📅 Datas inicializadas para:', hoje);
}

// Buscar pedidos
function buscarPedidos(pagina = 1) {
    const dataInicio = document.getElementById('dataInicioPedidos').value;
    const dataFim = document.getElementById('dataFimPedidos').value;
    const clienteId = document.getElementById('clienteFiltroId').value;
    const statusFiltro = document.getElementById('filtroStatus').value;

// ✅ DEBUG: Verificar se o valor está sendo capturado
console.log('=== DEBUG FILTRO STATUS ===');
console.log('Element filtroStatus:', document.getElementById('filtroStatus'));
console.log('Valor do filtroStatus:', statusFiltro);
console.log('Tipo do valor:', typeof statusFiltro);
console.log('Valor é empty?', !statusFiltro);
    
    if (!dataInicio || !dataFim) {
        showAlert('Por favor, selecione as datas de início e fim', 'warning');
        return;
    }
    
    showLoading();
    paginaAtualPedidos = pagina;
    
    const params = new URLSearchParams({
        action: 'buscar_pedidos',
        data_inicio: dataInicio,
        data_fim: dataFim,
        pagina: pagina
    });
    
    if (clienteId) {
        params.append('cliente_id', clienteId);
    }
    
// ✅ ALTERAÇÃO 5: Adicionar filtro de status
console.log('=== DEBUG PARÂMETROS ===');
console.log('statusFiltro antes do if:', statusFiltro);
console.log('Tipo:', typeof statusFiltro);
console.log('É truthy?', !!statusFiltro);
console.log('É string vazia?', statusFiltro === '');

if (statusFiltro) {
    params.append('status', statusFiltro);
    console.log('✅ Status ADICIONADO aos params:', statusFiltro);
} else {
    console.log('❌ Status NÃO foi adicionado. Valor:', statusFiltro);
}

console.log('Params completos:', params.toString());
console.log('URL final:', `app.php?${params.toString()}`);
console.log('=== FIM DEBUG ===');

    
    fetch(`app.php?${params}`)
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            const pedidosList = document.getElementById('pedidosList');
            const pagination = document.getElementById('pedidosPagination');
            
            if (data.pedidos.length === 0) {
                pedidosList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <p>Nenhum pedido encontrado no período</p>
                        <p style="font-size: 14px;">Tente ajustar as datas ou remover o filtro de cliente</p>
                    </div>
                `;
                pagination.style.display = 'none';
            } else {
                // Renderizar pedidos
                let html = '';
				
				// DEBUG TEMPORÁRIO - adicione esta linha
console.log('DEBUG PEDIDOS:', data.pedidos);

                data.pedidos.forEach(pedido => {
					
					    // DEBUG TEMPORÁRIO - adicione esta linha também
    console.log(`PEDIDO ${pedido.NR_PEDIDO}: SITUACAO_COR = ${pedido.SITUACAO_COR}`);

					
                    html += `
                        <div class="card" style="margin-bottom: 15px; cursor: pointer; transition: all 0.3s ease; background-color: ${pedido.SITUACAO_COR || '#ffffff'};" onclick="abrirDetalhesPedido(${pedido.NR_PEDIDO})">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; margin-bottom: 8px;">
                                        <span style="background: #f39c12; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; margin-right: 10px;">
                                            #${pedido.NR_PEDIDO}
                                        </span>
                                        <span style="color: #333; font-weight: bold; font-size: 12px;">
                                            ${pedido.SITUACAO || 'N/I'}
                                        </span>
                                    </div>
                                    <div style="font-weight: bold; font-size: 16px; color: #2c3e50; margin-bottom: 5px;">
                                        ${pedido.NOMECLIENTE}
                                    </div>
                                    <div style="font-size: 14px; color: #7f8c8d; margin-bottom: 5px;">
                                        ${pedido.DATA_FORMATADA} ${pedido.HORA_FORMATADA}
                                    </div>
                                    <div style="font-size: 12px; color: #7f8c8d;">
                                        Vendedor: ${pedido.NOMEVEND || 'N/I'}
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 20px; font-weight: bold; color: #27ae60;">
                                        ${pedido.TOTAL_FORMATADO}
                                    </div>
                                    <div style="font-size: 12px; color: #7f8c8d;">
                                        ${pedido.CONDICAO || 'Á Vista'}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                pedidosList.innerHTML = html;
                
                // Atualizar paginação
                document.getElementById('paginaInfoPedidos').textContent = `Página ${data.pagina_atual} de ${data.total_paginas} (${data.total_registros} pedidos)`;
                document.getElementById('btnAnteriorPedidos').disabled = !data.tem_anterior;
                document.getElementById('btnProximoPedidos').disabled = !data.tem_proxima;
                pagination.style.display = data.total_registros > 0 ? 'flex' : 'none';
            }
        } else {
            showAlert('Erro ao buscar pedidos: ' + (data.message || 'Erro desconhecido'), 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro:', error);
        showAlert('Erro de conexão', 'error');
    });
}

// Abrir detalhes do pedido
function abrirDetalhesPedido(nrPedido) {
    showLoading();
    
    fetch(`app.php?action=detalhes_pedido&nr_pedido=${nrPedido}`)
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            pedidoDetalheAtual = data.detalhes;
            renderizarDetalhesPedido(data.detalhes);
            document.getElementById('detalhesPedidoModal').classList.add('show');
        } else {
            showAlert('Erro ao carregar detalhes: ' + (data.message || 'Erro desconhecido'), 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro:', error);
        showAlert('Erro de conexão', 'error');
    });
}

// Renderizar detalhes do pedido
function renderizarDetalhesPedido(detalhes) {
    const cab = detalhes.cabecalho;
    const itens = detalhes.itens;
    const parcelas = detalhes.parcelas || [];
    
    const content = `
    <div style="padding: 10px; margin: 0;">
        <!-- Cabeçalho do Pedido -->
        <div style="background: linear-gradient(45deg, #3498db, #2980b9); color: white; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin: 0; font-size: 24px; font-weight: bold;">Pedido #${cab.NR_PEDIDO}</h2>
            <p style="margin: 8px 0 0 0; font-size: 14px; opacity: 0.9;">${cab.DATA_FORMATADA} ${cab.HORA_FORMATADA}</p>
        </div>
        
        <!-- Dados do Cliente -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 15px; box-shadow: -4px 0 0 #27ae60, 0 2px 8px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 15px 0; color: #27ae60; font-size: 18px;">👤 Cliente</h3>
            <div style="font-weight: bold; color: #2c3e50; font-size: 16px; margin-bottom: 8px;">${cab.NOME_CLIENTE}</div>
            ${cab.FANTASIA ? `<div style="font-size: 14px; color: #7f8c8d; margin-bottom: 8px;">Fantasia: ${cab.FANTASIA}</div>` : ''}
            <div style="font-size: 14px; color: #7f8c8d; margin-bottom: 5px;">
                📍 ${cab.ENDERECO || ''} ${cab.NUMERO_PRINC || ''}, ${cab.BAIRRO || ''}
            </div>
            <div style="font-size: 14px; color: #7f8c8d;">
                🏙️ ${cab.CIDADE || ''} | 📞 ${cab.FONE_PRINC || 'N/I'}
            </div>
        </div>
        
        <!-- Itens do Pedido -->
        <!-- Itens do Pedido -->
        <div style="background: #fff3e0; padding: 20px; border-radius: 10px; margin-bottom: 15px; box-shadow: -4px 0 0 #ff9800, 0 2px 8px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 15px 0; color: #f57c00; font-size: 18px;">
                📦 Itens do Pedido (${itens.length} ${itens.length === 1 ? 'item' : 'itens'})
            </h3>
            <div style="display: grid; gap: 12px;">
                ${itens.map((item, index) => `
                    <div style="background: white; padding: 15px; border-radius: 8px; border-left: 3px solid #ff9800;">
                        <div style="display: grid; grid-template-columns: 1fr auto; gap: 15px; align-items: center;">
                            <div>
                                <div style="font-weight: bold; color: #2c3e50; font-size: 15px; margin-bottom: 4px;">
                                    ${item.DESCRICAO_FINAL || item.DESCRICAO || 'Produto sem nome'}
                                </div>
                                <div style="font-size: 13px; color: #7f8c8d;">
                                    Codigo: ${item.COD_ITEM || 'N/I'}
                                </div>
                                <div style="font-size: 13px; color: #7f8c8d; margin-top: 4px;">
                                    Qtd: ${item.QTD_FORMATADA || item.QTD || '0'} ${item.UNIDADE || 'UN'} x 
                                    ${item.PRECO_UNIT_FORMATADO || 'R$ 0,00'}
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 12px; color: #7f8c8d;">Total</div>
                                <div style="font-weight: bold; color: #27ae60; font-size: 16px;">
                                    ${item.PRECO_TOTAL_FORMATADO || 'R$ 0,00'}
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        </div>
        
        <!-- Condição de Pagamento -->
        ${cab.CONDICAO_PGTO ? `
            <div style="background: #e3f2fd; padding: 20px; border-radius: 10px; margin-bottom: 15px; box-shadow: -4px 0 0 #2196f3, 0 2px 8px rgba(0,0,0,0.05);">
                <h3 style="margin: 0 0 15px 0; color: #1976d2; font-size: 18px;">💳 Pagamento</h3>
                <div style="font-weight: bold; color: #1976d2; margin-bottom: 15px; font-size: 16px;">
                    ${cab.CONDICAO_PGTO} ${cab.QTD_PARCS ? `(${cab.QTD_PARCS}x)` : ''}
                </div>
                ${parcelas.length > 0 ? `
                    <div style="display: grid; gap: 10px;">
                        ${parcelas.map(parcela => `
                            <div style="background: white; padding: 12px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 14px; color: #7f8c8d;">
                                    Parcela ${parcela.PARC || '1'}
                                </span>
                                <div style="text-align: right;">
                                    <div style="font-weight: bold; color: #2c3e50;">
                                        ${parcela.VALOR_FORMATADO || 'R$ ' + (parcela.VALOR || 0).toFixed(2).replace('.', ',')}
                                    </div>
                                    <div style="font-size: 12px; color: #7f8c8d;">
                                        ${parcela.VENCIMENTO_FORMATADO || 
                                          (parcela.VENCIMENTO ? 
                                           new Date(parcela.VENCIMENTO + 'T00:00:00').toLocaleDateString('pt-BR') : 
                                           'N/I')}
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                ` : ''}
            </div>
        ` : ''}
        
        <!-- Total do Pedido -->
        <div style="background: linear-gradient(45deg, #27ae60, #219a52); color: white; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <div style="font-size: 16px; opacity: 0.9; margin-bottom: 5px;">Total do Pedido</div>
            <div style="font-size: 28px; font-weight: bold;">${cab.TOTAL_FORMATADO}</div>
        </div>
        
        <!-- Observações -->
        ${cab.OBS ? `
            <div style="background: #f3e5f5; padding: 20px; border-radius: 10px; margin-bottom: 15px; box-shadow: -4px 0 0 #9c27b0, 0 2px 8px rgba(0,0,0,0.05);">
                <h3 style="margin: 0 0 15px 0; color: #7b1fa2; font-size: 18px;">📝 Observações</h3>
                <div style="background: white; padding: 15px; border-radius: 8px; white-space: pre-wrap; line-height: 1.5; color: #2c3e50;">${cab.OBS}</div>
            </div>
        ` : ''}
        
        <!-- Informações do Sistema -->
        <div style="background: #f5f5f5; padding: 15px; border-radius: 10px; font-size: 13px; color: #7f8c8d; box-shadow: -4px 0 0 #95a5a6, 0 2px 8px rgba(0,0,0,0.05);">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                <div><strong>👤 Vendedor:</strong><br>${cab.VENDEDOR || cab.NOME_VENDEDOR || 'N/I'}</div>
                <div><strong>💻 Usuário:</strong><br>${cab.USUARIO_CRIOU || cab.USUARIO || 'N/I'}</div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div><strong>📊 Situação:</strong><br>${cab.SITUACAO || 'Pendente'}</div>
                <div><strong>🏢 Empresa:</strong><br>${cab.EMPRESA || cab.NOME_EMPRESA || cab.COD_EMPRESA || 'Fire Sistemas'}</div>
            </div>
        </div>
    </div>
    `;
    
    document.getElementById('detalhesPedidoContent').innerHTML = content;
    
    // Mostrar botÃµes de aÃ§Ã£o
    document.getElementById('btnImprimirPedido').style.display = 'block';
    document.getElementById('btnWhatsAppPedido').style.display = 'block';
}

// Limpar filtros e restaurar estado inicial
function limparFiltrosPedidos() {
    console.log('Limpando filtros de pedidos...');
    
    // 🧹 LIMPAR CAMPOS DE FILTRO
    const clienteFiltro = document.getElementById('clienteFiltro');
    const clienteFiltroId = document.getElementById('clienteFiltroId');
    const filtroStatus = document.getElementById('filtroStatus');
    
    if (clienteFiltro) {
        clienteFiltro.value = '';
        clienteFiltro.placeholder = 'Toque para selecionar';
    }
    
    if (clienteFiltroId) {
        clienteFiltroId.value = '';
    }
    
    if (filtroStatus) {
        filtroStatus.value = '';
    }
    
    // 🗓️ RESTAURAR DATAS PARA HOJE
    inicializarFiltrosPedidos();
    
    // 🗑️ LIMPAR LISTA DE PEDIDOS
    const pedidosList = document.getElementById('pedidosList');
    if (pedidosList) {
        pedidosList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <p>Selecione as datas e clique em "Buscar Pedidos" para visualizar</p>
                <p style="font-size: 14px;">Você pode filtrar por cliente específico ou deixar em branco para ver todos</p>
            </div>
        `;
    }
    
    // 👻 ESCONDER PAGINAÇÃO
    const pagination = document.getElementById('pedidosPagination');
    if (pagination) {
        pagination.style.display = 'none';
    }
    
    // 🔄 RESETAR PÁGINA ATUAL
    paginaAtualPedidos = 1;
    
    // ✅ MOSTRAR CONFIRMAÇÃO
    showAlert('Filtros limpos! Selecione as datas e clique em "Buscar Pedidos"', 'success');
    
    console.log('✅ Filtros de pedidos limpos com sucesso!');
}

// Abrir seletor de cliente para filtro
function abrirSeletorClienteFiltro() {
    document.getElementById('seletorClienteFiltroModal').classList.add('show');
    document.getElementById('searchClienteFiltro').value = '';
    document.getElementById('tipoBuscaClienteFiltro').value = '';
    document.getElementById('clientesFiltroList').innerHTML = `
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p>Digite um termo de busca para encontrar clientes</p>
        </div>
    `;
}

// Buscar clientes para filtro (reutiliza a mesma lógica do seletor principal)
function buscarClientesFiltro(pagina = 1) {
    const busca = document.getElementById('searchClienteFiltro').value.trim();
    const tipoBusca = document.getElementById('tipoBuscaClienteFiltro').value;
    
    // Se não há busca, buscar todos os clientes
    // if (!busca) - REMOVER esta verificação completamente
    
    showLoading();
    
    const params = new URLSearchParams({
        action: 'buscar_pessoas',
        busca: busca,
        tipo_busca: tipoBusca,
        pagina: pagina
    });
    
    fetch(`app.php?${params}`)
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            const clientesList = document.getElementById('clientesFiltroList');
            const pagination = document.getElementById('clientesFiltropagination');
            
            if (data.pessoas.length === 0) {
                clientesList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>Nenhum cliente encontrado</p>
                        <p style="font-size: 14px;">Tente outro termo de busca</p>
                    </div>
                `;
                pagination.style.display = 'none';
            } else {
                let html = '';
                data.pessoas.forEach(pessoa => {
                    html += `
                        <div class="card" style="margin-bottom: 10px; cursor: pointer;" onclick="selecionarClienteFiltro('${pessoa.COD_PESSOA}', '${pessoa.NOME.replace(/'/g, "\\'")}')">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="flex: 1;">
                                    <div style="font-weight: bold; color: #2c3e50; margin-bottom: 5px;">${pessoa.NOME}</div>
                                    <div style="font-size: 14px; color: #7f8c8d; margin-bottom: 5px;">
                                        ${pessoa.FANTASIA || 'Fantasia não informada'}
                                    </div>
                                    <div style="display flex; gap: 10px; font-size: 12px;">
                                        <span><strong>Codigo:</strong> ${pessoa.COD_PESSOA}</span>
                                        <span><strong>CNPJ/CPF:</strong> ${pessoa.CPF_CGC || 'N/I'}</span>
                                    </div>
                                </div>
                                <div class="card-actions">
                                    <button class="btn btn-primary" onclick="event.stopPropagation(); selecionarClienteFiltro('${pessoa.COD_PESSOA}', '${pessoa.NOME.replace(/'/g, "\\'")}')">
                                        <i class="fas fa-check"></i> SELECIONAR
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                clientesList.innerHTML = html;
                
                // Atualizar paginação
                paginaAtualClientesFiltro = data.pagina_atual;
                
                document.getElementById('paginaInfoClientesFiltro').textContent = `Página ${data.pagina_atual} de ${data.total_paginas} (${data.total_registros} clientes)`;
                document.getElementById('btnAnteriorClientesFiltro').disabled = !data.tem_anterior;
                document.getElementById('btnProximoClientesFiltro').disabled = !data.tem_proxima;
                
                pagination.style.display = data.total_registros > 0 ? 'flex' : 'none';
            }
        } else {
            showAlert('Erro ao buscar clientes', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro:', error);
        showAlert('Erro de conexão', 'error');
    });
}

// Selecionar cliente para filtro
function selecionarClienteFiltro(codPessoa, nome) {
    document.getElementById('clienteFiltro').value = nome;
    document.getElementById('clienteFiltroId').value = codPessoa;
    closeModal('seletorClienteFiltroModal');
    showAlert('Cliente selecionado para filtro!', 'success');
}

// FunÃ§Ãµes de impressÃ£o e WhatsApp (implementaÃ§Ã£o bÃ¡sica)
function imprimirPedido() {
    if (pedidoDetalheAtual) {
        // Criar conteÃºdo para impressÃ£o
        const printContent = document.getElementById('detalhesPedidoContent').innerHTML;
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
                <head>
                    <title>Pedido #${pedidoDetalheAtual.cabecalho.NR_PEDIDO}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .card { border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px; }
                        .card-header { background: #f8f9fa; padding: 15px; border-bottom: 1px solid #ddd; }
                        .card-title { font-weight: bold; font-size: 18px; }
                    </style>
                </head>
                <body>
                    ${printContent}
                </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.print();
    }
}

function compartilharWhatsApp() {
    if (pedidoDetalheAtual) {
        const cab = pedidoDetalheAtual.cabecalho;
        const itens = pedidoDetalheAtual.itens;
        
        let mensagem = `🛒 *PEDIDO #${cab.NR_PEDIDO}*\n\n`;
        mensagem += `👤 *Cliente:* ${cab.NOME_CLIENTE}\n`;
        if (cab.FANTASIA) mensagem += `🏪 *Fantasia:* ${cab.FANTASIA}\n`;
        mensagem += `📅 *Data:* ${cab.DATA_FORMATADA}\n`;
        if (cab.CONDICAO_PGTO) mensagem += `💳 *Pagamento:* ${cab.CONDICAO_PGTO}\n`;
        mensagem += `\n📦 *ITENS DO PEDIDO:*\n`;
        mensagem += `━━━━━━━━━━━━━━━━━━━━\n`;
        
        itens.forEach((item, index) => {
            // ✅ USAR NOMES CORRETOS DAS PROPRIEDADES
            const nomeItem = item.DESCRICAO_FINAL || item.DESCRICAO || item.NOME_PRODUTO || 'Item';
            const quantidade = item.QTD_FORMATADA || item.QTD || item.QUANTIDADE || '0';
            const precoUnit = item.PRECO_UNIT_FORMATADO || item.PRECO_FORMATADO || 'R$ 0,00';
            const total = item.PRECO_TOTAL_FORMATADO || item.TOTAL_FORMATADO || 'R$ 0,00';
            
            mensagem += `${index + 1}. ${nomeItem}\n`;
            mensagem += `   • Qtd: ${quantidade}\n`;
            mensagem += `   • Valor: ${precoUnit}\n`;
            mensagem += `   • Total: ${total}\n\n`;
        });
        
        mensagem += `━━━━━━━━━━━━━━━━━━━━\n`;
        mensagem += `💰 *TOTAL GERAL: ${cab.TOTAL_FORMATADO}*\n\n`;
        if (cab.OBS) mensagem += `📝 *Obs:* ${cab.OBS}\n\n`;
        mensagem += `🏢 Fire Sistemas - Força de Vendas`;
        
        const whatsappUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(mensagem)}`;
        window.open(whatsappUrl, '_blank');
    }
}

// Inicializar quando abrir a tela de pedidos
document.addEventListener('DOMContentLoaded', function() {
    inicializarFiltrosPedidos();
});		
		
		
		
		
		
		

        function getStatusColor(status) {
            switch (status) {
                case 'ATIVO': return '#27ae60';
                case 'INADIMPLENTE': return '#e74c3c';
                case 'BLOQUEADO': return '#e74c3c';
                default: return '#7f8c8d';
            }
        }

        function formatMoney(value) {
            return parseFloat(value || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

function showClienteDetails(pessoaId) {
    showLoading();
    
    fetch(`app.php?action=detalhes_pessoa&id=${pessoaId}`)
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            const pessoa = data.pessoa;
            const clienteDetails = document.getElementById('clienteDetails');
            
clienteDetails.innerHTML = `
    <div style="display: flex; gap: 15px; margin-bottom: 20px;">
        <!-- Foto do Cliente -->
        <div style="flex: 0 0 80px;">
            <div style="width: 80px; height: 80px; background: #f8f9fa; border: 2px solid #dee2e6; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow: hidden;">
${pessoa.FOTO ? 
                `<img src="data:image/jpeg;base64,${pessoa.FOTO}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;" alt="Foto do cliente">` : 
                '<i class="fas fa-user" style="font-size: 40px; color: #ccc;"></i>'
            }
            </div>
        </div>
        
        <!-- Dados Básicos -->
        <div style="flex: 1;">
            <div style="margin-bottom: 10px;">
                <strong>Nome:</strong><br>
                <span>${pessoa.NOME}</span>
            </div>
            <div style="margin-bottom: 10px;">
                <strong>Endereço:</strong><br>
                <span>${pessoa.ENDERECO}<br>${pessoa.CIDADE}/${pessoa.UF} - ${pessoa.CEP}</span>
            </div>
        </div>
    </div>
    
    <div style="margin-bottom: 15px;">
        <strong>Contato:</strong><br>
        <span>Fone: ${pessoa.TELEFONE || 'N/I'}</span>
        ${pessoa.CELULAR ? `<br><span>Celular: ${pessoa.CELULAR}</span>` : ''}
        ${pessoa.EMAIL ? `<br><span>Email: ${pessoa.EMAIL}</span>` : ''}
    </div>
    
    <div style="margin-bottom: 15px;">
        <strong>Cond. Pgto Padrão:</strong><br>
        <span>${pessoa.CONDICAO_PAGAMENTO || 'Não definida'}</span>
    </div>
    
    <div style="margin-bottom: 15px;">
        <strong>Limite:</strong><br>
        <span>R$ ${formatMoney(pessoa.LIMITE_CREDITO)}</span>
        <div style="color: #666; font-size: 12px;">Saldo Devedor: R$ ${formatMoney(pessoa.SALDO_DEVEDOR)}</div>
    </div>
    <div style="margin-bottom: 15px;">
        <strong>Status:</strong><br>
        <span style="background-color: ${getStatusColor(pessoa.STATUS)}; color: white; padding: 3px 8px; border-radius: 4px; font-size: 12px;">
            ${pessoa.STATUS}
        </span>
    </div>
    
    <!-- SEÇÃO DE PENDÊNCIAS FINANCEIRAS -->
    <div style="margin-bottom: 15px;">
        <strong>Pendências Financeiras:</strong><br>
        <div id="pendenciasCliente_${pessoa.COD_PESSOA}" style="margin-top: 10px;">
            <div style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; text-align: center;">
                <i class="fas fa-spinner fa-spin"></i> Carregando pendências...
            </div>
        </div>
    </div>
    
    <div style="margin-bottom: 15px;">
        <strong>Última Compra:</strong><br>
        ${pessoa.DATA_ULTIMA_COMPRA ? 
            `<span>${pessoa.DATA_ULTIMA_COMPRA} - R$ ${formatMoney(pessoa.VALOR_ULTIMA_COMPRA)}</span>` : 
            '<span>Nunca</span>'
        }
    </div>
    <div style="text-align: center; margin-top: 20px;">
        ${pessoa.STATUS === 'ATIVO' ? 
            `<button class="btn btn-success" onclick="novoPedidoCliente('${pessoa.NOME}')">
                <i class="fas fa-plus"></i> Nova Compra
            </button>` : 
            `<button class="btn btn-danger" disabled>
                <i class="fas fa-exclamation-triangle"></i> Bloqueado
            </button>`
        }
    </div>
`;
            
            // Abrir modal
            openModal('clienteModal');
            
// Carregar pendências
console.log('=== CHAMANDO carregarPendenciasCliente ===');
console.log('pessoa.COD_PESSOA:', pessoa.COD_PESSOA);
carregarPendenciasCliente(pessoa.COD_PESSOA);
            
        } else {
            showAlert('Erro ao carregar detalhes do cliente', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro:', error);
        showAlert('Erro de conexão', 'error');
    });
}

        // FunÃ§Ãµes de produtos (catÃ¡logo principal - sem carrinho)
function buscarProdutos(pagina = 1) {
    const busca = document.getElementById('searchProdutos').value.trim();
    const tipoBusca = document.getElementById('tipoBuscaProdutos').value;
    
    showLoading();
    
    const params = new URLSearchParams({
        action: 'buscar_produtos',
        busca: busca,
        tipo_busca: tipoBusca,
        pagina: pagina
    });
    
    console.log('Buscando produtos:', params.toString());
    
    fetch(`app.php?${params}`)
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers.get('content-type'));
        
        // Verificar se Ã© realmente JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            // Se não for JSON, ler como texto para debug
            return response.text().then(text => {
                console.error('Resposta não é JSON:', text.substring(0, 500));
                throw new Error('Resposta do servidor não é JSON vÃ¡lido');
            });
        }
        
        // Se passou na verificaÃ§Ã£o, tentar fazer parse
        return response.text().then(text => {
            console.log('Response text:', text.substring(0, 200) + '...');
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Erro ao fazer parse do JSON:', e);
                console.error('Texto da resposta:', text);
                throw new Error('JSON malformado: ' + e.message);
            }
        });
    })
    .then(data => {
        hideLoading();
        console.log('Dados recebidos:', data);
        
        if (data && data.success) {
            const produtosList = document.getElementById('produtosList');
            const pagination = document.getElementById('produtosPagination');
            
            if (data.produtos.length === 0) {
                produtosList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>Nenhum produto encontrado</p>
                        <p style="font-size: 14px;">Tente ajustar os filtros de busca</p>
                    </div>
                `;
                pagination.style.display = 'none';
                return;
            }
            
            let html = '<div class="product-grid">';
            data.produtos.forEach(produto => {
                // Determinar imagem a ser exibida
                const imagemExibir = produto.FOTO_BASE64 ? 
                    `<img src="${produto.FOTO_BASE64}" alt="${produto.DESCRICAO}" style="width: 100%; height: 100%; object-fit: cover;">` :
                    `<div style="font-size: 32px;">${produto.EMOJI || 'ðŸ“¦'}</div>`;

    const preco = parseFloat(produto.PRECO_VENDA || 0);
    const qtd = parseFloat(produto.QTD || 0);					
                
                html += `
                    <div class="product-card" onclick="showProductDetails('${produto.COD_ITEM}')">
                        <div class="product-image">${imagemExibir}</div>
                        <div class="product-info">
                            <div class="product-name">${produto.DESCRICAO}</div>
                            <div class="product-code">Cod: ${produto.CODIGO} | ${produto.COD_UNIDADE}</div>
                            <div class="product-price">R$ ${produto.PRECO_VENDA.toFixed(2).replace('.', ',')}</div>
                            <div class="product-stock">Estoque: ${produto.QTD.toFixed(2).replace('.', ',')} ${produto.COD_UNIDADE.toLowerCase()}</div>
							<div style="font-size: 11px; color: #9b59b6; font-weight: bold;">PM: ${(parseFloat(produto.PESO_MEDIO) || 1).toFixed(3).replace('.', ',')}</div>
                            ${produto.GRUPO ? `<div style="font-size: 11px; color: #7f8c8d; margin-top: 5px;">${produto.GRUPO}</div>` : ''}
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            
            produtosList.innerHTML = html;
            
            // Atualizar paginaÃ§Ã£o
            paginaAtualProdutos = data.pagina_atual;
            
            document.getElementById('paginaInfoProdutos').textContent = `Página ${data.pagina_atual} de ${data.total_paginas} (${data.total_registros} produtos)`;
            document.getElementById('btnAnteriorProdutos').disabled = !data.tem_anterior;
            document.getElementById('btnProximoProdutos').disabled = !data.tem_proxima;
            
            pagination.style.display = data.total_registros > 0 ? 'flex' : 'none';
        } else {
            showAlert('Erro ao buscar produtos: ' + (data.message || 'Resposta invÃ¡lida'), 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro completo:', error);
        console.error('Stack:', error.stack);
        showAlert('Erro de conexão: ' + error.message, 'error');
    });
}
// Substituir a funÃ§Ã£o showProductDetails no app.php

function showProductDetails(produtoId) {
    showLoading();
    
    console.log('Buscando detalhes do produto:', produtoId);
    
    fetch(`app.php?action=detalhes_produto&id=${produtoId}`)
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers.get('content-type'));
        
        // Verificar se Ã© realmente JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.error('Resposta não Ã© JSON:', text.substring(0, 500));
                throw new Error('Resposta do servidor não Ã© JSON vÃ¡lido');
            });
        }
        
        // Se passou na verificaÃ§Ã£o, tentar fazer parse
        return response.text().then(text => {
            console.log('Response text:', text.substring(0, 200) + '...');
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Erro ao fazer parse do JSON:', e);
                console.error('Texto da resposta:', text);
                throw new Error('JSON malformado: ' + e.message);
            }
        });
    })
    .then(data => {
        hideLoading();
        console.log('Dados do produto recebidos:', data);
        
        if (data && data.success) {
            const produto = data.produto;
            const produtoDetails = document.getElementById('produtoDetails');
            
            // Garantir conversÃ£o segura de nÃºmeros
            const preco = parseFloat(produto.PRECO_VENDA || 0);
            const estoque = parseFloat(produto.QTD || produto.ESTOQUE_ATUAL || 0);
            const pesoMedio = parseFloat(produto.PESO_MEDIO || 0);
            
            // Determinar imagem a ser exibida
            const imagemExibir = produto.FOTO_BASE64 ? 
                `<img src="${produto.FOTO_BASE64}" alt="${produto.DESCRICAO}" style="width: 120px; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 15px;">` :
                `<div style="width: 120px; height: 120px; background: linear-gradient(45deg, #ff6b6b, #ffd93d); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 48px; margin-bottom: 15px;">${produto.EMOJI || 'ðŸ“¦'}</div>`;
            
            produtoDetails.innerHTML = `
                <div style="text-align: center;">
                    ${imagemExibir}
                </div>
                
                <div style="margin-bottom: 15px;">
                    <strong>DescriÃ§Ã£o:</strong><br>
                    <span>${produto.DESCRICAO}</span>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <strong>Codigo:</strong><br>
                        <span>${produto.CODIGO}</span>
                    </div>
                    <div>
                        <strong>Unidade:</strong><br>
                        <span>${produto.COD_UNIDADE}</span>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <strong>PreÃ§o:</strong><br>
                        <span style="color: #27ae60; font-weight: bold; font-size: 18px;">R$ ${preco.toFixed(2).replace('.', ',')}</span>
                    </div>
                    <div>
                        <strong>Estoque:</strong><br>
                        <span style="color: ${estoque > 0 ? '#27ae60' : '#e74c3c'};">${estoque.toFixed(2).replace('.', ',')} ${(produto.COD_UNIDADE || '').toLowerCase()}</span>
                    </div>
                </div>
                
                ${produto.GRUPO ? `
                <div style="margin-bottom: 15px;">
                    <strong>Grupo:</strong><br>
                    <span>${produto.GRUPO}</span>
                </div>
                ` : ''}
                
                ${produto.MARCA ? `
                <div style="margin-bottom: 15px;">
                    <strong>Marca:</strong><br>
                    <span>${produto.MARCA}</span>
                </div>
                ` : ''}
                
                ${pesoMedio > 0 ? `
                <div style="margin-bottom: 15px;">
                    <strong>Peso MÃ©dio:</strong><br>
                    <span>${pesoMedio.toFixed(3).replace('.', ',')} kg</span>
                </div>
                ` : ''}
                
                ${produto.APLICACAO ? `
                <div style="margin-bottom: 15px;">
                    <strong>AplicaÃ§Ã£o:</strong><br>
                    <span>${produto.APLICACAO}</span>
                </div>
                ` : ''}
                
                ${produto.REF_FORNEC ? `
                <div style="margin-bottom: 15px;">
                    <strong>Ref. Fornecedor:</strong><br>
                    <span>${produto.REF_FORNEC}</span>
                </div>
                ` : ''}
                
                <div style="margin-bottom: 20px;">
                    <strong>Data Cadastro:</strong><br>
                    <span>${produto.DATA_CADASTRO_FORMATTED || 'N/I'}</span>
                </div>
            `;
            
            openModal('produtoModal');
        } else {
            showAlert('Erro ao carregar detalhes do produto: ' + (data.message || 'Resposta invÃ¡lida'), 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro completo:', error);
        showAlert('Erro de conexão: ' + error.message, 'error');
    });
}

        // FunÃ§Ãµes do catÃ¡logo de produtos (usado nos pedidos - com carrinho)
        function buscarCatalogo(pagina = 1) {
            const busca = document.getElementById('searchCatalogo').value.trim();
            const tipoBusca = document.getElementById('tipoBuscaCatalogo').value;
            
            showLoading();
            
            const params = new URLSearchParams({
                action: 'buscar_produtos',
                busca: busca,
                tipo_busca: tipoBusca,
                pagina: pagina
            });
            
            fetch(`app.php?${params}`)
            .then(response => response.json())
            .then(data => {
                hideLoading();
                
                if (data.success) {
                    const catalogoList = document.getElementById('catalogoList');
                    const pagination = document.getElementById('catalogoPagination');
                    
                    if (data.produtos.length === 0) {
                        catalogoList.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-search"></i>
                                <p>Nenhum produto encontrado</p>
                                <p style="font-size: 14px;">Tente ajustar os filtros de busca</p>
                            </div>
                        `;
                        pagination.style.display = 'none';
                        return;
                    }
                    
                    let html = '<div class="product-grid">';
                    data.produtos.forEach(produto => {
                        // Determinar imagem a ser exibida
                        const imagemExibir = produto.FOTO_BASE64 ? 
                            `<img src="${produto.FOTO_BASE64}" alt="${produto.DESCRICAO}" style="width: 100%; height: 100%; object-fit: cover;">` :
                            `<div style="font-size: 32px;">${produto.EMOJI}</div>`;
    const preco = parseFloat(produto.PRECO_VENDA || 0);
    const qtd = parseFloat(produto.QTD || 0);                        
                        html += `
                            <div class="product-card" onclick="selecionarProdutoQuantidade('${produto.DESCRICAO.replace(/'/g, "\\'")}', ${produto.PRECO_VENDA}, '${produto.CODIGO}', '${produto.ID}', ${parseFloat(produto.PESO_MEDIO) || 1})">
                                <div class="product-image">${imagemExibir}</div>
                                <div class="product-info">
                                    <div class="product-name">${produto.DESCRICAO}</div>
                                    <div class="product-code">Cod: ${produto.CODIGO} | ${produto.COD_UNIDADE}</div>
                                    <div class="product-price">R$ ${produto.PRECO_VENDA.toFixed(2).replace('.', ',')}</div>
                                    <div class="product-stock" style="color: ${produto.QTD > 0 ? '#27ae60' : '#e74c3c'};">
									<div style="font-size: 11px; color: #9b59b6; font-weight: bold;">PM: ${(parseFloat(produto.PESO_MEDIO) || 1).toFixed(3).replace('.', ',')}</div>
                                        Estoque: ${produto.QTD.toFixed(2).replace('.', ',')} ${produto.COD_UNIDADE.toLowerCase()}
                                    </div>
                                    ${produto.GRUPO ? `<div style="font-size: 11px; color: #7f8c8d; margin-top: 5px;">${produto.GRUPO}</div>` : ''}
                                </div>
                                ${produto.QTD <= 0 ? '<div style="position: absolute; top: 10px; right: 10px; background: #e74c3c; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px;">SEM ESTOQUE</div>' : ''}
                            </div>
                        `;
                    });
                    
                    html += '</div>';
catalogoList.innerHTML = html;
                    
                    // Atualizar paginação
                    paginaAtualCatalogo = data.pagina_atual;
                    
                    document.getElementById('paginaInfoCatalogo').textContent = `Página ${data.pagina_atual} de ${data.total_paginas} (${data.total_registros} produtos)`;
                    document.getElementById('btnAnteriorCatalogo').disabled = !data.tem_anterior;
                    document.getElementById('btnProximoCatalogo').disabled = !data.tem_proxima;
                    
                    pagination.style.display = data.total_registros > 0 ? 'flex' : 'none';
                } else {
                    showAlert('Erro ao buscar produtos', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Erro:', error);
                showAlert('Erro de conexão', 'error');
            });
        }

        // FunÃ§Ãµes do carrinho
        function addToCart(name, price, code, id) {
            fetch('app.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=adicionar_carrinho&produto_id=${id}&quantidade=1`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCount(data.carrinho_total);
                    showAlert('Produto adicionado ao carrinho!', 'success');
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showAlert('Erro ao adicionar produto', 'error');
            });
        }

        function updateCartCount(total = null) {
            if (total === null) {
                fetch('app.php?action=obter_carrinho')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateCartCountDisplay(data.carrinho.total_itens);
                    }
                });
            } else {
                updateCartCountDisplay(total);
            }
        }
        
        function updateCartCountDisplay(total) {
            // Atualizar contador do catÃ¡logo
            const cartBtnCatalogo = document.getElementById('cartBtnCatalogo');
            const cartCountCatalogo = document.getElementById('cartCountCatalogo');
            
            if (total > 0) {
                cartBtnCatalogo.style.display = 'block';
                cartCountCatalogo.textContent = total;
                cartCountCatalogo.style.display = 'flex';
            } else {
                cartBtnCatalogo.style.display = 'none';
                cartCountCatalogo.style.display = 'none';
            }
        }

        function showCart() {
            fetch('app.php?action=obter_carrinho')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const cartItems = document.getElementById('cartItems');
                    const cartTotalValue = document.getElementById('cartTotalValue');
                    
                    if (data.carrinho.itens.length === 0) {
                        cartItems.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-shopping-cart"></i>
                                <p>Carrinho vazio</p>
                            </div>
                        `;
                        cartTotalValue.textContent = 'R$ 0,00';
                    } else {
                        let html = '';
                        data.carrinho.itens.forEach((item, index) => {
                            const itemTotal = item.preco * item.quantidade;
                            html += `
                                <div class="cart-item">
                                    <div class="cart-item-image">${item.emoji}</div>
                                    <div class="cart-item-info">
                                        <div class="cart-item-name">${item.nome}</div>
                                        <div class="cart-item-price">R$ ${item.preco.toFixed(2).replace('.', ',')} x ${item.quantidade} ${item.unidade || 'UN'}</div>
                                    </div>
                                    <div style="font-weight: bold; color: #27ae60;">R$ ${itemTotal.toFixed(2).replace('.', ',')}</div>
                                    <button class="btn btn-danger" onclick="removeFromCart(${index})" style="margin-left: 10px;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            `;
                        });
                        
                        cartItems.innerHTML = html;
                        cartTotalValue.textContent = `R$ ${data.carrinho.valor_total.toFixed(2).replace('.', ',')}`;
                    }
                    
                    document.getElementById('cartModal').classList.add('show');
                }
            });
        }
        
        function removeFromCart(index) {
            fetch('app.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=remover_carrinho&item_index=${index}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCount(data.carrinho_total);
                    showCart(); // Recarregar carrinho
                    showAlert('Item removido do carrinho', 'success');
                } else {
                    showAlert(data.message, 'error');
                }
            });
        }

        function addCartToPedido() {
            fetch('app.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=adicionar_carrinho_pedido'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCount(0);
                    closeModal('cartModal');
                    showScreen('novoPedido');
                    showAlert(data.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.message, 'error');
                }
            });
        }

function novoPedido() {
    // 🔄 PRIMEIRO: limpar sessão no backend
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=novo_pedido'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('✅ Sessão limpa:', data.message);
            
            // 🔄 SEGUNDO: ir para tela de novo pedido
            showScreen('novoPedido');
            
            // 🔄 TERCEIRO: limpar TODOS os campos manualmente
            setTimeout(() => {
                // 🧹 LIMPAR CLIENTE
                const clientePedido = document.getElementById('clientePedido');
                if (clientePedido) {
                    clientePedido.value = '';
                    clientePedido.placeholder = 'Clique para selecionar cliente...';
                    clientePedido.style.borderColor = '';
                    clientePedido.style.backgroundColor = '';
                }
                
                // 🧹 REMOVER ÁREA DE DADOS DO CLIENTE
                const dadosCliente = document.getElementById('dadosCliente');
                if (dadosCliente) {
                    dadosCliente.remove();
                }
                
                // 🧹 REMOVER QUALQUER ÁREA DE CLIENTE SELECIONADO
                const dadosClienteSelecionado = document.getElementById('dadosClienteSelecionado');
                if (dadosClienteSelecionado) {
                    dadosClienteSelecionado.remove();
                }
                
                // 🧹 LIMPAR E ESCONDER CONDIÇÃO DE PAGAMENTO
                const condicaoPagamento = document.getElementById('condicaoPagamento');
                if (condicaoPagamento) {
                    condicaoPagamento.value = '';
                    condicaoPagamento.selectedIndex = 0;
                }
                
                const condicaoPagamentoGroup = document.getElementById('condicaoPagamentoGroup');
                if (condicaoPagamentoGroup) {
                    condicaoPagamentoGroup.style.display = 'none';
                }
                
                // 🧹 LIMPAR OBSERVAÇÕES
                const observacoes = document.getElementById('observacoesPedido');
                if (observacoes) {
                    observacoes.value = '';
                }
                
                // 🧹 LIMPAR ITENS DO PEDIDO
                const itensPedido = document.getElementById('itensPedido');
                if (itensPedido) {
                    itensPedido.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-shopping-basket"></i>
                            <p>Nenhum item adicionado</p>
                            <button class="btn" onclick="showScreen('catalogoProdutos')" style="margin-top: 10px;">
                                <i class="fas fa-plus"></i> Adicionar Produtos
                            </button>
                        </div>
                    `;
                }
                
                // 🧹 ESCONDER TOTAL DO PEDIDO
                const totalPedido = document.getElementById('totalPedido');
                if (totalPedido) {
                    totalPedido.style.display = 'none';
                }
                
                console.log('✅ Interface COMPLETAMENTE limpa!');
            }, 100);
        }
    })
    .catch(error => {
        console.error('Erro ao limpar sessão:', error);
        showAlert('Erro ao iniciar novo pedido', 'error');
    });
}

        function novoPedidoCliente(cliente) {
            // Implementar seleÃ§Ã£o de cliente especÃ­fico
            showScreen('novoPedido');
        }
function selecionarCliente(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao) {
    console.log('🎯 INICIANDO VALIDAÇÃO PRÉ-SELEÇÃO:', codPessoa, nome);
    
    // ✅ MOSTRAR LOADING
    if (typeof showLoading === 'function') {
        showLoading();
    }
    
    // ✅ PRIMEIRO: VALIDAR CLIENTE SEM SELECIONAR (V0603 + V0606)
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=validar_cliente_antes_selecao&cliente_id=${codPessoa}`
    })
    .then(response => {
        console.log('📡 Resposta validação recebida:', response.status, response.statusText);
        
        // ✅ VERIFICAR SE A RESPOSTA É VÁLIDA
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        // ✅ VERIFICAR SE É JSON VÁLIDO
        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            return response.text().then(text => {
                console.error('❌ Resposta não é JSON válido:', text);
                throw new Error('Resposta do servidor não é JSON válido');
            });
        }
        
        return response.json();
    })
    .then(data => {
        console.log('📊 Validação prévia:', data);
        
        if (typeof hideLoading === 'function') {
            hideLoading();
        }
        
        if (!data.success) {
            showAlert('Erro ao validar cliente: ' + data.message, 'error');
            return;
        }
        
        const validacao = data.validacao;
        
        // ✅ VERIFICAR TIPO DE VALIDAÇÃO E AGIR ADEQUADAMENTE
        if (validacao.status === 'bloqueado') {
            // 🚫 CLIENTE BLOQUEADO (negativado sem permissão) - NÃO PERMITIR SELEÇÃO
            showAlert('❌ ' + (validacao.mensagem || 'Cliente bloqueado para vendas'), 'error');
            return;
            
        } else if (validacao.status === 'aprovado_com_restricao') {
            // ⚠️ CLIENTE COM RESTRIÇÃO MAS USUÁRIO TEM PERMISSÃO - MOSTRAR ALERTA E PROSSEGUIR
            if (confirm(`⚠️ ATENÇÃO: ${validacao.mensagem}\n\nDeseja continuar mesmo assim?`)) {
                console.log('✅ Usuário confirmou seleção de cliente com restrição');
                executarSelecaoCliente(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao);
            } else {
                console.log('❌ Usuário cancelou seleção do cliente com restrição');
                showAlert('Seleção cancelada. Escolha outro cliente.', 'info');
            }
            
        } else if (validacao.requer_liberacao) {
            // 📝 CLIENTE COM INADIMPLÊNCIA - PERGUNTAR ANTES DE SELECIONAR
            const mensagem = validacao.mensagem || 'Cliente possui pendências financeiras.';
            
            if (confirm(`⚠️ ATENÇÃO: ${mensagem}\n\nDeseja continuar mesmo assim?`)) {
                console.log('✅ Usuário confirmou venda para cliente inadimplente');
                executarSelecaoCliente(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao);
            } else {
                console.log('❌ Usuário cancelou seleção do cliente inadimplente');
                showAlert('Seleção cancelada. Escolha outro cliente.', 'info');
            }
            
        } else {
            // ✅ CLIENTE SEM RESTRIÇÃO - SELECIONAR DIRETAMENTE
            console.log('✅ Cliente sem restrições - selecionando diretamente');
            executarSelecaoCliente(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao);
        }
    })
    .catch(error => {
        console.error('❌ ERRO na validação prévia:', error);
        
        if (typeof hideLoading === 'function') {
            hideLoading();
        }
        
        if (typeof showAlert === 'function') {
            showAlert('❌ Erro de conexão na validação: ' + error.message, 'error');
        }
    });
}

// ✅ FUNÇÃO AUXILIAR: Executar seleção após validação/confirmação
function executarSelecaoCliente(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao) {
    console.log('🎯 EXECUTANDO SELEÇÃO CONFIRMADA:', nome);
    
    if (typeof showLoading === 'function') {
        showLoading();
    }
    
    // ✅ AGORA SIM: SELECIONAR CLIENTE NO BACKEND (SEM VALIDAÇÃO NOVAMENTE)
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=selecionar_cliente&cliente_id=${codPessoa}`
    })
    .then(response => {
        console.log('📡 Resposta seleção recebida:', response.status, response.statusText);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            return response.text().then(text => {
                console.error('❌ Resposta não é JSON válido:', text);
                throw new Error('Resposta do servidor não é JSON válido');
            });
        }
        
        return response.json();
    })
    .then(data => {
        console.log('📊 Resultado seleção:', data);
        
        if (typeof hideLoading === 'function') {
            hideLoading();
        }
        
        if (data.success) {
            // ✅ SUCESSO NA SELEÇÃO
            console.log('✅ Cliente selecionado com sucesso:', data.cliente?.NOME || nome);
            
            // Mostrar dados do cliente na interface
            mostrarDadosCliente(nome, endereco, telefone, limiteCredito);
            
            // Fechar modal
            closeModal('seletorClienteModal');
            
            // Mostrar confirmação
            showAlert('✅ Cliente selecionado com sucesso!', 'success');
			
			            
// FORÇAR EXIBIÇÃO DA CONDIÇÃO DE PAGAMENTO
const condicaoPagamentoGroup = document.getElementById('condicaoPagamentoGroup');
if (condicaoPagamentoGroup) {
    condicaoPagamentoGroup.style.display = 'block';
    console.log('✅ Condição de pagamento exibida');
}

// ✅ CARREGAR CONDIÇÕES DE PAGAMENTO
if (codCondPadrao) {
    console.log('📋 Carregando condições com padrão:', codCondPadrao);
    carregarCondicoesPagamento(codCondPadrao);
} else {
    carregarCondicoesPagamento();
}
            
        } else {
            console.error('❌ ERRO do servidor:', data.message);
            showAlert('❌ Erro ao selecionar cliente: ' + (data.message || 'Erro desconhecido'), 'error');
        }
    })
    .catch(error => {
        console.error('❌ ERRO na seleção:', error);
        
        if (typeof hideLoading === 'function') {
            hideLoading();
        }
        
        if (typeof showAlert === 'function') {
            showAlert('❌ Erro de conexão na seleção: ' + error.message, 'error');
        }
    });
}

// ✅ FUNÇÃO PARA MARCAR CLIENTE COM RESTRIÇÃO (pode ser útil no futuro)
function marcarClienteComRestricao(validacaoV0603) {
    const campoCliente = document.getElementById('clientePedido');
    if (campoCliente) {
        campoCliente.style.borderColor = '#ff6b6b';
        campoCliente.style.borderWidth = '2px';
        campoCliente.title = `⚠️ ATENÇÃO: ${validacaoV0603.mensagem}`;
    }
    
    // Salvar dados da validação para uso posterior
    window.validacaoClienteAtual = validacaoV0603;
    console.log('✅ Cliente marcado com restrição V0603');
}

function mostrarDadosCliente(nome, endereco, telefone, limiteCredito) {
    console.log('🎯 Exibindo dados do cliente:', nome);
    
    // ✅ PREENCHER CAMPO PRINCIPAL PRIMEIRO
    const campoCliente = document.getElementById('clientePedido');
    if (campoCliente) {
        campoCliente.value = nome;
        campoCliente.style.borderColor = '#28a745';
        campoCliente.style.backgroundColor = '#d4edda';
        console.log('✅ Campo clientePedido preenchido com:', nome);
    }
    
    // Remover dados existentes
    const dadosExistentes = document.getElementById('dadosCliente');
    if (dadosExistentes) {
        dadosExistentes.remove();
    }
    
    // Criar novo elemento de dados apenas se o campo existir
    if (campoCliente) {
        const dadosCliente = document.createElement('div');
        dadosCliente.id = 'dadosCliente';
        dadosCliente.style.cssText = 'background: #d4edda; padding: 15px; border-radius: 8px; margin-top: 10px; border: 1px solid #c3e6cb;';
        dadosCliente.innerHTML = `
            <div style="font-size: 14px; color: #155724;">
                <div><strong>✅ Cliente selecionado:</strong> ${nome}</div>
                <div>End: ${endereco}</div>
                <div>Fone: ${telefone}</div>
                <div>Limite R$ ${parseFloat(limiteCredito).toLocaleString('pt-BR', {minimumFractionDigits: 2})}</div>
            </div>
        `;
        
        campoCliente.parentNode.appendChild(dadosCliente);
    }
}


function verificarClienteNaSessao() {
    fetch('teste_sessao2.php')
    .then(response => response.text())
    .then(html => {
        if (html.includes('Cliente não existe na sessão') || html.includes('Cliente estÃ¡ vazio na sessão')) {
            console.error('VERIFICAÇÃO FALHOU: Cliente não está¡ na sessão');
            if (typeof showAlert === 'function') {
                showAlert('âš ï¸ ATENÃ‡ÃƒO: Cliente não foi salvo na sessão. Tente selecionar novamente.', 'warning');
            }
        } else {
            console.log('✅ VERIFICAÃ‡ÃƒO OK: Cliente estÃ¡ na sessão');
        }
    })
    .catch(error => {
        console.log('Erro na verificaÃ§Ã£o (normal se teste_sessao2.php não existir):', error);
    });
}


        function removeOrderItem(index) {
            fetch('app.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=remover_item_pedido&item_index=${index}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert(data.message, 'error');
                }
            });
        }

function finalizarPedido() {
    // Validar se cliente foi selecionado
    const clientePedido = document.getElementById('clientePedido').value;
    if (!clientePedido) {
        showAlert('Selecione um cliente para o pedido', 'error');
        return;
    }
    
    // Validar se  condição de pagamento foi selecionada
    const condicaoPagamento = document.getElementById('condicaoPagamento').value;
    if (!condicaoPagamento) {
        showAlert('Selecione a condição de pagamento', 'error');
        return;
    }
    
    const observacoes = document.getElementById('observacoesPedido').value;
    
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=finalizar_pedido&observacoes=${encodeURIComponent(observacoes)}&condicao_pagamento=${condicaoPagamento}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
setTimeout(() => {
    // Ir para tela de pedidos SEM recarregar a página
    showScreen('pedidos');
    
    // Recarregar apenas a lista de pedidos
    if (typeof buscarPedidos === 'function') {
        buscarPedidos();
    }
    
    // Limpar cache
    paginaAtualPedidos = 1;
    
    console.log('✅ Navegado para tela de pedidos sem reload');
}, 1000); // ou 3000, manter o tempo original de cada função
        } else {
            showAlert(data.message, 'error');
        }
    });
}
        function filtrarPedidos() {
            const dataInicio = document.getElementById('dataInicio').value;
            const dataFim = document.getElementById('dataFim').value;
            // Implementar filtro real via AJAX
            console.log('Filtrando pedidos:', dataInicio, dataFim);
            showAlert('Filtros aplicados', 'success');
        }

// Função auxiliar para fechar modais - VERSÃO CORRIGIDA
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        // ✅ CORREÇÃO: Remover a propriedade display inline ao invés de definir como 'none'
        modal.style.removeProperty('display');
        console.log('Modal fechado:', modalId);
        
        // Remover backdrop se existir
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
}

// Função auxiliar para abrir modais - GARANTIR QUE SEMPRE FUNCIONE
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        // ✅ Garantir que não há propriedade display inline impedindo a exibição
        modal.style.removeProperty('display');
        modal.classList.add('show');
        console.log('Modal aberto:', modalId);
    }
}

        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.style.cssText = `
                position: fixed;
                top: 80px;
                left: 20px;
                right: 20px;
                z-index: 300;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                animation: slideDown 0.3s ease-out;
            `;
            
            const colors = {
                'success': { bg: '#d4edda', color: '#155724', border: '#c3e6cb' },
                'error': { bg: '#f8d7da', color: '#721c24', border: '#f5c6cb' },
                'info': { bg: '#d1ecf1', color: '#0c5460', border: '#bee5eb' }
            };
            
            const color = colors[type] || colors['info'];
            alertDiv.style.backgroundColor = color.bg;
            alertDiv.style.color = color.color;
            alertDiv.style.border = `1px solid ${color.border}`;
            alertDiv.textContent = message;
            
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 3000);
        }

        function logout() {
            if (confirm('Deseja realmente sair do sistema?')) {
                window.location.href = 'app.php?action=logout';
            }
        }

function buscarClientesSelector(pagina = 1) {
    const busca = document.getElementById('searchClienteSelector').value.trim();
    const tipoBusca = document.getElementById('tipoBuscaClienteSelector').value;
    
    showLoading();
    
    const params = new URLSearchParams({
        action: 'buscar_pessoas',
        busca: busca,
        tipo_busca: tipoBusca,
        pagina: pagina
    });
    
    fetch(`app.php?${params}`)
    .then(response => response.json())
    .then(data => {
		
		        console.log('🔍 DEBUG - Dados completos:', data);  // ← ADICIONAR ESTA LINHA
        console.log('🔍 DEBUG - Permissão V0606:', data.tem_permissao_v0606);  // ← E ESTA

		
        hideLoading();
        
        if (data.success) {
            const clientesList = document.getElementById('clientesSelectorList');
            const pagination = document.getElementById('clientesSelectorPagination');
            
            if (data.pessoas.length === 0) {
                clientesList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>Nenhum cliente encontrado</p>
                        <p style="font-size: 14px;">Tente ajustar os filtros de busca</p>
                    </div>
                `;
                pagination.style.display = 'none';
                return;
            }
            
            // Verificar se usuário tem permissão V0606 (virá do backend)
// Verificar se usuário tem permissão V0606 (virá do backend)
const temPermissaoV0606 = data.tem_permissao_v0606 || false;

console.log('🔍 DEBUG GERAL:');
console.log('tem_permissao_v0606 (resposta):', data.tem_permissao_v0606);
console.log('temPermissaoV0606 (variável):', temPermissaoV0606);

let html = '';
data.pessoas.forEach(pessoa => {
    const statusClass = pessoa.STATUS.toLowerCase().replace(' ', '-');
    const isNegativado = pessoa.NEGATIVADO === 'S';
    
    // 🔍 DEBUG POR CLIENTE
    console.log(`\n📋 Cliente: ${pessoa.NOME}`);
    console.log(`NEGATIVADO (valor bruto):`, pessoa.NEGATIVADO);
    console.log(`isNegativado (calculado):`, isNegativado);
    console.log(`Condição 1 - isNegativado && !temPermissaoV0606:`, isNegativado && !temPermissaoV0606);
                
                // Determinar qual botão mostrar baseado no status de negativado e permissão
                let botaoSelecao;
                if (isNegativado && !temPermissaoV0606) {
                    // Cliente negativado e usuário sem permissão - botão desabilitado
                    botaoSelecao = `
                        <button class="btn btn-danger" disabled title="Cliente negativado pela empresa - você não tem permissão para vender">
                            <i class="fas fa-times"></i> NEGATIVADO
                        </button>
                    `;
                } else if (isNegativado && temPermissaoV0606) {
                    // Cliente negativado mas usuário tem permissão - botão ativo com alerta
                    botaoSelecao = `
                        <button class="btn btn-warning" onclick="event.stopPropagation(); selecionarClienteNegativado('${pessoa.COD_PESSOA}', '${pessoa.NOME.replace(/'/g, "\\'")}', '${pessoa.ENDERECO.replace(/'/g, "\\'")}', '${pessoa.TELEFONE}', ${pessoa.LIMITE_CREDITO}, ${pessoa.COD_COND_PADRAO || 'null'})" title="Cliente negativado - você tem permissão para vender">
                            <i class="fas fa-exclamation-triangle"></i> SELECIONAR
                        </button>
                    `;
                } else {
                    // Cliente normal - botão padrão
                    botaoSelecao = `
                        <button class="btn btn-success" onclick="event.stopPropagation(); selecionarCliente('${pessoa.COD_PESSOA}', '${pessoa.NOME.replace(/'/g, "\\'")}', '${pessoa.ENDERECO.replace(/'/g, "\\'")}', '${pessoa.TELEFONE}', ${pessoa.LIMITE_CREDITO}, ${pessoa.COD_COND_PADRAO || 'null'})">
                            <i class="fas fa-check"></i> SELECIONAR
                        </button>
                    `;
                }
                
                html += `
                    <div class="card" style="--card-color: ${getStatusColor(pessoa.STATUS)}; cursor: pointer;" onclick="selecionarCliente('${pessoa.COD_PESSOA}', '${pessoa.NOME.replace(/'/g, "\\'")}', '${pessoa.ENDERECO.replace(/'/g, "\\'")}', '${pessoa.TELEFONE}', ${pessoa.LIMITE_CREDITO}, ${pessoa.COD_COND_PADRAO || 'null'})">
                        <div class="card-header">
                            <div class="card-title">${pessoa.NOME}</div>
                            <span class="status-badge status-${statusClass}">${pessoa.STATUS}</span>
                        </div>
                        <div style="color: #7f8c8d; font-size: 14px; margin-bottom: 5px;">
                            <strong>Fantasia:</strong> ${pessoa.FANTASIA || 'não informado'}
                        </div>
                        <div style="color: #7f8c8d; font-size: 14px; margin-bottom: 10px;">
                            ${pessoa.ENDERECO || 'Endereço não informado'}
                        </div>
                        <div style="display: flex; gap: 10px; font-size: 12px;">
                            <span><strong>Codigo:</strong> ${pessoa.COD_PESSOA}</span>
                            <span><strong>CNPJ/CPF:</strong> ${pessoa.CPF_CGC || 'N/I'}</span>
                        </div>
                        <div class="card-actions" style="margin-top: 15px; display: flex; gap: 10px;">
                            ${botaoSelecao}
                            <button class="btn btn-info" onclick="event.stopPropagation(); showClienteDetails('${pessoa.COD_PESSOA}')">
                                <i class="fas fa-eye"></i> Detalhes
                            </button>
                        </div>
                    </div>
                `;
            });
            
            clientesList.innerHTML = html;
            
            // Atualizar paginação
            paginaAtualClientesSelector = data.pagina_atual;
            
            document.getElementById('paginaInfoClientesSelector').textContent = `Página ${data.pagina_atual} de ${data.total_paginas} (${data.total_registros} clientes)`;
            document.getElementById('btnAnteriorClientesSelector').disabled = !data.tem_anterior;
            document.getElementById('btnProximoClientesSelector').disabled = !data.tem_proxima;
            
            pagination.style.display = data.total_registros > 0 ? 'flex' : 'none';
        } else {
            showAlert('Erro ao buscar clientes', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro:', error);
        showAlert('Erro de conexão', 'error');
    });
}

// Nova função para seleção de cliente negativado (com alerta)
function selecionarClienteNegativado(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao) {
    // Mostrar alerta primeiro
    if (confirm('⚠️ ATENÇÃO: Cliente Negativado pela Empresa.\n\nDeseja continuar mesmo assim?')) {
        // Se confirmou, prosseguir com seleção normal
        selecionarCliente(codPessoa, nome, endereco, telefone, limiteCredito, codCondPadrao);
    }
    // Se cancelou, não faz nada (modal permanece aberto)
}
        
       
        // FunÃ§Ã£o para carregar condiÃ§Ãµes de pagamento
function carregarCondicoesPagamento(condPadrao = null) {
    console.log('Carregando condiÃ§Ãµes de pagamento...', condPadrao);
    
    fetch('app.php?action=obter_condicoes_pagamento')
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Dados recebidos:', data);
        
        if (data.success) {
            const selectCondicao = document.getElementById('condicaoPagamento');
            selectCondicao.innerHTML = '<option value="">Selecione a condiÃƒÂ§ÃƒÂ£o de pagamento</option>';
            
            // Verificar se deve bloquear a alteraÃƒÂ§ÃƒÂ£o
            const bloqueiaForma = data.bloqueia_forma === 'S';
            
            if (data.condicoes && data.condicoes.length > 0) {
                data.condicoes.forEach(condicao => {
                    const selected = (condPadrao && condicao.COD_COND_PGTO == condPadrao) ? 'selected' : '';
					selectCondicao.innerHTML += `
						<option value="${condicao.COD_COND_PGTO}" ${selected}>
							${condicao.DESCRICAO} ${condicao.QTD_PARCS ? `(${condicao.QTD_PARCS}x)` : ''}
						</option>
					`;
                });
                
                console.log(`${data.condicoes.length} condiÃ§Ãµes carregadas`);
            } else {
                console.log('Nenhuma condição encontrada');
                selectCondicao.innerHTML += '<option value="">Nenhuma condição disponÃ­vel</option>';
            }
            
            // Controlar se o campo fica habilitado ou desabilitado
            if (bloqueiaForma && condPadrao) {
                selectCondicao.disabled = true;
                selectCondicao.style.backgroundColor = '#e9ecef';
                selectCondicao.title = 'Condição de pagamento bloqueada para alteração pela empresa';
                
                let infoDiv = document.getElementById('infoCondicaoBloqueada');
                if (!infoDiv) {
                    infoDiv = document.createElement('div');
                    infoDiv.id = 'infoCondicaoBloqueada';
                    infoDiv.style.cssText = 'font-size: 12px; color: #e74c3c; margin-top: 5px;';
                    infoDiv.innerHTML = '<i class="fas fa-lock"></i> Condição de pagamento bloqueada para alteração';
                    selectCondicao.parentNode.appendChild(infoDiv);
                }
            } else {
                selectCondicao.disabled = false;
                selectCondicao.style.backgroundColor = '';
                selectCondicao.title = '';
                
                const infoDiv = document.getElementById('infoCondicaoBloqueada');
                if (infoDiv) {
                    infoDiv.remove();
                }
                
                if (!condPadrao) {
                    selectCondicao.value = '';
                }
            }
        } else {
            console.error('Erro na resposta do servidor:', data.message);
            showAlert('Erro ao carregar condiÃ§Ãµes de pagamento: ' + (data.message || 'Erro desconhecido'), 'error');
        }
    })
    .catch(error => {
        console.error('Erro ao carregar condiÃ§Ãµes:', error);
        showAlert('Erro de conexão ao carregar condiÃ§Ãµes de pagamento', 'error');
    });
}     
        // FunÃ§Ãµes para seleÃ§Ã£o de quantidade
function selecionarProdutoQuantidade(nome, preco, codigo, id, pesoMedio, precoMinimo) {
    produtoSelecionado = {
        id: id,
        nome: nome,
        preco: preco,
        codigo: codigo,
        pesoMedio: parseFloat(pesoMedio) || 1,
        precoMinimo: parseFloat(precoMinimo) || 0,
        precoOriginal: preco
    };
            
            // Preencher modal
    document.getElementById('produtoQuantidadeInfo').innerHTML = `
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="font-size: 16px; font-weight: bold; color: #2c3e50;">${nome}</div>
            <div style="font-size: 14px; color: #e74c3c; font-weight: bold;">Preço: R$ ${preco.toFixed(2)}</div>
            <div style="font-size: 12px; color: #7f8c8d;">Código: ${codigo}</div>
        </div>
    `;
            
            document.getElementById('quantidadeProduto').value = 1;
            document.getElementById('pmProduto').value = (pesoMedio || 1).toFixed(3);
            document.getElementById('precoProduto').value = preco.toFixed(2);
            document.getElementById('descontoProduto').value = 0;
            
            calcularTotal();
            
            document.getElementById('quantidadeModal').classList.add('show');
        }
        
        function alterarQuantidade(incremento) {
            const quantidadeInput = document.getElementById('quantidadeProduto');
            let quantidade = parseInt(quantidadeInput.value) + incremento;
            if (quantidade < 1) quantidade = 1;
            quantidadeInput.value = quantidade;
            calcularTotal();
        }
        
function calcularTotal() {
    const quantidade = parseFloat(document.getElementById('quantidadeProduto').value) || 1;
    const pm = parseFloat(document.getElementById('pmProduto').value) || 1;
    const preco = parseFloat(document.getElementById('precoProduto').value) || 0;
    const descontoPercentual = parseFloat(document.getElementById('descontoProduto').value) || 0;
    const precoOriginal = produtoSelecionado ? produtoSelecionado.precoOriginal : preco;
    const precoMinimo = produtoSelecionado ? produtoSelecionado.precoMinimo : 0;
    
    // Calcular preço com desconto percentual
    const precoComDesconto = preco * (1 - descontoPercentual / 100);
    const total = quantidade * pm * precoComDesconto;
    
    // Atualizar campo de preço para mostrar o valor com desconto
    document.getElementById('precoProduto').value = precoComDesconto.toFixed(2);
    
    // Verificar preço mínimo se existir
    if (produtoSelecionado && produtoSelecionado.precoMinimo > 0 && precoComDesconto < produtoSelecionado.precoMinimo) {
        // Mostrar alerta e ajustar para preço mínimo
        setTimeout(() => {
            alert(`Preço de venda está menor que o mínimo permitido (R$ ${produtoSelecionado.precoMinimo.toFixed(2)}). Ajustando para o preço mínimo.`);
            document.getElementById('precoProduto').value = produtoSelecionado.precoMinimo.toFixed(2);
            
            // Recalcular desconto baseado no preço mínimo
            const novoDesconto = ((preco - produtoSelecionado.precoMinimo) / preco) * 100;
            document.getElementById('descontoProduto').value = Math.max(0, novoDesconto).toFixed(2);
            
            // Recalcular total
            const totalAjustado = quantidade * pm * produtoSelecionado.precoMinimo;
            document.getElementById('totalProduto').textContent = 
                'R$ ' + totalAjustado.toLocaleString('pt-BR', {minimumFractionDigits: 2});
        }, 100);
    } else {
        document.getElementById('totalProduto').textContent = 
            'R$ ' + total.toLocaleString('pt-BR', {minimumFractionDigits: 2});
    }
    
    // FEEDBACK VISUAL CONSOLIDADO
    // Buscar limite do usuário (usar valor cacheado se disponível)
    if (limiteDescontoUsuario === null) {
        obterLimiteDescontoUsuario(); // Buscar em background
    }
    
    const limite = limiteDescontoUsuario || 20; // Fallback temporário até buscar o real
    
    // Verificar preço mínimo PRIMEIRO (prioridade mais alta)
    if (precoMinimo > 0 && precoComDesconto < precoMinimo) {
        // VERMELHO FORTE - Preço abaixo do mínimo (BLOQUEIO)
        document.getElementById('descontoProduto').style.borderColor = '#dc3545';
        document.getElementById('descontoProduto').style.backgroundColor = '#f8d7da';
        document.getElementById('totalProduto').style.color = '#dc3545';
    } else if (descontoPercentual > limite) {
        // AMARELO - Desconto acima do limite do usuário (LIBERAÇÃO)
        document.getElementById('descontoProduto').style.borderColor = '#ffc107';
        document.getElementById('descontoProduto').style.backgroundColor = '#fff3cd';
        document.getElementById('totalProduto').style.color = '#856404';
    } else if (descontoPercentual > 0) {
        // VERDE - Desconto dentro do limite
        document.getElementById('descontoProduto').style.borderColor = '#28a745';
        document.getElementById('descontoProduto').style.backgroundColor = '#d4edda';
        document.getElementById('totalProduto').style.color = '#155724';
    } else {
        // SEM COR - Sem desconto
        document.getElementById('descontoProduto').style.borderColor = '';
        document.getElementById('descontoProduto').style.backgroundColor = '';
        document.getElementById('totalProduto').style.color = '';
    }
}

// Variável global para armazenar o limite do usuário
let limiteDescontoUsuario = null;

// Função para buscar limite do usuário
async function obterLimiteDescontoUsuario() {
    if (limiteDescontoUsuario !== null) {
        return limiteDescontoUsuario; // Já foi buscado
    }
    
    try {
        const response = await fetch('app.php?action=obter_limite_desconto');
        const data = await response.json();
        
        if (data.success) {
            limiteDescontoUsuario = data.limite_desconto || 0;
            console.log('Limite de desconto do usuário:', limiteDescontoUsuario);
            return limiteDescontoUsuario;
        }
    } catch (error) {
        console.error('Erro ao buscar limite de desconto:', error);
        limiteDescontoUsuario = 0; // Fallback seguro
    }
    
    return limiteDescontoUsuario;
}

// Função de validação atualizada
async function validarDescontoAntesSalvar() {
    const descontoPercentual = parseFloat(document.getElementById('descontoProduto').value) || 0;
    const precoOriginal = produtoSelecionado ? produtoSelecionado.precoOriginal : 0;
    const precoMinimo = produtoSelecionado ? produtoSelecionado.precoMinimo : 0;
    
    // Calcular preço final
    const precoFinal = precoOriginal * (1 - descontoPercentual / 100);
    
    console.log('Validação:', {
        precoOriginal, 
        descontoPercentual, 
        precoFinal, 
        precoMinimo
    });
    
    // VALIDAÇÃO 1: Preço abaixo do mínimo = BLOQUEAR COMPLETAMENTE
    if (precoMinimo > 0 && precoFinal < precoMinimo) {
        alert(`BLOQUEADO: Preço final R$ ${precoFinal.toFixed(2)} está abaixo do mínimo permitido (R$ ${precoMinimo.toFixed(2)}).\n\nAjuste o desconto para um valor menor.`);
        
        document.getElementById('descontoProduto').style.borderColor = '#dc3545';
        document.getElementById('descontoProduto').style.backgroundColor = '#f8d7da';
        document.getElementById('descontoProduto').focus();
        
        return false;
    }
    
    // VALIDAÇÃO 2: Buscar limite real do usuário
    const limiteUsuario = await obterLimiteDescontoUsuario();
    
    if (descontoPercentual > limiteUsuario) {
        const mensagem = `ATENÇÃO: Desconto de ${descontoPercentual}% superior ao limite permitido de ${limiteUsuario}%.\n\nPreço final: R$ ${precoFinal.toFixed(2)} (mínimo: R$ ${precoMinimo.toFixed(2)})\n\nDeseja continuar mesmo assim?`;
        
        if (confirm(mensagem)) {
            if (produtoSelecionado) {
                produtoSelecionado.requer_liberacao_v0406 = true;
                produtoSelecionado.motivo_liberacao = `Desconto ${descontoPercentual}% superior ao limite ${limiteUsuario}%`;
                produtoSelecionado.desconto_aplicado = descontoPercentual;
            }
            return true;
        } else {
            return false;
        }
    }
    
    return true;
}
		
// FunÃ§Ã£o para atualizar a lista de itens do pedido
function atualizarItensPedido() {
    // Fazer requisiÃ§Ã£o AJAX para atualizar apenas os itens
    fetch('app.php?action=obter_pedido_atual')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.pedido) {
            const itensPedidoDiv = document.getElementById('itensPedido');
            
            if (data.pedido.itens && data.pedido.itens.length > 0) {
                // Calcular totais
                let subtotal = 0;
                let totalDesconto = 0;
                
                // Header com botÃ£o adicionar produto
                let html = '<div class="cart-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">';
                html += '<span style="font-weight: bold;">Itens no Pedido (' + data.pedido.itens.length + ')</span>';
                html += '<button class="btn btn-primary" onclick="showScreen(\'catalogoProdutos\')" style="padding: 5px 10px; font-size: 12px;">';
                html += '<i class="fas fa-plus"></i> Adicionar Produto</button></div>';
                
                // Lista de itens
                data.pedido.itens.forEach((item, index) => {
                    const valorTotal = item.valor_total || (item.quantidade * (item.pm || 1) * item.preco_unitario - (item.desconto || 0));
                    subtotal += valorTotal;
                    totalDesconto += (item.desconto || 0);
                    
                    html += `
                        <div class="cart-item">
                            <div class="cart-item-image">${item.emoji || 'ðŸ“¦'}</div>
                            <div class="cart-item-info">
                                <div class="cart-item-name">${item.nome}</div>
                                <div class="cart-item-details" style="font-size: 11px; color: #7f8c8d; margin: 2px 0;">
                                    Qtd: ${item.quantidade} | PM: ${(item.pm || 1).toFixed(3)} | R$: ${item.preco_unitario.toFixed(2).replace('.', ',')}
                                    ${(item.desconto || 0) > 0 ? ` | Desc: R$ ${item.desconto.toFixed(2).replace('.', ',')}` : ''}
                                </div>
                            </div>
                            <div class="cart-item-price">R$ ${valorTotal.toFixed(2).replace('.', ',')}</div>
                            <div class="cart-item-actions">
                                <button class="btn-icon" onclick="editarItemPedido(${index})" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-danger" onclick="removerItemPedido(${index})" title="Remover">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                // SeÃ§Ã£o de totais e botÃµes
                html += `
                    <div class="total-section" style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-top: 20px;">
                        <div class="total-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e9ecef;">
                            <span>Subtotal:</span>
                            <span>R$ ${subtotal.toFixed(2).replace('.', ',')}</span>
                        </div>
                        <div class="total-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e9ecef;">
                            <span>Desconto:</span>
                            <span>R$ ${totalDesconto.toFixed(2).replace('.', ',')}</span>
                        </div>
                        <div class="total-row total-final" style="display: flex; justify-content: space-between; padding: 12px 0; font-weight: bold; font-size: 18px; color: #2c3e50;">
                            <span>Total:</span>
                            <span>R$ ${subtotal.toFixed(2).replace('.', ',')}</span>
                        </div>
                        
<button class="btn btn-success" onclick="salvarPedido()" style="width: 100%; margin-top: 15px; padding: 15px;">
    <i class="fas fa-save"></i> Salvar Pedido
</button>
                    </div>
                `;
                
                itensPedidoDiv.innerHTML = html;
            } else {
                // Estado vazio
                itensPedidoDiv.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-shopping-basket"></i>
                        <p>Nenhum item adicionado</p>
                        <button class="btn" onclick="showScreen('catalogoProdutos')" style="margin-top: 10px;">
                            <i class="fas fa-plus"></i> Adicionar Produtos
                        </button>
                    </div>
                `;
            }
        }
    })
    .catch(error => {
        console.error('Erro ao atualizar itens:', error);
    });
}

// FunÃ§Ã£o para editar item do pedido
function editarItemPedido(index) {
    // Buscar dados do item atual
    fetch('app.php?action=obter_pedido_atual')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.pedido.itens[index]) {
            const item = data.pedido.itens[index];
            
            // Criar modal de ediÃ§Ã£o
            const modalHtml = `
                <div id="editarItemModal" class="modal show">
                    <div class="modal-content" style="max-width: 400px;">
                        <div class="modal-header">
                            <h3 class="modal-title">Editar Item</h3>
                            <button class="close-btn" onclick="closeModal('editarItemModal')">&times;</button>
                        </div>
                        
                        <div style="text-align: center; margin-bottom: 20px;">
                            <div style="font-size: 16px; font-weight: bold; color: #2c3e50;">${item.nome}</div>
                            <div style="font-size: 12px; color: #7f8c8d;">Codigo: ${item.codigo}</div>
                        </div>
                        
                        <div style="text-align: center; margin: 20px 0;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 15px;">
                                <button class="quantity-btn" onclick="alterarQuantidadeEdicao(-1)" style="background: #e74c3c;">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <div>
                                    <label style="font-size: 12px; color: #7f8c8d;">Quantidade</label>
                                    <input type="number" id="quantidadeEdicao" value="${item.quantidade}" min="1" step="1" 
                                           style="width: 80px; text-align: center; font-size: 18px; font-weight: bold; border: 2px solid #3498db; border-radius: 8px; padding: 8px;"
                                           onchange="calcularTotalEdicao()">
                                </div>
                                <button class="quantity-btn" onclick="alterarQuantidadeEdicao(1)" style="background: #27ae60;">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div>
                                    <label style="font-size: 12px; color: #7f8c8d;">PM</label>
                                    <input type="number" id="pmEdicao" value="${item.pm}" step="0.001" min="0" 
                                           style="width: 100%; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"
                                           onchange="calcularTotalEdicao()">
                                </div>
                                <div>
                                    <label style="font-size: 12px; color: #7f8c8d;">R$</label>
                                    <input type="number" id="precoEdicao" value="${item.preco_unitario}" step="0.01" min="0" 
                                           style="width: 100%; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"
                                           onchange="calcularTotalEdicao()">
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 15px;">
                                <label style="font-size: 12px; color: #7f8c8d;">R$ Desc.</label>
                                <input type="number" id="descontoEdicao" value="${item.desconto}" step="0.01" min="0" 
                                       style="width: 100%; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"
                                       onchange="calcularTotalEdicao()">
                            </div>
                        </div>
                        
                        <div style="background: #3498db; color: white; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
                            <div style="font-size: 12px; margin-bottom: 5px;">R$ Total</div>
                            <div id="totalEdicao" style="font-size: 24px; font-weight: bold;">R$ ${item.valor_total.toFixed(2).replace('.', ',')}</div>
                        </div>
                        
                        <button class="btn btn-success" style="width: 100%; padding: 15px;" onclick="salvarEdicaoItem(${index})">
                            <i class="fas fa-check"></i> SALVAR ALTERAÃ‡Ã•ES
                        </button>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        showAlert('Erro ao carregar item para ediÃ§Ã£o', 'error');
    });
}

// FunÃ§Ãµes auxiliares para ediÃ§Ã£o
function alterarQuantidadeEdicao(incremento) {
    const quantidadeInput = document.getElementById('quantidadeEdicao');
    let quantidade = parseInt(quantidadeInput.value) + incremento;
    if (quantidade < 1) quantidade = 1;
    quantidadeInput.value = quantidade;
    calcularTotalEdicao();
}

function calcularTotalEdicao() {
    const quantidade = parseFloat(document.getElementById('quantidadeEdicao').value) || 1;
    const pm = parseFloat(document.getElementById('pmEdicao').value) || 1;
    const preco = parseFloat(document.getElementById('precoEdicao').value) || 0;
    const desconto = parseFloat(document.getElementById('descontoEdicao').value) || 0;
    
    const total = (quantidade * pm * preco) - desconto;
    
    document.getElementById('totalEdicao').textContent = 
        'R$ ' + total.toLocaleString('pt-BR', {minimumFractionDigits: 2});
}

function salvarEdicaoItem(index) {
    const quantidade = parseFloat(document.getElementById('quantidadeEdicao').value) || 1;
    const pm = parseFloat(document.getElementById('pmEdicao').value) || 1;
    const preco = parseFloat(document.getElementById('precoEdicao').value) || 0;
    const desconto = parseFloat(document.getElementById('descontoEdicao').value) || 0;
    
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=editar_item_pedido&item_index=${index}&quantidade=${quantidade}&pm=${pm}&preco=${preco}&desconto=${desconto}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('editarItemModal');
            showAlert('Item atualizado com sucesso!', 'success');
            atualizarItensPedido();
        } else {
            showAlert(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        showAlert('Erro ao salvar alteraÃ§Ãµes', 'error');
    });
}

// FunÃ§Ã£o para remover item do pedido
function removerItemPedido(index) {
    if (confirm('Deseja realmente remover este item do pedido?')) {
        fetch('app.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remover_item_pedido_direto&item_index=${index}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Item removido do pedido!', 'success');
                atualizarItensPedido();
            } else {
                showAlert(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            showAlert('Erro ao remover item', 'error');
        });
    }
}

function testarSessaoCliente() {
    console.log('=== TESTE SESSÃƒO CLIENTE ===');
    
    fetch('app.php?action=verificar_sessao_debug')
    .then(response => response.json())
    .then(data => {
        console.log('Estado da sessão:', data);
        
        if (data.debug.tem_cliente) {
            console.log('✅ Cliente ENCONTRADO na sessão');
            showAlert('✅ Cliente estÃ¡ salvo na sessão: ' + JSON.stringify(data.pedido.cliente), 'success');
        } else {
            console.log('❌ Cliente NÃƒO ENCONTRADO na sessão');
            showAlert('❌ Cliente não estÃ¡ na sessão. Reselecione o cliente.', 'error');
        }
    })
    .catch(error => {
        console.error('Erro ao verificar sessão:', error);
    });
}


function salvarPedido() {
    console.log('=== INICIANDO SALVAMENTO PEDIDO ===');
    
    // ✅ VERIFICAR CLIENTE NO CAMPO
    const clientePedido = document.getElementById('clientePedido').value;
    console.log('Cliente no campo:', clientePedido);
    
    if (!clientePedido) {
        showAlert('❌ Selecione um cliente para o pedido', 'error');
        return;
    }
    
    // ✅ VERIFICAR ITENS VISÃVEIS
    const itensVisiveis = document.querySelectorAll('.cart-item').length;
    console.log('Itens v na tela:', itensVisiveis);
    
    if (!itensVisiveis) {
        showAlert('❌ Adicione pelo menos um produto ao pedido', 'error');
        return;
    }
    
    // ✅ VERIFICAR CONDIÃ‡ÃƒO DE PAGAMENTO
    const condicaoPagamento = document.getElementById('condicaoPagamento').value;
    if (!condicaoPagamento) {
        showAlert('❌ Selecione a condição de pagamento', 'error');
        return;
    }
    
    // ✅ VERIFICAÃ‡ÃƒO CRÃTICA: CLIENTE ESTÃ NA SESSÃƒO?
    showAlert('🔍 Verificando se o cliente está salvo na sessão...', 'info');
    
    fetch('app.php?action=obter_pedido_atual')
    .then(response => response.json())
    .then(sessionData => {
        console.log('Estado atual da sessão para salvamento:', sessionData);
        
        // ✅ VALIDAÃ‡Ã•ES CRÃTICAS
        if (!sessionData.pedido.cliente || sessionData.pedido.cliente === "") {
            showAlert('❌ ERRO CRÍTICO: Cliente não está¡ salvo na sessão!\n\nðŸ”„ SOLUÇÃO: Reselecione o cliente clicando nele novamente.', 'error');
            
            // ✅ DESTACAR O CAMPO PROBLEMA
            document.getElementById('clientePedido').style.borderColor = '#dc3545';
            document.getElementById('clientePedido').style.backgroundColor = '#f8d7da';
            
            return;
        }
        
        if (!sessionData.pedido.itens || sessionData.pedido.itens.length === 0) {
            showAlert('❌ ERRO: não há¡ itens na sessão. Adicione produtos novamente.', 'error');
            return;
        }
        
        // ✅ SE CHEGOU ATÃ‰ AQUI, TUDO OK - PROSSEGUIR
        console.log('Todas as validações passaram. Iniciando salvamento...');
        procederComSalvamento();
    })
    .catch(error => {
        console.error('Erro ao verificar sessão antes do salvamento:', error);
        
        // ✅ EM CASO DE ERRO, MOSTRAR AVISO E TENTAR SALVAR MESMO ASSIM
        if (confirm('âš ï¸ não foi possÃ­vel verificar a sessão.\n\nâ“ Deseja tentar salvar mesmo assim?')) {
            procederComSalvamento();
        }
    });
}
		
// ✅ EXTRAIR LÃ“GICA DE SALVAMENTO PARA FUNÃ‡ÃƒO SEPARADA
function procederSalvamento() {
    const condicaoPagamento = document.getElementById('condicaoPagamento').value;
    if (!condicaoPagamento) {
        showAlert('Selecione a condição de pagamento', 'error');
        return;
    }
    
    if (!confirm('Deseja salvar o pedido?')) {
        return;
    }
    
    showLoading();
    
    const observacoes = document.getElementById('observacoesPedido').value;
    
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=salvar_pedido&observacoes=${encodeURIComponent(observacoes)}&condicao_pagamento=${condicaoPagamento}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        console.log('Resposta do salvamento:', data);
        
        if (data.success) {
            showAlert(`✅ Pedido salvo com sucesso!\nNúmero: ${data.nr_pedido || 'N/A'}\nTotal: R$ ${data.total_pedido ? data.total_pedido.toFixed(2).replace('.', ',') : '0,00'}`, 'success');
            
setTimeout(() => {
    // Ir para tela de pedidos SEM recarregar a página
    showScreen('pedidos');
    
    // Recarregar apenas a lista de pedidos
    if (typeof buscarPedidos === 'function') {
        buscarPedidos();
    }
    
    // Limpar cache
    paginaAtualPedidos = 1;
    
    console.log('✅ Navegado para tela de pedidos sem reload');
}, 1000); // ou 3000, manter o tempo original de cada função
        } else {
            showAlert('❌ Erro ao salvar pedido:\n' + (data.message || 'Erro desconhecido'), 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro ao salvar pedido:', error);
        showAlert('❌ Erro de conexão ao salvar pedido', 'error');
    });
}

		function procederComSalvamento() {
    const condicaoPagamento = document.getElementById('condicaoPagamento').value;
    const observacoes = document.getElementById('observacoesPedido').value;
    
    if (!confirm('Confirma o salvamento do pedido?')) {
        return;
    }
    
    showLoading();
    console.log('Enviando pedido para salvamento...');
    
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=salvar_pedido&observacoes=${encodeURIComponent(observacoes)}&condicao_pagamento=${condicaoPagamento}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        console.log('Resposta do salvamento:', data);
        
        if (data.success) {
            showAlert(`PEDIDO SALVO COM SUCESSO!\n\n📋 Número: ${data.nr_pedido || 'N/A'}\n💰 Total: R$ ${data.total_pedido ? data.total_pedido.toFixed(2).replace('.', ',') : '0,00'}`, 'success');
            
setTimeout(() => {
    // Ir para tela de pedidos SEM recarregar a página
    showScreen('pedidos');
    
    // Recarregar apenas a lista de pedidos
    if (typeof buscarPedidos === 'function') {
        buscarPedidos();
    }
    
    // Limpar cache
    paginaAtualPedidos = 1;
    
    console.log('✅ Navegado para tela de pedidos sem reload');
}, 1000); // ou 3000, manter o tempo original de cada função
        } else {
            console.error('Erro no salvamento:', data);
            showAlert('❌ ERRO AO SALVAR PEDIDO:\n\n' + (data.message || 'Erro desconhecido'), 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Erro na requisiÃ§Ã£o de salvamento:', error);
        showAlert('❌ Erro de conexão ao salvar pedido', 'error');
    });
}



function testarSistemaCliente() {
    console.log('=== TESTE COMPLETO DO SISTEMA ===');
    
    // 1. Verificar estado atual
    fetch('app.php?action=obter_pedido_atual')
    .then(response => response.json())
    .then(data => {
        console.log('1. Estado atual:', data);
        
        const temCliente = data.pedido.cliente && data.pedido.cliente !== "";
        const temItens = data.pedido.itens && data.pedido.itens.length > 0;
        
        console.log('2. Tem cliente na sessão:', temCliente);
        console.log('3. Tem itens na sessão:', temItens, data.pedido.itens?.length || 0);
        
        if (temCliente) {
            alert('✅ SISTEMA OK: Cliente estÃ¡ na sessão');
        } else {
            alert('❌ PROBLEMA: Cliente NÃƒO estÃ¡ na sessão');
        }
    });
}


        
function adicionarProdutoCarrinho() {
	
	    if (!validarDescontoAntesSalvar()) {
        return; // Não fecha modal, usuário pode ajustar
    }	
	
    const quantidade = parseFloat(document.getElementById('quantidadeProduto').value) || 1;
    const pm = parseFloat(document.getElementById('pmProduto').value) || 1;
    const preco = parseFloat(document.getElementById('precoProduto').value) || 0;
    const descontoPercentual = parseFloat(document.getElementById('descontoProduto').value) || 0;
    const precoComDesconto = preco * (1 - descontoPercentual / 100);
    

	
    if (!produtoSelecionado) {
        showAlert('Erro: produto não selecionado', 'error');
        return;
    }
    
    fetch('app.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=adicionar_item_pedido_direto&produto_id=${produtoSelecionado.id}&quantidade=${quantidade}&pm=${pm}&preco=${precoComDesconto}&desconto_percentual=${descontoPercentual}&preco_original=${preco}&preco_minimo=${produtoSelecionado.precoMinimo || 0}`
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers.get('content-type'));
        
        // Verificar se é realmente JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.error('Resposta não é JSON:', text.substring(0, 500));
                throw new Error('Servidor retornou HTML em vez de JSON. Verifique erros PHP.');
            });
        }
        
        return response.json();
    })
    .then(data => {
        if (data.success) {
            closeModal('quantidadeModal');
            showAlert('Produto adicionado ao pedido!', 'success');
            showScreen('novoPedido');
            setTimeout(() => {
                atualizarItensPedido();
            }, 500);
        } else {
            showAlert(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        showAlert('Erro ao adicionar produto: ' + error.message, 'error');
    });
}


        // InicializaÃ§Ã£o
        document.addEventListener('DOMContentLoaded', function() {
            updateHeader('dashboard');
            updateCartCount();
            
            // Event listeners para busca automÃ¡tica ao pressionar Enter
            const searchPessoas = document.getElementById('searchPessoas');
            if (searchPessoas) {
                searchPessoas.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        buscarPessoas();
                    }
                });
            }
            
            const searchProdutos = document.getElementById('searchProdutos');
            if (searchProdutos) {
                searchProdutos.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        buscarProdutos();
                    }
                });
            }
            
            const searchCatalogo = document.getElementById('searchCatalogo');
            if (searchCatalogo) {
                searchCatalogo.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        buscarCatalogo();
                    }
                });
            }

const searchClienteSelector = document.getElementById('searchClienteSelector');
            if (searchClienteSelector) {
                searchClienteSelector.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        buscarClientesSelector();
                    }
                });
            }
            
            // Carregar condiÃ§Ãµes de pagamento na inicializaÃ§Ã£o se jÃ¡ houver cliente
            const clientePedido = document.getElementById('clientePedido');
            if (clientePedido && clientePedido.value) {
                carregarCondicoesPagamento();
            }


            
            // Fechar modais ao clicar fora
            window.onclick = function(event) {
                if (event.target.classList.contains('modal')) {
                    event.target.classList.remove('show');
                }
            }
        });

        // CSS adicional para animaÃ§Ãµes
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideDown {
                from {
                    transform: translateY(-100%);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
		
		
// Função para carregar pendências do cliente
function carregarPendenciasCliente(codPessoa) {
    console.log('Carregando pendências para pessoa:', codPessoa);
    
    fetch(`app.php?action=buscar_pendencias&cod_pessoa=${codPessoa}`)
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Dados recebidos:', data);
        
        const container = document.getElementById(`pendenciasCliente_${codPessoa}`);
        if (!container) {
            console.error('Container não encontrado:', `pendenciasCliente_${codPessoa}`);
            return;
        }
        
        if (data.success && data.pendencias && data.pendencias.length > 0) {
            let html = `
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px;">
                    <div style="font-weight: bold; color: #856404; margin-bottom: 10px;">
                        <i class="fas fa-exclamation-triangle"></i> ${data.count} Pendência(s) Encontrada(s) - Total: R$ ${data.total_pendencias}
                    </div>
                    <div style="max-height: 200px; overflow-y: auto;">
                        <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8f9fa;">
                                    <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Tipo</th>
                                    <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Documento</th>
                                    <th style="padding: 8px; text-align: center; border: 1px solid #ddd;">Vencimento</th>
                                    <th style="padding: 8px; text-align: right; border: 1px solid #ddd;">Saldo Atual</th>
                                </tr>
                            </thead>
                            <tbody>
            `;
            
            data.pendencias.forEach(pendencia => {
                const tipo = pendencia.TIPO === 'D' ? 'Dpl' : 'Chq';
                const cor = pendencia.TIPO === 'D' ? '#e74c3c' : '#f39c12';
                
                html += `
                    <tr>
                        <td style="padding: 6px; border: 1px solid #ddd;">
                            <span style="background: ${cor}; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px;">
                                ${tipo}
                            </span>
                        </td>
                        <td style="padding: 6px; border: 1px solid #ddd;">${pendencia.DOCUMENTO}</td>
                        <td style="padding: 6px; border: 1px solid #ddd; text-align: center;">${pendencia.VENCIMENTO_FORMATADO}</td>
                        <td style="padding: 6px; border: 1px solid #ddd; text-align: right; color: #e74c3c; font-weight: bold;">
                            R$ ${pendencia.SALDO_FORMATADO}
                        </td>
                    </tr>
                `;
            });
            
            html += `
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
            
            container.innerHTML = html;
        } else {
            container.innerHTML = `
                <div style="background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; text-align: center;">
                    <div style="color: #155724;">
                        <i class="fas fa-check-circle"></i> Nenhuma pendência encontrada
                    </div>
                    <div style="font-size: 12px; color: #155724; margin-top: 5px;">
                        Cliente em dia com os pagamentos
                    </div>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Erro ao carregar pendências:', error);
        const container = document.getElementById(`pendenciasCliente_${codPessoa}`);
        if (container) {
            container.innerHTML = `
                <div style="background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 8px; padding: 15px; text-align: center;">
                    <div style="color: #721c24;">
                        <i class="fas fa-exclamation-triangle"></i> Erro ao carregar pendências
                    </div>
                    <div style="font-size: 12px; color: #721c24; margin-top: 5px;">
                        ${error.message}
                    </div>
                </div>
            `;
        }
    });
}


// Função para abrir modal de cadastro
function abrirCadastroCliente() {
    document.getElementById('cadastroClienteModal').classList.add('show');
    limparFormularioCliente();
}

/**
 * Versão alternativa mais robusta para limpar formulário
 * Use esta se a anterior não funcionar perfeitamente
 */
function limparFormularioCliente() {
    console.log('=== LIMPANDO FORMULÁRIO (VERSÃO ROBUSTA) ===');
    
    try {
        // Método 1: Resetar o formulário inteiro
        const form = document.getElementById('formCadastroCliente');
        if (form && form.reset) {
            form.reset();
            console.log('Formulário resetado via form.reset()');
        }
        
        // Método 2: Forçar limpeza individual (garantia extra)
        const todosInputs = document.querySelectorAll('#cadastroClienteModal input, #cadastroClienteModal textarea, #cadastroClienteModal select');
        
        todosInputs.forEach((elemento, index) => {
            try {
                if (elemento.type === 'checkbox' || elemento.type === 'radio') {
                    elemento.checked = false;
                } else if (elemento.tagName === 'SELECT') {
                    elemento.selectedIndex = 0;
                } else {
                    elemento.value = '';
                }
                
                // Disparar evento change para atualizar interface
                const evento = new Event('change', { bubbles: true });
                elemento.dispatchEvent(evento);
                
            } catch (e) {
                console.log('Erro ao limpar elemento:', elemento, e);
            }
        });
        
        // Método 3: Limpeza específica por seletores
        const seletoresParaLimpar = [
            'input[name="cnpj_cpf"]',
            'input[name="nome"]',
            'input[name="fantasia"]',
            'input[name="inscricao_estadual"]',
            'input[name="email"]',
            'input[name="observacao"]',
            'input[name="cep"]',
            'input[name="endereco"]',
            'input[name="numero"]',
            'input[name="complemento"]',
            'input[name="bairro"]',
            'input[name="cidade"]',
            'input[name="telefone"]',
            'input[name="celular"]',
            '#estadoCliente'
        ];
        
        seletoresParaLimpar.forEach(seletor => {
            const elementos = document.querySelectorAll('#cadastroClienteModal ' + seletor);
            elementos.forEach(el => {
                if (el.tagName === 'SELECT') {
                    el.selectedIndex = 0;
                } else {
                    el.value = '';
                }
            });
        });
        
        // Limpar elementos de status/validação
        const statusDocumento = document.getElementById('statusDocumento');
        if (statusDocumento) {
            statusDocumento.textContent = '';
            statusDocumento.style.color = '';
        }
        
        // Ocultar botão buscar CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) {
            btnBuscarCNPJ.style.display = 'none';
        }
        
        // Resetar labels
        const labelRgInscricao = document.getElementById('labelRgInscricao');
        if (labelRgInscricao) {
            labelRgInscricao.textContent = 'RG/Inscrição';
        }
        
        console.log('=== LIMPEZA COMPLETA REALIZADA ===');
        
    } catch (error) {
        console.error('Erro durante a limpeza:', error);
    }
}

// Função para alterar tipo de documento
function alterarTipoDocumento() {
    const tipo = document.getElementById('tipoDocumento').value;
    const labelDoc = document.getElementById('labelDocumento');
    const labelRg = document.getElementById('labelRgInscricao');
    
    if (tipo === 'cpf') {
        labelDoc.textContent = 'CPF *';
        labelRg.textContent = 'RG';
    } else if (tipo === 'cnpj') {
        labelDoc.textContent = 'CNPJ *';
        labelRg.textContent = 'Inscrição Estadual';
    }
}

// Função para selecionar foto
function selecionarFoto() {
    document.getElementById('inputFoto').click();
}

// Função para processar foto selecionada
function processarFoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewFoto').innerHTML = `
                <img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;">
            `;
            document.getElementById('btnExcluirFoto').style.display = 'inline-block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ===== CÂMERA COM FALLBACK PARA MOBILE =====

// Detectar se é dispositivo móvel
function isMobile() {
    return /Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || 
           (typeof window.orientation !== 'undefined') ||
           window.innerWidth <= 768;
}

// Detectar se está em contexto seguro
function isSecureContext() {
    return location.protocol === 'https:' || 
           location.hostname === 'localhost' || 
           location.hostname === '127.0.0.1';
}

// Verificar se getUserMedia está disponível
function isGetUserMediaAvailable() {
    return !!(navigator.mediaDevices && 
              navigator.mediaDevices.getUserMedia && 
              isSecureContext());
}

// Função principal de tirar foto - VERSÃO INTELIGENTE
async function tirarFoto() {
    console.log('tirarFoto: Iniciando...');
    console.log('- É mobile:', isMobile());
    console.log('- Contexto seguro:', isSecureContext());
    console.log('- getUserMedia disponível:', isGetUserMediaAvailable());
    console.log('- Protocol:', location.protocol);
    console.log('- Hostname:', location.hostname);
    
    // Se é mobile e não tem contexto seguro, usar input file com capture
    if (isMobile() && !isSecureContext()) {
        console.log('tirarFoto: Usando fallback mobile...');
        usarCameraMobileFallback();
        return;
    }
    
    // Verificar suporte completo
    if (!isGetUserMediaAvailable()) {
        console.log('tirarFoto: getUserMedia não disponível, usando fallback...');
        
        if (isMobile()) {
            usarCameraMobileFallback();
        } else {
            mostrarAlerta('Câmera não suportada! Use HTTPS ou adicione exceção de segurança.', 'error');
            
            // Oferecer alternativa
            setTimeout(() => {
                if (confirm('Deseja selecionar uma foto da galeria ao invés de tirar foto?')) {
                    selecionarFoto();
                }
            }, 1000);
        }
        return;
    }
    
    // Usar câmera normal (versão original)
    try {
        console.log('tirarFoto: Usando câmera normal...');
        
        criarModalCamera();
        
        streamCamera = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: 'user',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        });
        
        const videoElement = document.getElementById('cameraVideo');
        if (videoElement) {
            videoElement.srcObject = streamCamera;
        }
        
    } catch (error) {
        console.error('tirarFoto: Erro ao acessar câmera:', error);
        
        // Se falhou, tentar fallback mobile
        if (isMobile()) {
            fecharModalCamera();
            mostrarAlerta('Tentando método alternativo...', 'info');
            setTimeout(() => usarCameraMobileFallback(), 500);
        } else {
            let mensagemErro = 'Erro ao acessar câmera: ' + error.message;
            if (error.name === 'NotAllowedError') {
                mensagemErro = 'Permissão da câmera negada. Clique em "Permitir" quando solicitado.';
            } else if (error.name === 'NotFoundError') {
                mensagemErro = 'Nenhuma câmera encontrada no dispositivo.';
            }
            
            mostrarAlerta(mensagemErro, 'error');
            fecharModalCamera();
        }
    }
}

// Fallback para mobile usando input file com capture
function usarCameraMobileFallback() {
    console.log('usarCameraMobileFallback: Criando input com capture...');
    
    // Remover input anterior se existir
    const inputExistente = document.getElementById('inputCameraMobile');
    if (inputExistente) {
        inputExistente.remove();
    }
    
    // Criar input file com capture="camera"
    const inputCamera = document.createElement('input');
    inputCamera.type = 'file';
    inputCamera.accept = 'image/*';
    inputCamera.capture = 'camera'; // Força abertura da câmera
    inputCamera.id = 'inputCameraMobile';
    inputCamera.style.display = 'none';
    
    // Event listener para quando foto for capturada
    inputCamera.addEventListener('change', function(e) {
        console.log('usarCameraMobileFallback: Foto capturada!');
        
        if (e.target.files && e.target.files[0]) {
            processarFoto(e.target);
        }
        
        // Remover input depois de usar
        setTimeout(() => {
            if (document.getElementById('inputCameraMobile')) {
                document.getElementById('inputCameraMobile').remove();
            }
        }, 1000);
    });
    
    // Adicionar ao DOM e clicar
    document.body.appendChild(inputCamera);
    
    // Mostrar mensagem explicativa
    mostrarAlerta('Abrindo câmera do celular...', 'info');
    
    // Clicar no input para abrir câmera
    setTimeout(() => {
        inputCamera.click();
    }, 100);
}

// Modificar botão de tirar foto para mostrar o método que será usado
function atualizarBotaoTirarFoto() {
    const btn = document.querySelector('button[onclick="tirarFoto()"]');
    if (btn) {
        const icon = btn.querySelector('i');
        const texto = btn.childNodes[btn.childNodes.length - 1];
        
        if (isMobile() && !isSecureContext()) {
            if (icon) icon.className = 'fas fa-mobile-alt';
            if (texto) texto.textContent = ' Câmera do Celular';
            btn.title = 'Abrir câmera nativa do celular';
        } else if (!isGetUserMediaAvailable()) {
            if (icon) icon.className = 'fas fa-exclamation-triangle';
            if (texto) texto.textContent = ' Câmera (HTTPS necessário)';
            btn.title = 'Requer HTTPS para funcionar';
        } else {
            if (icon) icon.className = 'fas fa-camera';
            if (texto) texto.textContent = ' Tirar Foto';
            btn.title = 'Abrir câmera no navegador';
        }
    }
}

// Melhorar função selecionarFoto para mobile
function selecionarFoto() {
    console.log('selecionarFoto: Iniciando...');
    
    // No mobile, dar opção entre galeria e câmera
    if (isMobile() && !document.getElementById('inputFoto')) {
        criarSeletorFotoMobile();
        return;
    }
    
    const input = document.getElementById('inputFoto');
    if (!input) {
        console.error('selecionarFoto: Input inputFoto não encontrado!');
        mostrarAlerta('Erro: Input de foto não encontrado!', 'error');
        return;
    }
    
    // No mobile, configurar capture se disponível
    if (isMobile()) {
        input.removeAttribute('capture'); // Para permitir galeria
    }
    
    input.click();
}

// Criar seletor de foto específico para mobile
function criarSeletorFotoMobile() {
    const modalHTML = `
        <div id="modalSeletorFoto" style="
            position: fixed; 
            top: 0; left: 0; right: 0; bottom: 0; 
            background: rgba(0,0,0,0.8); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            z-index: 9999;
            padding: 20px;
        ">
            <div style="
                background: white; 
                border-radius: 15px; 
                padding: 20px; 
                max-width: 90%; 
                width: 300px;
                text-align: center;
            ">
                <h3 style="margin: 0 0 20px 0; color: #333;">Escolher Foto</h3>
                
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <button onclick="abrirCamera()" style="
                        background: #3498db; 
                        color: white; 
                        border: none; 
                        padding: 15px; 
                        border-radius: 8px; 
                        cursor: pointer;
                        font-size: 16px;
                        width: 100%;
                    ">📸 Abrir Câmera</button>
                    
                    <button onclick="abrirGaleria()" style="
                        background: #9b59b6; 
                        color: white; 
                        border: none; 
                        padding: 15px; 
                        border-radius: 8px; 
                        cursor: pointer;
                        font-size: 16px;
                        width: 100%;
                    ">🖼️ Galeria</button>
                    
                    <button onclick="fecharSeletorFoto()" style="
                        background: #e74c3c; 
                        color: white; 
                        border: none; 
                        padding: 15px; 
                        border-radius: 8px; 
                        cursor: pointer;
                        font-size: 16px;
                        width: 100%;
                    ">❌ Cancelar</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
}

// Funções do seletor mobile
function abrirCamera() {
    fecharSeletorFoto();
    tirarFoto();
}

function abrirGaleria() {
    fecharSeletorFoto();
    
    // Criar input para galeria
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.style.display = 'none';
    input.addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            processarFoto(e.target);
        }
    });
    
    document.body.appendChild(input);
    input.click();
    
    setTimeout(() => {
        if (input.parentNode) {
            input.parentNode.removeChild(input);
        }
    }, 1000);
}

function fecharSeletorFoto() {
    const modal = document.getElementById('modalSeletorFoto');
    if (modal) {
        modal.remove();
    }
}

// Executar quando página carregar
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== DIAGNÓSTICO DE CÂMERA ===');
    console.log('Mobile:', isMobile());
    console.log('Contexto seguro:', isSecureContext());
    console.log('getUserMedia disponível:', isGetUserMediaAvailable());
    
    // Atualizar botão baseado no ambiente
    setTimeout(atualizarBotaoTirarFoto, 500);
});

// Função para excluir foto
function excluirFoto() {
    document.getElementById('previewFoto').innerHTML = `
        <i class="fas fa-user" style="font-size: 48px; color: #ccc;"></i>
    `;
    document.getElementById('inputFoto').value = '';
    document.getElementById('btnExcluirFoto').style.display = 'none';
}

/**
 * Função para salvar cliente - VERSÃO COM FOTO
 */
function salvarCliente() {
    console.log('=== INÍCIO SALVAR CLIENTE COM FOTO ===');
    
    // Buscar elementos do formulário pelos NAME
    const form = document.getElementById('formCadastroCliente');
    if (!form) {
        alert('Formulário não encontrado');
        return;
    }
    
    // Capturar valores dos campos pelos IDs (mais confiável)
    const cnpjCpf = document.getElementById('documentoCliente')?.value?.trim() || '';
    const nome = document.getElementById('nomeCliente')?.value?.trim() || '';
    const fantasia = document.getElementById('fantasiaCliente')?.value?.trim() || '';
    const inscricaoEstadual = document.getElementById('rgInscricaoCliente')?.value?.trim() || '';
    const email = document.getElementById('emailCliente')?.value?.trim() || '';
    const endereco = document.getElementById('enderecoCliente')?.value?.trim() || '';
    const numero = document.getElementById('numeroCliente')?.value?.trim() || '';
    const complemento = document.getElementById('complementoCliente')?.value?.trim() || '';
    const bairro = document.getElementById('bairroCliente')?.value?.trim() || '';
    const cidade = document.getElementById('cidadeCliente')?.value?.trim() || '';
    const cep = document.getElementById('cepCliente')?.value?.trim() || '';
    const telefone = document.getElementById('telefone1Cliente')?.value?.trim() || '';
    const celular = document.getElementById('celular1Cliente')?.value?.trim() || '';
    const observacao = document.getElementById('observacaoCliente')?.value?.trim() || '';
    
    // Debug dos valores capturados
    console.log('Valores capturados:', {
        cnpjCpf, nome, fantasia, inscricaoEstadual, email,
        endereco, numero, complemento, bairro, cidade, cep,
        telefone, celular, observacao
    });
    
    // Validações básicas
    if (!cnpjCpf) {
        alert('Por favor, informe o CNPJ/CPF');
        document.getElementById('documentoCliente')?.focus();
        return;
    }
    
    if (!nome) {
        alert('Por favor, informe o nome/razão social');
        document.getElementById('nomeCliente')?.focus();
        return;
    }
    
    if (!cidade) {
        alert('Por favor, informe a cidade');
        document.getElementById('cidadeCliente')?.focus();
        return;
    }
    
    // Validar CNPJ/CPF
    const cnpjCpfLimpo = cnpjCpf.replace(/[^0-9]/g, '');
    if (cnpjCpfLimpo.length !== 11 && cnpjCpfLimpo.length !== 14) {
        alert('CNPJ deve ter 14 dígitos ou CPF deve ter 11 dígitos');
        document.getElementById('documentoCliente')?.focus();
        return;
    }
    
    // Preparar dados para envio usando FormData (para incluir foto)
    const formData = new FormData();
    formData.append('cnpj_cpf', cnpjCpf);
    formData.append('nome', nome);
    formData.append('fantasia', fantasia);
    formData.append('inscricao_estadual', inscricaoEstadual);
    formData.append('email', email);
    formData.append('endereco', endereco);
    formData.append('numero', numero);
    formData.append('complemento', complemento);
    formData.append('bairro', bairro);
    formData.append('cidade', cidade);
    formData.append('cep', cep);
    formData.append('telefone', telefone);
    formData.append('celular', celular);
    formData.append('observacao', observacao);
    
// Incluir foto se existir - VERSÃO MELHORADA
if (fotoClienteBase64) {
    // MÉTODO 1: Tentar FormData com blob
    try {
        const fotoBlob = base64ToBlob(fotoClienteBase64);
        if (fotoBlob) {
            formData.append('foto', fotoBlob, 'cliente_foto.jpg');
            console.log('Foto incluída como blob:', fotoBlob.size, 'bytes');
        }
    } catch (e) {
        console.error('Erro ao converter blob:', e);
    }
    
    // MÉTODO 2: Enviar também como base64 (backup)
    formData.append('foto_base64', fotoClienteBase64);
    console.log('Foto também enviada como base64:', fotoClienteBase64.length, 'chars');
} else {
    console.log('Nenhuma foto para enviar');
}
    
    // Mostrar indicador de carregamento
    const botaoSalvar = document.querySelector('button[onclick="salvarCliente()"]');
    if (botaoSalvar) {
        botaoSalvar.disabled = true;
        botaoSalvar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
    }
    
    console.log('Enviando dados para o servidor...');
    
    // Fazer requisição AJAX
    fetch('app.php?action=salvar_cliente', {
        method: 'POST',
        body: formData // Usar FormData diretamente (não URLSearchParams)
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            throw new Error('Erro na resposta do servidor: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
    console.log('Resposta do servidor:', data);
    
    if (data.success) {
        // Mostrar mensagem de sucesso
        alert('Cliente cadastrado com sucesso!\nCódigo: ' + (data.cod_pessoa || 'N/A') + '\nNome: ' + (data.nome || nome));
        
        // LIMPAR FORMULÁRIO IMEDIATAMENTE
        console.log('Iniciando limpeza do formulário...');
        limparFormularioClienteCompleto();
        
        // Fechar modal após delay curto
        setTimeout(function() {
            closeModal('cadastroClienteModal');
            
            // Atualizar lista de pessoas se estiver na tela
            if (typeof buscarPessoas === 'function') {
                console.log('Atualizando lista de pessoas...');
                buscarPessoas();
            }
            
            console.log('Modal fechado e lista atualizada');
        }, 800); // Delay reduzido para 0.8 segundos
        
    } else {
        alert('Erro ao cadastrar cliente:\n' + (data.message || 'Erro desconhecido'));
    }
})
    .catch(error => {
        console.error('Erro na requisição:', error);
        alert('Erro de comunicação com o servidor:\n' + error.message);
    })
    .finally(() => {
        // Restaurar botão
        if (botaoSalvar) {
            botaoSalvar.disabled = false;
            botaoSalvar.innerHTML = '<i class="fas fa-save"></i> Salvar Cliente';
        }
        console.log('=== FIM SALVAR CLIENTE ===');
    });
}

/**
 * Função para limpar formulário de cliente - VERSÃO ULTRA ROBUSTA
 */
function limparFormularioCliente() {
    console.log('=== INICIANDO LIMPEZA DO FORMULÁRIO ===');
    
    try {
        // MÉTODO 1: Limpar por IDs específicos (mais confiável)
        const camposPorId = [
            'documentoCliente',
            'nomeCliente',
            'fantasiaCliente', 
            'rgInscricaoCliente',
            'emailCliente',
            'observacaoCliente',
            'cepCliente',
            'enderecoCliente',
            'numeroCliente',
            'complementoCliente',
            'bairroCliente',
            'cidadeCliente',
            'telefone1Cliente',
            'celular1Cliente'
        ];
        
        camposPorId.forEach(id => {
            const campo = document.getElementById(id);
            if (campo) {
                campo.value = '';
                console.log('✓ Campo limpo:', id);
            } else {
                console.log('✗ Campo não encontrado:', id);
            }
        });
        
        // MÉTODO 2: Limpar select estado
        const estadoSelect = document.getElementById('estadoCliente');
        if (estadoSelect) {
            estadoSelect.selectedIndex = 0;
            console.log('✓ Estado resetado');
        }
        
        // MÉTODO 3: Resetar form inteiro (backup)
        const form = document.getElementById('formCadastroCliente');
        if (form) {
            // Salvar valores que não devem ser resetados
            const valoresImportantes = {};
            
            // Resetar form
            form.reset();
            console.log('✓ Form resetado via form.reset()');
            
            // Restaurar valores importantes se necessário
            // (aqui você pode restaurar campos que não devem ser limpos)
        }
        
        // MÉTODO 4: Força bruta - limpar TODOS os inputs do modal
        const todosInputs = document.querySelectorAll('#cadastroClienteModal input[type="text"], #cadastroClienteModal input[type="email"], #cadastroClienteModal input[type="tel"]');
        todosInputs.forEach((input, index) => {
            if (input.id !== 'inputFoto') { // Não limpar o input da foto
                const valorAnterior = input.value;
                input.value = '';
                if (valorAnterior) {
                    console.log(`✓ Input ${index} limpo:`, input.id || input.name || 'sem id/name');
                }
            }
        });
        
        // MÉTODO 5: Limpar textareas
        const textareas = document.querySelectorAll('#cadastroClienteModal textarea');
        textareas.forEach(textarea => {
            textarea.value = '';
            console.log('✓ Textarea limpa:', textarea.id || textarea.name);
        });
        
        // MÉTODO 6: Resetar selects
        const selects = document.querySelectorAll('#cadastroClienteModal select');
        selects.forEach(select => {
            select.selectedIndex = 0;
            console.log('✓ Select resetado:', select.id || select.name);
        });
        
        // LIMPAR ELEMENTOS VISUAIS ESPECÍFICOS
        
        // Limpar status de validação do documento
        const statusDocumento = document.getElementById('statusDocumento');
        if (statusDocumento) {
            statusDocumento.textContent = '';
            statusDocumento.style.color = '';
            console.log('✓ Status documento limpo');
        }
        
        // Ocultar botão buscar CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) {
            btnBuscarCNPJ.style.display = 'none';
            console.log('✓ Botão buscar CNPJ ocultado');
        }
        
        // Resetar label
        const labelRgInscricao = document.getElementById('labelRgInscricao');
        if (labelRgInscricao) {
            labelRgInscricao.textContent = 'RG/Inscrição';
            console.log('✓ Label resetado');
        }
        
        // LIMPAR FOTO
        limparFoto();
        
        console.log('=== ✅ LIMPEZA COMPLETA FINALIZADA ===');
        
    } catch (error) {
        console.error('❌ Erro durante limpeza:', error);
    }
}

/**
 * Função para limpar a foto
 */
function limparFoto() {
    try {
        // Resetar preview da foto
        const previewFoto = document.getElementById('previewFoto');
        if (previewFoto) {
            previewFoto.innerHTML = '<i class="fas fa-user" style="font-size: 48px; color: #ccc;"></i>';
            console.log('✓ Preview da foto resetado');
        }
        
        // Ocultar botão excluir
        const btnExcluirFoto = document.getElementById('btnExcluirFoto');
        if (btnExcluirFoto) {
            btnExcluirFoto.style.display = 'none';
            console.log('✓ Botão excluir foto ocultado');
        }
        
        // Limpar input file
        const inputFoto = document.getElementById('inputFoto');
        if (inputFoto) {
            inputFoto.value = '';
            console.log('✓ Input foto limpo');
        }
        
        // Limpar variável global da foto se existir
        if (window.fotoClienteBase64) {
            window.fotoClienteBase64 = null;
            console.log('✓ Variável global da foto limpa');
        }
        
    } catch (error) {
        console.error('❌ Erro ao limpar foto:', error);
    }
}

/**
 * Função para validar CNPJ/CPF em tempo real (atualizada)
 */
function validarDocumento() {
    const elemento = document.querySelector('input[name="cnpj_cpf"]');
    const statusElemento = document.getElementById('statusDocumento');
    
    if (!elemento || !statusElemento) return;
    
    let valor = elemento.value.replace(/[^0-9]/g, '');
    
    if (valor.length === 11) {
        // Formatar como CPF: 000.000.000-00
        valor = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        statusElemento.textContent = '✓ CPF Válido';
        statusElemento.style.color = 'green';
        
        // Mostrar campos para pessoa física
        const labelRg = document.getElementById('labelRgInscricao');
        if (labelRg) labelRg.textContent = 'RG';
        
    } else if (valor.length === 14) {
        // Formatar como CNPJ: 00.000.000/0001-00
        valor = valor.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        statusElemento.textContent = '✓ CNPJ Válido';
        statusElemento.style.color = 'green';
        
        // Mostrar campos para pessoa jurídica
        const labelRg = document.getElementById('labelRgInscricao');
        if (labelRg) labelRg.textContent = 'Inscrição Estadual';
        
        // Mostrar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) btnBuscarCNPJ.style.display = 'block';
        
    } else if (valor.length > 0) {
        statusElemento.textContent = 'CNPJ deve ter 14 dígitos, CPF deve ter 11 dígitos';
        statusElemento.style.color = 'red';
        
        // Ocultar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) btnBuscarCNPJ.style.display = 'none';
    } else {
        statusElemento.textContent = '';
        
        // Ocultar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) btnBuscarCNPJ.style.display = 'none';
    }
    
    elemento.value = valor;
}

// Função para resolver o erro de showToast (se não existir)
function showToast(message, type = 'info') {
    // Implementação simples de toast ou usar alert como fallback
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: type === 'success' ? 'Sucesso' : type === 'error' ? 'Erro' : 'Informação',
            text: message,
            icon: type,
            timer: 3000,
            showConfirmButton: false
        });
    } else {
        alert(message);
    }
}

/**
 * Função para limpar formulário de cliente
 */
function limparFormularioCliente() {
    const inputs = document.querySelectorAll('#modalCadastroCliente input, #modalCadastroCliente textarea');
    inputs.forEach(input => {
        input.value = '';
    });
}

/**
 * Função para validar CNPJ/CPF em tempo real
 */
function validarCnpjCpf(elemento) {
    let valor = elemento.value.replace(/[^0-9]/g, '');
    
    if (valor.length === 11) {
        // Formatar como CPF: 000.000.000-00
        valor = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        elemento.nextElementSibling.textContent = '✓ CPF Válido';
        elemento.nextElementSibling.style.color = 'green';
    } else if (valor.length === 14) {
        // Formatar como CNPJ: 00.000.000/0001-00
        valor = valor.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        elemento.nextElementSibling.textContent = '✓ CNPJ Válido';
        elemento.nextElementSibling.style.color = 'green';
    } else {
        elemento.nextElementSibling.textContent = 'CNPJ deve ter 14 dígitos, CPF deve ter 11 dígitos';
        elemento.nextElementSibling.style.color = 'red';
    }
    
    elemento.value = valor;
}

/**
 * Função para limpar formulário de cliente - VERSÃO MELHORADA
 */
function limparFormularioCliente() {
    console.log('=== LIMPANDO FORMULÁRIO DE CLIENTE ===');
    
    try {
        // Limpar todos os inputs text, email, tel
        const inputs = document.querySelectorAll('#formCadastroCliente input[type="text"], #formCadastroCliente input[type="email"], #formCadastroCliente input[type="tel"]');
        inputs.forEach(input => {
            input.value = '';
            console.log('Campo limpo:', input.name || input.id);
        });
        
        // Limpar textareas
        const textareas = document.querySelectorAll('#formCadastroCliente textarea');
        textareas.forEach(textarea => {
            textarea.value = '';
            console.log('Textarea limpo:', textarea.name || textarea.id);
        });
        
        // Resetar selects (voltar ao primeiro option)
        const selects = document.querySelectorAll('#formCadastroCliente select');
        selects.forEach(select => {
            select.selectedIndex = 0;
            console.log('Select resetado:', select.name || select.id);
        });
        
        // Limpar campos específicos por ID (garantia extra)
        const camposEspecificos = [
            'documentoCliente',
            'nomeCliente', 
            'fantasiaCliente',
            'rgInscricaoCliente',
            'emailCliente',
            'observacaoCliente',
            'cepCliente',
            'enderecoCliente',
            'numeroCliente',
            'complementoCliente',
            'bairroCliente',
            'cidadeCliente',
            'estadoCliente',
            'telefoneCliente',
            'celularCliente'
        ];
        
        camposEspecificos.forEach(campoId => {
            const elemento = document.getElementById(campoId);
            if (elemento) {
                if (elemento.tagName === 'SELECT') {
                    elemento.selectedIndex = 0;
                } else {
                    elemento.value = '';
                }
                console.log('Campo específico limpo:', campoId);
            }
        });
        
        // Limpar status de validação do documento
        const statusDocumento = document.getElementById('statusDocumento');
        if (statusDocumento) {
            statusDocumento.textContent = '';
            statusDocumento.style.color = '';
            console.log('Status de validação limpo');
        }
        
        // Ocultar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) {
            btnBuscarCNPJ.style.display = 'none';
            console.log('Botão buscar CNPJ ocultado');
        }
        
        // Resetar label RG/Inscrição para padrão
        const labelRgInscricao = document.getElementById('labelRgInscricao');
        if (labelRgInscricao) {
            labelRgInscricao.textContent = 'RG/Inscrição';
            console.log('Label RG/Inscrição resetado');
        }
        
        // Limpar checkboxes e radios
        const checkboxRadios = document.querySelectorAll('#formCadastroCliente input[type="checkbox"], #formCadastroCliente input[type="radio"]');
        checkboxRadios.forEach(input => {
            input.checked = false;
        });
        
        console.log('=== FORMULÁRIO LIMPO COM SUCESSO ===');
        
    } catch (error) {
        console.error('Erro ao limpar formulário:', error);
    }
}

/**
 * Função para validar CNPJ/CPF em tempo real (atualizada)
 */
function validarDocumento() {
    const elemento = document.querySelector('input[name="cnpj_cpf"]');
    const statusElemento = document.getElementById('statusDocumento');
    
    if (!elemento || !statusElemento) return;
    
    let valor = elemento.value.replace(/[^0-9]/g, '');
    
    if (valor.length === 11) {
        // Formatar como CPF: 000.000.000-00
        valor = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        statusElemento.textContent = '✓ CPF Válido';
        statusElemento.style.color = 'green';
        
        // Mostrar campos para pessoa física
        const labelRg = document.getElementById('labelRgInscricao');
        if (labelRg) labelRg.textContent = 'RG';
        
    } else if (valor.length === 14) {
        // Formatar como CNPJ: 00.000.000/0001-00
        valor = valor.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        statusElemento.textContent = '✓ CNPJ Válido';
        statusElemento.style.color = 'green';
        
        // Mostrar campos para pessoa jurídica
        const labelRg = document.getElementById('labelRgInscricao');
        if (labelRg) labelRg.textContent = 'Inscrição Estadual';
        
        // Mostrar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) btnBuscarCNPJ.style.display = 'block';
        
    } else if (valor.length > 0) {
        statusElemento.textContent = 'CNPJ deve ter 14 dígitos, CPF deve ter 11 dígitos';
        statusElemento.style.color = 'red';
        
        // Ocultar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) btnBuscarCNPJ.style.display = 'none';
    } else {
        statusElemento.textContent = '';
        
        // Ocultar botão de busca CNPJ
        const btnBuscarCNPJ = document.getElementById('btnBuscarCNPJ');
        if (btnBuscarCNPJ) btnBuscarCNPJ.style.display = 'none';
    }
    
    elemento.value = valor;
}

// Função para resolver o erro de showToast (se não existir)
function showToast(message, type = 'info') {
    // Implementação simples de toast ou usar alert como fallback
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: type === 'success' ? 'Sucesso' : type === 'error' ? 'Erro' : 'Informação',
            text: message,
            icon: type,
            timer: 3000,
            showConfirmButton: false
        });
    } else {
        alert(message);
    }
}

/**
 * Função para limpar formulário de cliente - VERSÃO COMPLETA E ROBUSTA
 */
/**
 * Função para limpar formulário de cliente - VERSÃO COMPLETA
 */
function limparFormularioClienteCompleto() {
    console.log('=== LIMPEZA COMPLETA DO FORMULÁRIO ===');
    
    // Lista COMPLETA de todos os campos do modal
    const camposParaLimpar = [
        'documentoCliente', 'nomeCliente', 'fantasiaCliente', 
        'rgInscricaoCliente', 'emailCliente', 'observacaoCliente',
        'cepCliente', 'enderecoCliente', 'numeroCliente', 
        'complementoCliente', 'bairroCliente', 'cidadeCliente',
        'telefone1Cliente', 'celular1Cliente'
    ];
    
    // Método 1: Limpar por IDs específicos
    camposParaLimpar.forEach(id => {
        const campo = document.getElementById(id);
        if (campo) {
            campo.value = '';
            campo.style.borderColor = '';
            campo.style.backgroundColor = '';
            console.log('✓ Campo limpo:', id);
        }
    });
    
    // Método 2: Limpar todos os inputs e textareas dentro do modal
    const modal = document.getElementById('cadastroClienteModal');
    if (modal) {
        const inputs = modal.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            if (input.type !== 'button' && input.type !== 'submit') {
                input.value = '';
                input.style.borderColor = '';
                input.style.backgroundColor = '';
            }
        });
        console.log('✓ Todos os campos do modal limpos');
    }
    
    console.log('=== LIMPEZA COMPLETA FINALIZADA ===');
}

// ===== FUNÇÕES DE VALIDAÇÃO E CONSULTA DE APIS =====

// Aplicar máscara e validar documento
function validarDocumento() {
    const campo = document.getElementById('documentoCliente');
    const statusDiv = document.getElementById('statusDocumento');
    const btnBuscar = document.getElementById('btnBuscarCNPJ');
    const labelRg = document.getElementById('labelRgInscricao');
    
    if (!campo.value) {
        statusDiv.innerHTML = '';
        btnBuscar.style.display = 'none';
        return;
    }
    
    // Limpar formatação
    let valor = campo.value.replace(/\D/g, '');
    
    // Determinar se é CPF ou CNPJ
    if (valor.length <= 11) {
        // É CPF
        valor = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        campo.value = valor;
        labelRg.textContent = 'RG';
        
        if (validarCPF(valor.replace(/\D/g, ''))) {
            statusDiv.innerHTML = '<span style="color: #27ae60;">✓ CPF Válido</span>';
            btnBuscar.style.display = 'none';
        } else {
            statusDiv.innerHTML = '<span style="color: #e74c3c;">✗ CPF Inválido</span>';
            btnBuscar.style.display = 'none';
        }
    } else if (valor.length <= 14) {
        // É CNPJ
        valor = valor.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        campo.value = valor;
        labelRg.textContent = 'Inscrição Estadual';
        
        if (validarCNPJ(valor.replace(/\D/g, ''))) {
            statusDiv.innerHTML = '<span style="color: #27ae60;">✓ CNPJ Válido</span>';
            btnBuscar.style.display = 'block';
        } else {
            statusDiv.innerHTML = '<span style="color: #e74c3c;">✗ CNPJ Inválido</span>';
            btnBuscar.style.display = 'none';
        }
    }
}

// Validar CPF
function validarCPF(cpf) {
    if (cpf.length !== 11 || /^(\d)\1+$/.test(cpf)) return false;
    
    let soma = 0;
    for (let i = 0; i < 9; i++) {
        soma += parseInt(cpf.charAt(i)) * (10 - i);
    }
    let resto = 11 - (soma % 11);
    let digito1 = resto < 2 ? 0 : resto;
    
    if (parseInt(cpf.charAt(9)) !== digito1) return false;
    
    soma = 0;
    for (let i = 0; i < 10; i++) {
        soma += parseInt(cpf.charAt(i)) * (11 - i);
    }
    resto = 11 - (soma % 11);
    let digito2 = resto < 2 ? 0 : resto;
    
    return parseInt(cpf.charAt(10)) === digito2;
}

// Validar CNPJ - VERSÃO CORRIGIDA
function validarCNPJ(cnpj) {
    // Remove caracteres especiais
    cnpj = cnpj.replace(/[^\d]+/g, '');
    
    // Verifica se tem 14 dígitos
    if (cnpj.length !== 14) return false;
    
    // Verifica se todos os dígitos são iguais
    if (/^(\d)\1+$/.test(cnpj)) return false;
    
    // Validação do primeiro dígito verificador
    let soma = 0;
    let multiplicador = 5;
    
    for (let i = 0; i < 12; i++) {
        soma += parseInt(cnpj.charAt(i)) * multiplicador;
        multiplicador = multiplicador === 2 ? 9 : multiplicador - 1;
    }
    
    let digito1 = (soma % 11) < 2 ? 0 : 11 - (soma % 11);
    
    if (parseInt(cnpj.charAt(12)) !== digito1) return false;
    
    // Validação do segundo dígito verificador
    soma = 0;
    multiplicador = 6;
    
    for (let i = 0; i < 13; i++) {
        soma += parseInt(cnpj.charAt(i)) * multiplicador;
        multiplicador = multiplicador === 2 ? 9 : multiplicador - 1;
    }
    
    let digito2 = (soma % 11) < 2 ? 0 : 11 - (soma % 11);
    
    return parseInt(cnpj.charAt(13)) === digito2;
}

// Função de validação principal - VERSÃO MELHORADA
function validarDocumento() {
    const campo = document.getElementById('documentoCliente');
    const statusDiv = document.getElementById('statusDocumento');
    const btnBuscar = document.getElementById('btnBuscarCNPJ');
    const labelRg = document.getElementById('labelRgInscricao');
    
    if (!campo || !statusDiv) return;
    
    if (!campo.value) {
        statusDiv.innerHTML = '';
        if (btnBuscar) btnBuscar.style.display = 'none';
        return;
    }
    
    // Limpar formatação para validação
    let valor = campo.value.replace(/\D/g, '');
    
    // Aplicar máscara e validar
    if (valor.length <= 11) {
        // É CPF - aplicar máscara
        if (valor.length === 11) {
            campo.value = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        }
        
        if (labelRg) labelRg.textContent = 'RG';
        
        if (valor.length === 11 && validarCPF(valor)) {
            statusDiv.innerHTML = '<span style="color: #27ae60;">✓ CPF Válido</span>';
            if (btnBuscar) btnBuscar.style.display = 'none';
        } else if (valor.length === 11) {
            statusDiv.innerHTML = '<span style="color: #e74c3c;">✗ CPF Inválido</span>';
            if (btnBuscar) btnBuscar.style.display = 'none';
        } else {
            statusDiv.innerHTML = '';
            if (btnBuscar) btnBuscar.style.display = 'none';
        }
    } else if (valor.length <= 14) {
        // É CNPJ - aplicar máscara
        if (valor.length === 14) {
            campo.value = valor.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        }
        
        if (labelRg) labelRg.textContent = 'Inscrição Estadual';
        
        if (valor.length === 14 && validarCNPJ(valor)) {
            statusDiv.innerHTML = '<span style="color: #27ae60;">✓ CNPJ Válido</span>';
            if (btnBuscar) btnBuscar.style.display = 'block';
        } else if (valor.length === 14) {
            statusDiv.innerHTML = '<span style="color: #e74c3c;">✗ CNPJ Inválido</span>';
            if (btnBuscar) btnBuscar.style.display = 'none';
        } else {
            statusDiv.innerHTML = '';
            if (btnBuscar) btnBuscar.style.display = 'none';
        }
    }
}

// Teste da função com seu CNPJ
console.log('Teste CNPJ 33.170.360/0001-90:', validarCNPJ('33170360000190')); // Deve retornar true

// Buscar dados do CNPJ na BrasilAPI - VERSÃO COM NORMALIZAÇÃO
async function buscarDadosCNPJ() {
    const campo = document.getElementById('documentoCliente');
    const cnpj = campo.value.replace(/\D/g, '');
    
    if (!validarCNPJ(cnpj)) {
        showToast('CNPJ inválido!', 'error');
        return;
    }
    
    const btnBuscar = document.getElementById('btnBuscarCNPJ');
    const iconOriginal = btnBuscar.innerHTML;
    
    btnBuscar.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btnBuscar.disabled = true;
    
    try {
        const response = await fetch(`https://brasilapi.com.br/api/cnpj/v1/${cnpj}`);
        
        if (!response.ok) {
            throw new Error('CNPJ não encontrado');
        }
        
        const dados = await response.json();
        
        // NORMALIZAR todos os dados antes de preencher
        document.getElementById('nomeCliente').value = normalizarTexto(dados.razao_social || '');
        document.getElementById('fantasiaCliente').value = normalizarTexto(dados.nome_fantasia || '');
        document.getElementById('cepCliente').value = dados.cep || '';
        document.getElementById('enderecoCliente').value = normalizarTexto(dados.logradouro || '');
        document.getElementById('numeroCliente').value = dados.numero || '';
        document.getElementById('bairroCliente').value = normalizarTexto(dados.bairro || '');
        document.getElementById('cidadeCliente').value = normalizarTexto(dados.municipio || '');
        document.getElementById('estadoCliente').value = (dados.uf || '').toUpperCase();
        document.getElementById('telefone1Cliente').value = dados.ddd_telefone_1 || '';
        document.getElementById('emailCliente').value = (dados.email || '').toLowerCase();
        
        console.log('CNPJ normalizado:', {
            municipio_original: dados.municipio,
            municipio_normalizado: normalizarTexto(dados.municipio || '')
        });
        
        showToast('Dados do CNPJ preenchidos e normalizados!', 'success');
        
    } catch (error) {
        console.error('Erro ao buscar CNPJ:', error);
        showToast('Erro ao consultar CNPJ: ' + error.message, 'error');
    } finally {
        btnBuscar.innerHTML = iconOriginal;
        btnBuscar.disabled = false;
    }
}

// Buscar dados do CEP - VERSÃO COM NORMALIZAÇÃO
async function buscarCEP() {
    const campo = document.getElementById('cepCliente');
    const cep = campo.value.replace(/\D/g, '');
    
    if (cep.length !== 8) {
        return; // CEP incompleto, não faz nada
    }
    
    // Aplicar máscara
    campo.value = cep.replace(/(\d{5})(\d{3})/, '$1-$2');
    
    const btnBuscar = document.getElementById('btnBuscarCEP');
    const iconOriginal = btnBuscar.innerHTML;
    
    btnBuscar.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btnBuscar.disabled = true;
    
    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        
        if (!response.ok) {
            throw new Error('CEP não encontrado');
        }
        
        const dados = await response.json();
        
        if (dados.erro) {
            throw new Error('CEP não encontrado');
        }
        
        // NORMALIZAR dados antes de preencher
        document.getElementById('enderecoCliente').value = normalizarTexto(dados.logradouro || '');
        document.getElementById('bairroCliente').value = normalizarTexto(dados.bairro || '');
        document.getElementById('cidadeCliente').value = normalizarTexto(dados.localidade || '');
        document.getElementById('estadoCliente').value = (dados.uf || '').toUpperCase();
        
        console.log('CEP normalizado:', {
            original: dados.localidade,
            normalizado: normalizarTexto(dados.localidade || '')
        });
        
        // Focar no campo número se endereço foi preenchido
        if (dados.logradouro) {
            document.getElementById('numeroCliente').focus();
        }
        
        showToast('Endereço preenchido e normalizado!', 'success');
        
    } catch (error) {
        console.error('Erro ao buscar CEP:', error);
        // Não mostra erro para não incomodar o usuário
    } finally {
        btnBuscar.innerHTML = iconOriginal;
        btnBuscar.disabled = false;
    }
}

// Aplicar máscara no CEP conforme digita
document.addEventListener('DOMContentLoaded', function() {
    const cepField = document.getElementById('cepCliente');
    const docField = document.getElementById('documentoCliente');
    
    if (cepField) {
        cepField.addEventListener('input', function(e) {
            let valor = e.target.value.replace(/\D/g, '');
            if (valor.length <= 8) {
                valor = valor.replace(/(\d{5})(\d{0,3})/, '$1-$2');
                e.target.value = valor;
            }
        });
    }
    
    if (docField) {
        docField.addEventListener('input', function(e) {
            // Aplicar máscara conforme digita
            setTimeout(() => validarDocumento(), 100);
        });
    }
	
	    // ATIVAR NORMALIZAÇÃO AUTOMÁTICA
    setTimeout(() => {
        aplicarNormalizacaoAutomatica();
        console.log('Normalização automática ativada');
    }, 1000);
});


// ===== FUNCIONALIDADE DE CÂMERA COM DEBUG =====

let streamCamera = null;
let fotoCapturadaBase64 = null;

// Função auxiliar para mostrar alertas (fallback se showToast não existir)
function mostrarAlerta(mensagem, tipo = 'info') {
    console.log(`[${tipo.toUpperCase()}] ${mensagem}`);
    
    if (typeof showToast === 'function') {
        showToast(mensagem, tipo);
    } else {
        // Fallback para alert simples
        alert(mensagem);
    }
}

// Selecionar foto - versão melhorada para mobile
function selecionarFoto() {
    console.log('selecionarFoto: Iniciando...');
    
    const input = document.getElementById('inputFoto');
    if (!input) {
        console.error('selecionarFoto: Input inputFoto não encontrado!');
        mostrarAlerta('Erro: Input de foto não encontrado!', 'error');
        return;
    }
    
    // Para mobile, permitir tanto câmera quanto galeria
    if (isMobile()) {
        // Configurar atributos para mobile
        input.accept = 'image/*';
        input.capture = ''; // Permite escolher entre câmera e galeria
        
        // Alternativa: se quiser forçar escolha, use:
        // input.capture = 'camera'; // força câmera
        // ou remova o capture para apenas galeria
    }
    
    console.log('selecionarFoto: Abrindo seletor...');
    input.click();
}

// Processar foto selecionada do arquivo
function processarFoto(input) {
    console.log('processarFoto: Iniciando...', input);
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        console.log('processarFoto: Arquivo selecionado:', file.name, file.type, file.size);
        
        // Verificar se é imagem
        if (!file.type.startsWith('image/')) {
            mostrarAlerta('Por favor, selecione apenas arquivos de imagem!', 'error');
            return;
        }
        
        // Verificar tamanho (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            mostrarAlerta('Imagem muito grande! Máximo 5MB.', 'error');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            console.log('processarFoto: Imagem carregada, redimensionando...');
            redimensionarEExibirFoto(e.target.result);
        };
        reader.readAsDataURL(file);
    } else {
        console.log('processarFoto: Nenhum arquivo selecionado');
    }
}

// Tirar foto usando câmera - VERSÃO DEBUG
async function tirarFoto() {
    console.log('tirarFoto: Iniciando função...');
    
    // Verificar se o navegador suporta getUserMedia
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        console.error('tirarFoto: getUserMedia não suportado');
        mostrarAlerta('Câmera não suportada neste navegador!', 'error');
        return;
    }
    
    try {
        console.log('tirarFoto: Criando modal da câmera...');
        
        // Criar modal da câmera
        criarModalCamera();
        
        console.log('tirarFoto: Solicitando acesso à câmera...');
        
        // Solicitar acesso à câmera
        streamCamera = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: 'user', // Câmera frontal por padrão
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        });
        
        console.log('tirarFoto: Stream da câmera obtido:', streamCamera);
        
        const videoElement = document.getElementById('cameraVideo');
        if (videoElement) {
            console.log('tirarFoto: Conectando stream ao vídeo...');
            videoElement.srcObject = streamCamera;
        } else {
            console.error('tirarFoto: Elemento cameraVideo não encontrado!');
        }
        
    } catch (error) {
        console.error('tirarFoto: Erro ao acessar câmera:', error);
        
        let mensagemErro = 'Erro ao acessar câmera: ' + error.message;
        if (error.name === 'NotAllowedError') {
            mensagemErro = 'Permissão da câmera negada. Permita o acesso nas configurações do navegador.';
        } else if (error.name === 'NotFoundError') {
            mensagemErro = 'Nenhuma câmera encontrada no dispositivo.';
        }
        
        mostrarAlerta(mensagemErro, 'error');
        fecharModalCamera();
    }
}

// Criar modal da câmera - VERSÃO SIMPLIFICADA
function criarModalCamera() {
    console.log('criarModalCamera: Iniciando...');
    
    // Remover modal existente se houver
    const modalExistente = document.getElementById('modalCamera');
    if (modalExistente) {
        console.log('criarModalCamera: Removendo modal existente...');
        modalExistente.remove();
    }
    
    // Criar HTML do modal (versão simplificada)
    const modalHTML = `
        <div id="modalCamera" style="
            position: fixed; 
            top: 0; left: 0; right: 0; bottom: 0; 
            background: rgba(0,0,0,0.8); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            z-index: 9999;
            padding: 20px;
        ">
            <div style="
                background: white; 
                border-radius: 15px; 
                padding: 20px; 
                max-width: 90%; 
                max-height: 90%; 
                width: 400px;
                text-align: center;
            ">
                <h3 style="margin: 0 0 15px 0; color: #333;">Tirar Foto</h3>
                
                <video id="cameraVideo" autoplay playsinline style="
                    width: 100%; 
                    max-width: 350px; 
                    height: 250px; 
                    background: #000; 
                    border-radius: 8px; 
                    object-fit: cover;
                    margin-bottom: 15px;
                "></video>
                
                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <button onclick="capturarFoto()" style="
                        background: #27ae60; 
                        color: white; 
                        border: none; 
                        padding: 10px 15px; 
                        border-radius: 5px; 
                        cursor: pointer;
                        font-size: 14px;
                    ">📸 Capturar</button>
                    
                    <button onclick="alternarCamera()" style="
                        background: #3498db; 
                        color: white; 
                        border: none; 
                        padding: 10px 15px; 
                        border-radius: 5px; 
                        cursor: pointer;
                        font-size: 14px;
                    ">🔄 Alternar</button>
                    
                    <button onclick="fecharModalCamera()" style="
                        background: #e74c3c; 
                        color: white; 
                        border: none; 
                        padding: 10px 15px; 
                        border-radius: 5px; 
                        cursor: pointer;
                        font-size: 14px;
                    ">❌ Cancelar</button>
                </div>
            </div>
        </div>
    `;
    
    console.log('criarModalCamera: Adicionando HTML ao body...');
    
    // Adicionar ao body
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    console.log('criarModalCamera: Modal criado com sucesso!');
}

// Alternar entre câmera frontal e traseira
let usandoCameraFrontal = true;
async function alternarCamera() {
    console.log('alternarCamera: Iniciando...');
    
    if (!streamCamera) {
        console.log('alternarCamera: Nenhum stream ativo');
        return;
    }
    
    // Parar stream atual
    streamCamera.getTracks().forEach(track => {
        console.log('alternarCamera: Parando track:', track.kind);
        track.stop();
    });
    
    try {
        // Alternar modo
        usandoCameraFrontal = !usandoCameraFrontal;
        const facingMode = usandoCameraFrontal ? 'user' : 'environment';
        
        console.log('alternarCamera: Tentando câmera:', facingMode);
        
        // Solicitar nova câmera
        streamCamera = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: facingMode,
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        });
        
        const videoElement = document.getElementById('cameraVideo');
        if (videoElement) {
            videoElement.srcObject = streamCamera;
            console.log('alternarCamera: Nova câmera conectada!');
        }
        
    } catch (error) {
        console.error('alternarCamera: Erro:', error);
        mostrarAlerta('Não foi possível alternar a câmera.', 'error');
        
        // Voltar para câmera anterior
        usandoCameraFrontal = !usandoCameraFrontal;
    }
}

// Capturar foto
function capturarFoto() {
    console.log('capturarFoto: Iniciando...');
    
    const video = document.getElementById('cameraVideo');
    if (!video) {
        console.error('capturarFoto: Elemento video não encontrado!');
        return;
    }
    
    if (video.videoWidth === 0 || video.videoHeight === 0) {
        console.error('capturarFoto: Vídeo ainda não carregou!');
        mostrarAlerta('Aguarde a câmera carregar...', 'error');
        return;
    }
    
    console.log('capturarFoto: Dimensões do vídeo:', video.videoWidth, 'x', video.videoHeight);
    
    // Criar canvas para captura
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    
    // Definir dimensões do canvas
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    
    // Desenhar frame atual do vídeo no canvas
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    // Converter para base64
    const fotoDataURL = canvas.toDataURL('image/jpeg', 0.8);
    
    console.log('capturarFoto: Foto capturada, tamanho:', fotoDataURL.length);
    
    // Processar e exibir foto
    redimensionarEExibirFoto(fotoDataURL);
    
    // Fechar modal da câmera
    fecharModalCamera();
    
    mostrarAlerta('Foto capturada com sucesso!', 'success');
}

// Fechar modal da câmera
function fecharModalCamera() {
    console.log('fecharModalCamera: Iniciando...');
    
    // Parar stream da câmera
    if (streamCamera) {
        streamCamera.getTracks().forEach(track => {
            console.log('fecharModalCamera: Parando track:', track.kind);
            track.stop();
        });
        streamCamera = null;
    }
    
    // Remover modal
    const modal = document.getElementById('modalCamera');
    if (modal) {
        console.log('fecharModalCamera: Removendo modal...');
        modal.remove();
    }
    
    // Resetar variável
    usandoCameraFrontal = true;
    
    console.log('fecharModalCamera: Finalizado!');
}

// Redimensionar e exibir foto
function redimensionarEExibirFoto(imagemDataURL) {
    console.log('redimensionarEExibirFoto: Iniciando...');
    
    const img = new Image();
    img.onload = function() {
        console.log('redimensionarEExibirFoto: Imagem carregada:', img.width, 'x', img.height);
        
        // Criar canvas para redimensionamento
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        
        // Definir tamanho máximo (300x300 pixels)
        const maxSize = 300;
        let { width, height } = img;
        
        // Calcular proporções
        if (width > height) {
            if (width > maxSize) {
                height = (height * maxSize) / width;
                width = maxSize;
            }
        } else {
            if (height > maxSize) {
                width = (width * maxSize) / height;
                height = maxSize;
            }
        }
        
        console.log('redimensionarEExibirFoto: Nova dimensão:', width, 'x', height);
        
        // Configurar canvas
        canvas.width = width;
        canvas.height = height;
        
        // Desenhar imagem redimensionada
        ctx.drawImage(img, 0, 0, width, height);
        
        // Converter para base64 otimizado
        const fotoRedimensionadaBase64 = canvas.toDataURL('image/jpeg', 0.7);
        
        // Armazenar foto
        fotoCapturadaBase64 = fotoRedimensionadaBase64;
        
        console.log('redimensionarEExibirFoto: Foto processada, tamanho final:', fotoRedimensionadaBase64.length);
        
        // Exibir preview
        const previewDiv = document.getElementById('previewFoto');
        if (previewDiv) {
            previewDiv.innerHTML = `<img src="${fotoRedimensionadaBase64}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">`;
            console.log('redimensionarEExibirFoto: Preview atualizado!');
        } else {
            console.error('redimensionarEExibirFoto: Elemento previewFoto não encontrado!');
        }
        
        // Mostrar botão excluir
        const btnExcluir = document.getElementById('btnExcluirFoto');
        if (btnExcluir) {
            btnExcluir.style.display = 'block';
        }
    };
    
    img.onerror = function() {
        console.error('redimensionarEExibirFoto: Erro ao carregar imagem!');
        mostrarAlerta('Erro ao processar a imagem!', 'error');
    };
    
    img.src = imagemDataURL;
}

// Excluir foto
function excluirFoto() {
    console.log('excluirFoto: Removendo foto...');
    
    // Resetar variáveis
    fotoCapturadaBase64 = null;
    
    // Restaurar preview padrão
    const previewDiv = document.getElementById('previewFoto');
    if (previewDiv) {
        previewDiv.innerHTML = '<i class="fas fa-user" style="font-size: 48px; color: #ccc;"></i>';
    }
    
    // Esconder botão excluir
    const btnExcluir = document.getElementById('btnExcluirFoto');
    if (btnExcluir) {
        btnExcluir.style.display = 'none';
    }
    
    // Limpar input file
    const inputFile = document.getElementById('inputFoto');
    if (inputFile) {
        inputFile.value = '';
    }
    
    //mostrarAlerta('Foto removida!', 'info');
}

// Função para obter a foto capturada (usar ao salvar cliente)
function obterFotoCapturada() {
    return fotoCapturadaBase64;
}


// 🆕 FUNÇÃO PARA RESETAR COMPLETAMENTE A ÁREA DO CLIENTE
function resetarAreaCliente() {
    // Encontrar o card de Dados do Cliente e resetar completamente
    const dadosClienteCard = document.querySelector('.card').parentNode;
    if (dadosClienteCard) {
        const primeiroCard = dadosClienteCard.querySelector('.card');
        if (primeiroCard) {
            primeiroCard.innerHTML = `
                <div class="card-header">
                    <div class="card-title">Dados do Cliente</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Cliente</label>
                    <input type="text" class="form-control" id="clientePedido" placeholder="Clique para selecionar cliente..." readonly onclick="abrirSeletorCliente()">
                </div>
            `;
        }
    }
}
// 🆕 FUNÇÃO PARA ATUALIZAR INTERFACE APÓS SELEÇÃO DE CLIENTE
function atualizarInterfaceClienteSelecionado(nome, endereco, telefone, limiteCredito) {
    console.log('🖥️ Atualizando interface com cliente:', nome);
    
    // 1️⃣ ATUALIZAR CAMPO PRINCIPAL
    const clientePedido = document.getElementById('clientePedido');
    if (clientePedido) {
        clientePedido.value = nome;
        clientePedido.style.borderColor = '#28a745';
        clientePedido.style.backgroundColor = '#d4edda';
        console.log('✅ Campo clientePedido atualizado');
    }
    
    // 2️⃣ CRIAR/ATUALIZAR ÁREA DE DADOS DO CLIENTE
    const cardCliente = clientePedido ? clientePedido.closest('.card') : null;
    if (cardCliente) {
        // Remover dados existentes se houver
        const dadosExistentes = cardCliente.querySelector('#dadosClienteSelecionado');
        if (dadosExistentes) {
            dadosExistentes.remove();
        }
        
        // Criar nova área de dados
        const dadosCliente = document.createElement('div');
        dadosCliente.id = 'dadosClienteSelecionado';
        dadosCliente.innerHTML = `
            <div style="background: #d4edda; padding: 15px; border-radius: 8px; margin-top: 10px; border: 1px solid #c3e6cb;">
                <div style="font-size: 14px; color: #155724;">
                    <div style="font-weight: bold; margin-bottom: 8px;">
                        ✅ Cliente selecionado: ${nome}
                    </div>
                    <div style="font-size: 12px; opacity: 0.8;">
                        <div>Endereço: ${endereco || 'N/I'}</div>
                        <div>Telefone: ${telefone || 'N/I'}</div>
                        <div>Limite: R$ ${parseFloat(limiteCredito || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2})}</div>
                    </div>
                </div>
            </div>
        `;
        
        cardCliente.appendChild(dadosCliente);
        console.log('✅ Área de dados do cliente criada');
    }
    
    // 3️⃣ MOSTRAR GRUPO DE CONDIÇÃO DE PAGAMENTO
    const condicaoPagamentoGroup = document.getElementById('condicaoPagamentoGroup');
    if (condicaoPagamentoGroup) {
        condicaoPagamentoGroup.style.display = 'block';
        console.log('✅ Grupo de condição de pagamento exibido');
    }
    
    console.log('🎉 Interface atualizada com sucesso!');
}

// ✅ NOVA FUNÇÃO: Marcar cliente com restrição na interface
function marcarClienteComRestricao(validacaoV0603) {
    // Adicionar indicador visual de restrição no campo do cliente
    const campoCliente = document.getElementById('clientePedido');
    if (campoCliente) {
        // Adicionar classe CSS para destacar restrição
        campoCliente.style.borderColor = '#ff6b6b';
        campoCliente.style.borderWidth = '2px';
        
        // Adicionar tooltip com informações da restrição
        campoCliente.title = `⚠️ ATENÇÃO: ${validacaoV0603.mensagem}`;
    }
    
    // Salvar dados da validação para uso posterior no salvamento
    window.validacaoClienteAtual = validacaoV0603;
    
    console.log('✅ Cliente marcado com restrição V0603');
}

// TESTE INICIAL - Verificar se a função está carregada
console.log('=== FUNÇÕES DE CÂMERA CARREGADAS ===');
console.log('tirarFoto:', typeof tirarFoto);
console.log('selecionarFoto:', typeof selecionarFoto);
console.log('processarFoto:', typeof processarFoto);

// OTIMIZAÇÃO DE PERFORMANCE
// Reduzir chamadas desnecessárias
let lastSearchTime = 0;
const SEARCH_DELAY = 300; // 300ms entre buscas

function debounceSearch(func) {
    return function(...args) {
        const now = Date.now();
        if (now - lastSearchTime > SEARCH_DELAY) {
            lastSearchTime = now;
            func.apply(this, args);
        }
    };
}

// Aplicar debounce nas buscas principais
const originalBuscarPedidos = window.buscarPedidos;
if (originalBuscarPedidos) {
    window.buscarPedidos = debounceSearch(originalBuscarPedidos);
}

/**
 * Função para salvar cliente - Adicionar ao vie_scripts_principais.js
 */
function salvarCliente() {
    // Buscar elementos do formulário
    const cnpjCpf = document.querySelector('input[name="cnpj_cpf"]')?.value || '';
    const nome = document.querySelector('input[name="nome"]')?.value || '';
    const fantasia = document.querySelector('input[name="fantasia"]')?.value || '';
    const inscricaoEstadual = document.querySelector('input[name="inscricao_estadual"]')?.value || '';
    const email = document.querySelector('input[name="email"]')?.value || '';
    const endereco = document.querySelector('input[name="endereco"]')?.value || '';
    const numero = document.querySelector('input[name="numero"]')?.value || '';
    const complemento = document.querySelector('input[name="complemento"]')?.value || '';
    const bairro = document.querySelector('input[name="bairro"]')?.value || '';
    const cidade = document.querySelector('input[name="cidade"]')?.value || '';
    const cep = document.querySelector('input[name="cep"]')?.value || '';
    const telefone = document.querySelector('input[name="telefone"]')?.value || '';
    const celular = document.querySelector('input[name="celular"]')?.value || '';
    const observacao = document.querySelector('textarea[name="observacao"]')?.value || '';
    
    // Validações básicas
    if (!cnpjCpf.trim()) {
        alert('Por favor, informe o CNPJ/CPF');
        return;
    }
    
    if (!nome.trim()) {
        alert('Por favor, informe o nome/razão social');
        return;
    }
    
    if (!cidade.trim()) {
        alert('Por favor, informe a cidade');
        return;
    }
    
    // Preparar dados para envio
    const dadosCliente = {
        cnpj_cpf: cnpjCpf,
        nome: nome,
        fantasia: fantasia,
        inscricao_estadual: inscricaoEstadual,
        email: email,
        endereco: endereco,
        numero: numero,
        complemento: complemento,
        bairro: bairro,
        cidade: cidade,
        cep: cep,
        telefone: telefone,
        celular: celular,
        observacao: observacao
    };
    
    // Mostrar indicador de carregamento
    const botaoSalvar = document.querySelector('.btn-success');
    if (botaoSalvar) {
        botaoSalvar.disabled = true;
        botaoSalvar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
    }
    
    // Fazer requisição AJAX
    fetch('app.php?action=salvar_cliente', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(dadosCliente)
    })
    .then(response => response.json())
.then(data => {
    console.log('Resposta do servidor:', data);
    
    if (data.success) {
        // Mostrar mensagem de sucesso
        alert('Cliente cadastrado com sucesso!\nCódigo: ' + (data.cod_pessoa || 'N/A') + '\nNome: ' + (data.nome || nome));
        
        // LIMPAR FORMULÁRIO IMEDIATAMENTE
        console.log('Iniciando limpeza do formulário...');
        limparFormularioClienteCompleto();
        
        // Fechar modal após delay curto
        setTimeout(function() {
            closeModal('cadastroClienteModal'); // ID correto sem prefixo
            
            // Atualizar lista de pessoas se estiver na tela
            if (typeof buscarPessoas === 'function') {
                console.log('Atualizando lista de pessoas...');
                buscarPessoas();
            }
            
            console.log('Modal fechado e lista atualizada');
        }, 800);
        
    } else {
        alert('Erro ao cadastrar cliente:\n' + (data.message || 'Erro desconhecido'));
    }
})
    .catch(error => {
        console.error('Erro na requisição:', error);
        alert('Erro de comunicação com o servidor');
    })
    .finally(() => {
        // Restaurar botão
        if (botaoSalvar) {
            botaoSalvar.disabled = false;
            botaoSalvar.innerHTML = '<i class="fas fa-save"></i> Salvar Cliente';
        }
    });
}

/**
 * Função para limpar formulário de cliente
 */
function limparFormularioCliente() {
    const inputs = document.querySelectorAll('#modalCadastroCliente input, #modalCadastroCliente textarea');
    inputs.forEach(input => {
        input.value = '';
    });
}

/**
 * Função para validar CNPJ/CPF em tempo real
 */
function validarCnpjCpf(elemento) {
    let valor = elemento.value.replace(/[^0-9]/g, '');
    
    if (valor.length === 11) {
        // Formatar como CPF: 000.000.000-00
        valor = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        elemento.nextElementSibling.textContent = '✓ CPF Válido';
        elemento.nextElementSibling.style.color = 'green';
    } else if (valor.length === 14) {
        // Formatar como CNPJ: 00.000.000/0001-00
        valor = valor.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        elemento.nextElementSibling.textContent = '✓ CNPJ Válido';
        elemento.nextElementSibling.style.color = 'green';
    } else {
        elemento.nextElementSibling.textContent = 'CNPJ deve ter 14 dígitos, CPF deve ter 11 dígitos';
        elemento.nextElementSibling.style.color = 'red';
    }
    
    elemento.value = valor;
}


// =============================================
// FUNÇÕES DA FOTO DO CLIENTE
// =============================================

// Variável global para armazenar a foto
let fotoClienteBase64 = null;

/**
 * Selecionar foto do arquivo
 */
function selecionarFoto() {
    const inputFoto = document.getElementById('inputFoto');
    if (inputFoto) {
        inputFoto.click();
    }
}

/**
 * Processar foto selecionada
 */
function processarFoto(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Validar tipo de arquivo
        if (!file.type.match('image.*')) {
            alert('Por favor, selecione apenas arquivos de imagem.');
            return;
        }
        
        // Validar tamanho (máximo 2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('A imagem deve ter no máximo 2MB.');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            // Redimensionar e otimizar a imagem
            redimensionarImagem(e.target.result, function(imagemOtimizada) {
                // Armazenar na variável global
                fotoClienteBase64 = imagemOtimizada;
                
                // Mostrar preview
                exibirPreviewFoto(imagemOtimizada);
                
                console.log('Foto processada e armazenada');
            });
        };
        reader.readAsDataURL(file);
    }
}

/**
 * Redimensionar imagem para otimizar
 */
function redimensionarImagem(imagemDataUrl, callback) {
    const img = new Image();
    img.onload = function() {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        
        // Definir tamanho máximo
        const maxWidth = 300;
        const maxHeight = 300;
        
        let { width, height } = img;
        
        // Calcular novas dimensões mantendo proporção
        if (width > height) {
            if (width > maxWidth) {
                height = height * maxWidth / width;
                width = maxWidth;
            }
        } else {
            if (height > maxHeight) {
                width = width * maxHeight / height;
                height = maxHeight;
            }
        }
        
        // Redimensionar
        canvas.width = width;
        canvas.height = height;
        
        ctx.drawImage(img, 0, 0, width, height);
        
        // Converter para base64 com qualidade reduzida
        const imagemOtimizada = canvas.toDataURL('image/jpeg', 0.8);
        callback(imagemOtimizada);
    };
    img.src = imagemDataUrl;
}

/**
 * Exibir preview da foto
 */
function exibirPreviewFoto(imagemDataUrl) {
    const previewFoto = document.getElementById('previewFoto');
    if (previewFoto) {
        previewFoto.innerHTML = `<img src="${imagemDataUrl}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;">`;
        
        // Mostrar botão excluir
        const btnExcluir = document.getElementById('btnExcluirFoto');
        if (btnExcluir) {
            btnExcluir.style.display = 'inline-block';
        }
    }
}

/**
 * Excluir foto
 */
function excluirFoto() {
    // Confirmar exclusão
    if (confirm('Deseja excluir a foto?')) {
        limparFoto();
    }
}

/**
 * Tirar foto com câmera (funcionalidade básica)
 */
function tirarFoto() {
    // Por enquanto, redirecionar para seleção de arquivo
    // Em uma implementação completa, aqui abriria a câmera
    alert('Funcionalidade de câmera será implementada em breve.\nPor favor, use "Selecionar Foto" por enquanto.');
    selecionarFoto();
}

// =============================================
// FUNÇÃO PARA OBTER FOTO COMO BLOB
// =============================================

/**
 * Converter base64 para Blob para envio ao servidor
 */
function base64ToBlob(base64Data) {
    if (!base64Data) return null;
    
    // Remover o prefixo data:image/jpeg;base64,
    const base64 = base64Data.split(',')[1];
    const byteCharacters = atob(base64);
    const byteNumbers = new Array(byteCharacters.length);
    
    for (let i = 0; i < byteCharacters.length; i++) {
        byteNumbers[i] = byteCharacters.charCodeAt(i);
    }
    
    const byteArray = new Uint8Array(byteNumbers);
    return new Blob([byteArray], { type: 'image/jpeg' });
}/**
 * Função para normalizar texto (remover acentos + maiúsculo)
 */
function normalizarTexto(texto) {
    if (!texto) return '';
    
    return texto
        .toString()
        .toUpperCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '') // Remove acentos
        .replace(/[^A-Z0-9\s\-\.\/]/g, '') // Remove caracteres especiais exceto espaços, hífens, pontos e barras
        .trim();
}

/**
 * Aplicar normalização em um campo
 */
function aplicarNormalizacao(elemento) {
    if (elemento && elemento.value) {
        elemento.value = normalizarTexto(elemento.value);
    }
}

/**
 * Aplicar normalização automática em todos os campos de texto
 */
function aplicarNormalizacaoAutomatica() {
    const camposTexto = [
        'nomeCliente', 'fantasiaCliente', 'enderecoCliente', 
        'complementoCliente', 'bairroCliente', 'cidadeCliente'
    ];
    
    camposTexto.forEach(campoId => {
        const elemento = document.getElementById(campoId);
        if (elemento) {
            // Aplicar normalização quando sair do campo (onblur)
            elemento.addEventListener('blur', function() {
                aplicarNormalizacao(this);
            });
        }
    });
}

// Função para abrir seletor de cliente
function abrirSeletorCliente() {
    document.getElementById('seletorClienteModal').classList.add('show');
    // Limpar busca anterior
    document.getElementById('searchClienteSelector').value = '';
    document.getElementById('tipoBuscaClienteSelector').value = '';
    document.getElementById('clientesSelectorList').innerHTML = `
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p>Digite um termo de busca para encontrar clientes</p>
        </div>
    `;
}

// Nova função para cálculo reverso (quando usuário altera preço diretamente)
function calcularDescontoReverso() {
    const precoOriginal = produtoSelecionado ? produtoSelecionado.precoOriginal : 0;
    const precoAtual = parseFloat(document.getElementById('precoProduto').value) || 0;
    
    if (precoOriginal > 0) {
        const descontoCalculado = ((precoOriginal - precoAtual) / precoOriginal) * 100;
        document.getElementById('descontoProduto').value = Math.max(0, descontoCalculado).toFixed(2);
    }
    
    // Verificar preço mínimo
    if (produtoSelecionado && produtoSelecionado.precoMinimo > 0 && precoAtual < produtoSelecionado.precoMinimo) {
        alert(`Preço de venda está menor que o mínimo permitido (R$ ${produtoSelecionado.precoMinimo.toFixed(2)}). Ajustando para o preço mínimo.`);
        document.getElementById('precoProduto').value = produtoSelecionado.precoMinimo.toFixed(2);
        
        // Recalcular desconto baseado no preço mínimo
        const novoDesconto = ((precoOriginal - produtoSelecionado.precoMinimo) / precoOriginal) * 100;
        document.getElementById('descontoProduto').value = Math.max(0, novoDesconto).toFixed(2);
    }
    
    // Recalcular total
    const quantidade = parseFloat(document.getElementById('quantidadeProduto').value) || 1;
    const pm = parseFloat(document.getElementById('pmProduto').value) || 1;
    const total = quantidade * pm * precoAtual;
    
    document.getElementById('totalProduto').textContent = 
        'R$ ' + total.toLocaleString('pt-BR', {minimumFractionDigits: 2});
}