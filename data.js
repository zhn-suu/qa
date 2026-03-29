// ══════════════════════════════════════════
//  data.js — данные товаров
//  Если босс что-то добавил через админку,
//  берём из localStorage. Иначе — дефолт.
// ══════════════════════════════════════════

const defaultProducts = [
  {
    id: 1,
    name: "Liman N95",
    brand: "Liman",
    price: 199000,
    stock: 5,
    image: "Laptop1.5.jpg",
    badge: "Хит продаж",
    specs: {
      processor: "Intel N95 (4 ядра)",
      ram: "16 ГБ",
      storage: "512 ГБ SSD",
      display: "15.6\" 1920x1080",
      gpu: "4-ядерный Intel UHD",
      battery: "До 3 часов",
      weight: "1.7 кг",
      os: "Win 11 Pro"
    },
    description: "Ноутбук Liman N95 с процессором Intel N95, 16 ГБ оперативной памяти и 512 ГБ SSD накопителем. Подходит для повседневной работы и учебы."
  },
  {
    id: 2,
    name: "Liman Officebook 15",
    brand: "Liman",
    price: 199000,
    stock: 3,
    image: "https://resources.cdn-kaspi.kz/img/m/p/p9a/p06/14213634.jpg?format=gallery-medium",
    badge: "Офисный",
    specs: {
      processor: "Intel N95",
      ram: "16 ГБ",
      storage: "512 ГБ SSD",
      display: "15.6\" 1920x1080",
      gpu: "Intel UHD",
      battery: "До 3 часов",
      weight: "1.7 кг",
      os: "Windows 11 Pro"
    },
    description: "Мощный офисный ноутбук с процессором Intel N95, 16 ГБ оперативной памяти и 512 ГБ SSD накопителем. Подходит для повседневной работы и учебы."
  },
  {
    id: 3,
    name: "Liman Yoga 7 14",
    brand: "Liman",
    price: 233000,
    stock: 2,
    image: "https://resources.cdn-kaspi.kz/img/m/p/p23/p71/82685480.jpeg?format=gallery-medium",
    badge: "Для учебы и офиса",
    specs: {
      processor: "Intel N100",
      ram: "16 ГБ",
      storage: "512 ГБ SSD",
      display: "14\" 1920x1080",
      gpu: "Intel UHD",
      battery: "До 3 часов",
      weight: "1.6 кг",
      os: "Windows 11 Pro"
    },
    description: "Ноутбук LIMAN Yoga 7 — универсальный, стильный и полностью готовый к работе."
  },
  {
    id: 4,
    name: "Liman GAMING ONE 16",
    brand: "Liman",
    price: 499990,
    stock: 1,
    image: "https://resources.cdn-kaspi.kz/img/m/p/p45/p24/68961689.jpeg?format=gallery-medium",
    badge: "Игровой",
    specs: {
      processor: "Intel Core i5-12450H",
      ram: "16 ГБ",
      storage: "512 ГБ SSD",
      display: "16\" 1920x1200 144 Гц",
      gpu: "RTX 3060",
      battery: "До 4 часов",
      weight: "2.5 кг",
      os: "Windows 11 Pro"
    },
    description: "LIMAN GAMING ONE – твоя сила в игре и работе."
  }
];

// Читаем из localStorage (данные от админки)
// Если ничего нет — используем дефолт и сохраняем
function loadProducts() {
  try {
    const saved = localStorage.getItem('liman_products');
    if (saved) return JSON.parse(saved);
  } catch (e) {}
  // Первый запуск — сохраняем дефолт
  localStorage.setItem('liman_products', JSON.stringify(defaultProducts));
  return defaultProducts;
}

const products = loadProducts();

// ── Утилиты ──
function installmentCalc(price, months) {
  return Math.ceil(price / months).toLocaleString('ru-KZ');
}

function productCard(p) {
  const stock = p.stock ?? 0;
  const stockHtml = stock > 0
    ? `<div class="product-stock in-stock">✓ В наличии: ${stock} шт</div>`
    : `<div class="product-stock out-stock">✗ Нет в наличии</div>`;

  return `
  <div class="product-card" onclick="location.href='product.html?id=${p.id}'">
    <div class="product-badge">${p.badge || ''}</div>
    <div class="product-img-wrap">
      <img src="${p.image}" alt="${p.name}" onerror="this.src='https://via.placeholder.com/300x200?text=Ноутбук'">
    </div>
    <div class="product-info">
      <h3 class="product-name">${p.name}</h3>
      <div class="product-price">${p.price.toLocaleString('ru-KZ')} ₸</div>
      <div class="product-installment">от ${installmentCalc(p.price, 12)} ₸/мес в рассрочку</div>
      ${stockHtml}
      <div class="product-actions">
        <a href="product.html?id=${p.id}" class="btn btn-outline btn-sm">Подробнее</a>
        ${stock > 0
          ? `<button class="btn btn-primary btn-sm" onclick="event.stopPropagation(); addToCartRedirect(${p.id})">В корзину</button>`
          : `<button class="btn btn-sm" style="opacity:.5;cursor:not-allowed;border:1.5px solid var(--border);color:var(--dim)" disabled>Нет в наличии</button>`
        }
      </div>
    </div>
  </div>`;
}