<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use PDO;
use Throwable;

/**
 * Usuarios almacenados en una base de datos relacional (MySQL vía PDO).
 */
final class PdoUserRepository implements UserRepositoryInterface
{
    private const COLUMNS = 'id, username, email, phone, password_hash, role, created_at';

    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?User
    {
        return $this->findOne('id = :id', [':id' => $id]);
    }

    public function findByUsername(string $username): ?User
    {
        return $this->findOne('username = :username', [':username' => trim($username)]);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOne('email = :email', [':email' => trim($email)]);
    }

    public function create(
        string $username,
        string $email,
        ?string $phone,
        string $passwordHash,
        string $role = User::ROLE_CLIENT,
    ): User {
        $this->pdo->beginTransaction();
        try {
            if ($this->findByUsername($username) !== null) {
                throw new UserAlreadyExistsException('username');
            }
            if ($this->findByEmail($email) !== null) {
                throw new UserAlreadyExistsException('email');
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO users (username, email, phone, password_hash, role)
                 VALUES (:username, :email, :phone, :password_hash, :role)'
            );
            $stmt->execute([
                ':username'      => $username,
                ':email'         => $email,
                ':phone'         => $phone,
                ':password_hash' => $passwordHash,
                ':role'          => in_array($role, User::ROLES, true) ? $role : User::ROLE_CLIENT,
            ]);

            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return $this->findById($id) ?? new User(
                id: $id,
                username: $username,
                email: $email,
                phone: $phone,
                passwordHash: $passwordHash,
                createdAt: date(DATE_ATOM),
                role: $role,
            );
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $passwordHash, ':id' => $id]);
    }

    private function findOne(string $where, array $params): ?User
    {
        $stmt = $this->pdo->prepare('SELECT ' . self::COLUMNS . " FROM users WHERE {$where} LIMIT 1");
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row !== false ? User::fromArray($row) : null;
    }
}
