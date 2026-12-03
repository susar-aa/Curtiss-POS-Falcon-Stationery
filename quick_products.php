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

// ─── Export Handler (CSV / Excel .xls / Print View) ──────────────────────────
if (($_REQUEST['action'] ?? '') === 'export') {
    require_once __DIR__ . '/core/MaskingHelper.php';

    $scope         = $_GET['scope'] ?? 'not_picked';
    if (!in_array($scope, ['not_picked', 'picked', 'all'], true)) {
        $scope = 'not_picked';
    }

    $query         = trim($_GET['q'] ?? '');
    $stockFilter   = $_GET['stock_filter'] ?? 'all';
    if (!in_array($stockFilter, ['all', 'in_stock', 'out_of_stock'], true)) {
        $stockFilter = 'all';
    }

    $format        = $_GET['format'] ?? 'csv';
    if (!in_array($format, ['csv', 'xls', 'print'], true)) {
        $format = 'csv';
    }

    $preserveZeros = (($_GET['preserve_zeros'] ?? '1') === '1');

    $allowedColumns = [
        'id'            => '# ID',
        'name'          => 'Product Name',
        'sku'           => 'SKU',
        'barcode'       => 'Barcode',
        'cost'          => 'Cost (LKR)',
        'selling_price' => 'Selling Price (LKR)',
        'stock'         => 'Stock (Live)',
        'pick_status'   => 'Pick Status',
        'picked_at'     => 'Picked At',
    ];

    $requestedCols = $_GET['cols'] ?? array_keys($allowedColumns);
    if (is_string($requestedCols)) {
        $requestedCols = array_filter(array_map('trim', explode(',', $requestedCols)));
    }
    $selectedCols = [];
    if (is_array($requestedCols)) {
        foreach ($requestedCols as $colKey) {
            if (isset($allowedColumns[$colKey]) && !in_array($colKey, $selectedCols, true)) {
                $selectedCols[] = $colKey;
            }
        }
    }
    if (empty($selectedCols)) {
        $selectedCols = ['id', 'name', 'sku', 'barcode', 'cost', 'selling_price', 'stock', 'pick_status'];
    }

    $whereParts = ["p.deleted_at IS NULL"];
    $params     = [':bid' => $branchId];

    if ($scope === 'picked') {
        $whereParts[] = "p.is_picked = 1";
    } elseif ($scope === 'not_picked') {
        $whereParts[] = "COALESCE(p.is_picked, 0) = 0";
    }

    if ($query !== '') {
        $whereParts[]  = "(p.name LIKE :q1 OR p.barcode LIKE :q2 OR p.sku LIKE :q3)";
        $like          = '%' . $query . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    if ($stockFilter === 'in_stock') {
        $whereParts[] = "COALESCE(bi.quantity, 0.00) > 0";
    } elseif ($stockFilter === 'out_of_stock') {
        $whereParts[] = "COALESCE(bi.quantity, 0.00) <= 0";
    }

    $whereSql = implode(' AND ', $whereParts);
    $orderSql = ($scope === 'picked')
        ? "ORDER BY p.picked_at DESC, p.id DESC"
        : (($scope === 'all') ? "ORDER BY COALESCE(p.is_picked, 0) ASC, p.id DESC" : "ORDER BY p.id DESC");

    $rows = Database::fetchAll("
        SELECT
            p.id,
            p.name,
            p.sku,
            p.barcode,
            p.cost,
            p.selling_price,
            COALESCE(p.is_picked, 0) AS is_picked,
            p.picked_at,
            COALESCE(bi.quantity, 0.00) AS stock
        FROM products p
        LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :bid
        WHERE {$whereSql}
        {$orderSql}
    ", $params);

    Audit::log('PRODUCT_QUICK_EXPORT', 'products', 'export', null, [
        'scope'        => $scope,
        'stock_filter' => $stockFilter,
        'query'        => $query,
        'format'       => $format,
        'row_count'    => count($rows),
    ]);

    $scopeLabel = ($scope === 'picked') ? 'Picked' : (($scope === 'all') ? 'All Products' : 'Not Picked');
    $fileSlug   = 'falcon_quick_products_' . $scope . '_' . date('Y-m-d_H-i-s');
    $isMasked   = MaskingHelper::isSpecialUser();

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $fileSlug . '.csv');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        $headers = array_map(fn($k) => $allowedColumns[$k], $selectedCols);
        fputcsv($out, $headers);

        foreach ($rows as $r) {
            $costVal  = $isMasked ? MaskingHelper::maskValue((float)$r['cost']) : number_format((float)$r['cost'], 2, '.', '');
            $stockVal = $isMasked ? MaskingHelper::maskQuantity((float)$r['stock']) : number_format((float)$r['stock'], 2, '.', '');
            $skuVal   = (string)($r['sku'] ?: $r['barcode']);
            $bcVal    = (string)$r['barcode'];

            $line = [];
            foreach ($selectedCols as $col) {
                switch ($col) {
                    case 'id':
                        $line[] = (int)$r['id'];
                        break;
                    case 'name':
                        $line[] = $r['name'];
                        break;
                    case 'sku':
                        $line[] = $preserveZeros ? '="' . str_replace('"', '""', $skuVal) . '"' : $skuVal;
                        break;
                    case 'barcode':
                        $line[] = $preserveZeros ? '="' . str_replace('"', '""', $bcVal) . '"' : $bcVal;
                        break;
                    case 'cost':
                        $line[] = $costVal;
                        break;
                    case 'selling_price':
                        $line[] = number_format((float)$r['selling_price'], 2, '.', '');
                        break;
                    case 'stock':
                        $line[] = $stockVal;
                        break;
                    case 'pick_status':
                        $line[] = ((int)$r['is_picked'] === 1) ? 'Picked' : 'Not Picked';
                        break;
                    case 'picked_at':
                        $line[] = $r['picked_at'] ?? '';
                        break;
                }
            }
            fputcsv($out, $line);
        }

        fclose($out);
        exit();
    }

    if ($format === 'xls') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $fileSlug . '.xls');
        echo "\xEF\xBB\xBF";
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><style>';
        echo 'table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11pt; }';
        echo 'th { background: #0f172a; color: #ffffff; font-weight: bold; border: 1px solid #cbd5e1; padding: 6px 10px; }';
        echo 'td { border: 1px solid #cbd5e1; padding: 5px 10px; }';
        echo '.num { text-align: right; mso-number-format:"0.00"; }';
        echo '.txt { mso-number-format:"\@"; }';
        echo '</style></head><body>';
        echo '<table><thead><tr>';
        foreach ($selectedCols as $col) {
            echo '<th>' . htmlspecialchars($allowedColumns[$col], ENT_QUOTES, 'UTF-8') . '</th>';
        }
        echo '</tr></thead><tbody>';

        $totalStock = 0.0;
        $totalValue = 0.0;
        foreach ($rows as $r) {
            $rawCost  = (float)$r['cost'];
            $rawStock = (float)$r['stock'];
            $totalStock += $rawStock;
            $totalValue += ($rawCost * $rawStock);

            echo '<tr>';
            foreach ($selectedCols as $col) {
                switch ($col) {
                    case 'id':
                        echo '<td>' . (int)$r['id'] . '</td>';
                        break;
                    case 'name':
                        echo '<td>' . htmlspecialchars((string)$r['name'], ENT_QUOTES, 'UTF-8') . '</td>';
                        break;
                    case 'sku':
                        $skuVal = (string)($r['sku'] ?: $r['barcode']);
                        echo '<td class="txt">' . htmlspecialchars($skuVal, ENT_QUOTES, 'UTF-8') . '</td>';
                        break;
                    case 'barcode':
                        echo '<td class="txt">' . htmlspecialchars((string)$r['barcode'], ENT_QUOTES, 'UTF-8') . '</td>';
                        break;
                    case 'cost':
                        $c = $isMasked ? MaskingHelper::maskValue($rawCost) : number_format($rawCost, 2, '.', '');
                        echo '<td class="num">' . htmlspecialchars((string)$c, ENT_QUOTES, 'UTF-8') . '</td>';
                        break;
                    case 'selling_price':
                        echo '<td class="num">' . number_format((float)$r['selling_price'], 2, '.', '') . '</td>';
                        break;
                    case 'stock':
                        $s = $isMasked ? MaskingHelper::maskQuantity($rawStock) : number_format($rawStock, 2, '.', '');
                        echo '<td class="num">' . htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8') . '</td>';
                        break;
                    case 'pick_status':
                        echo '<td>' . (((int)$r['is_picked'] === 1) ? 'Picked' : 'Not Picked') . '</td>';
                        break;
                    case 'picked_at':
                        echo '<td>' . htmlspecialchars((string)($r['picked_at'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
                        break;
                }
            }
            echo '</tr>';
        }
        echo '</tbody></table></body></html>';
        exit();
    }

    // Print / PDF View
    header('Content-Type: text/html; charset=utf-8');
    $totalStock = 0.0;
    $totalCostVal = 0.0;
    foreach ($rows as $r) {
        $totalStock += (float)$r['stock'];
        $totalCostVal += ((float)$r['cost'] * (float)$r['stock']);
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Quick Product Export - <?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') ?></title>
        <style>
            body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 20px; font-size: 12px; }
            .top-bar { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; border-bottom: 2px solid #0f172a; padding-bottom: 10px; }
            h2 { margin: 0 0 4px 0; font-size: 18px; }
            .meta { color: #475569; font-size: 11px; }
            .actions { display: flex; gap: 8px; }
            .btn { padding: 7px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #0f172a; color: #fff; font-weight: 700; cursor: pointer; font-size: 12px; }
            .btn-sec { background: #fff; color: #0f172a; }
            table { width: 100%; border-collapse: collapse; margin-top: 8px; }
            th { background: #f1f5f9; color: #334155; text-align: left; padding: 7px 8px; border: 1px solid #cbd5e1; font-size: 11px; text-transform: uppercase; }
            td { padding: 6px 8px; border: 1px solid #e2e8f0; }
            tbody tr:nth-child(even) { background: #f8fafc; }
            .num { text-align: right; font-variant-numeric: tabular-nums; }
            .mono { font-family: monospace; }
            @media print { .actions { display: none !important; } body { margin: 8mm; } }
        </style>
    </head>
    <body>
        <div class="top-bar">
            <div>
                <h2>Falcon Stationery — Quick Product Export (<?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') ?>)</h2>
                <div class="meta">
                    Generated: <?= date('Y-m-d H:i:s') ?> &bull;
                    Items: <strong><?= count($rows) ?></strong>
                    <?php if ($query !== ''): ?> &bull; Search: "<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
                    <?php if (!$isMasked): ?> &bull; Total Stock: <strong><?= number_format($totalStock, 2) ?></strong> &bull; Stock Value (Cost): <strong>LKR <?= number_format($totalCostVal, 2) ?></strong><?php endif; ?>
                </div>
            </div>
            <div class="actions">
                <button class="btn" onclick="window.print()">Print / Save PDF</button>
                <button class="btn btn-sec" onclick="window.close()">Close</button>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <?php foreach ($selectedCols as $col): ?>
                        <th class="<?= in_array($col, ['cost', 'selling_price', 'stock'], true) ? 'num' : '' ?>">
                            <?= htmlspecialchars($allowedColumns[$col], ENT_QUOTES, 'UTF-8') ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?= count($selectedCols) ?>" style="text-align:center; padding:24px; color:#64748b;">No products match the selected export criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <?php foreach ($selectedCols as $col): ?>
                                <?php
                                $cls = '';
                                $val = '';
                                switch ($col) {
                                    case 'id': $val = '#' . (int)$r['id']; break;
                                    case 'name': $val = $r['name']; break;
                                    case 'sku': $cls = 'mono'; $val = (string)($r['sku'] ?: $r['barcode']); break;
                                    case 'barcode': $cls = 'mono'; $val = (string)$r['barcode']; break;
                                    case 'cost':
                                        $cls = 'num';
                                        $val = $isMasked ? MaskingHelper::maskValue((float)$r['cost']) : number_format((float)$r['cost'], 2);
                                        break;
                                    case 'selling_price':
                                        $cls = 'num';
                                        $val = number_format((float)$r['selling_price'], 2);
                                        break;
                                    case 'stock':
                                        $cls = 'num';
                                        $val = $isMasked ? MaskingHelper::maskQuantity((float)$r['stock']) : number_format((float)$r['stock'], 2);
                                        break;
                                    case 'pick_status':
                                        $val = ((int)$r['is_picked'] === 1) ? 'Picked' : 'Not Picked';
                                        break;
                                    case 'picked_at':
                                        $val = (string)($r['picked_at'] ?? '');
                                        break;
                                }
                                ?>
                                <td class="<?= $cls ?>"><?= htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit();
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
