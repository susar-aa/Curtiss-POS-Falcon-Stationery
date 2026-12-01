<?php
/**
 * Falcon POS - Quick Product & Stock Editor Controller
 * Fast, inline catalog editing, real-time inventory adjustments, and global Picked / Not Picked workflow.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Audit.php';
require_once __DIR__ . '/core/Csrf.php';
require_once __DIR__ . '/core/View.php';

Auth::requireAuth();

if (!Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER, ROLE_ACCOUNTANT)) {
    View::renderBlank('errors/403');
    exit();
}

$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$userId   = (int)($_SESSION['user_id'] ?? 1);

/**
 * Fetch global Picked and Not Picked active product counts.
 */
function getQuickPickCounts(): array
{
    $row = Database::fetchOne("
        SELECT
            COALESCE(SUM(CASE WHEN COALESCE(is_picked, 0) = 0 THEN 1 ELSE 0 END), 0) AS not_picked_count,
            COALESCE(SUM(CASE WHEN is_picked = 1 THEN 1 ELSE 0 END), 0) AS picked_count
        FROM products
        WHERE deleted_at IS NULL
    ");

    return [
        'not_picked_count' => (int)($row['not_picked_count'] ?? 0),
        'picked_count'     => (int)($row['picked_count'] ?? 0),
    ];
}

/**
 * Fetch paginated products filtered by tab ('not_picked' | 'picked') and optional search query.
 */
function fetchQuickProductsData(string $tab, string $query, int $page, int $limit, int $branchId): array
{
    $tab   = ($tab === 'picked') ? 'picked' : 'not_picked';
    $limit = max(25, min(500, $limit));
    $page  = max(1, $page);

    $whereParts = ["p.deleted_at IS NULL"];
    $params     = [];

    if ($tab === 'picked') {
        $whereParts[] = "p.is_picked = 1";
    } else {
        $whereParts[] = "COALESCE(p.is_picked, 0) = 0";
    }

    $query = trim($query);
    if ($query !== '') {
        $whereParts[]  = "(p.name LIKE :q1 OR p.barcode LIKE :q2 OR p.sku LIKE :q3)";
        $like          = '%' . $query . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    $whereSql = implode(' AND ', $whereParts);

    $countRow      = Database::fetchOne("SELECT COUNT(*) AS total FROM products p WHERE {$whereSql}", $params);
    $filteredTotal = (int)($countRow['total'] ?? 0);
    $totalPages    = max(1, (int)ceil($filteredTotal / $limit));
    $page          = min($page, $totalPages);
    $offset        = ($page - 1) * $limit;

    $orderSql = ($tab === 'picked')
        ? "ORDER BY p.picked_at DESC, p.id DESC"
        : "ORDER BY p.id DESC";

    $sql = "
        SELECT
            p.id,
            p.sku,
            p.barcode,
            p.name,
            p.cost,
            p.selling_price,
            p.status,
            COALESCE(p.is_picked, 0) AS is_picked,
            p.picked_at,
            COALESCE(bi.quantity, 0.00) AS stock
        FROM products p
        LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :bid
        WHERE {$whereSql}
        {$orderSql}
        LIMIT {$limit} OFFSET {$offset}
    ";

    $queryParams        = $params;
    $queryParams[':bid'] = $branchId;
    $products           = Database::fetchAll($sql, $queryParams);
    $counts             = getQuickPickCounts();

    return [
        'tab'              => $tab,
        'products'         => $products,
        'count'            => count($products),
        'filtered_total'   => $filteredTotal,
        'page'             => $page,
        'limit'            => $limit,
        'total_pages'      => $totalPages,
        'not_picked_count' => $counts['not_picked_count'],
        'picked_count'     => $counts['picked_count'],
    ];
}

/**
 * Validate CSRF token for state-changing POST requests.
 */
function requireQuickProductsCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        exit();
    }

    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!Csrf::validate(is_string($token) ? $token : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page.']);
        exit();
    }
}

// ─── AJAX Request Handling ───────────────────────────────────────────────────
if (isset($_REQUEST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_REQUEST['action'];

    // 1. Live Search, Tab Switch & Pagination API
    if ($action === 'search') {
        $tab   = trim($_GET['tab'] ?? 'not_picked');
        $q     = trim($_GET['q'] ?? '');
        $page  = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 100);

        try {
            $data = fetchQuickProductsData($tab, $q, $page, $limit, $branchId);
            echo json_encode(array_merge(['success' => true], $data));
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    // 2. Save & Mark as Picked API
    if ($action === 'update_product') {
        requireQuickProductsCsrf();

        $productId    = (int)($_POST['id'] ?? 0);
        $name         = trim($_POST['name'] ?? '');
        $sku          = trim($_POST['sku'] ?? '');
        $barcode      = trim($_POST['barcode'] ?? '');
        $cost         = max(0.00, (float)($_POST['cost'] ?? 0));
        $sellingPrice = max(0.00, (float)($_POST['selling_price'] ?? 0));
        $newStock     = (float)($_POST['stock'] ?? 0);

        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid Product ID.']);
            exit();
        }
        if ($name === '') {
            echo json_encode(['success' => false, 'message' => 'Product Name cannot be empty.']);
            exit();
        }
        if ($barcode === '') {
            echo json_encode(['success' => false, 'message' => 'Barcode cannot be empty.']);
            exit();
        }

        if ($sku === '') {
            $sku = $barcode;
        }

        $existingBarcode = Database::fetchOne("
            SELECT id FROM products
            WHERE barcode = :b AND id != :id AND deleted_at IS NULL
            LIMIT 1
        ", [':b' => $barcode, ':id' => $productId]);

        if ($existingBarcode) {
            echo json_encode(['success' => false, 'message' => "Barcode '{$barcode}' is already assigned to another product (ID #{$existingBarcode['id']})."]);
            exit();
        }

        $existingSku = Database::fetchOne("
            SELECT id FROM products
            WHERE sku = :s AND id != :id AND deleted_at IS NULL
            LIMIT 1
        ", [':s' => $sku, ':id' => $productId]);

        if ($existingSku) {
            echo json_encode(['success' => false, 'message' => "SKU '{$sku}' is already assigned to another product (ID #{$existingSku['id']})."]);
            exit();
        }

        $db = Database::getInstance()->getConnection();

        try {
            $currentProduct = Database::fetchOne("SELECT * FROM products WHERE id = :id AND deleted_at IS NULL", [':id' => $productId]);
            if (!$currentProduct) {
                echo json_encode(['success' => false, 'message' => 'Product not found.']);
                exit();
            }

            $currentInv = Database::fetchOne("SELECT quantity FROM branch_inventory WHERE product_id = :pid AND branch_id = :bid", [
                ':pid' => $productId,
                ':bid' => $branchId,
            ]);
            $oldStock  = (float)($currentInv['quantity'] ?? 0.00);
            $stockDiff = round($newStock - $oldStock, 4);

            $db->beginTransaction();

            // 1. Update product details and mark globally as Picked
            Database::execute("
                UPDATE products
                SET name = :name,
                    sku = :sku,
                    barcode = :barcode,
                    cost = :cost,
                    selling_price = :selling_price,
                    is_picked = 1,
                    picked_at = NOW(),
                    picked_by = :picked_by,
                    updated_at = NOW()
                WHERE id = :id
            ", [
                ':name'          => $name,
                ':sku'           => $sku,
                ':barcode'       => $barcode,
                ':cost'          => $cost,
                ':selling_price' => $sellingPrice,
                ':picked_by'     => $userId,
                ':id'            => $productId,
            ]);

            // 1b. Synchronize active product lots selling price
            Database::execute("
                UPDATE product_lots
                SET selling_price = :selling_price, updated_at = NOW()
                WHERE product_id = :id AND status = 'active'
            ", [
                ':selling_price' => $sellingPrice,
                ':id'            => $productId,
            ]);

            // 2. Direct stock update on inventory
            Database::execute("
                INSERT INTO branch_inventory (branch_id, product_id, quantity, updated_at)
                VALUES (:bid, :pid, :qty, NOW())
                ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), updated_at = NOW()
            ", [
                ':bid' => $branchId,
                ':pid' => $productId,
                ':qty' => $newStock,
            ]);

            // 3. Record stock ledger adjustment if stock changed
            if (abs($stockDiff) > 0.0001) {
                Database::execute("
                    INSERT INTO stock_ledger (branch_id, product_id, movement_type, quantity, balance_after, reference_no, notes, user_id, created_at)
                    VALUES (:bid, :pid, 'adjustment', :qty, :bal, :ref, :notes, :uid, NOW())
                ", [
                    ':bid'   => $branchId,
                    ':pid'   => $productId,
                    ':qty'   => $stockDiff,
                    ':bal'   => $newStock,
                    ':ref'   => 'QUICK_EDIT_' . $productId,
                    ':notes' => "Quick Product Editor stock change from {$oldStock} to {$newStock}",
                    ':uid'   => $userId,
                ]);
            }

            $db->commit();

            Audit::log('PRODUCT_QUICK_UPDATE', 'products', (string)$productId, [
                'name'          => $currentProduct['name'],
                'sku'           => $currentProduct['sku'] ?? '',
                'barcode'       => $currentProduct['barcode'],
                'cost'          => $currentProduct['cost'],
                'selling_price' => $currentProduct['selling_price'],
                'stock'         => $oldStock,
                'is_picked'     => (int)($currentProduct['is_picked'] ?? 0),
            ], [
                'name'          => $name,
                'sku'           => $sku,
                'barcode'       => $barcode,
                'cost'          => $cost,
                'selling_price' => $sellingPrice,
                'stock'         => $newStock,
                'is_picked'     => 1,
            ]);

            $counts = getQuickPickCounts();

            echo json_encode([
                'success'          => true,
                'message'          => 'Product saved & marked as Picked!',
                'not_picked_count' => $counts['not_picked_count'],
                'picked_count'     => $counts['picked_count'],
                'data'             => [
                    'id'            => $productId,
                    'name'          => $name,
                    'sku'           => $sku,
                    'barcode'       => $barcode,
                    'cost'          => $cost,
                    'selling_price' => $sellingPrice,
                    'stock'         => $newStock,
                    'is_picked'     => 1,
                    'picked_at'     => date('Y-m-d H:i:s'),
                    'stock_changed' => abs($stockDiff) > 0.0001,
                ],
            ]);
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database update error: ' . $e->getMessage()]);
        }
        exit();
    }

    // 3. Quick Add Product API (starts as Picked)
    if ($action === 'add_product') {
        requireQuickProductsCsrf();

        $name         = trim($_POST['name'] ?? '');
        $sku          = trim($_POST['sku'] ?? '');
        $barcode      = trim($_POST['barcode'] ?? '');
        $cost         = max(0.00, (float)($_POST['cost'] ?? 0));
        $sellingPrice = max(0.00, (float)($_POST['selling_price'] ?? 0));
        $stock        = max(0.00, (float)($_POST['stock'] ?? 0));

        if ($name === '') {
            echo json_encode(['success' => false, 'message' => 'Product Name cannot be empty.']);
            exit();
        }
        if ($barcode === '') {
            echo json_encode(['success' => false, 'message' => 'Barcode cannot be empty.']);
            exit();
        }
        if ($sku === '') {
            $sku = $barcode;
        }

        $existingBarcode = Database::fetchOne("
            SELECT id FROM products
            WHERE barcode = :b AND deleted_at IS NULL
            LIMIT 1
        ", [':b' => $barcode]);

        if ($existingBarcode) {
            echo json_encode(['success' => false, 'message' => "Barcode '{$barcode}' is already assigned to another product (ID #{$existingBarcode['id']})."]);
            exit();
        }

        $existingSku = Database::fetchOne("
            SELECT id FROM products
            WHERE sku = :s AND deleted_at IS NULL
            LIMIT 1
        ", [':s' => $sku]);

        if ($existingSku) {
            echo json_encode(['success' => false, 'message' => "SKU '{$sku}' is already assigned to another product (ID #{$existingSku['id']})."]);
            exit();
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $brandId = (int)(Database::fetchOne("SELECT id FROM brands WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")['id'] ?? 0);
            if ($brandId <= 0) {
                Database::execute("INSERT INTO brands (name, created_at) VALUES ('General', NOW())");
                $brandId = (int)Database::lastInsertId();
            }

            $categoryId = (int)(Database::fetchOne("SELECT id FROM categories WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")['id'] ?? 0);
            if ($categoryId <= 0) {
                Database::execute("INSERT INTO categories (name, created_at) VALUES ('General', NOW())");
                $categoryId = (int)Database::lastInsertId();
            }

            $supplierId = (int)(Database::fetchOne("SELECT id FROM suppliers WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")['id'] ?? 0);
            if ($supplierId <= 0) {
                Database::execute("INSERT INTO suppliers (name, created_at) VALUES ('General Supplier', NOW())");
                $supplierId = (int)Database::lastInsertId();
            }

            Database::execute("
                INSERT INTO products (
                    sku, barcode, brand_id, category_id, supplier_id,
                    name, cost, selling_price, opening_stock, low_stock_threshold,
                    status, is_picked, picked_at, picked_by, has_expiry, created_at, updated_at
                )
                VALUES (
                    :sku, :barcode, :brand_id, :category_id, :supplier_id,
                    :name, :cost, :selling_price, :opening_stock, 5,
                    'active', 1, NOW(), :picked_by, 0, NOW(), NOW()
                )
            ", [
                ':sku'           => $sku,
                ':barcode'       => $barcode,
                ':brand_id'      => $brandId,
                ':category_id'   => $categoryId,
                ':supplier_id'   => $supplierId,
                ':name'          => $name,
                ':cost'          => $cost,
                ':selling_price' => $sellingPrice,
                ':opening_stock' => $stock,
                ':picked_by'     => $userId,
            ]);

            $newId = (int)Database::lastInsertId();

            Database::execute("
                INSERT INTO branch_inventory (branch_id, product_id, quantity, updated_at)
                VALUES (:bid, :pid, :qty, NOW())
                ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), updated_at = NOW()
            ", [
                ':bid' => $branchId,
                ':pid' => $newId,
                ':qty' => $stock,
            ]);

            if ($stock > 0) {
                Database::execute("
                    INSERT INTO stock_ledger (branch_id, product_id, movement_type, quantity, balance_after, reference_no, notes, user_id, created_at)
                    VALUES (:bid, :pid, 'opening_stock', :qty, :bal, :ref, :notes, :uid, NOW())
                ", [
                    ':bid'   => $branchId,
                    ':pid'   => $newId,
                    ':qty'   => $stock,
                    ':bal'   => $stock,
                    ':ref'   => 'QUICK_ADD_' . $newId,
                    ':notes' => 'Opening stock added via Quick Product Editor',
                    ':uid'   => $userId,
                ]);
            }

            $db->commit();

            Audit::log('PRODUCT_QUICK_CREATE', 'products', (string)$newId, null, [
                'name'          => $name,
                'barcode'       => $barcode,
                'sku'           => $sku,
                'cost'          => $cost,
                'selling_price' => $sellingPrice,
                'stock'         => $stock,
                'is_picked'     => 1,
            ]);

            $counts = getQuickPickCounts();

            echo json_encode([
                'success'          => true,
                'message'          => "Product '{$name}' created & marked as Picked!",
                'not_picked_count' => $counts['not_picked_count'],
                'picked_count'     => $counts['picked_count'],
                'product'          => [
                    'id'            => $newId,
                    'name'          => $name,
                    'barcode'       => $barcode,
                    'sku'           => $sku,
                    'cost'          => $cost,
                    'selling_price' => $sellingPrice,
                    'stock'         => $stock,
                    'is_picked'     => 1,
                    'picked_at'     => date('Y-m-d H:i:s'),
                ],
            ]);
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Error adding product: ' . $e->getMessage()]);
        }
        exit();
    }

    // 4. Toggle Single Product Picked Status API (for .erp-switch on Picked/Not Picked)
    if ($action === 'toggle_pick') {
        requireQuickProductsCsrf();

        $productId = (int)($_POST['id'] ?? 0);
        $isPicked  = ((int)($_POST['is_picked'] ?? 0) === 1) ? 1 : 0;

        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid Product ID.']);
            exit();
        }

        try {
            $current = Database::fetchOne("SELECT id, name, is_picked FROM products WHERE id = :id AND deleted_at IS NULL", [':id' => $productId]);
            if (!$current) {
                echo json_encode(['success' => false, 'message' => 'Product not found.']);
                exit();
            }

            if ($isPicked === 1) {
                Database::execute("
                    UPDATE products
                    SET is_picked = 1, picked_at = NOW(), picked_by = :uid
                    WHERE id = :id
                ", [':uid' => $userId, ':id' => $productId]);
            } else {
                Database::execute("
                    UPDATE products
                    SET is_picked = 0, picked_at = NULL, picked_by = NULL
                    WHERE id = :id
                ", [':id' => $productId]);
            }

            Audit::log(
                'PRODUCT_PICK_TOGGLE',
                'products',
                (string)$productId,
                ['is_picked' => (int)($current['is_picked'] ?? 0)],
                ['is_picked' => $isPicked]
            );

            $counts = getQuickPickCounts();
            echo json_encode([
                'success'          => true,
                'message'          => $isPicked ? 'Marked as Picked.' : 'Moved back to Not Picked.',
                'is_picked'        => $isPicked,
                'not_picked_count' => $counts['not_picked_count'],
                'picked_count'     => $counts['picked_count'],
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error updating pick status: ' . $e->getMessage()]);
        }
        exit();
    }

    // 5. Untick All Picked Products API (Start New Day / Reset)
    if ($action === 'reset_all_picked') {
        requireQuickProductsCsrf();

        try {
            $pickedRow  = Database::fetchOne("SELECT COUNT(*) AS cnt FROM products WHERE deleted_at IS NULL AND is_picked = 1");
            $resetCount = (int)($pickedRow['cnt'] ?? 0);

            Database::execute("
                UPDATE products
                SET is_picked = 0, picked_at = NULL, picked_by = NULL
                WHERE deleted_at IS NULL AND is_picked = 1
            ");

            Audit::log('PRODUCT_PICK_RESET_ALL', 'products', 'all', ['picked_count' => $resetCount], ['picked_count' => 0]);

            $counts = getQuickPickCounts();
            echo json_encode([
                'success'          => true,
                'message'          => "Reset {$resetCount} product(s) back to Not Picked.",
                'reset_count'      => $resetCount,
                'not_picked_count' => $counts['not_picked_count'],
                'picked_count'     => $counts['picked_count'],
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error resetting picked status: ' . $e->getMessage()]);
        }
        exit();
    }

    // 6. Delete Product API (Move to Trash Bin)
    if ($action === 'delete_product') {
        requireQuickProductsCsrf();

        $productId = (int)($_POST['id'] ?? 0);
        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid Product ID.']);
            exit();
        }

        require_once __DIR__ . '/core/Product.php';
        $res    = Product::delete($productId);
        $counts = getQuickPickCounts();
        $res['not_picked_count'] = $counts['not_picked_count'];
        $res['picked_count']     = $counts['picked_count'];

        echo json_encode($res);
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit();
}

// ─── Initial Page Load Query ──────────────────────────────────────────────────
$initialTab   = ($_GET['tab'] ?? 'not_picked') === 'picked' ? 'picked' : 'not_picked';
$initialPage  = max(1, (int)($_GET['page'] ?? 1));
$initialLimit = 100;
$initialData  = fetchQuickProductsData($initialTab, '', $initialPage, $initialLimit, $branchId);

View::render('products/quick_edit', [
    'products'       => $initialData['products'],
    'initialTab'     => $initialData['tab'],
    'notPickedCount' => $initialData['not_picked_count'],
    'pickedCount'    => $initialData['picked_count'],
    'filteredTotal'  => $initialData['filtered_total'],
    'page'           => $initialData['page'],
    'limit'          => $initialData['limit'],
    'totalPages'     => $initialData['total_pages'],
    'csrfToken'      => Csrf::token(),
], 'Quick Product & Inventory Editor - Falcon POS');
