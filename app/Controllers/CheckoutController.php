<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Config, Logger, Mailer, Request, Response, Validator, View};
use App\Models\Order;
use RuntimeException;

/**
 * Finalizar compra: validación en el servidor de los datos del cliente
 * y envío del pedido por mail al personal de la librería (dirección configurable: MAIL_TO).
 * El formulario lo muestra el frontend; acá solo llega el envío (POST con JSON).
 * Solo para clientes con la sesión iniciada (el carrito es de cada usuario; el dueño no compra: 403).
 */
final class CheckoutController extends Controller
{
    private const FIELDS = ['nombre', 'apellido', 'documento', 'email', 'telefono'];

    /**
     * POST /api/compra  {"nombre": ..., "apellido": ..., "documento": ..., "email": ..., "telefono": ...}
     *
     * 201: compra registrada. 401: sin sesión. 403: es el dueño. 409: carrito vacío. 422: datos inválidos.
     * 503: no se pudo enviar el mail (el carrito no se vacía, así se puede reintentar).
     */
    public function submit(Request $request): Response
    {
        $user = $this->requireClient($request);
        $cart = $this->cart($user);
        if ($cart->isEmpty()) {
            return Response::error('El carrito está vacío.', 409);
        }

        $name = ['required', 'min:' . Order::NAME_MIN, 'max:' . Order::NAME_MAX, 'regex:' . Order::regex(Order::NAME_PATTERN)];
        $errors = Validator::validate($request->body, [
            'nombre'    => $name,
            'apellido'  => $name,
            'documento' => ['required', 'regex:' . Order::regex(Order::DNI_PATTERN)],
            'email'     => ['required', 'max:' . Order::EMAIL_MAX, 'email'],
            'telefono'  => ['required', 'min:' . Order::PHONE_MIN, 'max:' . Order::PHONE_MAX,
                            'regex:' . Order::regex(Order::PHONE_PATTERN)],
        ]);

        if ($errors !== []) {
            return $this->validationError($errors);
        }

        // Valores ingresados, sin espacios extremos.
        $data = [];
        foreach (self::FIELDS as $field) {
            $data[$field] = trim((string) $request->input($field, ''));
        }

        $order = new Order(
            $data['nombre'],
            $data['apellido'],
            $data['documento'],
            $data['email'],
            $data['telefono'],
            $cart->lines(),
            $cart->total(),
            $user->username,
        );

        // Se crea fuera del try: si el mail está mal configurado (ej. falta BREVO_API_KEY) es un
        // error del servidor, que el ErrorHandler registra en el log y responde con un 500 genérico.
        $mailer = $this->mailer();

        // El mismo pedido en dos plantillas Twig: texto (emails/order.txt.twig) y HTML
        // (emails/order.html.twig). Las dos heredan de su layout e incluyen el parcial del cliente.
        $view = new View(dirname(__DIR__) . '/Views');

        try {
            $mailer->send(
                Config::get('mail.to'),
                "Nueva compra de {$order->firstName} {$order->lastName}",
                $view->render('emails/order.txt.twig', ['order' => $order]),
                replyTo: $order->email,
                html: $view->render('emails/order.html.twig', ['order' => $order]),
            );
        } catch (RuntimeException) {
            // El detalle ya quedó en el log (ver Core/Mail); al cliente, un mensaje genérico.
            return Response::error('No pudimos registrar tu compra en este momento. Intentá nuevamente más tarde.', 503);
        }

        $orderId = $this->orders()->create($order);

        $cart->clear();

        // 201 Created: el pedido quedó registrado.
        return Response::json(['data' => ['id' => $orderId, 'message' => 'Compra registrada.']], 201);
    }

    private function mailer(): Mailer
    {
        $logger = Logger::create(Config::get('app.log.file'), Config::get('app.log.level'));
        return new Mailer(Config::get('mail'), $logger);
    }
}
