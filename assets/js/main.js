/**
 * Guerreiros Offline - JavaScript Principal
 */

document.addEventListener('DOMContentLoaded', () => {
  initNavbar();
  initScrollReveal();
  initCookieBanner();
  initFlashMessages();
});

/* ============================================================
   NAVBAR
   ============================================================ */
function initNavbar() {
  const navbar = document.querySelector('.navbar');
  const toggle = document.querySelector('.navbar__toggle');
  const links = document.querySelector('.navbar__links');

  // Scroll effect
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 20);
    });
    // Trigger on load
    navbar.classList.toggle('scrolled', window.scrollY > 20);
  }

  // Mobile toggle
  if (toggle && links) {
    toggle.addEventListener('click', () => {
      toggle.classList.toggle('active');
      links.classList.toggle('open');
      document.body.style.overflow = links.classList.contains('open') ? 'hidden' : '';
    });

    // Close menu when clicking a link
    links.querySelectorAll('.navbar__link').forEach(link => {
      link.addEventListener('click', () => {
        toggle.classList.remove('active');
        links.classList.remove('open');
        document.body.style.overflow = '';
      });
    });
  }
}

/* ============================================================
   SCROLL REVEAL
   ============================================================ */
function initScrollReveal() {
  const elements = document.querySelectorAll('.reveal');
  if (!elements.length) return;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
  });

  elements.forEach(el => observer.observe(el));
}

/* ============================================================
   COOKIE BANNER (LGPD)
   ============================================================ */
function initCookieBanner() {
  const banner = document.getElementById('cookie-banner');
  if (!banner) return;

  // Verificar se já aceitou
  if (localStorage.getItem('cookies_accepted')) {
    banner.remove();
    return;
  }

  // Mostrar banner com delay
  setTimeout(() => {
    banner.classList.add('visible');
  }, 1000);

  // Botão aceitar
  const acceptBtn = document.getElementById('cookie-accept');
  if (acceptBtn) {
    acceptBtn.addEventListener('click', () => {
      localStorage.setItem('cookies_accepted', 'true');
      localStorage.setItem('cookies_accepted_date', new Date().toISOString());
      banner.classList.remove('visible');
      setTimeout(() => banner.remove(), 500);
    });
  }

  // Botão rejeitar
  const rejectBtn = document.getElementById('cookie-reject');
  if (rejectBtn) {
    rejectBtn.addEventListener('click', () => {
      localStorage.setItem('cookies_accepted', 'false');
      banner.classList.remove('visible');
      setTimeout(() => banner.remove(), 500);
    });
  }
}

/* ============================================================
   FLASH MESSAGES
   ============================================================ */
function initFlashMessages() {
  const flash = document.getElementById('flash-message');
  if (!flash) return;

  // Auto-remove após 5 segundos
  setTimeout(() => {
    flash.style.opacity = '0';
    flash.style.transform = 'translateY(-10px)';
    setTimeout(() => flash.remove(), 300);
  }, 5000);
}

/* ============================================================
   MODAL
   ============================================================ */
function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }
}

// Fechar modal ao clicar no overlay
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('active');
    document.body.style.overflow = '';
  }
});

// Fechar modal com ESC
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.active').forEach(modal => {
      modal.classList.remove('active');
    });
    document.body.style.overflow = '';
  }
});

/* ============================================================
   UTILITÁRIOS
   ============================================================ */

/**
 * Formata um input de telefone com máscara
 */
function maskPhone(input) {
  let value = input.value.replace(/\D/g, '');
  if (value.length > 11) value = value.slice(0, 11);

  if (value.length > 6) {
    value = `(${value.slice(0,2)}) ${value.slice(2,7)}-${value.slice(7)}`;
  } else if (value.length > 2) {
    value = `(${value.slice(0,2)}) ${value.slice(2)}`;
  } else if (value.length > 0) {
    value = `(${value}`;
  }
  input.value = value;
}

/**
 * Validação simples de email
 */
function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/**
 * Smooth scroll para âncora
 */
function scrollTo(elementId) {
  const element = document.getElementById(elementId);
  if (element) {
    const offset = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--navbar-height')) || 72;
    const top = element.getBoundingClientRect().top + window.scrollY - offset - 20;
    window.scrollTo({ top, behavior: 'smooth' });
  }
}
