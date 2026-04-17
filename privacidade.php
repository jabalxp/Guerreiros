<?php
/**
 * Guerreiros Offline - Política de Privacidade (LGPD)
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Política de Privacidade';
$page_description = 'Política de privacidade e proteção de dados da Guerreiros Offline, em conformidade com a LGPD.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section" style="margin-top: var(--navbar-height); min-height: 80vh;">
  <div class="container" style="max-width: 800px;">
    <div class="section__header">
      <h1 class="section__title">Política de Privacidade</h1>
      <p class="section__desc">Em conformidade com a Lei Geral de Proteção de Dados (LGPD) — Lei nº 13.709/2018</p>
    </div>

    <div style="color: var(--color-text-secondary); line-height: 1.9;">

      <h3 style="margin-bottom: 0.5rem;">1. Dados Coletados</h3>
      <p>Coletamos apenas os dados estritamente necessários para o funcionamento do sistema:</p>
      <ul style="margin: 0.5rem 0 1rem 1.5rem; list-style: disc;">
        <li>Nome completo e nome de usuário (identificação)</li>
        <li>Endereço de e-mail (autenticação e comunicação)</li>
        <li>Número de celular — opcional (contato)</li>
        <li>Senha criptografada (segurança da conta)</li>
        <li>Endereço IP e data de acesso (segurança e auditoria)</li>
      </ul>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">2. Finalidade do Tratamento</h3>
      <p>Os dados são utilizados exclusivamente para:</p>
      <ul style="margin: 0.5rem 0 1rem 1.5rem; list-style: disc;">
        <li>Gerenciamento de conta de usuário</li>
        <li>Sistema de reservas de salas</li>
        <li>Sistema de gamificação e pontuação</li>
        <li>Comunicação operacional (confirmações, notificações)</li>
        <li>Segurança e prevenção de fraudes</li>
      </ul>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">3. Armazenamento e Segurança</h3>
      <p>As senhas são armazenadas com criptografia bcrypt. Todas as interações com o banco de dados utilizam consultas parametrizadas (Prepared Statements) para proteção contra SQL Injection. Os dados são armazenados em servidor próprio e não são compartilhados com terceiros.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">4. Cookies</h3>
      <p>Utilizamos cookies essenciais para o funcionamento do sistema (sessão de autenticação). Não utilizamos cookies de rastreamento ou publicidade. O consentimento é solicitado no primeiro acesso.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">5. Direitos do Titular</h3>
      <p>Em conformidade com a LGPD, o titular dos dados tem direito a:</p>
      <ul style="margin: 0.5rem 0 1rem 1.5rem; list-style: disc;">
        <li>Acesso aos seus dados pessoais</li>
        <li>Correção de dados incompletos ou desatualizados</li>
        <li>Solicitar a exclusão da conta e seus dados</li>
        <li>Revogar o consentimento a qualquer momento</li>
      </ul>
      <p>Para exercer esses direitos, acesse seu perfil ou entre em contato com: <strong>contato@guerreirosoffline.com.br</strong>.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">6. Exclusão de Dados</h3>
      <p>O usuário pode solicitar a exclusão de sua conta e de todos os dados pessoais associados a qualquer momento através da área de perfil. A exclusão será processada em até 30 dias úteis.</p>

      <div class="ornament"><span>⬥</span></div>

      <h3 style="margin-bottom: 0.5rem;">7. Alterações nesta Política</h3>
      <p>Esta política poderá ser atualizada periodicamente. Alterações significativas serão comunicadas através do site. A data da última atualização estará sempre disponível no topo desta página.</p>
      <p style="margin-top: 1rem; font-style: italic; color: var(--color-text-muted);">Última atualização: <?= date('d/m/Y') ?></p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
