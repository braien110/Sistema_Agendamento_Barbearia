<?php
require_once 'conexao.php';
require_once 'security.php';
require_once 'helpers.php';

verificarLogado();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf'] ?? '');

    $id_barbearia = (int)$_SESSION['barbearia_id'];
    $tipo = $_POST['tipo'] === 'receita' ? 'receita' : 'despesa';
    $descricao = sanitizarString($_POST['descricao']);
    $valor = (float)$_POST['valor'];
    $categoria = sanitizarString($_POST['categoria']);
    $metodo_pagamento = sanitizarString($_POST['metodo_pagamento'] ?? '');
    $data_movimentacao = $_POST['data_movimentacao'];

    $sql = "INSERT INTO financeiro (barbearia_id, descricao, valor, tipo, categoria, metodo_pagamento, data_movimentacao) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isdssss", $id_barbearia, $descricao, $valor, $tipo, $categoria, $metodo_pagamento, $data_movimentacao);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: ../financeiro.php?sucesso=1");
    } else {
        header("Location: ../financeiro.php?erro=1");
    }
    exit;
}
?>
