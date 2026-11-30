-- Esquema para persistir las reservas/compras (PAWPrints)

CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    username       VARCHAR(80)   NOT NULL,
    first_name     VARCHAR(60)   NOT NULL,
    last_name      VARCHAR(60)   NOT NULL,
    dni            VARCHAR(16)   NOT NULL,
    email          VARCHAR(120)  NOT NULL,
    phone          VARCHAR(30)   NOT NULL,
    payment_method VARCHAR(50)   NOT NULL DEFAULT 'Mercado Pago',
    total          DECIMAL(10,2) NOT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_id   INT UNSIGNED  NOT NULL,
    book_id    INT UNSIGNED  NOT NULL,
    book_title VARCHAR(255)  NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity   INT UNSIGNED  NOT NULL,
    subtotal   DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_book  FOREIGN KEY (book_id)  REFERENCES books(id)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
