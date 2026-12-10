<?php
include("conexao.php");

// ---------- SAIR: login.php?sair=1 ----------
if (isset($_GET['sair'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Se já está logado, vai direto para o dashboard
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = "";

// ---------- ENTRAR ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    if ($email === '' || $senha === '') {
        $erro = "Preencha e-mail e senha.";
    } else {
        $resultado = consulta("SELECT id, nome, senha FROM usuarios WHERE email = ?", "s", $email);
        $usuario = false;
        if ($resultado) {
            $usuario = mysqli_fetch_assoc($resultado);
        }

        // OBS.: só o e-mail é conferido; a senha NÃO está sendo conferida (como no seu código original).
        if ($usuario) {
            $_SESSION['usuario_id']   = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            header("Location: index.php");
            exit;
        }
        $erro = "E-mail ou senha incorretos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Login - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh;">

  <div class="formulario" style="width:360px; margin:0;">
    <h1 style="text-align:center;">💈 BarberManager</h1>
    <p class="subtitulo" style="text-align:center;">Acesse sua conta para continuar</p>

    <?php if ($erro != "") { ?>
      <div class="msg erro"><?= h($erro) ?></div>
    <?php } ?>

    <form method="post">
      <div class="form-group" style="margin-bottom:15px;">
        <label>E-mail</label>
        <input type="email" name="email" required autofocus>
      </div>
      <div class="form-group" style="margin-bottom:15px;">
        <label>Senha</label>
        <input type="password" name="senha" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Entrar</button>
    </form>

    <p style="margin-top:18px; text-align:center; color:#6b7280; font-size:.85rem;">
      <strong>Usuário de teste</strong><br>
      admin@barber.com · 123456
    </p>
  </div>

</body>
</html>
