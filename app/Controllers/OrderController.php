<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Request, Response};

/**
 * Listado de pedidos/reservas realizadas en la librería.
 * Solo accesible por el personal/dueño de la librería (401 sin sesión, 403 si es un cliente).
 */
final class OrderController extends Controller
{
    /**
     * GET /api/pedidos
     */
    public function index(Request $request): Response
    {
        $this->requireOwner($request);

        return Response::json(['data' => $this->orders()->findAll()]);
    }
}
