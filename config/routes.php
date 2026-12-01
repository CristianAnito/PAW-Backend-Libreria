<?php
declare(strict_types=1);

use App\Controllers\{AuthController, CatalogController, CartController, CheckoutController, CoverController, OrderController};

/**
 * Rutas de la API. Todas responden JSON (salvo la exportación CSV).
 * Las páginas del sitio (inicio, nosotros, catálogo...) son del frontend (SPA).
 *
 * Cada ruta: [método HTTP, patrón de URL, [Controlador::class, 'acción']].
 * Los segmentos {nombre} se capturan y se pasan a la acción como argumento.
 * Se evalúan en orden: las rutas fijas van antes que las que tienen {segmentos}.
 */
return [
    ['GET',    '/api/libros',              [CatalogController::class,  'index']],
    ['GET',    '/api/libros/todos',        [CatalogController::class,  'all']],
    ['GET',    '/api/libros/export.csv',   [CatalogController::class,  'exportCsv']],
    ['GET',    '/api/libros/openlibrary',  [CatalogController::class,  'openLibrary']],
    ['GET',    '/api/libros/{slug}',       [CatalogController::class,  'show']],
    // Cargar un libro: solo el dueño de la librería (401 sin sesión, 403 si es un cliente).
    ['POST',   '/api/libros',              [CatalogController::class,  'store']],
    // Editar un libro (cualquiera, también los del catálogo base): solo el dueño. El slug no cambia.
    ['PATCH',  '/api/libros/{slug}',       [CatalogController::class,  'update']],
    // Tapas subidas por el dueño, cuando se guardan en el disco (COVERS_DRIVER=local).
    ['GET',    '/api/tapas/{nombre}.{tipo}', [CoverController::class,  'show']],

    // Carrito y compra: solo clientes con la sesión iniciada (401 sin sesión, 403 si es el dueño).
    // Un carrito por usuario.
    ['GET',    '/api/carrito',             [CartController::class,     'index']],
    ['POST',   '/api/carrito/items',       [CartController::class,     'add']],
    ['PATCH',  '/api/carrito/items/{slug}', [CartController::class,    'update']],
    ['DELETE', '/api/carrito/items/{slug}', [CartController::class,    'remove']],
    ['POST',   '/api/compra',              [CheckoutController::class, 'submit']],

    // Listado de pedidos: solo el dueño/personal de la librería (401 sin sesión, 403 si es un cliente).
    ['GET',    '/api/pedidos',             [OrderController::class,    'index']],

    // Usuarios: la sesión es un JWT en la cookie HttpOnly "auth_token" (docs/cookie-de-sesion.md).
    ['POST',   '/api/auth/registro',       [AuthController::class,     'register']],
    ['POST',   '/api/auth/login',          [AuthController::class,     'login']],
    ['POST',   '/api/auth/logout',         [AuthController::class,     'logout']],
    ['GET',    '/api/auth/yo',             [AuthController::class,     'me']],
];
