<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/app/Config/Conn.php';

$erro = '';

if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'sucesso') {
    $sucesso = 'Cadastro realizado com sucesso! Faça login para continuar.';
} else {
    $sucesso = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $senha = (string)($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $erro = 'Informe e-mail e senha para continuar.';
    } else {
        try {
            $conn = new Conn();
            $stmt = $conn->conectar()->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();

            if ($usuario) {
                $senhaBanco = (string)($usuario['senha'] ?? '');
                $senhaValida = false;

                if (password_verify($senha, $senhaBanco) || hash_equals($senhaBanco, $senha)) {
                    $senhaValida = true;
                }

                if ($senhaValida) {
                    $_SESSION['usuario_id'] = (int)$usuario['id_usuario'];
                    $_SESSION['usuario_nome'] = (string)$usuario['nome'];
                    $_SESSION['usuario_email'] = (string)$usuario['email'];

                    header('Location: index.php');
                    exit;
                }
            }

            $erro = 'E-mail ou senha inválidos.';
        } catch (Throwable $e) {
            error_log('login.php: ' . $e->getMessage());
            $erro = 'Não foi possível fazer login no momento.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <style>
        body {
            background: linear-gradient(180deg, #f6f8fb 0%, #edf2f8 100%);
        }

        .login-page {
            min-height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
            padding: 30px 28px;
        }

        .login-box h1 {
            text-align: center;
            margin-bottom: 10px;
            color: #2c3e50;
            font-size: 2rem;
        }

        .login-box .subtitulo {
            text-align: center;
            color: #607085;
            margin-bottom: 25px;
        }

        .campo {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 18px;
        }

        .campo label {
            color: #2c3e50;
            font-weight: 600;
        }

        .campo input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dfe7ef;
            border-radius: 10px;
            font-size: 1rem;
            background: #f9fbfd;
        }

        .campo input:focus {
            outline: none;
            border-color: #e67e22;
            box-shadow: 0 0 0 4px rgba(230, 126, 34, 0.12);
        }

        .btn-login {
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 12px 14px;
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .btn-login:hover {
            transform: translateY(-1px);
        }

        .erro {
            background: #fff1f2;
            color: #be123c;
            border: 1px solid #fbcfe8;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 0.95rem;
        }

        .login-links {
            text-align: center;
            margin-top: 18px;
            color: #607085;
            font-size: 0.95rem;
        }

        .login-links a {
            color: #e67e22;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <?php
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        include_once __DIR__ . '/header.php';
    ?>

    <main class="login-page">
        <section class="login-box">
            <h1>Login</h1>
            <p class="subtitulo">Acesse sua conta para continuar</p>

            <?php if ($erro !== ''): ?>
                <div class="erro" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($sucesso !== ''): ?>
                <div class="sucesso" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 10px 12px; border-radius: 10px; margin-bottom: 18px; font-size: 0.95rem;">
                    <?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="Digite seu e-mail" required>
                </div>

                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>
                </div>

                <button type="submit" class="btn-login">Entrar</button>
            </form>

            <div class="login-links">
                <p>Ainda não tem uma conta? <a href="cadastro.php">Cadastre-se</a></p>
            </div>
        </section>
    </main>

    <?php include_once __DIR__ . '/footer.php'; ?>
</body>
</html>
