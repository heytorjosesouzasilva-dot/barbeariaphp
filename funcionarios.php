<?php
include("conexao.php");
exigirLogin();

/* ---- LISTAR (devolve só as linhas <tr>; aceita busca) ---- */
if (isset($_GET['listar'])) {
    $like = "%" . trim($_GET['busca']) . "%";
    $res = consulta("SELECT p.id_pessoa AS id, p.nome, p.telefone, p.email, b.percentual_comissao, b.especialidade
                     FROM pessoa p
                     INNER JOIN barbeiro b ON b.id = p.id_pessoa
                     WHERE p.nome LIKE ? OR p.telefone LIKE ? OR p.email LIKE ?
                     ORDER BY p.nome", "sss", $like, $like, $like);

    if (mysqli_num_rows($res) == 0) {
        echo '<tr><td colspan="7" class="vazio">Nenhum funcionário encontrado.</td></tr>';
    }
    while ($f = mysqli_fetch_assoc($res)) {
        $nome = h($f['nome']);
        $tel = h($f['telefone']);
        $mail = h($f['email']);
        $espec = h($f['especialidade']);
        $mailTela = $mail;
        if ($mail == '') { $mailTela = '-'; }
        $especTela = $espec;
        if ($espec == '') { $especTela = '-'; }
        echo "<tr>
                <td>{$f['id']}</td>
                <td>$nome</td>
                <td>$tel</td>
                <td>$mailTela</td>
                <td>$especTela</td>
                <td>" . number_format($f['percentual_comissao'], 2, ',', '.') . "%</td>
                <td>
                  <button class='btn btn-primary btn-sm' data-id='{$f['id']}' data-nome='$nome' data-telefone='$tel'
                          data-email='$mail' data-especialidade='$espec'
                          data-percentual_comissao='{$f['percentual_comissao']}' onclick='editar(this)'>Editar</button>
                  <button class='btn btn-danger btn-sm' onclick='excluir({$f['id']})'>Excluir</button>
                </td>
              </tr>";
    }
    exit;
}

/* ---- SALVAR / EXCLUIR: devolve "OK:..." ou "ERRO:..." ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'];

    if ($acao === 'salvar') {
        $id            = (int)$_POST['id'];
        $nome          = trim($_POST['nome']);
        $telefone      = trim($_POST['telefone']);
        $email         = trim($_POST['email']);
        $especialidade = trim($_POST['especialidade']);
        $comissao      = (float)$_POST['percentual_comissao'];

        if ($nome === '' || $telefone === '') {
            echo "ERRO:Nome e telefone são obrigatórios.";
            exit;
        }
        if ($email === '') {
            $email = null; // e-mail vazio vira NULL (evita conflito na UNIQUE)
        }

        if ($id > 0) {
            $ok = consulta("UPDATE pessoa SET nome=?, telefone=?, email=? WHERE id_pessoa=?", "sssi", $nome, $telefone, $email, $id);
            if ($ok) {
                consulta("UPDATE barbeiro SET percentual_comissao=?, especialidade=? WHERE id=?", "dsi", $comissao, $especialidade, $id);
            }
            $acaoFeita = "atualizado";
        } else {
            $ok = consulta("INSERT INTO pessoa (nome, telefone, email) VALUES (?, ?, ?)", "sss", $nome, $telefone, $email);
            if ($ok) {
                consulta("INSERT INTO barbeiro (id, percentual_comissao, especialidade) VALUES (?, ?, ?)",
                         "ids", mysqli_insert_id($conexao), $comissao, $especialidade);
            }
            $acaoFeita = "cadastrado";
        }
        if ($ok) {
            echo "OK:Funcionário $acaoFeita com sucesso!";
        } else {
            echo "ERRO:" . mysqli_error($conexao);
        }
        exit;
    }

    if ($acao === 'excluir') {
        $ok = consulta("DELETE FROM pessoa WHERE id_pessoa=?", "i", (int)$_POST['id']);
        if ($ok) {
            echo "OK:Funcionário excluído com sucesso!";
        } else {
            echo "ERRO:Não é possível excluir (possui agendamentos vinculados).";
        }
        exit;
    }
}

$paginaAtiva = 'funcionarios';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Funcionários - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include("menu.php"); ?>

<main class="conteudo">
  <div class="topbar">
    <div>
      <h1>Funcionários</h1>
      <p class="subtitulo" style="margin-bottom:0;">Cadastro e gerenciamento da equipe</p>
    </div>
    <button class="btn btn-primary" onclick="novo()">+ Novo Funcionário</button>
  </div>

  <div id="msg" class="msg"></div>

  <div class="formulario" id="formulario" style="display:none;">
    <h3>Cadastro de Funcionário</h3>
    <form>
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id">

      <div class="form-row">
        <div class="form-group"><label>Nome *</label><input type="text" name="nome" required></div>
        <div class="form-group"><label>Telefone *</label><input type="text" name="telefone" placeholder="(27) 99999-9999" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>E-mail</label><input type="email" name="email"></div>
        <div class="form-group"><label>Especialidade</label><input type="text" name="especialidade" placeholder="Ex: Degradê, Barba..."></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Comissão (%) *</label>
          <input type="number" name="percentual_comissao" step="0.01" min="0" max="100" value="40" required>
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
      <input type="text" id="busca" placeholder="Pesquisar por nome, telefone ou e-mail...">
    </div>
  </div>

  <table>
    <thead>
      <tr><th>ID</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>Especialidade</th><th>Comissão</th><th>Ações</th></tr>
    </thead>
    <tbody id="tabela">
      <tr><td colspan="7" class="vazio">Carregando...</td></tr>
    </tbody>
  </table>
</main>

<script>
function atualizar() {
  carregar("listar=1&busca=" + encodeURIComponent(document.getElementById("busca").value), "tabela");
}
function excluir(id) { confirmarEnvio("Excluir este funcionário?", "excluir", id); }

iniciar();
</script>

</body>
</html>
