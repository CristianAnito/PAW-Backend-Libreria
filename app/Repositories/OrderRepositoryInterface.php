<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;

/**
 * Contrato de persistencia de reservas/compras.
 */
interface OrderRepositoryInterface
{
    /**
     * Persiste una reserva con sus renglones y devuelve el ID generado.
     */
    public function create(Order $order): int;
}
