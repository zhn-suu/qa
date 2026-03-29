<?php
// ============================================================
//  api.php — Backend для магазина ноутбуков "Liman"
//  Совместимо с XAMPP (порты 3307 и 3306)
// ============================================================

header('Content-Type: application/json; charset=utf-8');

// CORS — разрешаем только свой сайт (замените * на ваш домен когда выложите)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Admin-Token');

// Preflight OPTIONS запрос от браузера
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ============================================================
//  НАСТРОЙКИ
// ============================================================
define('ADMIN_TOKEN', 'liman_secret_2025'); // Поменяйте на свой токен!
define('DB_NAME',     'lim_db');
define('DB_USER',     'root');
define('DB_PASS',     '');                  // Пароль от MySQL в XAMPP (обычно пустой)

// ============================================================
//  ИСПРАВЛЕННЫЙ БЛОК ПОДКЛЮЧЕНИЯ (вставь вместо своего foreach)
// ============================================================
$pdo = null;
try {
    // В XAMPP лучше использовать 127.0.0.1 вместо localhost
    // И сразу ставим порт 3306, который у тебя на скрине зеленый
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5 // Ждать не более 5 секунд
        ]
    );
} catch (PDOException $e) {
    // Если не вышло, сразу говорим ошибку, а не висим
    respond(false, null, 'Ошибка подключения: ' . $e->getMessage());
}
// ============================================================

// ============================================================
//  ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// ============================================================

/** Отправить JSON-ответ и завершить скрипт */
function respond(bool $success, $data = null, string $error = ''): void {
    $out = ['success' => $success];
    if ($data  !== null) $out = array_merge($out, $data);
    if ($error !== '')   $out['error'] = $error;
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Проверить токен администратора */
function requireAdmin(): void {
    $token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    if ($token !== ADMIN_TOKEN) {
        http_response_code(403);
        respond(false, null, 'Нет доступа. Требуется токен администратора.');
    }
}

/** Получить тело POST-запроса как массив */
function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

/** Безопасно получить строку с ограничением длины */
function str(array $data, string $key, int $max = 500): string {
    return mb_substr(trim($data[$key] ?? ''), 0, $max);
}

/** Безопасно получить целое число */
function num(array $data, string $key): int {
    return (int)($data[$key] ?? 0);
}

/** Форматировать продукт из строки БД */
function formatProduct(array $p): array {
    $p['id']    = (int)$p['id'];
    $p['price'] = (int)$p['price'];
    $p['stock'] = (int)$p['stock'];
    $p['specs'] = [
        'processor' => $p['processor'] ?? '',
        'ram'       => $p['ram']       ?? '',
        'storage'   => $p['storage']   ?? '',
        'display'   => $p['display']   ?? '',
        'gpu'       => $p['gpu']       ?? '',
        'battery'   => $p['battery']   ?? '',
        'weight'    => $p['weight']    ?? '',
        'os'        => $p['os']        ?? '',
    ];
    // Убираем дублирующиеся поля specs из корня
    foreach (array_keys($p['specs']) as $k) unset($p[$k]);
    return $p;
}

// ============================================================
//  РОУТЕР
// ============================================================
$action = trim($_GET['action'] ?? '');

switch ($action) {

    // --------------------------------------------------------
    //  Получить все товары (публичный)
    // --------------------------------------------------------
    case 'get_products':
        $stmt = $pdo->query("SELECT * FROM products ORDER BY id ASC");
        $products = array_map('formatProduct', $stmt->fetchAll());
        respond(true, ['products' => $products]);


    // --------------------------------------------------------
    //  Получить один товар (публичный)
    // --------------------------------------------------------
    case 'get_product':
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) respond(false, null, 'Не указан id товара');

        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch();

        if (!$product) respond(false, null, 'Товар не найден');
        respond(true, ['product' => formatProduct($product)]);


    // --------------------------------------------------------
    //  Добавить товар (только админ)
    // --------------------------------------------------------
    case 'add_product':
        requireAdmin();
        $d = getBody();
        $specs = $d['specs'] ?? [];

        if (str($d, 'name') === '') respond(false, null, 'Название товара обязательно');
        if (num($d, 'price') <= 0)  respond(false, null, 'Цена должна быть больше 0');

        $stmt = $pdo->prepare("
            INSERT INTO products
                (name, brand, price, stock, image, badge, description,
                 processor, ram, storage, display, gpu, battery, weight, os)
            VALUES
                (:name, :brand, :price, :stock, :image, :badge, :description,
                 :processor, :ram, :storage, :display, :gpu, :battery, :weight, :os)
        ");
        $stmt->execute([
            ':name'        => str($d, 'name'),
            ':brand'       => str($d, 'brand') ?: 'Liman',
            ':price'       => num($d, 'price'),
            ':stock'       => max(0, num($d, 'stock')),
            ':image'       => str($d, 'image', 2000),
            ':badge'       => str($d, 'badge', 50),
            ':description' => str($d, 'description', 2000),
            ':processor'   => str($specs, 'processor'),
            ':ram'         => str($specs, 'ram'),
            ':storage'     => str($specs, 'storage'),
            ':display'     => str($specs, 'display'),
            ':gpu'         => str($specs, 'gpu'),
            ':battery'     => str($specs, 'battery'),
            ':weight'      => str($specs, 'weight'),
            ':os'          => str($specs, 'os'),
        ]);
        respond(true, ['id' => (int)$pdo->lastInsertId()]);


    // --------------------------------------------------------
    //  Обновить товар (только админ)
    // --------------------------------------------------------
    case 'update_product':
        requireAdmin();
        $d = getBody();
        $specs = $d['specs'] ?? [];
        $id = num($d, 'id');

        if ($id <= 0)                respond(false, null, 'Не указан id товара');
        if (str($d, 'name') === '') respond(false, null, 'Название обязательно');

        $stmt = $pdo->prepare("
            UPDATE products SET
                name=:name, brand=:brand, price=:price, stock=:stock,
                image=:image, badge=:badge, description=:description,
                processor=:processor, ram=:ram, storage=:storage,
                display=:display, gpu=:gpu, battery=:battery,
                weight=:weight, os=:os
            WHERE id=:id
        ");
        $stmt->execute([
            ':id'          => $id,
            ':name'        => str($d, 'name'),
            ':brand'       => str($d, 'brand') ?: 'Liman',
            ':price'       => num($d, 'price'),
            ':stock'       => max(0, num($d, 'stock')),
            ':image'       => str($d, 'image', 2000),
            ':badge'       => str($d, 'badge', 50),
            ':description' => str($d, 'description', 2000),
            ':processor'   => str($specs, 'processor'),
            ':ram'         => str($specs, 'ram'),
            ':storage'     => str($specs, 'storage'),
            ':display'     => str($specs, 'display'),
            ':gpu'         => str($specs, 'gpu'),
            ':battery'     => str($specs, 'battery'),
            ':weight'      => str($specs, 'weight'),
            ':os'          => str($specs, 'os'),
        ]);

        if ($stmt->rowCount() === 0) respond(false, null, 'Товар не найден или данные не изменились');
        respond(true);


    // --------------------------------------------------------
    //  Обновить остаток (только админ)
    // --------------------------------------------------------
    case 'update_stock':
        requireAdmin();
        $d = getBody();
        $id    = num($d, 'id');
        $stock = num($d, 'stock');

        if ($id <= 0)    respond(false, null, 'Не указан id товара');
        if ($stock < 0)  respond(false, null, 'Остаток не может быть отрицательным');

        $stmt = $pdo->prepare("UPDATE products SET stock=:stock WHERE id=:id");
        $stmt->execute([':stock' => $stock, ':id' => $id]);

        if ($stmt->rowCount() === 0) respond(false, null, 'Товар не найден');
        respond(true);


    // --------------------------------------------------------
    //  Удалить товар (только админ)
    // --------------------------------------------------------
    case 'delete_product':
        requireAdmin();
        $d  = getBody();
        $id = num($d, 'id');

        if ($id <= 0) respond(false, null, 'Не указан id товара');

        $stmt = $pdo->prepare("DELETE FROM products WHERE id=:id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) respond(false, null, 'Товар не найден');
        respond(true);


    // --------------------------------------------------------
    //  Оформить заказ (публичный)
    // --------------------------------------------------------
    case 'save_order':
        $d = getBody();

        // Валидация обязательных полей
        $required = ['fname' => 'Имя', 'fphone' => 'Телефон', 'product_id' => 'Товар'];
        foreach ($required as $field => $label) {
            if (empty($d[$field])) respond(false, null, "Поле «$label» обязательно");
        }

        // Проверяем формат телефона (базово)
        $phone = preg_replace('/\D/', '', str($d, 'fphone'));
        if (strlen($phone) < 10) respond(false, null, 'Неверный формат телефона');

        // Проверяем email если указан
        $email = str($d, 'femail');
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            respond(false, null, 'Неверный формат email');
        }

        $productId = num($d, 'product_id');

        // Проверяем наличие товара и stock в одной транзакции
        $pdo->beginTransaction();

        try {
            $check = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id=:id FOR UPDATE");
            $check->execute([':id' => $productId]);
            $product = $check->fetch();

            if (!$product) {
                $pdo->rollBack();
                respond(false, null, 'Товар не найден');
            }
            if ((int)$product['stock'] <= 0) {
                $pdo->rollBack();
                respond(false, null, 'Товар закончился на складе');
            }

            // Сохраняем заказ
            $stmt = $pdo->prepare("
                INSERT INTO orders
                    (fname, fphone, femail, fcity, fdelivery, faddress,
                     fcomment, payment, product_id, product_name, product_price, status)
                VALUES
                    (:fname, :fphone, :femail, :fcity, :fdelivery, :faddress,
                     :fcomment, :payment, :product_id, :product_name, :product_price, 'new')
            ");
            $stmt->execute([
                ':fname'         => str($d, 'fname'),
                ':fphone'        => $phone,
                ':femail'        => $email,
                ':fcity'         => str($d, 'fcity'),
                ':fdelivery'     => str($d, 'fdelivery'),
                ':faddress'      => str($d, 'faddress'),
                ':fcomment'      => str($d, 'fcomment', 1000),
                ':payment'       => str($d, 'payment'),
                ':product_id'    => $productId,
                ':product_name'  => $product['name'],
                ':product_price' => (int)$product['price'],
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // Уменьшаем stock
            $pdo->prepare("UPDATE products SET stock = stock - 1 WHERE id = :id")
                ->execute([':id' => $productId]);

            $pdo->commit();
            respond(true, ['order_id' => $orderId]);

        } catch (PDOException $e) {
            $pdo->rollBack();
            respond(false, null, 'Ошибка при оформлении заказа: ' . $e->getMessage());
        }


    // --------------------------------------------------------
    //  Получить заказы (только админ)
    // --------------------------------------------------------
    case 'get_orders':
        requireAdmin();
        $stmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC");
        respond(true, ['orders' => $stmt->fetchAll()]);


    // --------------------------------------------------------
    //  Обновить статус заказа (только админ)
    // --------------------------------------------------------
    case 'update_order_status':
        requireAdmin();
        $d      = getBody();
        $id     = num($d, 'id');
        $status = str($d, 'status');
        $allowed = ['new', 'processing', 'shipped', 'done', 'cancelled'];

        if ($id <= 0)                       respond(false, null, 'Не указан id заказа');
        if (!in_array($status, $allowed))   respond(false, null, 'Недопустимый статус');

        $stmt = $pdo->prepare("UPDATE orders SET status=:status WHERE id=:id");
        $stmt->execute([':status' => $status, ':id' => $id]);

        if ($stmt->rowCount() === 0) respond(false, null, 'Заказ не найден');
        respond(true);


    // --------------------------------------------------------
    //  Неизвестное действие
    // --------------------------------------------------------
    default:
        http_response_code(400);
        respond(false, null, 'Неизвестное действие: ' . htmlspecialchars($action));
}