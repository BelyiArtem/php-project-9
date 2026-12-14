<?php

namespace App;

use App\UrlCheck;
use PDO;

readonly class UrlCheckRepository
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function findByUrlId(int $urlId): array
    {
        $checks = [];
        $sql = "SELECT id, url_id, status_code, h1, title, description, created_at
        FROM url_checks WHERE url_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$urlId]);

        while ($row = $stmt->fetch()) {
            $urlCheck = UrlCheck::fromArray($row);
            $checks[] = $urlCheck;
        }

        return $checks;
    }

    public function findLatestByUrlId(int $urlId): ?UrlCheck
    {
        $sql = "SELECT * FROM url_checks WHERE url_id = :url_id ORDER BY created_at DESC, id DESC LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['url_id' => $urlId]);

        $result = $stmt->fetch();

        if (!$result) {
            return null;
        }

        return UrlCheck::fromArray($result);
    }

    public function save(UrlCheck $urlCheck): void
    {
        $this->create($urlCheck);
    }

    private function create(UrlCheck $urlCheck): void
    {
        $sql = "INSERT INTO url_checks (url_id, status_code, h1, title, description)
        VALUES (:url_id, :status_code, :h1, :title, :description)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':url_id', $urlCheck->urlId);
        $stmt->bindValue(':status_code', $urlCheck->statusCode);
        $stmt->bindValue(':h1', $urlCheck->h1);
        $stmt->bindValue(':title', $urlCheck->title);
        $stmt->bindValue(':description', $urlCheck->description);

        $stmt->execute();
    }
}
