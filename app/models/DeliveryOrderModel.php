<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class DeliveryOrderModel extends Model
{
    protected string $table = 'delivery_orders';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(d.delivery_number LIKE :search OR c.name LIKE :search OR i.invoice_number LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'd.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['route_id'])) {
            $where[] = 'd.route_id = :route_id';
            $params['route_id'] = $filters['route_id'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM delivery_orders d
             INNER JOIN customers c ON c.id = d.customer_id
             INNER JOIN invoices i ON i.id = d.invoice_id
             WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT d.*, c.name AS customer_name, i.invoice_number, r.name AS route_name,
                v.registration_no AS vehicle_reg, w.name AS warehouse_name
                FROM delivery_orders d
                INNER JOIN customers c ON c.id = d.customer_id
                INNER JOIN invoices i ON i.id = d.invoice_id
                INNER JOIN warehouses w ON w.id = d.warehouse_id
                LEFT JOIN routes r ON r.id = d.route_id
                LEFT JOIN vehicles v ON v.id = d.vehicle_id
                WHERE {$whereSql}
                ORDER BY d.scheduled_date DESC, d.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, c.name AS customer_name, c.code AS customer_code, c.phone AS customer_phone,
                    c.address AS customer_address, i.invoice_number, r.name AS route_name, r.code AS route_code,
                    v.registration_no AS vehicle_reg, v.driver_name, v.driver_phone, w.name AS warehouse_name
             FROM delivery_orders d
             INNER JOIN customers c ON c.id = d.customer_id
             INNER JOIN invoices i ON i.id = d.invoice_id
             INNER JOIN warehouses w ON w.id = d.warehouse_id
             LEFT JOIN routes r ON r.id = d.route_id
             LEFT JOIN vehicles v ON v.id = d.vehicle_id
             WHERE d.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $items = $this->db->prepare(
            "SELECT doi.*, p.sku, p.name AS product_name, u.code AS unit_code
             FROM delivery_order_items doi
             INNER JOIN products p ON p.id = doi.product_id
             INNER JOIN units u ON u.id = p.unit_id
             WHERE doi.delivery_order_id = :id"
        );
        $items->execute(['id' => $id]);
        $order['items'] = $items->fetchAll();

        return $order;
    }

    public function hasActiveForInvoice(int $invoiceId, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM delivery_orders WHERE invoice_id = :invoice_id
                AND status NOT IN ('delivered','cancelled')";
        $params = ['invoice_id' => $invoiceId];
        if ($excludeId) {
            $sql .= ' AND id != :exclude';
            $params['exclude'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO delivery_orders (delivery_number, invoice_id, customer_id, route_id, vehicle_id,
                warehouse_id, scheduled_date, status, driver_notes, created_by)
                VALUES (:delivery_number, :invoice_id, :customer_id, :route_id, :vehicle_id,
                :warehouse_id, :scheduled_date, :status, :driver_notes, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $id = (int) $this->db->lastInsertId();
        $this->saveItems($id, $items);
        return $id;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $check = $this->db->prepare('SELECT status FROM delivery_orders WHERE id = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() !== 'pending') {
            return false;
        }

        $sql = 'UPDATE delivery_orders SET scheduled_date = :scheduled_date, route_id = :route_id,
                vehicle_id = :vehicle_id, driver_notes = :driver_notes
                WHERE id = :id AND status = :pending';
        $this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'pending' => 'pending']));

        $this->db->prepare('DELETE FROM delivery_order_items WHERE delivery_order_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function assign(int $id, int $routeId, int $vehicleId): bool
    {
        return $this->db->prepare(
            "UPDATE delivery_orders SET route_id = :route_id, vehicle_id = :vehicle_id, status = 'assigned'
             WHERE id = :id AND status = 'pending'"
        )->execute(['id' => $id, 'route_id' => $routeId, 'vehicle_id' => $vehicleId]);
    }

    public function dispatch(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE delivery_orders SET status = 'in_transit' WHERE id = :id AND status = 'assigned'"
        )->execute(['id' => $id]);
    }

    public function complete(int $id, string $deliveredDate, array $deliveredQtys): bool
    {
        $check = $this->db->prepare('SELECT status FROM delivery_orders WHERE id = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() !== 'in_transit') {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE delivery_order_items SET delivered_qty = :qty WHERE id = :id AND delivery_order_id = :delivery_id'
        );
        foreach ($deliveredQtys as $lineId => $qty) {
            $stmt->execute(['qty' => $qty, 'id' => $lineId, 'delivery_id' => $id]);
        }

        return $this->db->prepare(
            "UPDATE delivery_orders SET status = 'delivered', delivered_date = :date WHERE id = :id"
        )->execute(['id' => $id, 'date' => $deliveredDate]);
    }

    public function cancel(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE delivery_orders SET status = 'cancelled' WHERE id = :id AND status IN ('pending','assigned','in_transit')"
        )->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM delivery_orders WHERE id = :id AND status = 'pending'")
            ->execute(['id' => $id]);
    }

    public function countByStatus(string $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM delivery_orders WHERE status = :status');
        $stmt->execute(['status' => $status]);
        return (int) $stmt->fetchColumn();
    }

    public function countTodayDelivered(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM delivery_orders WHERE status = 'delivered' AND delivered_date = CURDATE()"
        )->fetchColumn();
    }

    private function saveItems(int $deliveryId, array $items): void
    {
        $sql = 'INSERT INTO delivery_order_items (delivery_order_id, product_id, quantity, delivered_qty)
                VALUES (:delivery_order_id, :product_id, :quantity, 0)';
        $stmt = $this->db->prepare($sql);
        foreach ($items as $item) {
            $stmt->execute([
                'delivery_order_id' => $deliveryId,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
            ]);
        }
    }
}
