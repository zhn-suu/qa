/* ===== КОРЗИНА ===== */
function getCart() {
  try {
    return JSON.parse(localStorage.getItem('liman_cart') || '[]');
  } catch (e) {
    console.warn('Cart parse failed:', e);
    return [];
  }
}
function saveCart(cart) {
  try {
    localStorage.setItem('liman_cart', JSON.stringify(cart));
  } catch (e) {
    console.warn('Cart save failed:', e);
  }
  updateCartBadge();
}
function updateCartBadge() {
  const cart = getCart();
  const total = cart.reduce((s, i) => s + i.qty, 0);
  document.querySelectorAll('#cartCount').forEach(el => {
    el.textContent = total;
    el.style.display = total > 0 ? 'flex' : 'none';
  });
}
function addToCart(id) {
  const cart = getCart();
  const idx = cart.findIndex(i => i.id === id);
  if (idx >= 0) cart[idx].qty++;
  else cart.push({ id, qty: 1 });
  saveCart(cart);
}

// ИСПРАВЛЕНО: теперь добавляет в корзину и идёт на страницу корзины
function addToCartRedirect(id) {
  addToCart(id);
  showCartToast();
}

// Всплывающее уведомление "Добавлено в корзину"
function showCartToast() {
  let toast = document.getElementById('cartToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'cartToast';
    toast.innerHTML = `
      <span>✓ Добавлено в корзину</span>
      <a href="cart.html">Перейти →</a>
    `;
    document.body.appendChild(toast);
  }
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 3000);
}

document.addEventListener('DOMContentLoaded', updateCartBadge);

/* ===== МОБИЛЬНОЕ МЕНЮ ===== */
function toggleMobileMenu() {
  const nav = document.querySelector('.nav');
  const overlay = document.getElementById('menuOverlay');
  const burger = document.querySelector('.burger-btn');
  const isOpen = nav.classList.contains('nav-open');

  nav.classList.toggle('nav-open');
  burger.classList.toggle('burger-active');

  if (!isOpen) {
    if (!overlay) {
      const o = document.createElement('div');
      o.id = 'menuOverlay';
      o.onclick = toggleMobileMenu;
      document.body.appendChild(o);
      requestAnimationFrame(() => o.classList.add('overlay-show'));
    } else {
      overlay.classList.add('overlay-show');
    }
    document.body.style.overflow = 'hidden';
  } else {
    const o = document.getElementById('menuOverlay');
    if (o) o.classList.remove('overlay-show');
    document.body.style.overflow = '';
  }
}

// Закрываем меню при клике на ссылку
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.nav .nav-link, .nav .kaspi-nav-btn').forEach(link => {
    link.addEventListener('click', () => {
      const nav = document.querySelector('.nav');
      if (nav && nav.classList.contains('nav-open')) toggleMobileMenu();
    });
  });
});

/* ===== ЧАТ ===== */
const chatFAQ = [
  { q: "Как сделать заказ?", a: "Выберите ноутбук в каталоге, нажмите «В корзину», заполните форму с вашими данными и выберите способ оплаты. Мы свяжемся с вами для подтверждения." },
  { q: "Как оформить рассрочку?", a: "При оформлении заказа выберите оплату через Kaspi Рассрочку. Также вы можете купить напрямую через наш Kaspi Магазин — рассрочка на 3, 6 или 12 месяцев без переплат." },
  { q: "Доставка в другой город?", a: "Да! Мы доставляем по всему Казахстану. Сроки: Астана — 1 день, другие города — 2–5 рабочих дней. Стоимость уточняйте у менеджера." },
  { q: "Как сделать возврат?", a: "Возврат товара надлежащего качества возможен в течение 14 дней с момента получения. Товар должен быть в оригинальной упаковке. Свяжитесь с нами по телефону +7 (777) 000-00-00." },
  { q: "Есть ли гарантия?", a: "Все ноутбуки идут с официальной гарантией производителя от 1 года. Также мы предоставляем сервисное обслуживание в Астане." },
  { q: "Как связаться с менеджером?", a: "Позвоните нам: +7 (777) 000-00-00, напишите на WhatsApp или посетите наш магазин в Астане по адресу пр. Республики, 12." },
];

function toggleChat() {
  const box = document.getElementById('chatBox');
  box.classList.toggle('hidden');
  if (!box.classList.contains('hidden')) renderChatOptions();
}

function renderChatOptions() {
  const container = document.getElementById('chatOptions');
  container.innerHTML = chatFAQ.map((f, i) =>
    `<button class="chat-opt-btn" onclick="answerFAQ(${i})">${f.q}</button>`
  ).join('');
}

function answerFAQ(i) {
  const msgs = document.getElementById('chatMessages');
  const faq = chatFAQ[i];
  msgs.innerHTML += `<div class="chat-msg user">${faq.q}</div>`;
  msgs.innerHTML += `<div class="chat-msg bot">${faq.a}</div>`;
  msgs.scrollTop = msgs.scrollHeight;
}

/* ===== ПРОГРЕСС СКРОЛЛА ===== */
const progressBar = document.createElement('div');
progressBar.id = 'scrollProgress';
document.body.prepend(progressBar);

window.addEventListener('scroll', () => {
  const scrolled = window.scrollY;
  const total = document.documentElement.scrollHeight - window.innerHeight;
  progressBar.style.width = (scrolled / total * 100) + '%';

  const header = document.querySelector('.header');
  if (header) header.classList.toggle('scrolled', scrolled > 10);
});

/* ===== АНИМАЦИИ ПОЯВЛЕНИЯ ===== */
const revealEls = document.querySelectorAll(
  '.feature-card, .product-card, .stat-item, .contact-card, .delivery-item, .section-title, .hero-stats'
);
revealEls.forEach((el, i) => {
  el.classList.add('reveal');
  el.style.transitionDelay = (i % 4) * 0.08 + 's';
});
const observer = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); }
  });
}, { threshold: 0.12 });
revealEls.forEach(el => observer.observe(el));
const makeOrderBtn = document.getElementById('makeOrder');
if (makeOrderBtn) {
  makeOrderBtn.addEventListener('click', function() {
    // 1. Собираем данные из полей ввода
    const orderData = {
        fname: document.getElementById('fname').value,
        fphone: document.getElementById('fphone').value,
        femail: document.getElementById('femail')?.value || '', // ?. чтобы не вылетало, если поля нет
        fcity: document.getElementById('fcity')?.value || 'Astana',
        fdelivery: 'courier', // или тяни из select
        faddress: document.getElementById('faddress')?.value || '',
        fcomment: document.getElementById('fcomment')?.value || '',
        payment: 'card', 
        product_id: 1, // Тут должен быть ID товара из корзины
        product_name: 'Liman N95', 
        product_price: 199000
    };

    // 2. Отправляем данные на сервер
    fetch('api.php?action=save_order', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Заказ успешно оформлен! Номер заказа: ' + data.order_id);
            // Можно очистить форму или перенаправить на страницу "Спасибо"
        } else {
            alert('Ошибка при оформлении: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Ошибка запроса:', error);
        alert('Не удалось связаться с сервером. Проверь консоль (F12).');
    });
  });
}