<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Categorias.php';

exigirAdministrador();

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['msg'] = 'ID de categoria inválido.';
    header('Location: listCategoria.php');
    exit;
}

$model = new Categorias();
$registro = $model->findById((int) $id);
if (!$registro) {
    $_SESSION['msg'] = 'Categoria não encontrada.';
    header('Location: listCategoria.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Solicitação inválida.');
    }

    $nome = trim((string)($_POST['nome'] ?? ''));
    $descricao = trim((string)($_POST['descricao'] ?? ''));

    if ($nome === '' || mb_strlen($nome) > 200) {
        $erro = 'Informe um nome válido com até 200 caracteres.';
    } elseif (mb_strlen($descricao) > 65535) {
        $erro = 'Descrição muito longa.';
    } else {
        try {
            $model->formData = [
                'id' => (int)$id,
                'nome' => $nome,
                'descricao' => $descricao,
            ];

            $atualizado = $model->update((int) $id);
        } catch (Throwable $ex) {
            $erro = $ex->getMessage();
            $atualizado = false;
        }

        if ($atualizado) {
            $_SESSION['msg'] = 'Categoria atualizada com sucesso.';
            header('Location: listCategoria.php');
            exit;
        }

        if ($erro === '') {
            $erro = 'Não foi possível atualizar a categoria.';
        }
    }

    $registro['nome'] = $nome;
    $registro['descricao'] = $descricao;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Editar Categorias</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/cadastro.css">
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
</head>

<body><?php include 'header.php'; ?>
    <main class="form-container">
        <div class="acoes">
            <h2>Editar Categoria #<?= (int) $id ?></h2><a class="btn-novo" href="listCategoria.php">Voltar à lista</a>
        </div><?php if ($erro): ?>

            <p role="alert"><?= e($erro) ?></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <label for="nome">Nome</label>
            <input type="text" id="nome" name="nome" required maxlength="200" value="<?= e($registro['nome']) ?>">

            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" rows="4" maxlength="65535"><?= e($registro['descricao']) ?></textarea>

            <button class="btn-salvar" type="submit">Salvar alterações</button>
            
        </form>
    </main>
    <?php include 'footer.php'; ?>
</body>

</html>