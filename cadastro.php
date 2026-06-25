<?php
session_start();
include "conex.php";

function validarSenhaForte($senha) {
    if (strlen($senha) < 8)              return false;
    if (!preg_match('/[A-Z]/', $senha))  return false;
    if (!preg_match('/[a-z]/', $senha))  return false;
    if (!preg_match('/[0-9]/', $senha))  return false;
    if (!preg_match('/[\W_]/', $senha))  return false;
    return true;
}

$erro   = "";
$sucesso = "";

if (isset($_POST['enviar'])) {
    $emailnumero = trim($_POST['emailnumero']);
    $senha       = trim($_POST['senha']);
    $senha2      = trim($_POST['senha2']);

    // Valida email ou telefone
    $is_email    = filter_var($emailnumero, FILTER_VALIDATE_EMAIL);
    $is_telefone = preg_match('/^[0-9]{10,11}$/', $emailnumero);

    if (!$is_email && !$is_telefone) {
        $erro = "Coloca um e-mail válido ou número com DDD (10-11 dígitos) 🌸";
    } elseif ($senha !== $senha2) {
        $erro = "As senhas não batem, amor! Tenta de novo 💕";
    } elseif (!validarSenhaForte($senha)) {
        $erro = "Senha fraquinha! Use maiúscula, minúscula, número e símbolo 🔒";
    } else {
        // Verifica duplicata
        $chk = $conex->prepare("SELECT id FROM cad_user WHERE emailnumero = ?");
        $chk->bind_param("s", $emailnumero);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $erro = "Esse e-mail/número já está cadastrado 💌";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $conex->prepare("INSERT INTO cad_user (emailnumero, senha) VALUES (?, ?)");
            $stmt->bind_param("ss", $emailnumero, $hash);

            if ($stmt->execute()) {
                header("Location: login.php?novo=1");
                exit();
            } else {
                $erro = "Erro ao cadastrar: " . $conex->error;
            }
            $stmt->close();
        }
        $chk->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Café ☕ Cadastro</title>
<?php include "_estilo.php"; ?>
<style>
body{ display:flex; justify-content:center; align-items:center; }

.card{
    width:420px;
    background:var(--card);
    backdrop-filter:blur(15px);
    border-radius:35px;
    padding:40px;
    border:3px solid rgba(255,255,255,.7);
    box-shadow:var(--shadow);
}

.card h1{
    font-family:'Syne',sans-serif;
    color:var(--text);
    margin-bottom:6px;
}
.card .sub{
    font-size:13px;
    color:var(--muted);
    margin-bottom:22px;
}
.login-link{
    margin-top:18px;
    text-align:center;
    font-size:14px;
    color:var(--muted);
}
button[type=submit]{ width:100%; padding:14px; font-size:15px; }
</style>
</head>
<body>

<div class="card">
    <h1>Cadastro ☕💖</h1>
    <p class="sub">Cria sua conta e começa a registrar seus cafés!</p>

    <?php if ($erro)   echo "<div class='msg-erro'>$erro</div>"; ?>
    <?php if ($sucesso)echo "<div class='msg-ok'>$sucesso</div>"; ?>

    <form method="post">
        <input type="text" name="emailnumero" placeholder="E-mail ou telefone (com DDD)" required autocomplete="off">
        <input type="password" name="senha"  placeholder="Senha (mín. 8 car., maiúsc., núm., símbolo)" required>
        <input type="password" name="senha2" placeholder="Confirmar senha" required>
        <button type="submit" name="enviar">Criar conta 🌸</button>
    </form>

    <p class="login-link">
        Já tem conta? <a href="login.php">Fazer login</a>
    </p>
</div>

</body>
</html>
