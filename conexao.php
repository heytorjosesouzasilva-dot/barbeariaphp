<?php
// ==========================================================
// Conexão com o banco + sessão + funções usadas em TODAS as páginas.
// Incluir no topo de cada página.
// ==========================================================
session_start();
date_default_timezone_set('America/Sao_Paulo');   // evita o aviso de fuso horário do PHP antigo

$conexao = mysqli_connect("localhost", "root", "usbw", "barbearia");
if (!$conexao) {
    die("Erro na conexão: " . mysqli_connect_error());
}
mysqli_set_charset($conexao, "utf8mb4");

// Se não estiver logado, volta para o login (usar nas páginas internas)
function exigirLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Protege um texto antes de mostrar na tela
function h($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Executa um comando SQL trocando cada "?" por um valor protegido (evita SQL Injection).
// $tipos diz o tipo de cada valor, na ordem: s = texto, i = número inteiro, d = número decimal.
// Ex.: consulta("SELECT * FROM servico WHERE nome LIKE ?", "s", "%corte%");
// Devolve o resultado do SELECT, ou true/false para INSERT, UPDATE e DELETE.
function consulta($sql, $tipos = "") {
    global $conexao;
    $valores = func_get_args();      // lista com: $sql, $tipos e depois os valores
    $partes = explode("?", $sql);    // o SQL cortado em cada "?"
    $comando = $partes[0];
    for ($i = 0; $i < count($partes) - 1; $i++) {
        $v = $valores[$i + 2];
        if ($v === null) {
            $v = "NULL";
        } elseif ($tipos[$i] == "i") {
            $v = (int)$v;
        } elseif ($tipos[$i] == "d") {
            $v = (float)$v;
        } else {
            $v = "'" . mysqli_real_escape_string($conexao, $v) . "'";
        }
        $comando = $comando . $v . $partes[$i + 1];
    }
    return mysqli_query($conexao, $comando);
}

// Devolve o primeiro valor de uma consulta (ex.: um COUNT ou uma SOMA)
function valor($sql) {
    $resultado = consulta($sql);
    if ($resultado) {
        $linha = mysqli_fetch_row($resultado);
        return $linha[0];
    }
    return 0;
}

// Formata um valor em reais. Ex.: 1234.5 → "R$ 1.234,50"
function dinheiro($v) {
    return "R$ " . number_format($v, 2, ',', '.');
}

// Responde ao JavaScript ("OK:mensagem" ou "ERRO:mensagem") e encerra a página
function responder($ok, $msgOk, $msgErro) {
    if ($ok) {
        echo "OK:$msgOk";
    } else {
        echo "ERRO:$msgErro";
    }
    exit;
}

// Etiqueta colorida. O style.css da barbearia não tem .badge, então o estilo vai direto na etiqueta.
// $tipo: info, primary, ok, erro ou aviso
function badge($texto, $tipo) {
    $cores = array(
        'info'    => '#e0e7ff; color:#3730a3',
        'primary' => '#fef3c7; color:#92400e',
        'ok'      => '#d1fae5; color:#065f46',
        'erro'    => '#fee2e2; color:#991b1b',
        'aviso'   => '#fed7aa; color:#9a3412'
    );
    return "<span style='display:inline-block; padding:3px 10px; border-radius:12px; font-size:.78rem; font-weight:600; background:" . $cores[$tipo] . "'>" . h($texto) . "</span>";
}
?>
