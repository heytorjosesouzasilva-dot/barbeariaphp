<?php
include("conexao.php");
exigirLogin();

/* ---- LISTAR RECEITAS (pagamentos, gerados automaticamente) ---- */
if (isset($_GET['listar_receitas'])) {
    $res = consulta("SELECT p.id_pagamento, p.forma_pagamento, p.valor_pago, p.data_pagamento,
                            a.id_agendamento, pe.nome AS cliente
                     FROM pagamento p
                     INNER JOIN agendamento a ON a.id_agendamento = p.id_agendamento
                     INNER JOIN pessoa pe ON pe.id_pessoa = a.id_cliente
                     ORDER BY p.data_pagamento DESC");

    if (mysqli_num_rows($res) == 0) {
        echo '<tr><td colspan="5" class="vazio">Nenhuma receita registrada ainda. Conclua um agendamento para gerar uma.</td></tr>';
    }
    while ($r = mysqli_fetch_assoc($res)) {
        echo "<tr>
                <td>{$r['id_pagamento']}</td>
                <td>" . date('d/m/Y H:i', strtotime($r['data_pagamento'])) . "</td>
                <td>#{$r['id_agendamento']} — " . h($r['cliente']) . "</td>
                <td>" . h($r['forma_pagamento']) . "</td>
                <td style='color:#065f46; font-weight:600;'>R$ " . number_format($r['valor_pago'], 2, ',', '.') . "</td>
              </tr>";
    }
    exit;
}

/* ---- LISTAR DESPESAS ---- */
if (isset($_GET['listar_despesas'])) {
    $res = consulta("SELECT * FROM despesa ORDER BY data_registro DESC, id_despesa DESC");

    if (mysqli_num_rows($res) == 0) {
        echo '<tr><td colspan="6" class="vazio">Nenhuma despesa cadastrada.</td></tr>';
    }
    while ($d = mysqli_fetch_assoc($res)) {
        $descricao = h($d['descricao']);
        $tipo = h($d['tipo_despesa']);
        echo "<tr>
                <td>{$d['id_despesa']}</td>
                <td>" . date('d/m/Y', strtotime($d['data_registro'])) . "</td>
                <td>$descricao</td>
                <td>$tipo</td>
                <td style='color:#991b1b; font-weight:600;'>R$ " . number_format($d['valor'], 2, ',', '.') . "</td>
                <td>
                  <button class='btn btn-primary btn-sm' data-id='{$d['id_despesa']}' data-descricao='$descricao'
                          data-valor='{$d['valor']}' data-data_registro='{$d['data_registro']}'
                          data-tipo_despesa='$tipo' onclick='editar(this)'>Editar</button>
                  <button class='btn btn-danger btn-sm' onclick='excluir({$d['id_despesa']})'>Excluir</button>
                </td>
              </tr>";
    }
    exit;
}

/* ---- SALVAR / EXCLUIR DESPESA ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'];

    if ($acao === 'salvar_despesa') {
        $id        = (int)$_POST['id'];
        $descricao = trim($_POST['descricao']);
        $valor     = (float)$_POST['valor'];
        $data      = $_POST['data_registro'];
        $tipo      = trim($_POST['tipo_despesa']);

        if ($descricao === '' || $valor <= 0 || $tipo === '') {
            echo "ERRO:Preencha descrição, valor e tipo.";
            exit;
        }

        if ($id > 0) {
            $ok = consulta("UPDATE despesa SET descricao=?, valor=?, data_registro=?, tipo_despesa=? WHERE id_despesa=?",
                           "sdssi", $descricao, $valor, $data, $tipo, $id);
        } else {
            $ok = consulta("INSERT INTO despesa (descricao, valor, data_registro, tipo_despesa) VALUES (?, ?, ?, ?)",
                           "sdss", $descricao, $valor, $data, $tipo);
        }
        if ($ok) {
            echo "OK:Despesa salva com sucesso!";
        } else {
            echo "ERRO:" . mysqli_error($conexao);
        }
        exit;
    }

    if ($acao === 'excluir_despesa') {
        $ok = consulta("DELETE FROM despesa WHERE id_despesa=?", "i", (int)$_POST['id']);
        if ($ok) {
            echo "OK:Despesa excluída com sucesso!";
        } else {
            echo "ERRO:Não é possível excluir (pode estar vinculada a um serviço).";
        }
        exit;
    }
}

/* ---- CARDS DE RESUMO (do mês atual) ---- */
$receitasMes = valor("SELECT COALESCE(SUM(valor_pago), 0) FROM pagamento
    WHERE DATE_FORMAT(data_pagamento, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
$despesasMes = valor("SELECT COALESCE(SUM(valor), 0) FROM despesa
    WHERE DATE_FORMAT(data_registro, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
$saldo = $receitasMes - $despesasMes;

$paginaAtiva = 'financeiro';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Financeiro - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include("menu.php"); ?>

<main class="conteudo">
  <div class="topbar">
    <div>
      <h1>Financeiro</h1>
      <p class="subtitulo" style="margin-bottom:0;">Receitas, despesas e saldo do mês</p>
    </div>
    <button class="btn btn-primary" onclick="novo()">+ Nova Despesa</button>
  </div>

  <div class="cards">
    <div class="card">
      <h3>Receitas do Mês</h3>
      <p style="color:#065f46;">R$ <?= number_format($receitasMes, 2, ',', '.') ?></p>
      <small>pagamentos registrados</small>
    </div>
    <div class="card">
      <h3>Despesas do Mês</h3>
      <p style="color:#991b1b;">R$ <?= number_format($despesasMes, 2, ',', '.') ?></p>
      <small>custos lançados</small>
    </div>
    <div class="card">
      <h3>Saldo do Mês</h3>
      <p style="color:<?= $saldo >= 0 ? '#065f46' : '#991b1b' ?>;">R$ <?= number_format($saldo, 2, ',', '.') ?></p>
      <small><?= $saldo >= 0 ? 'positivo' : 'negativo' ?></small>
    </div>
  </div>

  <div id="msg" class="msg"></div>

  <div class="formulario" id="formulario" style="display:none;">
    <h3>Cadastro de Despesa</h3>
    <form>
      <input type="hidden" name="acao" value="salvar_despesa">
      <input type="hidden" name="id">

      <div class="form-row">
        <div class="form-group"><label>Descrição *</label><input type="text" name="descricao" required placeholder="Ex: Pomada modeladora"></div>
        <div class="form-group"><label>Valor (R$) *</label><input type="number" name="valor" step="0.01" min="0.01" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Data *</label><input type="date" name="data_registro" value="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group">
          <label>Tipo *</label>
          <select name="tipo_despesa" required>
            <option value="Insumo">Insumo</option>
            <option value="Fixa">Fixa</option>
            <option value="Variável">Variável</option>
            <option value="Outro">Outro</option>
          </select>
        </div>
      </div>

      <div class="acoes">
        <button type="submit" class="btn btn-primary">Salvar</button>
        <button type="button" class="btn btn-secondary" onclick="fechar()">Cancelar</button>
      </div>
    </form>
  </div>

  <h2 style="color:#1f2937; margin:10px 0 12px;">💵 Receitas (automáticas)</h2>
  <table>
    <thead>
      <tr><th>#</th><th>Data</th><th>Origem</th><th>Forma</th><th>Valor</th></tr>
    </thead>
    <tbody id="tabelaReceitas">
      <tr><td colspan="5" class="vazio">Carregando...</td></tr>
    </tbody>
  </table>

  <h2 style="color:#1f2937; margin:30px 0 12px;">📉 Despesas (manuais)</h2>
  <table>
    <thead>
      <tr><th>#</th><th>Data</th><th>Descrição</th><th>Tipo</th><th>Valor</th><th>Ações</th></tr>
    </thead>
    <tbody id="tabelaDespesas">
      <tr><td colspan="6" class="vazio">Carregando...</td></tr>
    </tbody>
  </table>
</main>

<script>
function atualizar() {
  carregar("listar_receitas=1", "tabelaReceitas");
  carregar("listar_despesas=1", "tabelaDespesas");
}
// Depois de salvar/excluir, recarrega a página inteira para atualizar também os cards
function aposMudar() { setTimeout(function() { location.reload(); }, 800); }
function excluir(id) { confirmarEnvio("Excluir esta despesa?", "excluir_despesa", id); }

iniciar();
</script>

</body>
</html>
