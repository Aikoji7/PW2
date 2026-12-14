<?php
// All reading and writing of domain data.
declare(strict_types=1);

const ORDER_FIELDS = ['platform_id', 'delivered_at', 'duration_min', 'distance_km', 'area', 'base_pay', 'bonus', 'tip'];
const COST_FIELDS = ['category_id', 'spent_on', 'amount', 'note'];

function platforms(): array
{
    static $list = null;
    return $list ??= array_column(query('SELECT id, name, bonus_label FROM platforms ORDER BY id')->fetchAll(), null, 'id');
}

function cost_categories(): array
{
    return query('SELECT id, name FROM cost_categories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function couriers(): array
{
    return query("SELECT id, name FROM users WHERE role = 'courier' ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
}

/* ---------- Orders ---------- */

/** Search with any combination of courier, platform, date range and area. */
function find_orders(?int $courierId, array $filter = []): array
{
    $where = [];
    $params = [];
    if ($courierId !== null) {
        $where[] = 'o.user_id = ?';
        $params[] = $courierId;
    }
    if (($filter['platform'] ?? '') !== '') {
        $where[] = 'o.platform_id = ?';
        $params[] = (int) $filter['platform'];
    }
    if (valid_date($filter['from'] ?? '')) {
        $where[] = 'o.delivered_at >= ?';
        $params[] = $filter['from'] . ' 00:00:00';
    }
    if (valid_date($filter['to'] ?? '')) {
        $where[] = 'o.delivered_at <= ?';
        $params[] = $filter['to'] . ' 23:59:59';
    }
    if (($filter['area'] ?? '') !== '') {
        $where[] = 'o.area LIKE ?';
        $params[] = '%' . addcslashes($filter['area'], '%_\\') . '%';
    }
    // Only fixed text is joined into the SQL; every value is a ? parameter.
    $sql = 'SELECT o.*, p.name AS platform, u.name AS courier,
                   o.base_pay + o.bonus + o.tip AS total
            FROM orders o
            JOIN platforms p ON p.id = o.platform_id
            JOIN users u ON u.id = o.user_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY o.delivered_at DESC, o.id DESC';
    return query($sql, $params)->fetchAll();
}

/** A single order, only if this user is allowed to see it. */
function find_order(int $id, array $user): ?array
{
    $row = query('SELECT o.*, p.name AS platform, p.bonus_label, u.name AS courier,
                         o.base_pay + o.bonus + o.tip AS total
                  FROM orders o
                  JOIN platforms p ON p.id = o.platform_id
                  JOIN users u ON u.id = o.user_id
                  WHERE o.id = ?', [$id])->fetch();
    if (!$row || ($user['role'] !== 'manager' && (int) $row['user_id'] !== (int) $user['id'])) {
        return null;
    }
    return $row;
}

function save_order(array $data, int $userId, ?int $id = null): void
{
    $values = array_map(fn ($field) => $data[$field], ORDER_FIELDS);
    $values[1] = str_replace('T', ' ', $values[1]) . ':00';
    if ($id === null) {
        query('INSERT INTO orders (' . implode(', ', ORDER_FIELDS) . ', user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [...$values, $userId]);
    } else {
        query('UPDATE orders SET ' . implode(' = ?, ', ORDER_FIELDS) . ' = ? WHERE id = ? AND user_id = ?',
            [...$values, $id, $userId]);
    }
}

/* ---------- Costs ---------- */

function find_costs(?int $courierId): array
{
    $sql = 'SELECT c.*, cc.name AS category, u.name AS courier
            FROM costs c
            JOIN cost_categories cc ON cc.id = c.category_id
            JOIN users u ON u.id = c.user_id'
        . ($courierId !== null ? ' WHERE c.user_id = ?' : '')
        . ' ORDER BY c.spent_on DESC, c.id DESC';
    return query($sql, $courierId !== null ? [$courierId] : [])->fetchAll();
}

function save_cost(array $data, int $userId, ?int $id = null): void
{
    $values = array_map(fn ($field) => $data[$field], COST_FIELDS);
    if ($id === null) {
        query('INSERT INTO costs (category_id, spent_on, amount, note, user_id) VALUES (?, ?, ?, ?, ?)',
            [...$values, $userId]);
    } else {
        query('UPDATE costs SET category_id = ?, spent_on = ?, amount = ?, note = ? WHERE id = ? AND user_id = ?',
            [...$values, $id, $userId]);
    }
}

/* ---------- Calculations ---------- */

/** Income, hours, income per delivery hour, costs and profit for a date range. */
function summary(?int $courierId, string $from, string $to): array
{
    $who = $courierId !== null ? ' AND user_id = ?' : '';
    $extra = $courierId !== null ? [$courierId] : [];
    $range = [$from . ' 00:00:00', $to . ' 23:59:59', ...$extra];

    $row = query('SELECT COUNT(*) AS orders,
                         COALESCE(SUM(base_pay + bonus + tip), 0) AS income,
                         COALESCE(SUM(duration_min), 0) AS minutes
                  FROM orders WHERE delivered_at BETWEEN ? AND ?' . $who, $range)->fetch();
    $costs = query('SELECT COALESCE(SUM(amount), 0) FROM costs WHERE spent_on BETWEEN ? AND ?' . $who,
        [$from, $to, ...$extra])->fetchColumn();

    $hours = $row['minutes'] / 60;
    return [
        'orders' => (int) $row['orders'],
        'income' => (float) $row['income'],
        'hours' => $hours,
        'per_hour' => $hours > 0 ? $row['income'] / $hours : 0,
        'costs' => (float) $costs,
        'profit' => $row['income'] - $costs,
    ];
}

function income_by_platform(?int $courierId, string $from, string $to): array
{
    $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
    if ($courierId !== null) {
        $params[] = $courierId;
    }
    return query('SELECT p.name, COUNT(*) AS orders, SUM(o.base_pay + o.bonus + o.tip) AS income,
                         SUM(o.duration_min) / 60 AS hours
                  FROM orders o JOIN platforms p ON p.id = o.platform_id
                  WHERE o.delivered_at BETWEEN ? AND ?' . ($courierId !== null ? ' AND o.user_id = ?' : '') . '
                  GROUP BY p.id, p.name ORDER BY p.id', $params)->fetchAll();
}

function costs_by_category(?int $courierId, string $from, string $to): array
{
    $params = $courierId !== null ? [$from, $to, $courierId] : [$from, $to];
    return query('SELECT cc.name, SUM(c.amount) AS amount
                  FROM costs c JOIN cost_categories cc ON cc.id = c.category_id
                  WHERE c.spent_on BETWEEN ? AND ?' . ($courierId !== null ? ' AND c.user_id = ?' : '') . '
                  GROUP BY cc.id, cc.name ORDER BY cc.name', $params)->fetchAll();
}
