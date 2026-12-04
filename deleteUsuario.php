<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Usuarios.php';

exigirAdministrador();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método não permitido.');
}

if (empty($_SESSION['csrf_excluir'])) {
    $_SESSION['csrf_excluir'] = bin2hex(random_bytes(32));
}

$token = $_POST['csrf_token'] ?? '';
$tokenSessao = $_SESSION['csrf_excluir'] ?? '';

if (!is_string($token) || !is_string($tokenSessao) || $tokenSessao === '' || !hash_equals($tokenSessao, $token)) {
    $_SESSION['msg'] = 'Erro: confirmação inválida. Atualize a página e tente novamente.';
    header('Location: listUsuario.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false || $id === null) {
    $_SESSION['msg'] = 'Erro: Usuário não encontrado (ID inválido).';
    header('Location: listUsuario.php');
    exit;
}

if (isset($_SESSION['usuario_id']) && (int) $_SESSION['usuario_id'] === $id) {
    $_SESSION['msg'] = 'Erro: você não pode excluir sua própria conta enquanto estiver conectado.';
    header('Location: listUsuario.php');
    exit;
}

try {
    $del = new Usuarios();
    $del->id = $id;

    $excluido = $del->delete();

    if ($excluido) {
        $_SESSION['msg'] = 'Usuário excluído com sucesso!';
    } else {
        $_SESSION['msg'] = 'Erro: não foi possível excluir o usuário.';
    }
} catch (Throwable $e) {
    error_log('deleteUsuario.php: ' . $e->getMessage());
    $_SESSION['msg'] = 'Erro: não foi possível excluir o registro. Consulte o log do servidor.';
}

header('Location: listUsuario.php');
exit;