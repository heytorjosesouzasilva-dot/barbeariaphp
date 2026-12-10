<?php
include("conexao.php");
exigirLogin();

/* ---- Garante que a tabela cliente tenha as colunas usadas nesta página ---- */
function garantirColunasCliente() {
    global $conexao;
    $colunas = array(
        'data_nascimento' => "ADD COLUMN data_nascimento DATE NULL",
        'cpf'             => "ADD COLUMN cpf VARCHAR(11) NULL, ADD UNIQUE (cpf)",
        'pontos'          => "ADD COLUMN pontos INT NOT NULL DEFAULT 0"
    );
    foreach ($colunas as $nome => $alteracao) {
        $r = mysqli_query($conexao, "SHOW COLUMNS FROM cliente LIKE '$nome'");
        if ($r && mysqli_num_rows($r) == 0) {
            mysqli_query($conexao, "ALTER TABLE cliente $alteracao");
        }
    }
}
garantirColunasCliente();

/* ---- LISTAR (aceita busca) ---- */
if (isset($_GET['listar'])) {
    $like = "%" . trim($_GET['busca']) . "%";
    $res = consulta("SELECT p.id_pessoa AS id, p.nome, p.telefone, p.email, c.data_nascimento, c.cpf, c.pontos
                     FROM pessoa p
                     INNER JOIN cliente c ON c.id = p.id_pessoa
                     WHERE p.nome LIKE ? OR p.telefone LIKE ? OR p.email LIKE ?
                     ORDER BY p.nome", "sss", $like, $like, $like);

    if (!$res) {
        echo '<tr><td colspan="8" class="vazio">Erro ao consultar clientes: ' . h(mysqli_error($conexao)) . '</td></tr>';
        exit;
    }
    if (mysqli_num_rows($res) == 0) {
        echo '<tr><td colspan="8" class="vazio">Nenhum cliente encontrado.</td></tr>';
    }
    while ($c = mysqli_fetch_assoc($res)) {
        $nome = h($c['nome']);
        $tel = h($c['telefone']);
        $mail = h($c['email']);
        $cpf = h($c['cpf']);
        $pontos = (int)$c['pontos'];
        $nasc = '-';
        if ($c['data_nascimento']) {
            $nasc = date('d/m/Y', strtotime($c['data_nascimento']));
        }
        $mailTela = $mail;
        if ($mail == '') { $mailTela = '-'; }
        $cpfTela = $cpf;
        if ($cpf == '') { $cpfTela = '-'; }

        // cor da etiqueta e botão de resgate (a partir de 10 pontos)
        $tipoBadge = 'info';
        if ($pontos >= 10) {
            $tipoBadge = 'ok';
        } elseif ($pontos >= 5) {
            $tipoBadge = 'primary';
        }
        $badge = badge("$pontos pts", $tipoBadge);
        $resgate = "";
        if ($pontos >= 10) {
            $resgate = "<button class='btn btn-sm' style='background:#10b981; color:#fff;' onclick='resgatar({$c['id']})'>🎁 Resgatar (10 pts)</button>";
        }

        echo "<tr>
                <td>{$c['id']}</td>
                <td>$nome</td>
                <td>$tel</td>
                <td>$mailTela</td>
                <td>$cpfTela</td>
                <td>$nasc</td>
                <td>$badge</td>
                <td>
                  <button class='btn btn-primary btn-sm' data-id='{$c['id']}' data-nome='$nome' data-telefone='$tel'
                          data-email='$mail' data-cpf='$cpf' data-data_nascimento='{$c['data_nascimento']}'
                          onclick='editar(this)'>Editar</button>
                  <button class='btn btn-danger btn-sm' onclick='excluir({$c['id']})'>Excluir</button>
                  $resgate
                </td>
              </tr>";
    }
    exit;
}

/* ---- SALVAR / EXCLUIR / RESGATAR ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'];

    if ($acao === 'salvar') {
        $id       = (int)$_POST['id'];
        $nome     = trim($_POST['nome']);
        $telefone = trim($_POST['telefone']);
        $email    = trim($_POST['email']);
        $nasc     = trim($_POST['data_nascimento']);
        $cpf      = preg_replace('/\D/', '', $_POST['cpf']); // só números

        if ($nome === '' || $telefone === '') {
            echo "ERRO:Nome e telefone são obrigatórios.";
            exit;
        }
        if ($cpf !== '' && strlen($cpf) !== 11) {
            echo "ERRO:CPF deve ter 11 dígitos.";
            exit;
        }

        // Campos opcionais vazios viram NULL (respeita a UNIQUE)
        if ($email === '') { $email = null; }
        if ($cpf === '')   { $cpf = null; }
        if ($nasc === '')  { $nasc = null; }

        if ($id > 0) {
            $ok = consulta("UPDATE pessoa SET nome=?, telefone=?, email=? WHERE id_pessoa=?", "sssi", $nome, $telefone, $email, $id);
            if ($ok) {
                consulta("UPDATE cliente SET data_nascimento=?, cpf=? WHERE id=?", "ssi", $nasc, $cpf, $id);
            }
            $acaoFeita = "atualizado";
        } else {
            $ok = consulta("INSERT INTO pessoa (nome, telefone, email) VALUES (?, ?, ?)", "sss", $nome, $telefone, $email);
            if ($ok) {
                consulta("INSERT INTO cliente (id, data_nascimento, cpf) VALUES (?, ?, ?)",
                         "iss", mysqli_insert_id($conexao), $nasc, $cpf);
            }
            $acaoFeita = "cadastrado";
        }
        if ($ok) {
            echo "OK:Cliente $acaoFeita com sucesso!";
        } else {
            echo "ERRO:" . mysqli_error($conexao);
        }
        exit;
    }

    if ($acao === 'excluir') {
        $ok = consulta("DELETE FROM pessoa WHERE id_pessoa=?", "i", (int)$_POST['id']);
        if ($ok) {
            echo "OK:Cliente excluído com sucesso!";
        } else {
            echo "ERRO:Não é possível excluir (possui agendamentos vinculados).";
        }
        exit;
    }

    // Resgatar: troca 10 pontos por 1 corte grátis
    if ($acao === 'resgatar') {
        $id = (int)$_POST['id'];
        $resPontos = consulta("SELECT pontos FROM cliente WHERE id=?", "i", $id);
        $cliente = $resPontos ? mysqli_fetch_assoc($resPontos) : null;

        if (!$cliente || (int)$cliente['pontos'] < 10) {
            echo "ERRO:Cliente não possui pontos suficientes (mínimo 10).";
            exit;
        }
        $ok = consulta("UPDATE cliente SET pontos = pontos - 10 WHERE id=?", "i", $id);
        if ($ok) {
            echo "OK:Resgate registrado! Corte grátis liberado (10 pontos deduzidos).";
        } else {
            echo "ERRO:Não foi possível registrar o resgate.";
        }
        exit;
    }
}

$paginaAtiva = 'clientes';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clientes - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include("menu.php"); ?>

<main class="conteudo">
  <div class="topbar">
    <div>
      <h1>Clientes</h1>
      <p class="subtitulo" style="margin-bottom:0;">Cadastro e programa de fidelidade (10 pts = 1 corte grátis)</p>
    </div>
    <button class="btn btn-primary" onclick="novo()">+ Novo Cliente</button>
  </div>

  <div id="msg" class="msg"></div>

  <div class="formulario" id="formulario" style="display:none;">
    <h3>Cadastro de Cliente</h3>
    <form>
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id">

      <div class="form-row">
        <div class="form-group"><label>Nome *</label><input type="text" name="nome" required></div>
        <div class="form-group"><label>Telefone *</label><input type="text" name="telefone" placeholder="(27) 99999-9999" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>E-mail</label><input type="email" name="email"></div>
        <div class="form-group"><label>CPF (somente números)</label><input type="text" name="cpf" maxlength="11" placeholder="11 dígitos"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Data de Nascimento</label><input type="date" name="data_nascimento"></div>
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
      <tr><th>ID</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>CPF</th><th>Nascimento</th><th>Pontos</th><th>Ações</th></tr>
    </thead>
    <tbody id="tabela">
      <tr><td colspan="8" class="vazio">Carregando...</td></tr>
    </tbody>
  </table>
</main>

<script>
function atualizar() {
  carregar("listar=1&busca=" + encodeURIComponent(document.getElementById("busca").value), "tabela");
}
function excluir(id) { confirmarEnvio("Excluir este cliente?", "excluir", id); }
function resgatar(id) { confirmarEnvio("Resgatar 10 pontos por 1 corte grátis?", "resgatar", id); }

iniciar();
</script>

</body>
</html>