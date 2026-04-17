<?php
/**
 * Guerreiros Offline - Cardápio Público
 * Exibe cardápios de comidas/bebidas ativos com base na data
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Cardápio';
$page_description = 'Confira o cardápio atual da Guerreiros Offline com lanches, porções e bebidas temáticas.';

// Buscar cardápios ativos de comidas/bebidas cuja data atual esteja dentro do intervalo
$hoje = date('Y-m-d');
$stmt = mysqli_prepare($conn, 
    "SELECT c.id, c.titulo, c.descricao 
     FROM cardapios c 
     WHERE c.tipo = 'comidas_bebidas' 
       AND c.ativo = 1 
       AND (c.data_inicio IS NULL OR c.data_inicio <= ?) 
       AND (c.data_fim IS NULL OR c.data_fim >= ?) 
     ORDER BY c.criado_em DESC"
);
mysqli_stmt_bind_param($stmt, "ss", $hoje, $hoje);
mysqli_stmt_execute($stmt);
$cardapios_result = mysqli_stmt_get_result($stmt);
$cardapios = [];
while ($row = mysqli_fetch_assoc($cardapios_result)) {
    $cardapios[] = $row;
}
mysqli_stmt_close($stmt);

// Buscar destaques do mês (de todos os cardápios ativos)
$destaques = [];
if (!empty($cardapios)) {
    $cardapio_ids = array_column($cardapios, 'id');
    $placeholders = implode(',', array_fill(0, count($cardapio_ids), '?'));
    $types = str_repeat('i', count($cardapio_ids));
    
    $dest_query = "SELECT ic.*, c.titulo AS cardapio_titulo 
                   FROM itens_comidas ic 
                   JOIN cardapios c ON ic.cardapio_id = c.id 
                   WHERE ic.destaque_mes = 1 AND ic.cardapio_id IN ($placeholders) 
                   ORDER BY ic.ordem ASC";
    $dest_stmt = mysqli_prepare($conn, $dest_query);
    mysqli_stmt_bind_param($dest_stmt, $types, ...$cardapio_ids);
    mysqli_stmt_execute($dest_stmt);
    $dest_result = mysqli_stmt_get_result($dest_stmt);
    while ($row = mysqli_fetch_assoc($dest_result)) {
        $destaques[] = $row;
    }
    mysqli_stmt_close($dest_stmt);
}

// Buscar itens por cardápio
$itens_por_cardapio = [];
foreach ($cardapios as $card) {
    $itens_stmt = mysqli_prepare($conn, 
        "SELECT * FROM itens_comidas WHERE cardapio_id = ? AND destaque_mes = 0 ORDER BY ordem ASC"
    );
    mysqli_stmt_bind_param($itens_stmt, "i", $card['id']);
    mysqli_stmt_execute($itens_stmt);
    $itens_result = mysqli_stmt_get_result($itens_stmt);
    $itens = [];
    while ($row = mysqli_fetch_assoc($itens_result)) {
        $itens[] = $row;
    }
    mysqli_stmt_close($itens_stmt);
    $itens_por_cardapio[$card['id']] = $itens;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container">
    <div class="section__header reveal">
      <h1 class="section__title">Cardápio</h1>
      <p class="section__desc">Confira nossos lanches, porções e bebidas disponíveis.</p>
    </div>

    <?php if (empty($cardapios)): ?>
      <div class="text-center" style="padding: 4rem 0;">
        <p style="color: var(--color-text-muted); font-size: 1.1rem;">
          Nenhum cardápio disponível no momento.<br>
          Volte em breve para conferir nossas novidades.
        </p>
      </div>
    <?php else: ?>

      <!-- ══ DESTAQUES DO MÊS ══ -->
      <?php if (!empty($destaques)): ?>
        <div class="mb-3">
          <?php foreach ($destaques as $dest): ?>
            <div class="highlight reveal" style="margin-bottom: var(--space-xl);">
              <?php if ($dest['imagem']): ?>
                <img src="<?= base_url('uploads/' . esc($dest['imagem'])) ?>" alt="<?= esc($dest['nome']) ?>" class="highlight__image">
              <?php endif; ?>
              <div class="highlight__content">
                <span class="highlight__badge">★ Destaque do Mês</span>
                <h2 class="highlight__title"><?= esc($dest['nome']) ?></h2>
                <p class="highlight__text"><?= esc($dest['descricao']) ?></p>
                <?php if ($dest['ingredientes']): ?>
                  <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: var(--space-md);">
                    <strong style="color: var(--color-text-secondary);">Ingredientes:</strong> <?= esc($dest['ingredientes']) ?>
                  </p>
                <?php endif; ?>
                <span class="highlight__price"><?= format_price($dest['preco']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="ornament"><span>⬥</span></div>
      <?php endif; ?>

      <!-- ══ CARDÁPIOS ══ -->
      <?php foreach ($cardapios as $card): ?>
        <div class="mb-3 reveal">
          <h2 style="margin-bottom: var(--space-lg);"><?= esc($card['titulo']) ?></h2>
          <?php if ($card['descricao']): ?>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--space-xl);"><?= esc($card['descricao']) ?></p>
          <?php endif; ?>

          <?php if (!empty($itens_por_cardapio[$card['id']])): ?>
            <div class="card-grid">
              <?php foreach ($itens_por_cardapio[$card['id']] as $item): ?>
                <div class="card">
                  <?php if ($item['imagem']): ?>
                    <img src="<?= base_url('uploads/' . esc($item['imagem'])) ?>" alt="<?= esc($item['nome']) ?>" class="card__image">
                  <?php endif; ?>
                  <div class="card__body">
                    <h3 class="card__title"><?= esc($item['nome']) ?></h3>
                    <p class="card__text"><?= esc($item['descricao']) ?></p>
                    <?php if ($item['ingredientes']): ?>
                      <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-top: 0.5rem;">
                        <strong>Ingredientes:</strong> <?= esc($item['ingredientes']) ?>
                      </p>
                    <?php endif; ?>
                    <div class="card__meta">
                      <span style="font-size: 1.1rem; font-weight: 700; color: var(--color-gold);">
                        <?= format_price($item['preco']) ?>
                      </span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p style="color: var(--color-text-muted);">Nenhum item cadastrado neste cardápio.</p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
