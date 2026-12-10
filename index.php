<?php
include("conexao.php");
exigirLogin();

// Contadores do painel: título => [valor, legenda]
$cards = array(
    'Funcionários'      => array(valor("SELECT COUNT(*) FROM barbeiro"), 'cadastrados'),
    'Serviços Ativos'   => array(valor("SELECT COUNT(*) FROM servico WHERE ativo=1"), 'disponíveis'),
    'Clientes'          => array(valor("SELECT COUNT(*) FROM cliente"), 'cadastrados'),
    'Agendamentos Hoje' => array(valor("SELECT COUNT(*) FROM agendamento WHERE DATE(data_hora)=CURDATE()"), 'para hoje')
);

$paginaAtiva = 'index';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - BarberManager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include("menu.php"); ?>

<main class="conteudo">
  <div class="topbar">
    <div>
      <h1>Dashboard</h1>
      <p class="subtitulo" style="margin-bottom:0;">Visão geral da barbearia</p>
    </div>
    <span style="color:#6b7280; font-size:.9rem;"><?= date('d/m/Y') ?></span>
  </div>

  <div class="cards">
    <?php foreach ($cards as $titulo => $dados) { ?>
      <div class="card">
        <h3><?= $titulo ?></h3>
        <p><?= $dados[0] ?></p>
        <small><?= $dados[1] ?></small>
      </div>
    <?php } ?>
  </div>

  <div class="aviso">
    <h3 style="margin-bottom:8px;">📈 Área preparada para gráficos</h3>
    <p>
      Este espaço receberá os gráficos de faturamento, despesas e comissões
      quando o módulo <strong>Financeiro</strong> for implementado em uma
      próxima etapa.
    </p>
  </div>
</main>

</body>
</html>
