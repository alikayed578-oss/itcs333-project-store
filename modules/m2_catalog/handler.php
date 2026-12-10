<?php
declare(strict_types=1);

$rest   = $GLOBALS['__route']['rest'] ?? '';
$rest   = rtrim($rest, '/');
$method = http_method();

if (!function_exists('m2_product_row')) {
    function m2_product_row(array $r): array
    {
        return [
            'id'          => (int) $r['id'],
            'category_id' => (int) $r['category_id'],
            'name'        => (string) $r['name'],
            'price'       => (float) $r['price'],
            'stock'       => (int) $r['stock'],
        ];
    }
}

if (!function_exists('m2_list_products')) {
    function m2_list_products(PDO $pdo): void
    {
        $sql  = 'SELECT id, category_id, name, price, stock FROM products WHERE 1=1';
        $args = [];

        $catId = param_id(isset($_GET['category_id']) ? (string) $_GET['category_id'] : null);
        if ($catId !== null) {
            $sql   .= ' AND category_id = ?';
            $args[] = $catId;
        }

        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        if ($q !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
            $sql   .= " AND LOWER(name) LIKE LOWER(?) ESCAPE '!'";
            $args[] = '%' . $escaped . '%';
        }

        $sql .= ' ORDER BY id';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($args);
        $rows = array_map('m2_product_row', $stmt->fetchAll());

        send_json(200, ['data' => $rows]);
    }
}

if (!function_exists('m2_get_product')) {
    function m2_get_product(PDO $pdo, string $rawId): void
    {
        $id = param_id($rawId);
        if ($id === null) {
            send_error(404, 'NOT_FOUND');
        }

        $stmt = $pdo->prepare('SELECT id, category_id, name, price, stock FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            send_error(404, 'NOT_FOUND');
        }
        send_json(200, m2_product_row($row));
    }
}

if (!function_exists('m2_list_categories')) {
    function m2_list_categories(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT id, name FROM categories ORDER BY id');
        $stmt->execute();
        $rows = array_map(
            fn(array $r): array => ['id' => (int) $r['id'], 'name' => (string) $r['name']],
            $stmt->fetchAll()
        );
        send_json(200, ['data' => $rows]);
    }
}

try {
    $pdo = db();

    if ($method === 'GET' && $rest === '/products') {
        m2_list_products($pdo);
    } elseif ($method === 'GET' && preg_match('#^/products/(\d+)$#', $rest, $mm)) {
        m2_get_product($pdo, $mm[1]);
    } elseif ($method === 'GET' && $rest === '/categories') {
        m2_list_categories($pdo);
    } else {
        send_error(404, 'NOT_FOUND');
    }
} catch (PDOException $e) {
    error_log('[m2_catalog] ' . $e->getMessage());
    send_error(500, 'SERVER_ERROR');
}