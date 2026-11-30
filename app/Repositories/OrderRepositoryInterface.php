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

    /**
     * Lista todas las reservas registradas (de más reciente a más antigua), con sus renglones.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAll(): array;
}
