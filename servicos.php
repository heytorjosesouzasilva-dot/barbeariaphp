<?php
include("conexao.php");
exigirLogin();

/* ---- LISTAR (aceita busca) ---- */
if (isset($_GET['listar'])) {
    $res = consulta("SELECT * FROM servico WHERE nome LIKE ? ORDER BY nome", "s", "%" . trim($_GET['busca']) . "%");

    if (mysqli_num_rows($res) == 0) {
        echo '<tr><td colspan="6" class="vazio">Nenhum serviço encontrado.</td></tr>';
    }
    while ($s = mysqli_fetch_assoc($res)) {
        $nome = h($s['nome']);
        $ativo = "Não";
        if ($s['ativo'] == 1) { $ativo = "Sim"; }
        echo "<tr>
                <td>{$s['id_servico']}</td>
                <td>$nome</td>
                <td>R$ " . number_format($s['preco_base'], 2, ',', '.') . "</td>
                <td>{$s['duracao_minutos']} min</td>
                <td>$ativo</td>
                <td>
                  <button class='btn btn-primary btn-sm' data-id='{$s['id_servico']}' data-nome='$nome'
                          data-preco_base='{$s['preco_base']}' data-duracao_minutos='{$s['duracao_minutos']}'
                          data-ativo='{$s['ativo']}' onclick='editar(this)'>Editar</button>
                  <button class='btn btn-danger btn-sm' onclick='excluir({$s['id_servico']})'>Excluir</button>
                </td>
              </tr>";
    }
    exit;
}

/* ---- SALVAR / EXCLUIR ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'];

    if ($acao === 'salvar') {
        $id      = (int)$_POST['id'];
        $nome    = trim($_POST['nome']);
        $preco   = (float)$_POST['preco_base'];
        $duracao = (int)$_POST['duracao_minutos'];
        $ativo   = (int)$_POST['ativo'];

        if ($nome === '' || $preco < 0 || $duracao <= 0) {
            echo "ERRO:Preencha nome, preço e duração corretamente.";
            exit;
        }

        if ($id > 0) {
            $ok = consulta("UPDATE servico SET nome=?, preco_base=?, duracao_minutos=?, ativo=? WHERE id_servico=?",
                           "sdiii", $nome, $preco, $duracao, $ativo, $id);
        } else {
            $ok = consulta("INSERT INTO servico (nome, preco_base, duracao_minutos, ativo) VALUES (?, ?, ?, ?)",
                           "sdii", $nome, $preco, $duracao, $ativo);
        }
        if ($ok) {
            echo "OK:Serviço salvo com sucesso!";
        } else {
            echo "ERRO:" . mysqli_error($conexao);
        }
        exit;
    }

    if ($acao === 'excluir') {
        $ok = consulta("DELETE FROM servico WHERE id_servico=?", "i", (int)$_POST['id']);
        if ($ok) {
            echo "OK:Serviço excluído com sucesso!";
        } else {
            echo "ERRO:Não é possível excluir (pode estar em uso em agendamentos).";
        }
        exit;
    }
}

$paginaAtiva = 'servicos';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Serviços - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include("menu.php"); ?>

<main class="conteudo">
  <div class="topbar">
    <div>
      <h1>Tipos de Serviço</h1>
      <p class="subtitulo" style="margin-bottom:0;">Serviços oferecidos pela barbearia</p>
    </div>
    <button class="btn btn-primary" onclick="novo()">+ Novo Serviço</button>
  </div>

  <div id="msg" class="msg"></div>

  <div class="formulario" id="formulario" style="display:none;">
    <h3>Cadastro de Serviço</h3>
    <form>
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id">

      <div class="form-row">
        <div class="form-group"><label>Nome do Serviço *</label><input type="text" name="nome" required></div>
        <div class="form-group"><label>Preço Base (R$) *</label><input type="number" name="preco_base" step="0.01" min="0" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Duração (min) *</label><input type="number" name="duracao_minutos" min="1" value="30" required></div>
        <div class="form-group">
          <label>Ativo?</label>
          <select name="ativo">
            <option value="1">Sim</option>
            <option value="0">Não</option>
          </select>
        </div>
      </div>

      <div class="acoes">
        <button type="submit" class="btn btn-primary">Salvar</button>
        <button type="button" class="btn btn-secondary" onclick="fechar()">Cancelar</button>
      </div>
    </form>
  </div>

  <div class="formulario">
    <div class="form-group">
      <label>Buscar</label>
      <input type="text" id="busca" placeholder="Pesquisar por nome do serviço...">
    </div>
  </div>

  <table>
    <thead>
      <tr><th>ID</th><th>Nome</th><th>Preço</th><th>Duração</th><th>Ativo</th><th>Ações</th></tr>
    </thead>
    <tbody id="tabela">
      <tr><td colspan="6" class="vazio">Carregando...</td></tr>
    </tbody>
  </table>
</main>

<script>
function atualizar() {
  carregar("listar=1&busca=" + encodeURIComponent(document.getElementById("busca").value), "tabela");
}
function excluir(id) { confirmarEnvio("Excluir este serviço?", "excluir", id); }

iniciar();
</script>

</body>
</html>
