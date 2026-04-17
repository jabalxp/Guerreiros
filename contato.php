<?php
/**
 * Guerreiros Offline - Contato
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Contato';
$page_description = 'Entre em contato com a Guerreiros Offline - Luderia em Votuporanga-SP.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container" style="max-width: 700px;">
    <div class="section__header reveal">
      <h1 class="section__title">Contato</h1>
      <p class="section__desc">Entre em contato conosco para dúvidas, sugestões ou informações adicionais.</p>
    </div>

    <div class="reveal" style="background: var(--color-bg-card); border: 1px solid rgba(201,168,76,0.15); border-radius: var(--radius-lg); padding: var(--space-2xl);">
      
      <div style="display: grid; gap: var(--space-xl);">
        <div class="info-block" style="text-align: left; padding: var(--space-lg);">
          <h3 class="info-block__title" style="text-align: left;">📍 Endereço</h3>
          <p class="info-block__text">Votuporanga - SP</p>
        </div>

        <div class="info-block" style="text-align: left; padding: var(--space-lg);">
          <h3 class="info-block__title" style="text-align: left;">📧 E-mail</h3>
          <p class="info-block__text">
            <a href="mailto:contato@guerreirosoffline.com.br" style="color: var(--color-gold);">contato@guerreirosoffline.com.br</a>
          </p>
        </div>

        <div class="info-block" style="text-align: left; padding: var(--space-lg);">
          <h3 class="info-block__title" style="text-align: left;">🕐 Horário de Atendimento</h3>
          <p class="info-block__text">
            <strong>Segunda a Sexta:</strong> 14h00 às 22h00<br>
            <strong>Sábados:</strong> 10h00 às 23h00<br>
            <strong>Domingos e Feriados:</strong> 14h00 às 20h00
          </p>
        </div>
      </div>

    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
