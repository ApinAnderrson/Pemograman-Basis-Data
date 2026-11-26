<?php

namespace App\Models;

use App\Core\Database;
use App\Core\Pagination;
use App\Core\Query;
use App\Core\Result;
use App\Core\Validator;
use BadMethodCallException;

abstract class BaseModel
{
    protected $table;
    protected $primaryKey = 'id';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';
    protected $useSoftDeletes = false;
    protected $allowedFields = [];
    protected $validationRules = [];
    protected $beforeInsert = [];
    protected $beforeUpdate = [];

    protected Database $db;
    public ?Pagination $pager = null;
    private ?Query $query = null;
    private array $pendingUpdate = [];
    private bool $skipValidation = false;
    private array $errors = [];

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function builder(): Query
    {
        return $this->query ??= $this->db->table($this->table);
    }

    public function __call(string $method, array $arguments): self
    {
        if (!in_array($method, [
            'select', 'join', 'where', 'whereIn', 'whereNotIn', 'like', 'orLike',
            'groupStart', 'groupEnd', 'orderBy', 'limit',
        ], true)) {
            throw new BadMethodCallException(static::class . "::$method");
        }

        $this->builder()->$method(...$arguments);
        return $this;
    }

    private function takeQuery(): Query
    {
        $query = $this->builder();
        $this->query = null;

        if ($this->useSoftDeletes) {
            $query->where($this->table . '.' . $this->deletedField, null);
        }

        return $query;
    }

    public function find(int|string|null $id): ?array
    {
        return $this->where($this->table . '.' . $this->primaryKey, $id)->first();
    }

    public function first(): ?array
    {
        return $this->findAll(1)[0] ?? null;
    }

    public function findAll(?int $limit = null): array
    {
        $query = $this->takeQuery();
        if ($limit !== null) {
            $query->limit($limit);
        }
        return $query->get()->getResultArray();
    }

    public function get(): Result
    {
        return $this->takeQuery()->get();
    }

    public function countAllResults(): int
    {
        return $this->takeQuery()->countAllResults();
    }

    public function paginate(int $perPage, string $group = 'default', ?int $page = null): array
    {
        $page = max(1, $page ?? (int) ($_GET['page'] ?? 1));
        $perPage = min(100, max(1, $perPage));
        $query = $this->takeQuery();
        $this->pager = new Pagination($query->countAllResults(), $perPage, $page);
        $offset = ($this->pager->getCurrentPage() - 1) * $perPage;
        return $query->limit($perPage, $offset)->get()->getResultArray();
    }

    public function skipValidation(bool $skip = true): self
    {
        $this->skipValidation = $skip;
        return $this;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function validateWrite(array $data, int|string|null $id = null, bool $insert = false): bool
    {
        $this->errors = [];
        if ($this->skipValidation) {
            return true;
        }

        $rules = $this->validationRules;
        if (!$insert) {
            $rules = array_intersect_key($rules, $data);
        }
        $validator = new Validator();
        $valid = $validator->run($data + [$this->primaryKey => $id], $rules);
        $this->errors = $validator->getErrors();
        return $valid;
    }

    private function callbacks(array $data, array $callbacks): array
    {
        $event = ['data' => $data];
        foreach ($callbacks as $method) {
            $event = $this->$method($event);
        }
        return $event['data'];
    }

    public function insert(array $data): int|false
    {
        $data = array_intersect_key($data, array_flip($this->allowedFields));
        if (!$this->validateWrite($data, insert: true)) {
            return false;
        }

        $data = $this->callbacks($data, $this->beforeInsert);
        if ($this->useTimestamps) {
            $now = date('Y-m-d H:i:s');
            foreach ([$this->createdField, $this->updatedField] as $column) {
                if ($column !== '') {
                    $data[$column] ??= $now;
                }
            }
        }
        return $this->db->table($this->table)->insert($data);
    }

    public function set(array $data): self
    {
        $this->pendingUpdate = $data;
        return $this;
    }

    public function update(int|string|null $id = null, array $data = []): bool
    {
        $data = array_intersect_key($data + $this->pendingUpdate, array_flip($this->allowedFields));
        $this->pendingUpdate = [];
        if ($id !== null) {
            $this->builder()->where($this->primaryKey, $id);
        }
        $query = $this->takeQuery();

        if (!$this->validateWrite($data, $id)) {
            return false;
        }

        $data = $this->callbacks($data, $this->beforeUpdate);
        if ($this->useTimestamps && $this->updatedField !== '') {
            $data[$this->updatedField] = date('Y-m-d H:i:s');
        }

        return $data === [] || $query->update($data);
    }

    public function delete(int|string|null $id = null): bool
    {
        if ($id !== null) {
            $this->builder()->where($this->primaryKey, $id);
        }
        $query = $this->takeQuery();
        return $this->useSoftDeletes
            ? $query->update([$this->deletedField => date('Y-m-d H:i:s')])
            : $query->delete();
    }
}
