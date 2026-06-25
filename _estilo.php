<?php
// _estilo.php — incluir no <head> de cada página
?>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
*{ margin:0; padding:0; box-sizing:border-box; }

:root{
    --bg1:#ffe6f2;
    --bg2:#f3e8ff;
    --card:rgba(255,255,255,.88);
    --pink:#ff8fc7;
    --pink-dark:#ff5ca8;
    --purple:#c7a4ff;
    --purple-dark:#a97de8;
    --brown:#c47a3a;
    --cream:#fff8f0;
    --text:#5c4b6a;
    --muted:#9a88aa;
    --border:rgba(255,143,199,.35);
    --shadow:0 15px 40px rgba(255,143,199,.22);
}

body{
    min-height:100vh;
    font-family:'DM Sans',sans-serif;
    background:linear-gradient(135deg,var(--bg1),var(--bg2),#dff7ff);
    color:var(--text);
}

input,select,textarea{
    width:100%;
    padding:12px 15px;
    margin-bottom:14px;
    border-radius:18px;
    border:2px solid #ffd4eb;
    font-family:'DM Sans',sans-serif;
    font-size:14px;
    color:var(--text);
    background:#fff;
    transition:border .2s;
}
input:focus,select:focus,textarea:focus{
    outline:none;
    border-color:var(--pink);
}

button{
    padding:12px 22px;
    border:none;
    border-radius:20px;
    background:linear-gradient(135deg,var(--pink),var(--purple));
    color:#fff;
    font-family:'DM Sans',sans-serif;
    font-weight:700;
    font-size:14px;
    cursor:pointer;
    transition:opacity .2s;
}
button:hover{ opacity:.88; }

.btn-outline{
    background:transparent;
    border:2px solid var(--pink);
    color:var(--pink-dark);
}

a{ color:var(--pink-dark); text-decoration:none; font-weight:600; }
a:hover{ text-decoration:underline; }

.msg-erro{
    background:#fff0f3;
    border:2px solid #ffb8cf;
    color:#d6417a;
    padding:10px 14px;
    border-radius:15px;
    margin-bottom:12px;
    font-size:14px;
}
.msg-ok{
    background:#eefdf4;
    border:2px solid #b4f5cc;
    color:#3f9b63;
    padding:10px 14px;
    border-radius:15px;
    margin-bottom:12px;
    font-size:14px;
}

/* badges */
.badge{
    display:inline-block;
    padding:3px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:700;
}
.badge-suave    { background:#fff0f8; color:#ff8fc7; border:1.5px solid #ff8fc7; }
.badge-medio    { background:#f3e8ff; color:#a97de8; border:1.5px solid #c7a4ff; }
.badge-forte    { background:#fde8ff; color:#c7a4ff; border:1.5px solid #a97de8; }
.badge-espresso { background:#f5ece0; color:#8b5e3c; border:1.5px solid #c47a3a; }
.badge-cappuccino{background:#fff4e0; color:#b07000; border:1.5px solid #f5c642; }
.badge-latte    { background:#fff8f0; color:#c47a3a; border:1.5px solid #f0b97a; }
.badge-coado    { background:#f0f8ee; color:#4a8c3f; border:1.5px solid #88cc80; }
.badge-gelado   { background:#e8f5ff; color:#3a7ec4; border:1.5px solid #7abff0; }
.badge-outro    { background:#f5f5f5; color:#888;    border:1.5px solid #ccc; }

/* estrelas */
.estrelas{ color:#f5c542; letter-spacing:2px; }
</style>
