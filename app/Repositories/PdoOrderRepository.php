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
}
