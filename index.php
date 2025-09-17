<?php
/**
 * /index.php
 * Fire Sistemas - Força de Vendas
 * Página Principal / Ponto de Entrada
 */

session_start();
require_once 'config/con_database.php';
require_once 'models/mod_auth.php';

// Verificar se já está logado
$auth = new AuthModel();
if ($auth->isLogged()) {
    header('Location: app.php');
    exit;
}

// Se não está logado, redirecionar para login
header('Location: login.php');
exit;
?>