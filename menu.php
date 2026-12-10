<?php
// Topo de TODAS as páginas internas: <head> + menu + JavaScript comum.
// Antes de incluir, a página define $titulo e $paginaAtiva.
$nomeUsuario = $_SESSION['usuario_nome'];
$paginas = array(
    'index'        => 'Início',
    'funcionarios' => 'Funcionários',
    'servicos'     => 'Serviços',
    'agendamentos' => 'Agendamentos',
    'financeiro'   => 'Financeiro',
    'clientes'     => 'Clientes'
);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $titulo ?> - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="marca">💈 BarberManager</a>
  <?php
  foreach ($paginas as $arquivo => $nome) {
      $classe = "";
      if ($arquivo == $paginaAtiva) {
          $classe = " class='ativo'";
      }
      echo "<a href='$arquivo.php'$classe>$nome</a>";
  }
  ?>
  <span style="margin-left:auto; color:#cbd5e1; font-size:.9rem;">👤 <?= h($nomeUsuario) ?></span>
  <a href="login.php?sair=1">🚪 Sair</a>
</nav>

<script>
// ===== JavaScript usado por TODAS as telas =====
// Cada tela tem um <form> dentro de #formulario e define a função atualizar() (recarrega a lista).

// Mensagem verde ("ok") ou vermelha ("erro") por 4 segundos
function mostrar(texto, tipo) {
  var el = document.getElementById("msg");
  el.textContent = texto;
  el.className = "msg " + tipo;
  setTimeout(function() { el.className = "msg"; el.textContent = ""; }, 4000);
}

// Pede ao PHP as linhas <tr> da lista e coloca dentro da tabela
function carregar(parametros, idTabela) {
  fetch(location.pathname + "?" + parametros)
    .then(function(r) { return r.text(); })
    .then(function(html) { document.getElementById(idTabela).innerHTML = html; });
}

// Recarrega a lista usando o campo de busca (o Financeiro troca por outra)
function atualizar() {
  carregar("listar=1&busca=" + encodeURIComponent(document.getElementById("busca").value), "tabela");
}

// O que fazer depois de salvar/excluir (o Financeiro troca por um reload da página)
function aposMudar() { atualizar(); }

// Envia dados ao PHP. Ele responde "OK:mensagem" ou "ERRO:mensagem"
function enviar(dados, fecharForm) {
  fetch(location.pathname, { method: "POST", body: dados })
    .then(function(r) { return r.text(); })
    .then(function(txt) {
      if (txt.indexOf("OK:") === 0) {
        mostrar(txt.substring(3), "ok");
        if (fecharForm) { fechar(); }
        aposMudar();
      } else {
        mostrar(txt.substring(5), "erro");
      }
    });
}

// Pergunta e, se confirmar, manda o PHP executar a ação (ex.: excluir) para o registro "id"
function confirmarEnvio(pergunta, acao, id) {
  if (!confirm(pergunta)) { return; }
  var dados = new FormData();
  dados.append("acao", acao);
  dados.append("id", id);
  enviar(dados, false);
}

function pegarForm() { return document.querySelector("#formulario form"); }

function abrir() {
  document.getElementById("formulario").style.display = "block";
  var campo = pegarForm().querySelector("input[type=text]");
  if (campo) { campo.focus(); }
}

function novo() {
  var form = pegarForm();
  form.reset();
  form.elements["id"].value = "";
  abrir();
}

function fechar() {
  var form = pegarForm();
  form.reset();
  form.elements["id"].value = "";
  document.getElementById("formulario").style.display = "none";
}

// Preenche o formulário: cada data-xxx do botão vai para o campo com name="xxx"
function editar(botao) {
  var form = pegarForm();
  form.reset();
  for (var campo in botao.dataset) {
    if (form.elements[campo]) { form.elements[campo].value = botao.dataset[campo]; }
  }
  abrir();
}

// Liga o formulário (AJAX), a busca (se existir) e carrega a lista ao abrir a página
function iniciar() {
  var form = pegarForm();
  form.onsubmit = function(e) {
    e.preventDefault();
    enviar(new FormData(form), true);
  };

  var busca = document.getElementById("busca");
  if (busca) {
    var timer;
    busca.oninput = function() {
      clearTimeout(timer);
      timer = setTimeout(atualizar, 300); // espera 300 ms depois da última tecla
    };
  }
  atualizar();
}
</script>
