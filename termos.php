<?php
/**
 * Guerreiros Offline - Termos de Uso
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Termos de Uso';
$page_description = 'Termos de uso do site Guerreiros Offline.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container" style="max-width: 800px;">
    <div class="section__header">
      <h1 class="section__title">Termos de Uso</h1>
      <p class="section__desc">Última atualização: <?= date('d/m/Y') ?></p>
    </div>

    <div style="color: var(--color-text-secondary); line-height: 1.9;">
      <h3 style="margin-bottom: 0.5rem;">1. Aceitação dos Termos</h3>
      <p>Ao acessar e utilizar o site da Guerreiros Offline, você concorda com os presentes Termos de Uso. Caso não concorde, solicitamos que não utilize o sistema.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">2. Cadastro e Conta</h3>
      <p>O cadastro é gratuito e requer informações verídicas. Cada usuário é responsável pela segurança de suas credenciais de acesso. Informações falsas poderão resultar no cancelamento da conta.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">3. Sistema de Reservas</h3>
      <p>As reservas estão sujeitas à disponibilidade. Caso o usuário não confirme a reserva dentro do prazo estipulado, ela será cancelada automaticamente e disponibilizada para outros interessados na fila de espera.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">4. Sistema de Pontuação</h3>
      <p>Os pontos são atribuídos exclusivamente pela equipe administrativa após verificação presencial. Não é possível transferir, vender ou trocar pontos entre contas.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">5. Conduta do Usuário</h3>
      <p>O usuário compromete-se a utilizar o sistema de forma ética e respeitosa. Comportamentos abusivos, fraudulentos ou que violem a legislação vigente resultarão em suspensão ou exclusão da conta.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">6. Modificações</h3>
      <p>A Guerreiros Offline reserva-se o direito de modificar estes termos a qualquer momento. As alterações serão comunicadas através do site e entrarão em vigor imediatamente após a publicação.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">7. Contato</h3>
      <p>Para dúvidas ou esclarecimentos sobre estes termos, entre em contato conosco através do e-mail: <strong>contato@guerreirosoffline.com.br</strong>.</p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
