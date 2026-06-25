<?php
session_start();
header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

if (isset($_GET['logout'])) {
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

include "conex.php";

$usuario    = $_SESSION['usuario'];
$usuario_id = (int)$_SESSION['id'];
$msg        = "";
$erro       = "";
$pagina     = isset($_GET['pagina']) ? $_GET['pagina'] : 'cadastrar';

// ── CADASTRAR CAFÉ ────────────────────────────────────────────────────────────
if (isset($_POST['cadastrar_cafe'])) {
    $nome        = trim($_POST['nome']);
    $tipo        = trim($_POST['tipo']);
    $intensidade = trim($_POST['intensidade']);
    $nota        = trim($_POST['nota']);
    $avaliacao   = (int)$_POST['avaliacao'];

    if (empty($nome)) {
        $erro = "Coloca o nome do café, amor! ☕";
    } else {
        $stmt = $conex->prepare(
            "INSERT INTO cafes (usuario_id, nome, tipo, intensidade, nota, avaliacao)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("issssi", $usuario_id, $nome, $tipo, $intensidade, $nota, $avaliacao);
        $stmt->execute() ? $msg = "Café registrado! ☕💖" : $erro = "Erro: " . $conex->error;
        $stmt->close();
    }
    $pagina = 'cadastrar';
}

// ── EDITAR CAFÉ ───────────────────────────────────────────────────────────────
if (isset($_POST['salvar_edicao'])) {
    $id_cafe     = (int)$_POST['id_cafe'];
    $nome        = trim($_POST['nome']);
    $tipo        = trim($_POST['tipo']);
    $intensidade = trim($_POST['intensidade']);
    $nota        = trim($_POST['nota']);
    $avaliacao   = (int)$_POST['avaliacao'];

    if (empty($nome)) {
        $erro = "Nome não pode ficar vazio! ☕";
    } else {
        $stmt = $conex->prepare(
            "UPDATE cafes SET nome=?, tipo=?, intensidade=?, nota=?, avaliacao=?
             WHERE id=? AND usuario_id=?"
        );
        $stmt->bind_param("ssssiis", $nome, $tipo, $intensidade, $nota, $avaliacao, $id_cafe, $usuario_id);

        // Corrigindo ordem dos tipos
        $stmt->close();
        $stmt = $conex->prepare(
            "UPDATE cafes SET nome=?, tipo=?, intensidade=?, nota=?, avaliacao=?
             WHERE id=? AND usuario_id=?"
        );
        $stmt->bind_param("ssssiii", $nome, $tipo, $intensidade, $nota, $avaliacao, $id_cafe, $usuario_id);
        $stmt->execute() ? $msg = "Café atualizado! ✨" : $erro = "Erro: " . $conex->error;
        $stmt->close();
    }
    $pagina = 'consultar';
}

// ── DELETAR CAFÉ ──────────────────────────────────────────────────────────────
if (isset($_GET['deletar'])) {
    $id_del = (int)$_GET['deletar'];
    $stmt   = $conex->prepare("DELETE FROM cafes WHERE id=? AND usuario_id=?");
    $stmt->bind_param("ii", $id_del, $usuario_id);
    $stmt->execute();
    $stmt->close();
    header("Location: telainicial.php?pagina=consultar&msg=deletado");
    exit();
}
if (isset($_GET['msg']) && $_GET['msg'] === 'deletado') $msg = "Café removido! 🗑️";

// ── BUSCA CAFÉ PARA EDITAR ────────────────────────────────────────────────────
$cafe_editar = null;
if (isset($_GET['editar'])) {
    $pagina  = 'editar';
    $id_edit = (int)$_GET['editar'];
    $stmt    = $conex->prepare("SELECT * FROM cafes WHERE id=? AND usuario_id=?");
    $stmt->bind_param("ii", $id_edit, $usuario_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) $cafe_editar = $res->fetch_assoc();
    $stmt->close();
}

// ── FILTROS E LISTAGEM ────────────────────────────────────────────────────────
$f_tipo        = isset($_GET['f_tipo'])        ? trim($_GET['f_tipo'])        : '';
$f_intensidade = isset($_GET['f_intensidade']) ? trim($_GET['f_intensidade']) : '';
$f_nome        = isset($_GET['f_nome'])        ? trim($_GET['f_nome'])        : '';
$f_avaliacao   = isset($_GET['f_avaliacao'])   ? trim($_GET['f_avaliacao'])   : '';

$where  = "WHERE usuario_id=?";
$params = [$usuario_id];
$types  = "i";

if ($f_tipo)        { $where .= " AND tipo=?";        $params[] = $f_tipo;        $types .= "s"; }
if ($f_intensidade) { $where .= " AND intensidade=?"; $params[] = $f_intensidade; $types .= "s"; }
if ($f_nome)        { $where .= " AND nome LIKE ?";   $params[] = "%$f_nome%";    $types .= "s"; }
if ($f_avaliacao)   { $where .= " AND avaliacao=?";   $params[] = (int)$f_avaliacao; $types .= "i"; }

$cafes = [];
$stmt  = $conex->prepare("SELECT * FROM cafes $where ORDER BY created_at DESC");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $cafes[] = $row;
$stmt->close();

// Contadores sidebar
$total    = count($cafes);
$tipos_cnt = [];
foreach ($cafes as $c) {
    $tipos_cnt[$c['tipo']] = ($tipos_cnt[$c['tipo']] ?? 0) + 1;
}
arsort($tipos_cnt);
$fav = $tipos_cnt ? array_key_first($tipos_cnt) : '—';

function estrelas($n) {
    return str_repeat('★', $n) . str_repeat('☆', 5-$n);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Café ☕ Meus Cafés</title>
<?php include "_estilo.php"; ?>
<style>
body{ display:flex; min-height:100vh; }

/* ── SIDEBAR ── */
.sidebar{
    width:220px;
    min-height:100vh;
    background:rgba(255,255,255,.7);
    backdrop-filter:blur(20px);
    border-right:2px solid var(--border);
    display:flex;
    flex-direction:column;
    padding:25px 0;
    flex-shrink:0;
    box-shadow:4px 0 20px rgba(255,143,199,.12);
}

.sidebar .logo{
    font-family:'Syne',sans-serif;
    font-size:20px;
    color:var(--pink-dark);
    text-align:center;
    padding:0 15px 20px;
    border-bottom:1.5px solid var(--border);
    margin-bottom:10px;
}

.sidebar a{
    display:block;
    color:var(--text);
    text-decoration:none;
    padding:12px 20px;
    font-size:14px;
    font-weight:500;
    border-left:3px solid transparent;
    transition:all .2s;
}
.sidebar a:hover,
.sidebar a.ativo{
    background:rgba(255,143,199,.12);
    border-left:3px solid var(--pink);
    color:var(--pink-dark);
    text-decoration:none;
}

.sidebar .resumo{
    margin:15px 12px;
    background:linear-gradient(135deg,rgba(255,143,199,.15),rgba(199,164,255,.15));
    border-radius:18px;
    padding:14px;
    font-size:13px;
    line-height:2;
    border:1.5px solid var(--border);
    color:var(--text);
}
.sidebar .resumo strong{
    font-family:'Syne',sans-serif;
    font-size:14px;
    color:var(--pink-dark);
}

.sidebar .usuario{
    padding:15px 20px 0;
    font-size:12px;
    color:var(--muted);
    word-break:break-all;
}

.sidebar .sair{
    margin-top:auto;
    padding:15px 12px 0;
}
.sidebar .sair a{
    display:block;
    text-align:center;
    background:rgba(255,90,150,.1);
    border:1.5px solid rgba(255,90,150,.3);
    border-radius:18px;
    color:#e0436a;
    padding:10px;
    border-left:none !important;
    font-weight:700;
}
.sidebar .sair a:hover{
    background:rgba(255,90,150,.2);
    border-left:none !important;
}

/* ── CONTEÚDO ── */
.conteudo{
    flex:1;
    padding:30px 35px;
}

.conteudo h1{
    font-family:'Syne',sans-serif;
    color:var(--text);
    margin-bottom:4px;
}
.conteudo .sub{
    font-size:13px;
    color:var(--muted);
    margin-bottom:22px;
}

/* ── CARD FORMULÁRIO ── */
.form-card{
    background:var(--card);
    border-radius:28px;
    padding:30px 35px;
    border:2px solid rgba(255,255,255,.7);
    box-shadow:var(--shadow);
    max-width:480px;
}
.form-card h2{
    font-family:'Syne',sans-serif;
    color:var(--text);
    margin-bottom:18px;
    font-size:20px;
}

/* ── FILTROS ── */
.filtros{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:flex-end;
    background:rgba(255,255,255,.75);
    border-radius:22px;
    padding:18px 22px;
    margin-bottom:22px;
    border:2px solid rgba(255,255,255,.8);
    box-shadow:0 4px 15px rgba(255,143,199,.1);
}
.filtros > div label{
    display:block;
    font-size:11px;
    font-weight:700;
    color:var(--muted);
    margin-bottom:4px;
    text-transform:uppercase;
    letter-spacing:.5px;
}
.filtros input,
.filtros select{
    margin-bottom:0;
    width:auto;
    min-width:120px;
    font-size:13px;
}
.filtros button{ font-size:13px; padding:10px 16px; }

/* ── TABELA ── */
.tbl-wrap{
    background:rgba(255,255,255,.75);
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 4px 20px rgba(255,143,199,.1);
}
table{
    width:100%;
    border-collapse:collapse;
    font-size:13px;
}
th{
    background:linear-gradient(135deg,rgba(255,143,199,.2),rgba(199,164,255,.2));
    color:var(--text);
    font-weight:700;
    font-family:'Syne',sans-serif;
    padding:12px 14px;
    text-align:left;
    border-bottom:1.5px solid var(--border);
}
td{
    padding:11px 14px;
    color:var(--text);
    border-bottom:1px solid rgba(255,143,199,.1);
    vertical-align:middle;
}
tr:last-child td{ border-bottom:none; }
tr:hover td{ background:rgba(255,143,199,.05); }

.estrelas{ color:#f5c542; }
.contagem{ font-size:12px; color:var(--muted); margin-top:10px; }

/* ações */
.acao-link{ font-size:18px; text-decoration:none; margin:0 3px; }
</style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<div class="sidebar">
    <div class="logo">☕ Café</div>

    <a href="?pagina=cadastrar" class="<?= $pagina==='cadastrar'?'ativo':'' ?>">➕ Novo Café</a>
    <a href="?pagina=consultar" class="<?= in_array($pagina,['consultar','editar'])?'ativo':'' ?>">🔍 Meus Cafés</a>

    <div class="resumo">
        <strong>Resumo</strong><br>
        ☕ Total: <?= $total ?><br>
        💖 Favorito: <?= ucfirst($fav) ?><br>
        ✨ Registros: <?= $total ?>
    </div>

    <div class="usuario">👤 <?= htmlspecialchars($usuario) ?></div>

    <div class="sair">
        <a href="?logout=1">🚪 Sair</a>
    </div>
</div>

<!-- ═══════════════ CONTEÚDO ═══════════════ -->
<div class="conteudo">

    <h1>Meus Cafés ☕💕</h1>
    <p class="sub">Registra, consulta e edita seus cafés favoritos!</p>

    <?php if ($msg)  echo "<div class='msg-ok'>$msg</div>"; ?>
    <?php if ($erro) echo "<div class='msg-erro'>$erro</div>"; ?>

    <?php
    // ════ CADASTRAR ════
    if ($pagina === 'cadastrar'): ?>

    <div class="form-card">
        <h2>Novo Café ☕</h2>
        <form method="post">
            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Nome do café</label>
            <input type="text" name="nome" placeholder="Ex: Etiópia Yirgacheffe" required>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Tipo</label>
            <select name="tipo">
                <option value="espresso">Espresso</option>
                <option value="cappuccino">Cappuccino</option>
                <option value="latte">Latte</option>
                <option value="coado" selected>Coado</option>
                <option value="gelado">Gelado</option>
                <option value="outro">Outro</option>
            </select>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Intensidade</label>
            <select name="intensidade">
                <option value="suave">Suave</option>
                <option value="medio" selected>Médio</option>
                <option value="forte">Forte</option>
            </select>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Avaliação (1-5 ★)</label>
            <select name="avaliacao">
                <?php for($i=1;$i<=5;$i++) echo "<option value='$i'" . ($i==3?' selected':'') . ">$i ★</option>"; ?>
            </select>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Nota / Aroma</label>
            <textarea name="nota" rows="3" placeholder="Ex: notas de frutas vermelhas, achocolatado... 🍓" style="border-radius:18px;"></textarea>

            <button type="submit" name="cadastrar_cafe" style="width:100%;padding:14px;">Registrar Café ☕</button>
        </form>
    </div>

    <?php
    // ════ EDITAR ════
    elseif ($pagina === 'editar' && $cafe_editar): ?>

    <div class="form-card">
        <h2>Editar Café ✏️</h2>
        <form method="post">
            <input type="hidden" name="id_cafe" value="<?= $cafe_editar['id'] ?>">

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Nome do café</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($cafe_editar['nome']) ?>" required>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Tipo</label>
            <select name="tipo">
                <?php foreach(['espresso','cappuccino','latte','coado','gelado','outro'] as $t):?>
                <option value="<?=$t?>" <?= $cafe_editar['tipo']===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                <?php endforeach; ?>
            </select>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Intensidade</label>
            <select name="intensidade">
                <?php foreach(['suave','medio','forte'] as $i):?>
                <option value="<?=$i?>" <?= $cafe_editar['intensidade']===$i?'selected':'' ?>><?= ucfirst($i) ?></option>
                <?php endforeach; ?>
            </select>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Avaliação</label>
            <select name="avaliacao">
                <?php for($i=1;$i<=5;$i++) echo "<option value='$i'" . ($cafe_editar['avaliacao']==$i?' selected':'') . ">$i ★</option>"; ?>
            </select>

            <label style="font-size:13px;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Nota / Aroma</label>
            <textarea name="nota" rows="3" style="border-radius:18px;"><?= htmlspecialchars($cafe_editar['nota']) ?></textarea>

            <div style="display:flex;gap:10px;margin-top:4px;">
                <button type="submit" name="salvar_edicao" style="flex:1;padding:13px;">Salvar ✨</button>
                <a href="?pagina=consultar"><button type="button" class="btn-outline" style="flex:1;padding:13px;">Cancelar</button></a>
            </div>
        </form>
    </div>

    <?php
    // ════ CONSULTAR ════
    else: ?>

    <!-- Filtros -->
    <form method="get">
        <input type="hidden" name="pagina" value="consultar">
        <div class="filtros">
            <div>
                <label>Nome</label>
                <input name="f_nome" type="text" placeholder="Buscar..." value="<?= htmlspecialchars($f_nome) ?>">
            </div>
            <div>
                <label>Tipo</label>
                <select name="f_tipo">
                    <option value="">Todos</option>
                    <?php foreach(['espresso','cappuccino','latte','coado','gelado','outro'] as $t):?>
                    <option value="<?=$t?>" <?= $f_tipo===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Intensidade</label>
                <select name="f_intensidade">
                    <option value="">Todas</option>
                    <?php foreach(['suave','medio','forte'] as $i):?>
                    <option value="<?=$i?>" <?= $f_intensidade===$i?'selected':'' ?>><?= ucfirst($i) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Avaliação</label>
                <select name="f_avaliacao">
                    <option value="">Todas</option>
                    <?php for($i=5;$i>=1;$i--) echo "<option value='$i'" . ($f_avaliacao==$i?' selected':'') . ">$i ★</option>"; ?>
                </select>
            </div>
            <div style="display:flex;gap:8px;align-items:flex-end;">
                <button type="submit">🔍 Filtrar</button>
                <a href="?pagina=consultar"><button type="button" class="btn-outline">✖</button></a>
            </div>
        </div>
    </form>

    <?php if (empty($cafes)): ?>
        <p style="color:var(--muted);text-align:center;margin-top:30px;">Nenhum café encontrado. Bora registrar um! ☕</p>
    <?php else: ?>
    <div class="tbl-wrap">
    <table>
        <tr>
            <th>Nome</th>
            <th>Tipo</th>
            <th>Intensidade</th>
            <th>Avaliação</th>
            <th>Nota</th>
            <th>Registrado em</th>
            <th>Ações</th>
        </tr>
        <?php foreach ($cafes as $c): ?>
        <tr>
            <td><strong><?= htmlspecialchars($c['nome']) ?></strong></td>
            <td><span class="badge badge-<?= $c['tipo'] ?>"><?= ucfirst($c['tipo']) ?></span></td>
            <td><span class="badge badge-<?= $c['intensidade'] ?>"><?= ucfirst($c['intensidade']) ?></span></td>
            <td><span class="estrelas"><?= estrelas($c['avaliacao']) ?></span></td>
            <td style="max-width:180px;font-size:12px;color:var(--muted);"><?= htmlspecialchars($c['nota']) ?></td>
            <td style="font-size:12px;color:var(--muted);"><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
            <td>
                <a class="acao-link" href="?editar=<?= $c['id'] ?>" title="Editar">✏️</a>
                <a class="acao-link" href="?deletar=<?= $c['id'] ?>&pagina=consultar"
                   onclick="return confirm('Remover esse café? ☕')" title="Deletar">🗑️</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <p class="contagem">Mostrando <?= count($cafes) ?> café(s) 💕</p>
    <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
