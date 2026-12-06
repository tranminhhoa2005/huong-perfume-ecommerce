<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    /** Subclasses may explicitly allow additional sortable columns. */
    protected array $allowedOrderBy = ['id'];
    protected PDO $db;

    public function __construct()
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $this->table) || !preg_match('/^[a-zA-Z0-9_]+$/', $this->primaryKey)) throw new \LogicException('Tên bảng/khóa chính không hợp lệ.');
        $this->db = Database::connection();
    }

    public function find(int|string $id): ?array
    {
        $s = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id LIMIT 1");
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    public function all(string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $allowed = ['ASC', 'DESC'];
        $direction = strtoupper($direction);
        if (!in_array($direction, $allowed, true) || !in_array($orderBy, $this->allowedOrderBy, true)) {
            throw new \InvalidArgumentException('Thứ tự truy vấn không hợp lệ.');
        }
        return $this->db->query("SELECT * FROM `{$this->table}` ORDER BY `{$orderBy}` {$direction}")->fetchAll();
    }

    public function where(string $column, mixed $value): array
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) throw new \InvalidArgumentException('Tên cột không hợp lệ.');
        $s = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE `{$column}` = :value");
        $s->execute(['value' => $value]);
        return $s->fetchAll();
    }

    public function insert(array $data): string
    {
        if (!$data) throw new \InvalidArgumentException('Dữ liệu insert rỗng.');
        foreach (array_keys($data) as $column) if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) throw new \InvalidArgumentException('Tên cột không hợp lệ.');
        $columns = array_keys($data);
        $sql = 'INSERT INTO `' . $this->table . '` (`' . implode('`,`', $columns) . '`) VALUES (:' . implode(',:', $columns) . ')';
        $s = $this->db->prepare($sql);
        $s->execute($data);
        return $this->db->lastInsertId();
    }

    public function update(int|string $id, array $data): bool
    {
        if (!$data) return false;
        foreach (array_keys($data) as $column) if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) throw new \InvalidArgumentException('Tên cột không hợp lệ.');
        $sets = array_map(static fn($c) => "`{$c}` = :{$c}", array_keys($data));
        $data['_pk'] = $id;
        $s = $this->db->prepare('UPDATE `' . $this->table . '` SET ' . implode(', ', $sets) . " WHERE `{$this->primaryKey}` = :_pk");
        return $s->execute($data);
    }

    public function delete(int|string $id): bool
    {
        $s = $this->db->prepare("DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id");
        return $s->execute(['id' => $id]);
    }

    public function paginate(int $page = 1, int $perPage = 12): array
    {
        $page = max(1, $page); $perPage = max(1, min(100, $perPage));
        $total = (int)$this->db->query("SELECT COUNT(*) FROM `{$this->table}`")->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $s = $this->db->prepare("SELECT * FROM `{$this->table}` ORDER BY `{$this->primaryKey}` DESC LIMIT :limit OFFSET :offset");
        $s->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $s->bindValue(':offset', $offset, PDO::PARAM_INT);
        $s->execute();
        return ['data' => $s->fetchAll(), 'total' => $total, 'page' => $page,
            'per_page' => $perPage, 'last_page' => max(1, (int)ceil($total / $perPage))];
    }
}
