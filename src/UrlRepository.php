<?php

namespace App;

use App\Url;
use PDO;

readonly class UrlRepository
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    /**
     * @return Url[]
     */
    public function getEntities(): array
    {
        $urls = [];
        $sql = "SELECT * FROM urls ORDER BY created_at DESC";
        $stmt = $this->conn->query($sql);

        while ($row = $stmt->fetch()) {
            $url = Url::fromArray($row);
            $urls[] = $url;
        }

        return $urls;
    }

    public function save(Url $url): int
    {
        $this->create($url);
        return (int) $this->conn->lastInsertId();
    }

    public function find(int $id): ?Url
    {
        $sql = "SELECT id, name, created_at FROM urls WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        $result = $stmt->fetch();

        return $result ? Url::fromArray($result) : null;
    }

    public function isUrlExists(string $url): bool
    {
        $sql = "SELECT EXISTS (SELECT 1 FROM urls WHERE name = :name)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':name', $url);
        $stmt->execute();

        return $stmt->fetchColumn();
    }

    private function create(Url $url): void
    {
        $sql = "INSERT INTO urls (name) VALUES (:name)";
        $stmt = $this->conn->prepare($sql);

        $stmt->bindParam(':name', $url->name);
        $stmt->execute();
    }
}
