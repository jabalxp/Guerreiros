<?php
/**
 * Guerreiros Offline - Página Inicial
 * Informações institucionais, localização e horários
 */

define('GUERREIROS_APP', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Início';
$page_description = 'Guerreiros Offline - Luderia especializada em jogos de tabuleiro, card games e RPG de mesa em Votuporanga-SP. Conheça nosso espaço, cardápio e reserve sua mesa.';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ════════════════ HERO ════════════════ -->
<section class="hero" id="hero">
  <div class="hero__bg"></div>
  <div class="hero__content">
    <img src="<?= base_url('assets/img/guerreiros_logo.png') ?>" alt="Guerreiros Offline" class="hero__logo">
    <h1 class="hero__title">Guerreiros Offline</h1>
    <p class="hero__subtitle">
      Luderia especializada em jogos de tabuleiro, card games e RPG de mesa.<br>
      Experiência analógica de qualidade em Votuporanga-SP.
    </p>
    <div class="hero__actions">
      <a href="<?= base_url('catalogo.php') ?>" class="btn btn-primary btn-lg" id="hero-catalogo">Ver Catálogo</a>
      <a href="#sobre" class="btn btn-outline btn-lg" id="hero-sobre" onclick="scrollTo('sobre')">Saiba Mais</a>
    </div>
  </div>
</section>

<!-- ════════════════ SOBRE ════════════════ -->
<section class="section" id="sobre">
  <div class="container">
    <div class="section__header reveal">
      <h2 class="section__title">Sobre o Estabelecimento</h2>
      <p class="section__desc">
        Um espaço projetado para reunir pessoas em torno de jogos analógicos, 
        com ambiente confortável, acervo diversificado e atendimento especializado.
      </p>
    </div>

    <div class="info-grid">
      <!-- Bloco: O Espaço -->
      <div class="info-block reveal reveal-delay-1">
        <span class="info-block__icon">🏛️</span>
        <h3 class="info-block__title">O Espaço</h3>
        <p class="info-block__text">
          Ambiente climatizado com mesas amplas, iluminação adequada e infraestrutura 
          completa para partidas de tabuleiro, card games e sessões de RPG. 
          Capacidade para <strong>múltiplas mesas simultâneas</strong> com conforto acústico.
        </p>
      </div>

      <!-- Bloco: Acervo -->
      <div class="info-block reveal reveal-delay-2">
        <span class="info-block__icon">🎲</span>
        <h3 class="info-block__title">Acervo</h3>
        <p class="info-block__text">
          Catálogo diversificado com títulos nacionais e importados, 
          desde jogos introdutórios até experiências avançadas para 
          jogadores experientes. <strong>Consulte a disponibilidade</strong> no catálogo online.
        </p>
      </div>

      <!-- Bloco: Gastronomia -->
      <div class="info-block reveal reveal-delay-3">
        <span class="info-block__icon">🍔</span>
        <h3 class="info-block__title">Gastronomia</h3>
        <p class="info-block__text">
          Cardápio temático com lanches, porções e bebidas criados para complementar 
          a experiência. <strong>Atualizado sazonalmente</strong> com novos itens e 
          destaques do mês.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- ════════════════ COMO FUNCIONA ════════════════ -->
<section class="section section--alt" id="como-funciona">
  <div class="container">
    <div class="section__header reveal">
      <h2 class="section__title">Como Funciona</h2>
      <p class="section__desc">
        Processo simples para aproveitar o melhor da luderia.
      </p>
    </div>

    <div class="info-grid">
      <div class="info-block reveal reveal-delay-1">
        <span class="info-block__icon">📋</span>
        <h3 class="info-block__title">1. Cadastre-se</h3>
        <p class="info-block__text">
          Crie sua conta gratuitamente com nome, e-mail e senha. 
          O cadastro permite acessar reservas, acompanhar pontuação 
          e participar das atividades.
        </p>
      </div>

      <div class="info-block reveal reveal-delay-2">
        <span class="info-block__icon">📅</span>
        <h3 class="info-block__title">2. Reserve</h3>
        <p class="info-block__text">
          Escolha a sala, data e horário desejados pelo sistema de reservas. 
          Caso o horário esteja ocupado, você entra automaticamente na 
          <strong>fila de espera</strong>.
        </p>
      </div>

      <div class="info-block reveal reveal-delay-3">
        <span class="info-block__icon">🏆</span>
        <h3 class="info-block__title">3. Pontue</h3>
        <p class="info-block__text">
          Participe das atividades e complete tarefas para acumular pontos 
          no seu perfil. A pontuação é atribuída pela equipe após 
          <strong>verificação presencial</strong>.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- ════════════════ HORÁRIOS E LOCALIZAÇÃO ════════════════ -->
<section class="section" id="horarios">
  <div class="container">
    <div class="section__header reveal">
      <h2 class="section__title">Horários e Localização</h2>
      <p class="section__desc">
        Confira nosso horário de funcionamento e como chegar até nós.
      </p>
    </div>

    <div class="info-grid" style="grid-template-columns: 1fr 2fr;">
      <!-- Horários -->
      <div class="info-block reveal reveal-delay-1" style="text-align: left;">
        <h3 class="info-block__title" style="text-align: center; margin-bottom: 1.5rem;">Funcionamento</h3>
        <p class="info-block__text">
          <strong>Segunda a Sexta</strong><br>
          14h00 às 22h00
        </p>
        <br>
        <p class="info-block__text">
          <strong>Sábados</strong><br>
          10h00 às 23h00
        </p>
        <br>
        <p class="info-block__text">
          <strong>Domingos e Feriados</strong><br>
          14h00 às 20h00
        </p>
        <br>
        <p class="info-block__text" style="font-size: 0.85rem; color: var(--color-text-muted);">
          <strong style="color: var(--color-gold);">Endereço:</strong><br>
          Votuporanga-SP
        </p>
      </div>

      <!-- Mapa -->
      <div class="reveal reveal-delay-2">
        <div class="map-container">
          <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d59733.27!2d-49.98!3d-20.42!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x9499c3e29e2e1b7f%3A0x7c8a8bfc3d1e8c!2sVotuporanga%20-%20SP!5e0!3m2!1spt-BR!2sbr!4v1690000000000!5m2!1spt-BR!2sbr"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            title="Localização Guerreiros Offline - Votuporanga-SP">
          </iframe>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ════════════════ CTA FINAL ════════════════ -->
<section class="section section--alt" id="cta">
  <div class="container">
    <div class="section__header reveal">
      <h2 class="section__title">Faça Parte</h2>
      <p class="section__desc">
        Cadastre-se gratuitamente para acessar o sistema de reservas, 
        acumular pontos e aproveitar todos os recursos do estabelecimento.
      </p>
      <div style="margin-top: 2rem;">
        <?php if (!is_logged_in()): ?>
          <a href="<?= base_url('auth/cadastro.php') ?>" class="btn btn-primary btn-lg" id="cta-cadastro">Criar Conta</a>
        <?php else: ?>
          <a href="<?= base_url('reservas.php') ?>" class="btn btn-primary btn-lg" id="cta-reserva">Fazer Reserva</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
