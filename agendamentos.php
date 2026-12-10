<?php
include("conexao.php");
exigirLogin();

/* ---- LISTAR (aceita busca por cliente ou barbeiro) ---- */
if (isset($_GET['listar'])) {
    $like = "%" . trim($_GET['busca']) . "%";

    // Um agendamento tem vários serviços: GROUP_CONCAT junta os nomes (e os ids) numa linha só
    $res = consulta("SELECT a.id_agendamento, a.data_hora, a.status, a.id_cliente, a.id_barbeiro,
                            p.nome AS cliente, pb.nome AS barbeiro,
                            GROUP_CONCAT(s.nome ORDER BY s.nome SEPARATOR ', ') AS servicos,
                            GROUP_CONCAT(s.id_servico) AS ids_servicos,
                            COALESCE(SUM(s.preco_base), 0) AS total
                     FROM agendamento a
                     INNER JOIN pessoa p ON p.id_pessoa = a.id_cliente
                     INNER JOIN pessoa pb ON pb.id_pessoa = a.id_barbeiro
                     LEFT JOIN agendamento_servico ags ON ags.id_agendamento = a.id_agendamento
                     LEFT JOIN servico s ON s.id_servico = ags.id_servico
                     WHERE p.nome LIKE ? OR pb.nome LIKE ?
                     GROUP BY a.id_agendamento, p.nome, pb.nome
                     ORDER BY a.data_hora DESC", "ss", $like, $like);

    // cor da etiqueta de cada status
    $badge = array('agendado' => 'info', 'confirmado' => 'primary', 'concluido' => 'ok', 'cancelado' => 'erro', 'faltou' => 'aviso');

    if (mysqli_num_rows($res) == 0) {
        echo '<tr><td colspan="8" class="vazio">Nenhum agendamento encontrado.</td></tr>';
    }
    while ($a = mysqli_fetch_assoc($res)) {
        $quando = strtotime($a['data_hora']);
        $status = $a['status'];
        echo "<tr>
                <td>{$a['id_agendamento']}</td>
                <td>" . date('d/m/Y H:i', $quando) . "</td>
                <td>" . h($a['cliente']) . "</td>
                <td>" . h($a['barbeiro']) . "</td>
                <td>" . h($a['servicos']) . "</td>
                <td>R$ " . number_format($a['total'], 2, ',', '.') . "</td>
                <td>" . badge(ucfirst($status), $badge[$status]) . "</td>
                <td>
                  <button class='btn btn-primary btn-sm' data-id='{$a['id_agendamento']}'
                          data-id_cliente='{$a['id_cliente']}' data-id_barbeiro='{$a['id_barbeiro']}'
                          data-data_hora='" . date('Y-m-d\TH:i', $quando) . "' data-status='$status'
                          data-servicos='{$a['ids_servicos']}' onclick='editarAgendamento(this)'>Editar</button>
                  <button class='btn btn-danger btn-sm' onclick='excluir({$a['id_agendamento']})'>Excluir</button>
                </td>
              </tr>";
    }
    exit;
}

/* ---- SALVAR / EXCLUIR ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'];

    if ($acao === 'salvar') {
        $id          = (int)$_POST['id'];
        $id_cliente  = (int)$_POST['id_cliente'];
        $id_barbeiro = (int)$_POST['id_barbeiro'];
        $data_hora   = trim($_POST['data_hora']);
        $status      = $_POST['status'];

        // serviços marcados nas caixinhas
        $servicos = array();
        if (isset($_POST['servicos'])) {
            $servicos = $_POST['servicos'];
        }

        if ($id_cliente <= 0 || $id_barbeiro <= 0 || $data_hora === '' || empty($servicos)) {
            echo "ERRO:Selecione cliente, barbeiro, data/hora e ao menos um serviço.";
            exit;
        }

        // O campo datetime-local manda "2024-06-14T14:00" → viramos "2024-06-14 14:00:00"
        $data_hora = str_replace('T', ' ', $data_hora) . ':00';

        if ($id > 0) {
            consulta("UPDATE agendamento SET data_hora=?, status=?, id_cliente=?, id_barbeiro=? WHERE id_agendamento=?",
                     "ssiii", $data_hora, $status, $id_cliente, $id_barbeiro, $id);
            consulta("DELETE FROM agendamento_servico WHERE id_agendamento=?", "i", $id); // serviços antigos saem
        } else {
            consulta("INSERT INTO agendamento (data_hora, status, id_cliente, id_barbeiro) VALUES (?, ?, ?, ?)",
                     "ssii", $data_hora, $status, $id_cliente, $id_barbeiro);
            $id = mysqli_insert_id($conexao);
        }

        // Grava os serviços marcados
        foreach ($servicos as $sid) {
            consulta("INSERT INTO agendamento_servico (id_agendamento, id_servico) VALUES (?, ?)", "ii", $id, (int)$sid);
        }

        // Se ficou "concluido": gera o pagamento e dá +1 ponto ao cliente (só na primeira vez)
        if ($status === 'concluido') {
            $total = valor("SELECT COALESCE(SUM(s.preco_base), 0)
                            FROM agendamento_servico ags
                            INNER JOIN servico s ON s.id_servico = ags.id_servico
                            WHERE ags.id_agendamento = $id");

            $jaPago = false;
            if (valor("SELECT COUNT(*) FROM pagamento WHERE id_agendamento = $id") > 0) {
                $jaPago = true;
            }

            consulta("INSERT INTO pagamento (id_agendamento, forma_pagamento, valor_pago) VALUES (?, 'Dinheiro', ?)
                      ON DUPLICATE KEY UPDATE valor_pago = VALUES(valor_pago)", "id", $id, $total);

            if (!$jaPago) {
                consulta("UPDATE cliente SET pontos = pontos + 1 WHERE id=?", "i", $id_cliente);
            }
        }

        echo "OK:Agendamento salvo com sucesso!";
        exit;
    }

    if ($acao === 'excluir') {
        $id = (int)$_POST['id'];
        consulta("DELETE FROM pagamento WHERE id_agendamento=?", "i", $id); // o pagamento é apagado antes
        $ok = consulta("DELETE FROM agendamento WHERE id_agendamento=?", "i", $id);
        if ($ok) {
            echo "OK:Agendamento excluído com sucesso!";
        } else {
            echo "ERRO:Não foi possível excluir.";
        }
        exit;
    }
}

$paginaAtiva = 'agendamentos';

// Opções dos <select> e das caixinhas de serviços
$clientes  = consulta("SELECT c.id, p.nome FROM cliente c INNER JOIN pessoa p ON p.id_pessoa = c.id ORDER BY p.nome");
$barbeiros = consulta("SELECT b.id, p.nome FROM barbeiro b INNER JOIN pessoa p ON p.id_pessoa = b.id ORDER BY p.nome");
$servicos  = consulta("SELECT id_servico, nome, preco_base FROM servico WHERE ativo = 1 ORDER BY nome");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agendamentos - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include("menu.php"); ?>

<main class="conteudo">
  <div class="topbar">
    <div>
      <h1>Agendamentos</h1>
      <p class="subtitulo" style="margin-bottom:0;">Gestão de horários e atendimentos</p>
    </div>
    <button class="btn btn-primary" onclick="novoAgendamento()">+ Novo Agendamento</button>
  </div>

  <div id="msg" class="msg"></div>

  <div class="formulario" id="formulario" style="display:none;">
    <h3>Cadastro de Agendamento</h3>
    <form>
      <input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="id">

      <div class="form-row">
        <div class="form-group">
          <label>Cliente *</label>
          <select name="id_cliente" required>
            <option value="">Selecione...</option>
            <?php while ($c = mysqli_fetch_assoc($clientes)) { ?>
              <option value="<?= $c['id'] ?>"><?= h($c['nome']) ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="form-group">
          <label>Barbeiro *</label>
          <select name="id_barbeiro" required>
            <option value="">Selecione...</option>
            <?php while ($b = mysqli_fetch_assoc($barbeiros)) { ?>
              <option value="<?= $b['id'] ?>"><?= h($b['nome']) ?></option>
            <?php } ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group"><label>Data e Hora *</label><input type="datetime-local" name="data_hora" required></div>
        <div class="form-group">
          <label>Status *</label>
          <select name="status">
            <option value="agendado">Agendado</option>
            <option value="confirmado">Confirmado</option>
            <option value="concluido">Concluído</option>
            <option value="cancelado">Cancelado</option>
            <option value="faltou">Faltou</option>
          </select>
        </div>
      </div>

      <!-- fica fora de .form-group porque o style.css deixa todo input desse grupo com 100% de largura -->
      <div style="margin-bottom:15px;">
        <label style="display:block; margin-bottom:5px; font-weight:600; font-size:.9rem;">Serviços * (marque um ou mais)</label>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:8px; background:#f9fafb; padding:15px; border-radius:5px;">
          <?php while ($s = mysqli_fetch_assoc($servicos)) { ?>
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:.92rem;">
              <input type="checkbox" name="servicos[]" value="<?= $s['id_servico'] ?>">
              <?= h($s['nome']) ?>
              <span style="margin-left:auto; color:#f59e0b; font-weight:600; font-size:.82rem;">R$ <?= number_format($s['preco_base'], 2, ',', '.') ?></span>
            </label>
          <?php } ?>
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
      <input type="text" id="busca" placeholder="Pesquisar por cliente ou barbeiro...">
    </div>
  </div>

  <table>
    <thead>
      <tr><th>ID</th><th>Data/Hora</th><th>Cliente</th><th>Barbeiro</th><th>Serviços</th><th>Total</th><th>Status</th><th>Ações</th></tr>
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
function excluir(id) {
  confirmarEnvio("Excluir este agendamento? Se houver pagamento vinculado, ele também será removido.", "excluir", id);
}

// Igual ao novo(), mas já sugere a data: próxima hora cheia
function novoAgendamento() {
  novo();
  var agora = new Date();
  agora.setHours(agora.getHours() + 1, 0, 0, 0);
  // ajusta o fuso horário para o campo mostrar a hora local (e não a hora UTC)
  var local = new Date(agora.getTime() - agora.getTimezoneOffset() * 60000);
  pegarForm().elements["data_hora"].value = local.toISOString().slice(0, 16);
}

// Igual ao editar(), mas também marca as caixinhas dos serviços do agendamento
function editarAgendamento(botao) {
  editar(botao);
  var marcados = botao.dataset.servicos.split(","); // ex.: ["1","3"]
  var caixas = document.getElementsByName("servicos[]");
  for (var i = 0; i < caixas.length; i++) {
    caixas[i].checked = marcados.indexOf(caixas[i].value) > -1;
  }
}

iniciar();
</script>

</body>
</html>
