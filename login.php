<?php
session_start();
include "conex.php";

$erro = "";

if (isset($_POST['entrar'])) {
    $emailnumero = trim($_POST['emailnumero']);
    $senha       = trim($_POST['senha']);

    $is_email    = filter_var($emailnumero, FILTER_VALIDATE_EMAIL);
    $is_telefone = preg_match('/^[0-9]{10,11}$/', $emailnumero);

    if (!$is_email && !$is_telefone) {
        $erro = "Coloca um e-mail válido ou número com DDD 💌";
    } else {
        $stmt = $conex->prepare("SELECT id, emailnumero, senha FROM cad_user WHERE emailnumero = ?");
        $stmt->bind_param("s", $emailnumero);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $u = $res->fetch_assoc();
            if (password_verify($senha, $u['senha'])) {
                $_SESSION['usuario']     = $u['emailnumero'];
                $_SESSION['id']          = $u['id'];
                $_SESSION['emailnumero'] = $u['emailnumero'];
                header("Location: telainicial.php");
                exit();
            } else {
                $erro = "Senha errada, amor 🥺";
            }
        } else {
            $erro = "Usuário não encontrado 💔";
        }
        $stmt->close();
    }
}

$novo = isset($_GET['novo']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Café ☕ Login</title>
<?php include "_estilo.php"; ?>
<style>
body{ display:flex; justify-content:center; align-items:center; }

.card{
    width:400px;
    background:var(--card);
    backdrop-filter:blur(15px);
    border-radius:35px;
    padding:40px;
    border:3px solid rgba(255,255,255,.7);
    box-shadow:var(--shadow);
    text-align:center;
}
.card h1{ font-family:'Syne',sans-serif; color:var(--text); margin-bottom:6px; }
.card .sub{ font-size:13px; color:var(--muted); margin-bottom:22px; }
button[type=submit]{ width:100%; padding:14px; font-size:15px; }
.links{ margin-top:16px; font-size:13px; color:var(--muted); }
.links a{ display:block; margin-top:6px; }
</style>
</head>
<body>

<div class="card">
    <h1>Bem-vinda ☕✨</h1>
    <p class="sub">Entra na sua conta e bora tomar café!</p>

    <?php if ($novo)  echo "<div class='msg-ok'>Conta criada! Agora é só entrar 💖</div>"; ?>
    <?php if ($erro)  echo "<div class='msg-erro'>$erro</div>"; ?>

    <form method="post">
        <input type="text"     name="emailnumero" placeholder="E-mail ou telefone" required autocomplete="off">
        <input type="password" name="senha"        placeholder="Senha" required>
        <button type="submit" name="entrar">Entrar 💕</button>
    </form>

    <div class="links">
        <a href="senha.php">Esqueci minha senha 🌸</a>
        <a href="cadastro.php">Criar conta nova</a>
    </div>
</div>

</body>
</html>
