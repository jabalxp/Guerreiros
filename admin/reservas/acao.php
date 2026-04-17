<?php
/**
 * Guerreiros Offline - Admin: Ação de Reserva (confirmar/cancelar)
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) { redirect(base_url()); }

$id = (int)($_GET['id'] ?? 0);
$acao = $_GET['acao'] ?? '';

if ($id <= 0 || !in_array($acao, ['confirmar', 'cancelar'])) {
    set_flash('danger', 'Parâmetros inválidos.');
    redirect(base_url('admin/reservas/index.php'));
}

if ($acao === 'confirmar') {
    $stmt = mysqli_prepare($conn, "UPDATE reservas SET status = 'confirmada', posicao_fila = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    set_flash('success', 'Reserva #' . $id . ' confirmada com sucesso.');
} elseif ($acao === 'cancelar') {
    $stmt = mysqli_prepare($conn, "UPDATE reservas SET status = 'cancelada' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    set_flash('warning', 'Reserva #' . $id . ' cancelada.');

    // Verificar se há alguém na fila de espera para o mesmo slot
    // Buscar dados da reserva cancelada
    $rs = mysqli_prepare($conn, "SELECT sala_id, data_reserva, horario_inicio, horario_fim FROM reservas WHERE id = ?");
    mysqli_stmt_bind_param($rs, "i", $id);
    mysqli_stmt_execute($rs);
    $reserva_data = mysqli_fetch_assoc(mysqli_stmt_get_result($rs));
    mysqli_stmt_close($rs);

    if ($reserva_data) {
        // Buscar próximo na fila
        $fila = mysqli_prepare($conn, 
            "SELECT id FROM reservas 
             WHERE sala_id = ? AND data_reserva = ? AND status = 'fila_espera' 
             ORDER BY posicao_fila ASC LIMIT 1"
        );
        mysqli_stmt_bind_param($fila, "is", $reserva_data['sala_id'], $reserva_data['data_reserva']);
        mysqli_stmt_execute($fila);
        $prox = mysqli_fetch_assoc(mysqli_stmt_get_result($fila));
        mysqli_stmt_close($fila);

        if ($prox) {
            // Promover da fila para pendente com prazo de 24h
            $prazo = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $promo = mysqli_prepare($conn, "UPDATE reservas SET status = 'pendente', posicao_fila = NULL, prazo_confirmacao = ? WHERE id = ?");
            mysqli_stmt_bind_param($promo, "si", $prazo, $prox['id']);
            mysqli_stmt_execute($promo);
            mysqli_stmt_close($promo);

            set_flash('info', 'Reserva cancelada. Próximo da fila (reserva #' . $prox['id'] . ') foi promovido automaticamente.');
        }
    }
}

redirect(base_url('admin/reservas/index.php'));
