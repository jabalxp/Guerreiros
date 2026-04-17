<?php
/**
 * Guerreiros Offline - Sistema de Reservas
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

// Exigir login
if (!is_logged_in()) {
    set_flash('warning', 'Faça login para acessar o sistema de reservas.');
    redirect(base_url('auth/login.php'));
}

$user = get_user_data();
$errors = [];
$success = false;

// Buscar salas ativas
$salas = [];
$salas_result = mysqli_query($conn, "SELECT * FROM salas WHERE ativa = 1 ORDER BY nome ASC");
while ($row = mysqli_fetch_assoc($salas_result)) {
    $salas[] = $row;
}

// Buscar reservas do usuário
$minhas_reservas = [];
$stmt = mysqli_prepare($conn, 
    "SELECT r.*, s.nome AS sala_nome 
     FROM reservas r 
     JOIN salas s ON r.sala_id = s.id 
     WHERE r.usuario_id = ? 
     ORDER BY r.data_reserva DESC, r.horario_inicio DESC 
     LIMIT 20"
);
mysqli_stmt_bind_param($stmt, "i", $user['id']);
mysqli_stmt_execute($stmt);
$res_result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res_result)) {
    $minhas_reservas[] = $row;
}
mysqli_stmt_close($stmt);

// Processar nova reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'nova_reserva') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de segurança inválido.';
    } else {
        $sala_id = (int)($_POST['sala_id'] ?? 0);
        $data_reserva = trim($_POST['data_reserva'] ?? '');
        $horario_inicio = trim($_POST['horario_inicio'] ?? '');
        $horario_fim = trim($_POST['horario_fim'] ?? '');
        $observacoes = trim($_POST['observacoes'] ?? '');

        // Validações
        if ($sala_id <= 0) $errors[] = 'Selecione uma sala.';
        if (empty($data_reserva)) $errors[] = 'Selecione uma data.';
        if (empty($horario_inicio) || empty($horario_fim)) $errors[] = 'Informe os horários.';

        if (empty($errors)) {
            // Verificar se a data é futura
            if ($data_reserva < date('Y-m-d')) {
                $errors[] = 'A data da reserva deve ser futura.';
            }

            // Verificar conflitos
            if (empty($errors)) {
                $conflict_stmt = mysqli_prepare($conn, 
                    "SELECT COUNT(*) as total FROM reservas 
                     WHERE sala_id = ? AND data_reserva = ? 
                     AND status IN ('pendente', 'confirmada') 
                     AND ((horario_inicio < ? AND horario_fim > ?) 
                       OR (horario_inicio < ? AND horario_fim > ?) 
                       OR (horario_inicio >= ? AND horario_fim <= ?))"
                );
                mysqli_stmt_bind_param($conflict_stmt, "isssssss", 
                    $sala_id, $data_reserva, 
                    $horario_fim, $horario_inicio,
                    $horario_fim, $horario_inicio,
                    $horario_inicio, $horario_fim
                );
                mysqli_stmt_execute($conflict_stmt);
                $conflict_result = mysqli_stmt_get_result($conflict_stmt);
                $conflict = mysqli_fetch_assoc($conflict_result);
                mysqli_stmt_close($conflict_stmt);

                if ($conflict['total'] > 0) {
                    // Há conflito — colocar na fila de espera
                    // Calcular posição na fila
                    $fila_stmt = mysqli_prepare($conn, 
                        "SELECT COALESCE(MAX(posicao_fila), 0) + 1 AS proxima 
                         FROM reservas 
                         WHERE sala_id = ? AND data_reserva = ? AND status = 'fila_espera'"
                    );
                    mysqli_stmt_bind_param($fila_stmt, "is", $sala_id, $data_reserva);
                    mysqli_stmt_execute($fila_stmt);
                    $fila_result = mysqli_stmt_get_result($fila_stmt);
                    $fila = mysqli_fetch_assoc($fila_result);
                    $posicao = (int)$fila['proxima'];
                    mysqli_stmt_close($fila_stmt);

                    $status = 'fila_espera';
                    $insert_stmt = mysqli_prepare($conn, 
                        "INSERT INTO reservas (usuario_id, sala_id, data_reserva, horario_inicio, horario_fim, status, posicao_fila, observacoes) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($insert_stmt, "iissssls", 
                        $user['id'], $sala_id, $data_reserva, $horario_inicio, $horario_fim, $status, $posicao, $observacoes
                    );
                    mysqli_stmt_execute($insert_stmt);
                    mysqli_stmt_close($insert_stmt);

                    set_flash('warning', "Horário indisponível. Você entrou na fila de espera (posição #{$posicao}).");
                    redirect(base_url('reservas.php'));
                } else {
                    // Sem conflito — reserva pendente com prazo de confirmação (24h)
                    $prazo = date('Y-m-d H:i:s', strtotime('+24 hours'));
                    $status = 'pendente';

                    $insert_stmt = mysqli_prepare($conn, 
                        "INSERT INTO reservas (usuario_id, sala_id, data_reserva, horario_inicio, horario_fim, status, prazo_confirmacao, observacoes) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($insert_stmt, "iissssss", 
                        $user['id'], $sala_id, $data_reserva, $horario_inicio, $horario_fim, $status, $prazo, $observacoes
                    );
                    mysqli_stmt_execute($insert_stmt);
                    mysqli_stmt_close($insert_stmt);

                    set_flash('success', 'Reserva criada com sucesso! Aguarde a confirmação pela equipe.');
                    redirect(base_url('reservas.php'));
                }
            }
        }
    }
}

// Cancelar reservas expiradas automaticamente
$expire_stmt = mysqli_prepare($conn, 
    "UPDATE reservas SET status = 'expirada' WHERE status = 'pendente' AND prazo_confirmacao IS NOT NULL AND prazo_confirmacao < NOW()"
);
mysqli_stmt_execute($expire_stmt);
mysqli_stmt_close($expire_stmt);

$page_title = 'Reservas';
$page_description = 'Reserve sua mesa na Guerreiros Offline.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container">
    <?= render_flash() ?>

    <div class="section__header reveal">
      <h1 class="section__title">Reservas</h1>
      <p class="section__desc">Selecione a sala, data e horário desejados para reservar sua mesa.</p>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-2xl);">

      <!-- Formulário de nova reserva -->
      <div class="reveal">
        <div class="reserva-form-wrapper" style="max-width: 100%;">
          <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Nova Reserva</h3>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
              <?= esc($errors[0]) ?>
              <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
          <?php endif; ?>

          <form method="POST" action="" id="reserva-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="nova_reserva">

            <div class="form-group">
              <label for="sala_id">Sala</label>
              <select name="sala_id" id="sala_id" class="form-control" required>
                <option value="">Selecione uma sala</option>
                <?php foreach ($salas as $sala): ?>
                  <option value="<?= $sala['id'] ?>">
                    <?= esc($sala['nome']) ?> (Capacidade: <?= (int)$sala['capacidade'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="data_reserva">Data</label>
              <input type="date" name="data_reserva" id="data_reserva" class="form-control" 
                     min="<?= date('Y-m-d') ?>" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
              <div class="form-group">
                <label for="horario_inicio">Horário Início</label>
                <input type="time" name="horario_inicio" id="horario_inicio" class="form-control" required>
              </div>
              <div class="form-group">
                <label for="horario_fim">Horário Fim</label>
                <input type="time" name="horario_fim" id="horario_fim" class="form-control" required>
              </div>
            </div>

            <div class="form-group">
              <label for="observacoes">Observações <span style="color: var(--color-text-muted); font-weight: 400; text-transform: none;">(opcional)</span></label>
              <textarea name="observacoes" id="observacoes" class="form-control" rows="3" 
                        placeholder="Informações adicionais sobre a reserva..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" id="reserva-submit" style="width: 100%;">Solicitar Reserva</button>
          </form>
        </div>
      </div>

      <!-- Minhas reservas -->
      <div class="reveal reveal-delay-1">
        <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Minhas Reservas</h3>
        
        <?php if (empty($minhas_reservas)): ?>
          <p style="color: var(--color-text-muted);">Você ainda não possui reservas.</p>
        <?php else: ?>
          <div style="display: flex; flex-direction: column; gap: var(--space-md);">
            <?php foreach ($minhas_reservas as $reserva): ?>
              <?php
                $status_class = match($reserva['status']) {
                    'confirmada' => 'badge-success',
                    'pendente' => 'badge-warning',
                    'fila_espera' => 'badge-info',
                    'cancelada' => 'badge-danger',
                    'expirada' => 'badge-neutral',
                    default => 'badge-neutral'
                };
                $status_label = match($reserva['status']) {
                    'confirmada' => 'Confirmada',
                    'pendente' => 'Pendente',
                    'fila_espera' => 'Fila de Espera',
                    'cancelada' => 'Cancelada',
                    'expirada' => 'Expirada',
                    default => $reserva['status']
                };
              ?>
              <div class="card" style="padding: var(--space-md) var(--space-lg);">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                  <div>
                    <strong style="color: var(--color-parchment); font-family: var(--font-ui); font-size: 0.9rem;">
                      <?= esc($reserva['sala_nome']) ?>
                    </strong>
                    <br>
                    <span style="font-family: var(--font-ui); font-size: 0.82rem; color: var(--color-text-muted);">
                      <?= date('d/m/Y', strtotime($reserva['data_reserva'])) ?> &bull;
                      <?= substr($reserva['horario_inicio'], 0, 5) ?> – <?= substr($reserva['horario_fim'], 0, 5) ?>
                    </span>
                    <?php if ($reserva['posicao_fila']): ?>
                      <br><span style="font-family: var(--font-ui); font-size: 0.75rem; color: var(--color-info);">
                        Posição na fila: #<?= (int)$reserva['posicao_fila'] ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <span class="badge <?= $status_class ?>"><?= $status_label ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
