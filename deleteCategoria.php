<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Categorias.php';

exigirAdministrador();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método não permitido.');
}

$token = $_POST['csrf_token'] ?? '';
$tokenSessao = $_SESSION['csrf_excluir'] ?? '';

if (!is_string($token) || !is_string($tokenSessao) || $tokenSessao === '' || !hash_equals($tokenSessao, $token)) {
    $_SESSION['msg'] = 'Erro: confirmação inválida. Atualize a página e tente novamente.';
    header('Location: listCategoria.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    if ($id === false || $id === null) {
        throw new RuntimeException('ID inválido.');
    }

    $model = new Categorias();
    if (!$model->delete((int)$id)) {
        throw new RuntimeException('Registro não encontrado.');
    }

    $_SESSION['msg'] = 'Registro excluído com sucesso.';
} catch (PDOException $e) {
    error_log('deleteCategoria.php: ' . $e->getMessage());
    $_SESSION['msg'] = 'Não foi possível excluir: verifique se existem produtos vinculados a esta categoria.';
} catch (Throwable $e) {
    $_SESSION['msg'] = $e->getMessage();
}

header('Location: listCategoria.php');
exit;