<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;
use PDO;
use Throwable;

/**
 * Reservas/compras almacenadas en una base de datos relacional (MySQL vía PDO).
 */
final class PdoOrderRepository implements OrderRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function create(Order $order): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO orders (username, first_name, last_name, dni, email, phone, payment_method, total)
                 VALUES (:username, :first_name, :last_name, :dni, :email, :phone, :payment_method, :total)'
            );
            $stmt->execute([
                ':username'       => $order->username,
                ':first_name'     => $order->firstName,
                ':last_name'      => $order->lastName,
                ':dni'            => $order->dni,
                ':email'          => $order->email,
                ':phone'          => $order->phone,
                ':payment_method' => Order::PAYMENT_METHOD,
                ':total'          => $order->total,
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            $itemStmt = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, book_id, book_title, unit_price, quantity, subtotal)
                 VALUES (:order_id, :book_id, :book_title, :unit_price, :quantity, :subtotal)'
            );
            foreach ($order->lines as $line) {
                $itemStmt->execute([
                    ':order_id'   => $orderId,
                    ':book_id'    => $line['book']->id,
                    ':book_title' => $line['book']->title,
                    ':unit_price' => $line['book']->price,
                    ':quantity'   => $line['quantity'],
                    ':subtotal'   => $line['subtotal'],
                ]);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findAll(): array
    {
        $orders = $this->pdo->query(
            'SELECT id, username, first_name, last_name, dni, email, phone, payment_method, total, created_at
             FROM orders
             ORDER BY id DESC'
        )->fetchAll();

        if ($orders === []) {
            return [];
        }

        $itemsByOrder = [];
        $items = $this->pdo->query(
            'SELECT order_id, book_id, book_title, unit_price, quantity, subtotal
             FROM order_items
             ORDER BY id ASC'
        )->fetchAll();

        foreach ($items as $item) {
            $orderId = (int) $item['order_id'];
            $itemsByOrder[$orderId][] = [
                'book_id'    => (int) $item['book_id'],
                'title'      => $item['book_title'],
                'unit_price' => (float) $item['unit_price'],
                'quantity'   => (int) $item['quantity'],
                'subtotal'   => (float) $item['subtotal'],
            ];
        }

        return array_map(static function (array $row) use ($itemsByOrder): array {
            $id = (int) $row['id'];
            return [
                'id'             => $id,
                'username'       => $row['username'],
                'first_name'     => $row['first_name'],
                'last_name'      => $row['last_name'],
                'dni'            => $row['dni'],
                'email'          => $row['email'],
                'phone'          => $row['phone'],
                'payment_method' => $row['payment_method'],
                'total'          => (float) $row['total'],
                'created_at'     => $row['created_at'],
                'items'          => $itemsByOrder[$id] ?? [],
            ];
        }, $orders);
    }
}
