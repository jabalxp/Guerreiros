<?php
/**
 * Guerreiros Offline - Admin: Criar/Editar Catálogo de Jogos com Blocos
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!is_admin()) { redirect(base_url()); }

$edit_id = (int)($_GET['id'] ?? 0);
$cardapio = null;
$itens_existentes = [];
$is_edit = false;

if ($edit_id > 0) {
    $s = mysqli_prepare($conn, "SELECT * FROM cardapios WHERE id = ? AND tipo = 'jogos' LIMIT 1");
    mysqli_stmt_bind_param($s, "i", $edit_id);
    mysqli_stmt_execute($s);
    $cardapio = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    mysqli_stmt_close($s);

    if ($cardapio) {
        $is_edit = true;
        $is = mysqli_prepare($conn, "SELECT * FROM itens_jogos WHERE cardapio_id = ? ORDER BY ordem ASC");
        mysqli_stmt_bind_param($is, "i", $edit_id);
        mysqli_stmt_execute($is);
        $ir = mysqli_stmt_get_result($is);
        while ($row = mysqli_fetch_assoc($ir)) { $itens_existentes[] = $row; }
        mysqli_stmt_close($is);
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token inválido.';
    } else {
        $titulo = trim($_POST['titulo'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $data_inicio = trim($_POST['data_inicio'] ?? '') ?: null;
        $data_fim = trim($_POST['data_fim'] ?? '') ?: null;
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        if (empty($titulo)) { $errors[] = 'Título obrigatório.'; }

        if (empty($errors)) {
            if ($is_edit) {
                $u = mysqli_prepare($conn, "UPDATE cardapios SET titulo=?, descricao=?, data_inicio=?, data_fim=?, ativo=? WHERE id=?");
                mysqli_stmt_bind_param($u, "ssssii", $titulo, $descricao, $data_inicio, $data_fim, $ativo, $edit_id);
                mysqli_stmt_execute($u);
                mysqli_stmt_close($u);
                $cardapio_id = $edit_id;

                // Limpar jogos antigos e reinserir
                $del = mysqli_prepare($conn, "DELETE FROM itens_jogos WHERE cardapio_id = ?");
                mysqli_stmt_bind_param($del, "i", $cardapio_id);
                mysqli_stmt_execute($del);
                mysqli_stmt_close($del);
            } else {
                $ins = mysqli_prepare($conn, "INSERT INTO cardapios (titulo, descricao, tipo, data_inicio, data_fim, ativo) VALUES (?, ?, 'jogos', ?, ?, ?)");
                mysqli_stmt_bind_param($ins, "ssssi", $titulo, $descricao, $data_inicio, $data_fim, $ativo);
                mysqli_stmt_execute($ins);
                $cardapio_id = mysqli_insert_id($conn);
                mysqli_stmt_close($ins);
            }

            // Processar blocos de jogos
            $nomes = $_POST['jogo_titulo'] ?? [];
            $descs = $_POST['jogo_descricao'] ?? [];
            $cats = $_POST['jogo_categoria'] ?? [];
            $mins = $_POST['jogo_min'] ?? [];
            $maxs = $_POST['jogo_max'] ?? [];

            for ($i = 0; $i < count($nomes); $i++) {
                $n = trim($nomes[$i] ?? '');
                if (empty($n)) continue;

                $d = trim($descs[$i] ?? '');
                $cat = trim($cats[$i] ?? '');
                $min = max(1, (int)($mins[$i] ?? 1));
                $max = max($min, (int)($maxs[$i] ?? 10));
                $ordem = $i;

                $img_path = null;
                if (isset($_FILES['jogo_imagem']['name'][$i]) && $_FILES['jogo_imagem']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['jogo_imagem']['name'][$i],
                        'type' => $_FILES['jogo_imagem']['type'][$i],
                        'tmp_name' => $_FILES['jogo_imagem']['tmp_name'][$i],
                        'error' => $_FILES['jogo_imagem']['error'][$i],
                        'size' => $_FILES['jogo_imagem']['size'][$i],
                    ];
                    $upload = upload_image($file, 'jogos');
                    if ($upload['success']) { $img_path = 'jogos/' . $upload['filename']; }
                }

                $ji = mysqli_prepare($conn, "INSERT INTO itens_jogos (cardapio_id, titulo, descricao, imagem, categoria, min_jogadores, max_jogadores, ordem) VALUES (?,?,?,?,?,?,?,?)");
                mysqli_stmt_bind_param($ji, "issssiis", $cardapio_id, $n, $d, $img_path, $cat, $min, $max, $ordem);
                mysqli_stmt_execute($ji);
                mysqli_stmt_close($ji);
            }

            set_flash('success', $is_edit ? 'Catálogo atualizado!' : 'Catálogo criado!');
            redirect(base_url('admin/jogos/index.php'));
        }
    }
}

$page_title = $is_edit ? 'Admin - Editar Catálogo' : 'Admin - Novo Catálogo';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <a href="<?= base_url('admin/index.php') ?>" class="admin-sidebar__link">📊 Dashboard</a>
    <a href="<?= base_url('admin/cardapio/index.php') ?>" class="admin-sidebar__link">🍔 Cardápios</a>
    <a href="<?= base_url('admin/jogos/index.php') ?>" class="admin-sidebar__link active">🎲 Catálogo de Jogos</a>
    <a href="<?= base_url('admin/reservas/index.php') ?>" class="admin-sidebar__link">📅 Reservas</a>
    <a href="<?= base_url('admin/tasks/index.php') ?>" class="admin-sidebar__link">🏆 Tasks / Pontos</a>
    <div style="margin: var(--space-xl) 0; border-top: 1px solid rgba(201,168,76,0.08);"></div>
    <a href="<?= base_url() ?>" class="admin-sidebar__link">← Voltar ao Site</a>
  </aside>

  <main class="admin-main">
    <div class="admin-header">
      <h1 class="admin-header__title"><?= $is_edit ? 'Editar Catálogo' : 'Novo Catálogo de Jogos' ?></h1>
      <a href="<?= base_url('admin/jogos/index.php') ?>" class="btn btn-outline btn-sm">← Voltar</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><?= esc($errors[0]) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-xl);">
        <h3 style="margin-bottom: var(--space-lg); color: var(--color-gold);">Dados do Catálogo</h3>
        <div class="form-group">
          <label>Título *</label>
          <input type="text" name="titulo" class="form-control" value="<?= esc($cardapio['titulo'] ?? '') ?>" placeholder="Ex: Catálogo Sala VIP" required>
        </div>
        <div class="form-group">
          <label>Descrição</label>
          <textarea name="descricao" class="form-control" rows="2"><?= esc($cardapio['descricao'] ?? '') ?></textarea>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: var(--space-md); align-items: end;">
          <div class="form-group" style="margin-bottom:0;"><label>Data Início</label><input type="date" name="data_inicio" class="form-control" value="<?= esc($cardapio['data_inicio'] ?? '') ?>"></div>
          <div class="form-group" style="margin-bottom:0;"><label>Data Fim</label><input type="date" name="data_fim" class="form-control" value="<?= esc($cardapio['data_fim'] ?? '') ?>"></div>
          <div style="display:flex;align-items:center;gap:0.5rem;padding-bottom:0.2rem;">
            <input type="checkbox" name="ativo" <?= ($cardapio['ativo'] ?? 1) ? 'checked' : '' ?> style="accent-color:var(--color-gold);width:18px;height:18px;">
            <label style="font-family:var(--font-ui);font-size:0.82rem;">Ativo</label>
          </div>
        </div>
      </div>

      <div style="margin-bottom: var(--space-lg); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="color: var(--color-gold);">Jogos do Catálogo</h3>
        <button type="button" class="btn btn-primary btn-sm" onclick="addGameBlock()">+ Adicionar Jogo</button>
      </div>

      <div id="jogos-container">
        <?php if (!empty($itens_existentes)): foreach ($itens_existentes as $i => $jogo): ?>
          <div class="game-block" style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-lg);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-md);">
              <span class="block-label" style="font-family:var(--font-display);font-size:0.9rem;color:var(--color-gold-dim);">Bloco <?= $i+1 ?></span>
              <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.game-block').remove();updateGameLabels();">Remover</button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-md);">
              <div class="form-group"><label>Título do Jogo *</label><input type="text" name="jogo_titulo[]" class="form-control" value="<?= esc($jogo['titulo']) ?>" required></div>
              <div class="form-group"><label>Categoria</label><input type="text" name="jogo_categoria[]" class="form-control" value="<?= esc($jogo['categoria']) ?>" placeholder="Ex: Estratégia"></div>
            </div>
            <div class="form-group"><label>Descrição Técnica</label><textarea name="jogo_descricao[]" class="form-control" rows="2"><?= esc($jogo['descricao']) ?></textarea></div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--space-md);">
              <div class="form-group"><label>Mín. Jogadores</label><input type="number" name="jogo_min[]" class="form-control" value="<?= (int)$jogo['min_jogadores'] ?>" min="1"></div>
              <div class="form-group"><label>Máx. Jogadores</label><input type="number" name="jogo_max[]" class="form-control" value="<?= (int)$jogo['max_jogadores'] ?>" min="1"></div>
              <div class="form-group"><label>Imagem</label><input type="file" name="jogo_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
            </div>
          </div>
        <?php endforeach; else: ?>
          <div class="game-block" style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.1); border-radius: var(--radius-md); padding: var(--space-xl); margin-bottom: var(--space-lg);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-md);">
              <span class="block-label" style="font-family:var(--font-display);font-size:0.9rem;color:var(--color-gold-dim);">Bloco 1</span>
              <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.game-block').remove();updateGameLabels();" style="display:none;">Remover</button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-md);">
              <div class="form-group"><label>Título do Jogo *</label><input type="text" name="jogo_titulo[]" class="form-control" placeholder="Ex: Catan" required></div>
              <div class="form-group"><label>Categoria</label><input type="text" name="jogo_categoria[]" class="form-control" placeholder="Ex: Estratégia"></div>
            </div>
            <div class="form-group"><label>Descrição Técnica</label><textarea name="jogo_descricao[]" class="form-control" rows="2" placeholder="Descrição do jogo"></textarea></div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--space-md);">
              <div class="form-group"><label>Mín. Jogadores</label><input type="number" name="jogo_min[]" class="form-control" value="1" min="1"></div>
              <div class="form-group"><label>Máx. Jogadores</label><input type="number" name="jogo_max[]" class="form-control" value="4" min="1"></div>
              <div class="form-group"><label>Imagem</label><input type="file" name="jogo_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
        <a href="<?= base_url('admin/jogos/index.php') ?>" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary btn-lg">Salvar Catálogo</button>
      </div>
    </form>
  </main>
</div>

<script>
function addGameBlock() {
  const c = document.getElementById('jogos-container');
  const n = c.querySelectorAll('.game-block').length + 1;
  const b = document.createElement('div');
  b.className = 'game-block';
  b.style.cssText = 'background:var(--color-bg-card);border:1px solid rgba(201,168,76,0.1);border-radius:var(--radius-md);padding:var(--space-xl);margin-bottom:var(--space-lg);animation:alertSlideIn 0.3s ease;';
  b.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-md);">
      <span class="block-label" style="font-family:var(--font-display);font-size:0.9rem;color:var(--color-gold-dim);">Bloco ${n}</span>
      <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.game-block').remove();updateGameLabels();">Remover</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-md);">
      <div class="form-group"><label>Título do Jogo *</label><input type="text" name="jogo_titulo[]" class="form-control" required></div>
      <div class="form-group"><label>Categoria</label><input type="text" name="jogo_categoria[]" class="form-control" placeholder="Ex: Cooperativo"></div>
    </div>
    <div class="form-group"><label>Descrição Técnica</label><textarea name="jogo_descricao[]" class="form-control" rows="2"></textarea></div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--space-md);">
      <div class="form-group"><label>Mín. Jogadores</label><input type="number" name="jogo_min[]" class="form-control" value="1" min="1"></div>
      <div class="form-group"><label>Máx. Jogadores</label><input type="number" name="jogo_max[]" class="form-control" value="4" min="1"></div>
      <div class="form-group"><label>Imagem</label><input type="file" name="jogo_imagem[]" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
    </div>`;
  c.appendChild(b);
  updateGameLabels();
  b.scrollIntoView({behavior:'smooth',block:'center'});
}

function updateGameLabels() {
  document.querySelectorAll('.game-block').forEach((b,i) => {
    const l = b.querySelector('.block-label');
    if(l) l.textContent = `Bloco ${i+1}`;
    const r = b.querySelector('.btn-danger');
    if(r) r.style.display = document.querySelectorAll('.game-block').length > 1 ? '' : 'none';
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
