<?php
include "conex.php";

$msg         = "";
$erro        = "";
$token_valido = false;
$token = isset($_GET['token'])  ? trim($_GET['token'])
       : (isset($_POST['token'])? trim($_POST['token']) : '');

if ($token) {
    $stmt = $conex->prepare("SELECT email, expiracao FROM recuperacao_senha WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $linha = $res->fetch_assoc();
        if (strtotime($linha['expiracao']) > time()) {
            $token_valido       = true;
            $email_recuperacao  = $linha['email'];
        } else {
            $erro = "Link expirado 🥺 Pede um novo na página anterior.";
        }
    } else {
        $erro = "Link inválido ou já usado 💔 Pede um novo.";
    }
    $stmt->close();
} else {
    $erro = "Nenhum token encontrado. Acessa pelo link do e-mail 💌";
}

if (isset($_POST['nova_senha']) && $token_valido) {
    $s1 = trim($_POST['senha1']);
    $s2 = trim($_POST['senha2']);

    if ($s1 !== $s2) {
        $erro = "As senhas não batem 💕 Tenta de novo!";
        $token_valido = true;
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[\W_]).{8,}$/', $s1)) {
        $erro = "Senha fraquinha! Usa maiúscula, número e símbolo 🔒";
        $token_valido = true;
    } else {
        $hash = password_hash($s1, PASSWORD_DEFAULT);
        $upd  = $conex->prepare("UPDATE cad_user SET senha = ? WHERE emailnumero = ?");
        $upd->bind_param("ss", $hash, $email_recuperacao);
        $upd->execute();

        $del = $conex->prepare("DELETE FROM recuperacao_senha WHERE token = ?");
        $del->bind_param("s", $token);
        $del->execute();

        $msg         = "Senha redefinida! Agora é só entrar 💖";
        $token_valido = false;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Café ☕ Nova Senha</title>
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
button[type=submit]{ width:100%; padding:14px; }
.voltar{ margin-top:16px; font-size:13px; }
</style>
</head>
<body>
<div class="card">
    <h1>Nova senha 🔑💖</h1>
    <p class="sub">Cria uma senha nova e volta a tomar café!</p>

    <?php if ($msg)  echo "<div class='msg-ok'>$msg <a href='login.php'>Ir pro login</a></div>"; ?>
    <?php if ($erro) echo "<div class='msg-erro'>$erro</div>"; ?>

    <?php if ($token_valido): ?>
    <form method="post">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="password" name="senha1" placeholder="Nova senha" required>
        <input type="password" name="senha2" placeholder="Confirmar nova senha" required>
        <button type="submit" name="nova_senha">Salvar senha 🌸</button>
    </form>
    <?php elseif (!$msg): ?>
    <p class="voltar"><a href="senha.php">Pedir novo link</a></p>
    <?php endif; ?>
</div>
</body>
</html>
