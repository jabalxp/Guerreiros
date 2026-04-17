<?php
/**
 * Guerreiros Offline - Footer
 */
?>

<!-- Cookie Banner LGPD -->
<div class="cookie-banner" id="cookie-banner">
  <p class="cookie-banner__text">
    Utilizamos cookies essenciais para o funcionamento do site. Ao continuar navegando, você concorda com nossa
    <a href="<?= base_url('privacidade.php') ?>">Política de Privacidade</a> e
    <a href="<?= base_url('termos.php') ?>">Termos de Uso</a>.
  </p>
  <div class="cookie-banner__actions">
    <button class="btn btn-primary btn-sm" id="cookie-accept">Aceitar</button>
    <button class="btn btn-outline btn-sm" id="cookie-reject">Rejeitar</button>
  </div>
</div>

<!-- Footer -->
<footer class="footer" id="footer">
  <div class="container">
    <div class="footer__grid">

      <!-- Coluna 1: Sobre -->
      <div>
        <div class="footer__brand">
          <img src="<?= base_url('assets/img/guerreiros_logo.png') ?>" alt="Guerreiros Offline" class="footer__logo">
          <span class="footer__brand-name">Guerreiros Offline</span>
        </div>
        <p class="footer__about">
          Luderia especializada em jogos de tabuleiro, card games e RPG de mesa.
          Um espaço dedicado à experiência analógica de qualidade em Votuporanga-SP.
        </p>
      </div>

      <!-- Coluna 2: Navegação -->
      <div>
        <h4 class="footer__title">Navegação</h4>
        <ul class="footer__links">
          <li><a href="<?= base_url() ?>">Início</a></li>
          <li><a href="<?= base_url('cardapio.php') ?>">Cardápio</a></li>
          <li><a href="<?= base_url('catalogo.php') ?>">Catálogo de Jogos</a></li>
          <li><a href="<?= base_url('reservas.php') ?>">Reservas</a></li>
        </ul>
      </div>

      <!-- Coluna 3: Legal -->
      <div>
        <h4 class="footer__title">Institucional</h4>
        <ul class="footer__links">
          <li><a href="<?= base_url('termos.php') ?>">Termos de Uso</a></li>
          <li><a href="<?= base_url('privacidade.php') ?>">Política de Privacidade</a></li>
          <li><a href="<?= base_url('contato.php') ?>">Contato</a></li>
        </ul>
      </div>

    </div>

    <div class="footer__bottom">
      <p>&copy; <?= date('Y') ?> Guerreiros Offline &mdash; Votuporanga-SP. Todos os direitos reservados.</p>
    </div>
  </div>
</footer>

<script src="<?= base_url('assets/js/main.js') ?>"></script>
</body>
</html>
