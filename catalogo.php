<?php
/**
 * Guerreiros Offline - Catálogo de Jogos Público
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Catálogo de Jogos';
$page_description = 'Explore o catálogo de jogos de tabuleiro, card games e RPG disponíveis na Guerreiros Offline.';

// Buscar cardápios de jogos ativos
$hoje = date('Y-m-d');
$stmt = mysqli_prepare($conn, 
    "SELECT c.id, c.titulo, c.descricao 
     FROM cardapios c 
     WHERE c.tipo = 'jogos' 
       AND c.ativo = 1 
       AND (c.data_inicio IS NULL OR c.data_inicio <= ?) 
       AND (c.data_fim IS NULL OR c.data_fim >= ?) 
     ORDER BY c.criado_em DESC"
);
mysqli_stmt_bind_param($stmt, "ss", $hoje, $hoje);
mysqli_stmt_execute($stmt);
$catalogos_result = mysqli_stmt_get_result($stmt);
$catalogos = [];
while ($row = mysqli_fetch_assoc($catalogos_result)) {
    $catalogos[] = $row;
}
mysqli_stmt_close($stmt);

// Buscar jogos por catálogo
$jogos_por_catalogo = [];
$todas_categorias = [];
foreach ($catalogos as $cat) {
    $jogos_stmt = mysqli_prepare($conn, 
        "SELECT * FROM itens_jogos WHERE cardapio_id = ? ORDER BY ordem ASC, titulo ASC"
    );
    mysqli_stmt_bind_param($jogos_stmt, "i", $cat['id']);
    mysqli_stmt_execute($jogos_stmt);
    $jogos_result = mysqli_stmt_get_result($jogos_stmt);
    $jogos = [];
    while ($row = mysqli_fetch_assoc($jogos_result)) {
        $jogos[] = $row;
        if ($row['categoria'] && !in_array($row['categoria'], $todas_categorias)) {
            $todas_categorias[] = $row['categoria'];
        }
    }
    mysqli_stmt_close($jogos_stmt);
    $jogos_por_catalogo[$cat['id']] = $jogos;
}
sort($todas_categorias);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container">
    <div class="section__header reveal">
      <h1 class="section__title">Catálogo de Jogos</h1>
      <p class="section__desc">Explore nossa coleção de jogos de tabuleiro, card games e RPG de mesa.</p>
    </div>

    <!-- Filtro por categoria -->
    <?php if (!empty($todas_categorias)): ?>
      <div class="reveal" style="text-align: center; margin-bottom: var(--space-2xl);">
        <button class="btn btn-primary btn-sm filter-btn active" onclick="filterGames('all', this)" id="filter-all">Todos</button>
        <?php foreach ($todas_categorias as $cat): ?>
          <button class="btn btn-outline btn-sm filter-btn" onclick="filterGames('<?= esc($cat) ?>', this)" id="filter-<?= esc(strtolower(str_replace(' ', '-', $cat))) ?>">
            <?= esc($cat) ?>
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (empty($catalogos)): ?>
      <div class="text-center" style="padding: 4rem 0;">
        <p style="color: var(--color-text-muted); font-size: 1.1rem;">
          Nenhum catálogo de jogos disponível no momento.<br>
          Volte em breve para conferir nosso acervo.
        </p>
      </div>
    <?php else: ?>

      <?php foreach ($catalogos as $cat): ?>
        <div class="mb-3 reveal">
          <h2 style="margin-bottom: var(--space-lg);"><?= esc($cat['titulo']) ?></h2>
          <?php if ($cat['descricao']): ?>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--space-xl);"><?= esc($cat['descricao']) ?></p>
          <?php endif; ?>

          <?php if (!empty($jogos_por_catalogo[$cat['id']])): ?>
            <div class="card-grid" id="games-grid">
              <?php foreach ($jogos_por_catalogo[$cat['id']] as $jogo): ?>
                <div class="card game-card" data-category="<?= esc($jogo['categoria'] ?? 'Outros') ?>">
                  <?php if ($jogo['imagem']): ?>
                    <img src="<?= base_url('uploads/' . esc($jogo['imagem'])) ?>" alt="<?= esc($jogo['titulo']) ?>" class="card__image">
                  <?php endif; ?>
                  <div class="card__body">
                    <div style="margin-bottom: 0.5rem;">
                      <?php if ($jogo['categoria']): ?>
                        <span class="card__badge"><?= esc($jogo['categoria']) ?></span>
                      <?php endif; ?>
                    </div>
                    <h3 class="card__title"><?= esc($jogo['titulo']) ?></h3>
                    <p class="card__text"><?= esc($jogo['descricao']) ?></p>
                    <div class="card__meta">
                      <span>👥 <?= (int)$jogo['min_jogadores'] ?>–<?= (int)$jogo['max_jogadores'] ?> jogadores</span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p style="color: var(--color-text-muted);">Nenhum jogo cadastrado neste catálogo.</p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

    <?php endif; ?>
  </div>
</section>

<script>
function filterGames(category, btn) {
  const cards = document.querySelectorAll('.game-card');
  cards.forEach(card => {
    if (category === 'all' || card.dataset.category === category) {
      card.style.display = '';
      card.style.opacity = '0';
      card.style.transform = 'translateY(10px)';
      requestAnimationFrame(() => {
        card.style.transition = 'all 0.3s ease';
        card.style.opacity = '1';
        card.style.transform = 'translateY(0)';
      });
    } else {
      card.style.display = 'none';
    }
  });

  // Atualizar botão ativo
  document.querySelectorAll('.filter-btn').forEach(b => {
    b.classList.remove('active');
    b.classList.remove('btn-primary');
    b.classList.add('btn-outline');
  });
  btn.classList.add('active');
  btn.classList.remove('btn-outline');
  btn.classList.add('btn-primary');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
