<?php
include "conex.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require __DIR__ . '/vendor/autoload.php';

// ── COLOCA AQUI A SENHA DE APP DO GMAIL ──────────────────────────────────────
// myaccount.google.com > Segurança > Verificação em duas etapas > Senhas de app
define('GMAIL_USER', 'gegeorodriguessilva@gmail.com');
define('GMAIL_PASS', 'uvsf byrh powl wnad');

$msg  = "";
$erro = "";

if (isset($_POST['recuperar'])) {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Coloca um e-mail válido, amor 💌";
    } else {
        $stmt = $conex->prepare("SELECT id FROM cad_user WHERE emailnumero = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $token     = bin2hex(random_bytes(32));
            $expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $del = $conex->prepare("DELETE FROM recuperacao_senha WHERE email = ?");
            $del->bind_param("s", $email);
            $del->execute();

            $ins = $conex->prepare("INSERT INTO recuperacao_senha (email, token, expiracao) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $email, $token, $expiracao);
            $ins->execute();

            $link = "http://localhost/cafezes/nova_senha.php?token=$token";

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = GMAIL_USER;
                $mail->Password   = GMAIL_PASS;
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom(GMAIL_USER, 'Café ☕');
                $mail->addAddress($email);
                $mail->Subject = 'Recuperação de senha — Café ☕';
                $mail->Body    =
                    "Oi! 💖\n\n" .
                    "Você pediu pra redefinir sua senha.\n\n" .
                    "Clica no link abaixo (válido por 1 hora):\n\n$link\n\n" .
                    "Se não foi você, pode ignorar este e-mail 🌸";

                $mail->send();
                $msg = "E-mail enviado! Vai lá verificar sua caixa 💌";
            } catch (Exception $e) {
                $erro = "Erro ao enviar e-mail: " . $mail->ErrorInfo;
            }
        } else {
            $msg = "Se esse e-mail existir, você vai receber o link 🌸";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Café ☕ Recuperar Senha</title>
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
    <h1>Esqueceu a senha? 🥺</h1>
    <p class="sub">Sem drama! Coloca seu e-mail que a gente te ajuda 💕</p>

    <?php if ($msg)  echo "<div class='msg-ok'>$msg</div>"; ?>
    <?php if ($erro) echo "<div class='msg-erro'>$erro</div>"; ?>

    <form method="post">
        <input type="email" name="email" placeholder="Seu e-mail cadastrado" required>
        <button type="submit" name="recuperar">Enviar link 🌸</button>
    </form>

    <p class="voltar"><a href="login.php">← Voltar pro login</a></p>
</div>
</body>
</html>
