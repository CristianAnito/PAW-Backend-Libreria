<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Book;
use PDO;

/**
 * Libros almacenados en una base de datos relacional (MySQL vía PDO).
 */
final class PdoBookRepository implements BookRepositoryInterface
{
    private const COLUMNS = 'id, slug, title, author, genre, price, summary, synopsis, cover';

    public function __construct(private PDO $pdo) {}

    public function search(string $query = '', ?string $sort = null): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM books';
        $params = [];

        $needle = trim($query);
        if ($needle !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $needle);
            $pattern = '%' . $escaped . '%';
            // Parámetros distintos porque PDO con EMULATE_PREPARES=false no permite repetir :q.
            $sql .= ' WHERE title LIKE :q_title OR author LIKE :q_author';
            $params[':q_title'] = $pattern;
            $params[':q_author'] = $pattern;
        }

        $sql .= ' ' . $this->orderByClause($sort);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([Book::class, 'fromArray'], $stmt->fetchAll());
    }

    public function findBySlug(string $slug): ?Book
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM books WHERE slug = :slug LIMIT 1'
        );
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();

        return $row !== false ? Book::fromArray($row) : null;
    }

    private function orderByClause(?string $sort): string
    {
        return match ($sort) {
            'precio-asc'  => 'ORDER BY price ASC, id ASC',
            'precio-desc' => 'ORDER BY price DESC, id ASC',
            'titulo-asc'  => 'ORDER BY title ASC, id ASC',
            'titulo-desc' => 'ORDER BY title DESC, id ASC',
            default       => 'ORDER BY id ASC',
        };
    }
}
