<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Usuarios.php';

exigirAdministrador();

$estados = [
    'AC',
    'AL',
    'AP',
    'AM',
    'BA',
    'CE',
    'DF',
    'ES',
    'GO',
    'MA',
    'MT',
    'MS',
    'MG',
    'PA',
    'PB',
    'PR',
    'PE',
    'PI',
    'RJ',
    'RN',
    'RS',
    'RO',
    'RR',
    'SC',
    'SP',
    'SE',
    'TO'
];

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = $_SESSION['csrf_excluir'] ?? bin2hex(random_bytes(32));
}

if (empty($_SESSION['csrf_excluir'])) {
    $_SESSION['csrf_excluir'] = $_SESSION['csrf_token'];
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['msg'] = 'ID de usuário inválido.';
    header('Location: listUsuario.php');
    exit;
}

$model = new Usuarios();
$registro = $model->findById((int) $id);
if (!$registro) {
    $_SESSION['msg'] = 'Usuário não encontrado.';
    header('Location: listUsuario.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Solicitação inválida.');
    }

    $nome = trim((string) ($_POST['nome'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = trim((string) ($_POST['senha'] ?? ''));
    $cep = trim((string) ($_POST['cep'] ?? ''));
    $logradouro = trim((string) ($_POST['logradouro'] ?? ''));
    $numero = trim((string) ($_POST['numero'] ?? ''));
    $complemento = trim((string) ($_POST['complemento'] ?? ''));
    $bairro = trim((string) ($_POST['bairro'] ?? ''));
    $cidade = trim((string) ($_POST['cidade'] ?? ''));
    $estado = trim((string) ($_POST['estado'] ?? ''));

    if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um nome e um e-mail válido.';
    } elseif ($senha !== '' && (mb_strlen($senha) < 6 || mb_strlen($senha) > 255)) {
        $erro = 'Informe uma senha com no mínimo 6 e no máximo 255 caracteres.';
    } else {
        $model->formData = [
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
            'cep' => $cep,
            'logradouro' => $logradouro,
            'numero' => $numero,
            'complemento' => $complemento,
            'bairro' => $bairro,
            'cidade' => $cidade,
            'estado' => $estado,
        ];

        try {
            $atualizado = $model->update((int) $id);
        } catch (Throwable $ex) {
            $erro = $ex->getMessage();
            $atualizado = false;
        }

        if ($atualizado) {
            $_SESSION['msg'] = 'Usuário atualizado com sucesso.';
            header('Location: listUsuario.php');
            exit;
        }

        $erro = 'Não foi possível atualizar o usuário.';
    }

    $registro['nome'] = $nome;
    $registro['email'] = $email;
    $registro['senha'] = $senha;
    $registro['cep'] = $cep;
    $registro['logradouro'] = $logradouro;
    $registro['numero'] = $numero;
    $registro['complemento'] = $complemento;
    $registro['bairro'] = $bairro;
    $registro['cidade'] = $cidade;
    $registro['estado'] = $estado;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Editar usuário</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/cadastro.css">
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
</head>

<body><?php include 'header.php'; ?>
    <main class="form-container">
        <div class="acoes">
            <h2>Editar usuário #<?= (int) $id ?></h2><a class="btn-novo" href="listUsuario.php">Voltar à lista</a>
        </div><?php if ($erro): ?>
            <p role="alert"><?= e($erro) ?></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data"><input type="hidden" name="id" value="<?= (int) $id ?>"><input
                type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><label
                for="nome">Nome</label><input id="nome" name="nome" required maxlength="220"
                value="<?= e($registro['nome']) ?>">
            <label for="email">E-mail</label><input type="email" id="email" name="email" required maxlength="220"
                value="<?= e($registro['email']) ?>">
            <label for="senha">Nova senha</label><input type="password" id="senha" name="senha" minlength="6"
                maxlength="255" placeholder="Deixe em branco para manter a atual">
            <label for="cep">CEP</label><input type="text" id="cep" name="cep" maxlength="9"
                value="<?= e($registro['cep'] ?? '') ?>">
            <label for="logradouro">Logradouro</label><input type="text" id="logradouro" name="logradouro"
                maxlength="255" value="<?= e($registro['logradouro'] ?? '') ?>">
            <label for="numero">Número</label><input type="text" id="numero" name="numero" maxlength="20"
                value="<?= e($registro['numero'] ?? '') ?>">
            <label for="complemento">Complemento</label><input type="text" id="complemento" name="complemento"
                maxlength="100" value="<?= e($registro['complemento'] ?? '') ?>">
            <label for="bairro">Bairro</label><input type="text" id="bairro" name="bairro" maxlength="100"
                value="<?= e($registro['bairro'] ?? '') ?>">
            <label for="cidade">Cidade</label><input type="text" id="cidade" name="cidade" maxlength="100"
                value="<?= e($registro['cidade'] ?? '') ?>">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Selecione o estado</option>
                <?php foreach ($estados as $estado): ?>
                    <option value="<?= e($estado) ?>" <?= strtoupper((string) ($registro['estado'] ?? '')) === $estado ? 'selected' : '' ?>>
                        <?= e($estado) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="preview-box"><label>Foto atual:</label><img id="preview"
                    src="<?= !empty($registro['foto']) ? 'assets/img/fotos/' . rawurlencode(basename($registro['foto'])) : 'assets/img/fotos/sem_imagem.png' ?>"
                    alt="Foto do usuário" style="max-width:160px"></div><label for="foto">Trocar foto
                (opcional)</label><input type="file" id="foto" name="foto"
                accept="image/jpeg,image/png,image/webp,image/gif"><button class="btn-salvar" type="submit">Salvar
                alterações</button>
        </form>
    </main><?php include 'footer.php'; ?>

    <script>
        const cepInput = document.getElementById('cep');
        const logradouroInput = document.getElementById('logradouro');
        const bairroInput = document.getElementById('bairro');
        const cidadeInput = document.getElementById('cidade');
        const estadoSelect = document.getElementById('estado');

        if (cepInput) {
            cepInput.addEventListener('blur', function () {
                const cep = this.value.replace(/\D/g, '');
                if (cep.length !== 8) {
                    return;
                }

                fetch(`https://viacep.com.br/ws/${cep}/json/`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.erro) {
                            alert('CEP não encontrado.');
                            return;
                        }

                        if (logradouroInput) logradouroInput.value = data.logradouro || '';
                        if (bairroInput) bairroInput.value = data.bairro || '';
                        if (cidadeInput) cidadeInput.value = data.localidade || '';
                        if (estadoSelect) {
                            const uf = data.uf || '';
                            const optionExists = [...estadoSelect.options].some(opt => opt.value === uf);
                            if (optionExists) {
                                estadoSelect.value = uf;
                            }
                        }
                    })
                    .catch(() => {
                        alert('Não foi possível buscar o endereço do CEP informado.');
                    });
            });
        }
    </script>
</body>

</html>