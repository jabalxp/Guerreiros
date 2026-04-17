<?php
/**
 * Guerreiros Offline - Navbar
 * Incluir no topo de todas as páginas (após <body>)
 */

// Determinar página ativa
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$user = is_logged_in() ? get_user_data() : null;
?>

<nav class="navbar" id="navbar">
  <div class="navbar__inner">

    <!-- Logo -->
    <a href="<?= base_url() ?>" class="navbar__brand" id="nav-brand">
      <img src="<?= base_url('assets/img/guerreiros_logo.png') ?>" alt="Guerreiros Offline" class="navbar__logo">
      <div class="navbar__title">
        Guerreiros Offline
        <span>Luderia &bull; Votuporanga-SP</span>
      </div>
    </a>

    <!-- Links de navegação -->
    <div class="navbar__links" id="nav-links">
      <a href="<?= base_url() ?>" class="navbar__link <?= $current_page === 'index' ? 'active' : '' ?>" id="nav-home">
        Início
      </a>
      <a href="<?= base_url('cardapio.php') ?>" class="navbar__link <?= $current_page === 'cardapio' ? 'active' : '' ?>"
        id="nav-cardapio">
        Cardápio
      </a>
      <a href="<?= base_url('catalogo.php') ?>" class="navbar__link <?= $current_page === 'catalogo' ? 'active' : '' ?>"
        id="nav-catalogo">
        Catálogo de Jogos
      </a>
      <?php if (is_logged_in()): ?>
        <a href="<?= base_url('reservas.php') ?>" class="navbar__link <?= $current_page === 'reservas' ? 'active' : '' ?>"
          id="nav-reservas">
          Reservas
        </a>
        <a href="<?= base_url('perfil.php') ?>" class="navbar__link <?= $current_page === 'perfil' ? 'active' : '' ?>"
          id="nav-perfil">
          Perfil
        </a>
      <?php endif; ?>

      <!-- Ações mobile (dentro do menu) -->
      <div class="navbar__actions-mobile">
        <?php if (is_logged_in()): ?>
          <?php if (is_admin()): ?>
            <a href="<?= base_url('admin/index.php') ?>" class="btn btn-outline btn-sm" id="nav-admin-mobile">Painel
              Admin</a>
          <?php endif; ?>
          <a href="<?= base_url('auth/logout.php') ?>" class="btn btn-primary btn-sm" id="nav-logout-mobile">Sair</a>
        <?php else: ?>
          <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline btn-sm" id="nav-login-mobile">Entrar</a>
          <a href="<?= base_url('auth/cadastro.php') ?>" class="btn btn-primary btn-sm"
            id="nav-cadastro-mobile">Cadastrar</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Ações desktop -->
    <div class="navbar__actions">
      <?php if (is_logged_in()): ?>
        <?php if (is_admin()): ?>
          <a href="<?= base_url('admin/index.php') ?>" class="btn btn-outline btn-sm" id="nav-admin">Painel</a>
        <?php endif; ?>

        <!-- Avatar Circular (ao centro entre Perfil e Sair) -->
        <a href="<?= base_url('perfil.php') ?>" class="navbar__avatar" id="nav-avatar" title="<?= esc($user['nome']) ?>">
          <?php if (!empty($user['avatar'])): ?>
            <img src="<?= base_url('uploads/' . esc($user['avatar'])) ?>" alt="Avatar" class="navbar__avatar-img"
              style="width: 100%; height: 100%; object-fit: cover;">
          <?php else: ?>
            <span class="navbar__avatar-initial"><?= mb_strtoupper(mb_substr($user['nome'], 0, 1)) ?></span>
          <?php endif; ?>
        </a>

        <!-- Botão Sair -->
        <a href="<?= base_url('auth/logout.php') ?>" class="btn btn-primary btn-sm" id="nav-logout">Sair</a>
      <?php else: ?>
        <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline btn-sm" id="nav-login">Entrar</a>
        <a href="<?= base_url('auth/cadastro.php') ?>" class="btn btn-primary btn-sm" id="nav-cadastro">Cadastrar</a>
      <?php endif; ?>
    </div>

    <!-- Hamburger -->
    <button class="navbar__toggle" id="nav-toggle" aria-label="Menu">
      <span></span>
      <span></span>
      <span></span>
    </button>

  </div>
</nav>