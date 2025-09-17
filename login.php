<?php
/**
 * /login.php
 * Página de Login - MVC - Atualizado com conversão para maiúsculo
 */

session_start();

require_once 'controllers/con_auth.php';

// Verificar se já está logado
$authController = new AuthController();
if ($authController->isLogged()) {
    header('Location: app.php');
    exit;
}

// Processar login se for POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController->login();
}

// Mostrar formulário de login
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fire Sistemas - Força de Vendas</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .delivery-icon {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
            box-shadow: 0 8px 20px rgba(255,107,107,0.3);
        }

        .title {
            color: #2c3e50;
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .subtitle {
            color: #7f8c8d;
            font-size: 14px;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #3498db;
            font-size: 18px;
            z-index: 2;
        }

        .form-control {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
            text-transform: uppercase; /* Converter automaticamente para maiúsculo */
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }

        .form-control::placeholder {
            color: #bdc3c7;
            text-transform: none; /* Placeholder em texto normal */
        }

        .remember-section {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }

        .remember-checkbox {
            display: flex;
            align-items: center;
            font-size: 14px;
            color: #7f8c8d;
            cursor: pointer;
        }

        .remember-checkbox input {
            margin-right: 8px;
            transform: scale(1.2);
        }

        .login-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52,152,219,0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .loading {
            display: none;
        }

        .loading.show {
            display: inline-block;
            margin-right: 10px;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }

        .alert-danger {
            background-color: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background-color: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .caps-info {
            font-size: 12px;
            color: #7f8c8d;
            text-align: center;
            margin-bottom: 10px;
            opacity: 0.8;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
                margin: 10px;
            }
            
            .title {
                font-size: 20px;
            }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="login-container fade-in">
        <div class="header">
            <div class="delivery-icon">
                <i class="fas fa-truck"></i>
            </div>
            <h1 class="title">Força de Vendas</h1>
            <p class="subtitle">Sistema de Vendas Mobile</p>
        </div>

        <div class="logo-section">
            <div style="background: linear-gradient(45deg, #e74c3c, #c0392b); color: white; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                <h2 style="margin: 0; font-size: 18px;">🔥 FIRE SISTEMAS</h2>
                <p style="margin: 5px 0 0 0; font-size: 12px; opacity: 0.9;">Automação Comercial</p>
            </div>
        </div>

        <form id="loginForm" method="POST">
            <div class="alert alert-danger" id="errorAlert"></div>
            <div class="alert alert-success" id="successAlert"></div>

            <div class="caps-info">
                <i class="fas fa-info-circle"></i> Texto automaticamente convertido para MAIÚSCULO
            </div>

            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" class="form-control" name="usuario" id="usuario" placeholder="Usuário" required autocomplete="username">
            </div>

            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" class="form-control" name="senha" id="senha" placeholder="Senha" required autocomplete="current-password">
            </div>

            <div class="remember-section">
                <label class="remember-checkbox">
                    <input type="checkbox" name="lembrar" id="lembrar">
                    <span>Lembrar credenciais</span>
                </label>
            </div>

            <button type="submit" class="login-btn" id="loginBtn">
                <span class="loading" id="loadingSpinner">
                    <div class="loading-spinner"></div>
                </span>
                <span id="btnText">
                    <i class="fas fa-sign-in-alt"></i> Entrar
                </span>
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('loginForm');
            const btn = document.getElementById('loginBtn');
            const btnText = document.getElementById('btnText');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const errorAlert = document.getElementById('errorAlert');
            const successAlert = document.getElementById('successAlert');
            const usuarioInput = document.getElementById('usuario');
            const senhaInput = document.getElementById('senha');
            const lembrarCheck = document.getElementById('lembrar');

            // Carregar credenciais salvas
            if (localStorage.getItem('lembrar_usuario')) {
                usuarioInput.value = localStorage.getItem('usuario_salvo') || '';
                senhaInput.value = localStorage.getItem('senha_salva') || '';
                lembrarCheck.checked = true;
            }

            // Converter automaticamente para maiúsculo enquanto digita
            usuarioInput.addEventListener('input', function() {
                const cursorPos = this.selectionStart;
                this.value = this.value.toUpperCase();
                this.setSelectionRange(cursorPos, cursorPos);
            });

            senhaInput.addEventListener('input', function() {
                const cursorPos = this.selectionStart;
                this.value = this.value.toUpperCase();
                this.setSelectionRange(cursorPos, cursorPos);
            });

            // Função para mostrar alerta
            function showAlert(element, message) {
                element.textContent = message;
                element.style.display = 'block';
                setTimeout(() => {
                    element.style.display = 'none';
                }, 5000);
            }

            // Função para esconder alertas
            function hideAlerts() {
                errorAlert.style.display = 'none';
                successAlert.style.display = 'none';
            }

            // Submit do formulário
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                hideAlerts();
                
                // Validação básica
                if (!usuarioInput.value.trim() || !senhaInput.value.trim()) {
                    showAlert(errorAlert, 'Por favor, preencha todos os campos');
                    return;
                }

                // Garantir que os valores estão em maiúsculo antes de enviar
                usuarioInput.value = usuarioInput.value.toUpperCase();
                senhaInput.value = senhaInput.value.toUpperCase();

                // Estado de carregamento
                btn.disabled = true;
                btnText.style.display = 'none';
                loadingSpinner.classList.add('show');

                // Salvar credenciais se solicitado
                if (lembrarCheck.checked) {
                    localStorage.setItem('lembrar_usuario', 'true');
                    localStorage.setItem('usuario_salvo', usuarioInput.value);
                    localStorage.setItem('senha_salva', senhaInput.value);
                } else {
                    localStorage.removeItem('lembrar_usuario');
                    localStorage.removeItem('usuario_salvo');
                    localStorage.removeItem('senha_salva');
                }

                // Enviar dados
                const formData = new FormData(form);
                
                fetch('login.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(successAlert, 'Login realizado com sucesso!');
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1500);
                    } else {
                        showAlert(errorAlert, data.message || 'Erro ao fazer login');
                        btn.disabled = false;
                        btnText.style.display = 'inline';
                        loadingSpinner.classList.remove('show');
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    showAlert(errorAlert, 'Erro de conexão. Tente novamente.');
                    btn.disabled = false;
                    btnText.style.display = 'inline';
                    loadingSpinner.classList.remove('show');
                });
            });

            // Enter nos inputs
            usuarioInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    senhaInput.focus();
                }
            });

            senhaInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    form.dispatchEvent(new Event('submit'));
                }
            });

            // Prevenir paste de texto em minúsculo
            usuarioInput.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedText = (e.clipboardData || window.clipboardData).getData('text');
                this.value = pastedText.toUpperCase();
            });

            senhaInput.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedText = (e.clipboardData || window.clipboardData).getData('text');
                this.value = pastedText.toUpperCase();
            });
        });
    </script>
</body>
</html>