<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Book;
use PDO;
use Throwable;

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

    public function findByTitleAndAuthor(string $title, string $author): ?Book
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM books WHERE title = :title AND author = :author LIMIT 1'
        );
        $stmt->execute([
            ':title'  => trim($title),
            ':author' => trim($author),
        ]);
        $row = $stmt->fetch();

        return $row !== false ? Book::fromArray($row) : null;
    }

    public function create(
        string $title,
        string $author,
        string $genre,
        float $price,
        string $summary,
        string $synopsis,
        ?string $cover = null,
    ): Book {
        $this->pdo->beginTransaction();
        try {
            if ($this->findByTitleAndAuthor($title, $author) !== null) {
                throw new BookAlreadyExistsException();
            }

            $slug = $this->uniqueSlug(Book::slugify($title));

            $stmt = $this->pdo->prepare(
                'INSERT INTO books (slug, title, author, genre, price, summary, synopsis, cover)
                 VALUES (:slug, :title, :author, :genre, :price, :summary, :synopsis, :cover)'
            );
            $stmt->execute([
                ':slug'     => $slug,
                ':title'    => $title,
                ':author'   => $author,
                ':genre'    => $genre,
                ':price'    => $price,
                ':summary'  => $summary,
                ':synopsis' => $synopsis,
                ':cover'    => $cover,
            ]);

            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return new Book($id, $slug, $title, $author, $genre, $price, $summary, $synopsis, $cover);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(Book $book): void
    {
        $this->pdo->beginTransaction();
        try {
            $exists = $this->pdo->prepare('SELECT id FROM books WHERE id = :id LIMIT 1');
            $exists->execute([':id' => $book->id]);
            if ($exists->fetch() === false) {
                throw new BookNotFoundException();
            }

            $dup = $this->pdo->prepare(
                'SELECT id FROM books WHERE id <> :id AND title = :title AND author = :author LIMIT 1'
            );
            $dup->execute([
                ':id'     => $book->id,
                ':title'  => trim($book->title),
                ':author' => trim($book->author),
            ]);
            if ($dup->fetch() !== false) {
                throw new BookAlreadyExistsException();
            }

            $stmt = $this->pdo->prepare(
                'UPDATE books
                 SET title = :title, author = :author, genre = :genre, price = :price,
                     summary = :summary, synopsis = :synopsis, cover = :cover
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id'       => $book->id,
                ':title'    => $book->title,
                ':author'   => $book->author,
                ':genre'    => $book->genre,
                ':price'    => $book->price,
                ':summary'  => $book->summary,
                ':synopsis' => $book->synopsis,
                ':cover'    => $book->cover,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $n = 2;
        $stmt = $this->pdo->prepare('SELECT 1 FROM books WHERE slug = :slug LIMIT 1');

        while (true) {
            $stmt->execute([':slug' => $slug]);
            if ($stmt->fetch() === false) {
                return $slug;
            }
            $slug = $base . '-' . $n;
            $n++;
        }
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
