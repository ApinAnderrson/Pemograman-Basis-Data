<?php

namespace App\Core;

use LogicException;
use PDO;
use PDOStatement;

/**
 * Builds the queries used by the spa models and reports.
 * SQL identifiers and expressions come from application code. Values are bound with PDO.
 */
final class Query
{
    private string $columns = '*';
    private array $joins = [];
    private array $conditions = [];
    private array $parameters = [];
    private array $groups = [];
    private array $ordering = [];
    private ?int $rowLimit = null;
    private int $offset = 0;

    public function __construct(private PDO $pdo, private string $table)
    {
    }

    private static function identifier(string $name): string
    {
        return implode('.', array_map(
            static fn (string $part): string => '`' . str_replace('`', '``', $part) . '`',
            explode('.', $name),
        ));
    }

    private function from(string $table): string
    {
        $parts = preg_split('/\s+(?:AS\s+)?/i', $table, 2);
        return implode(' AS ', array_map(self::identifier(...), $parts));
    }

    public function select(string $columns): self
    {
        $this->columns = $columns;
        return $this;
    }

    public function selectAvg(string $column, ?string $alias = null): self
    {
        return $this->select('AVG(' . self::identifier($column) . ') AS ' . self::identifier($alias ?? $column));
    }

    public function join(string $table, string $condition, string $type = ''): self
    {
        $kind = strtolower($type) === 'left' ? 'LEFT JOIN' : 'JOIN';
        $this->joins[] = "$kind " . $this->from($table) . " ON $condition";
        return $this;
    }

    private function condition(string $sql, array $values = [], string $connector = 'AND'): self
    {
        if ($this->conditions && end($this->conditions) !== '(') {
            $this->conditions[] = $connector;
        }
        $this->conditions[] = $sql;
        array_push($this->parameters, ...$values);
        return $this;
    }

    public function where(string $field, mixed $value = null): self
    {
        if ($value === null && preg_match('/\sIS (?:NOT )?NULL$/i', $field)) {
            return $this->condition($field);
        }

        $operator = '=';
        if (preg_match('/^(.+?)\s+(>=|<=|!=|<>|=|>|<)$/', $field, $matches)) {
            [, $field, $operator] = $matches;
        }
        $column = preg_match('/^[\w.]+$/', $field) ? self::identifier($field) : $field;

        if ($value === null) {
            return $this->condition($column . ($operator === '=' ? ' IS NULL' : ' IS NOT NULL'));
        }

        return $this->condition("$column $operator ?", [$value]);
    }

    public function whereIn(string $field, array $values): self
    {
        return $this->membership($field, $values, false);
    }

    public function whereNotIn(string $field, array $values): self
    {
        return $this->membership($field, $values, true);
    }

    private function membership(string $field, array $values, bool $negated): self
    {
        if (!$values) {
            return $this->condition($negated ? '1 = 1' : '1 = 0');
        }
        $operator = $negated ? 'NOT IN' : 'IN';
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        return $this->condition(self::identifier($field) . " $operator ($placeholders)", array_values($values));
    }

    public function like(string $field, string $value, string $side = 'both'): self
    {
        return $this->matchLike($field, $value, $side, 'AND');
    }

    public function orLike(string $field, string $value): self
    {
        return $this->matchLike($field, $value, 'both', 'OR');
    }

    private function matchLike(string $field, string $value, string $side, string $connector): self
    {
        $value = strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $pattern = $side === 'after' ? $value . '%' : '%' . $value . '%';
        return $this->condition(self::identifier($field) . " LIKE ? ESCAPE '!'", [$pattern], $connector);
    }

    public function groupStart(): self
    {
        return $this->condition('(');
    }

    public function groupEnd(): self
    {
        $this->conditions[] = ')';
        return $this;
    }

    public function groupBy(string $expression): self
    {
        $this->groups[] = $expression;
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->ordering[] = self::identifier($column) . (strtoupper($direction) === 'DESC' ? ' DESC' : ' ASC');
        return $this;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        $this->rowLimit = max(0, $limit);
        $this->offset = max(0, $offset);
        return $this;
    }

    private function whereSql(): string
    {
        return $this->conditions ? ' WHERE ' . implode(' ', $this->conditions) : '';
    }

    private function selectSql(string $columns, bool $includePaging): string
    {
        $sql = "SELECT $columns FROM " . $this->from($this->table);
        if ($this->joins) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $sql .= $this->whereSql();
        if ($this->groups) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        }
        if ($includePaging && $this->ordering) {
            $sql .= ' ORDER BY ' . implode(', ', $this->ordering);
        }
        if ($includePaging && $this->rowLimit !== null) {
            $sql .= " LIMIT {$this->rowLimit} OFFSET {$this->offset}";
        }
        return $sql;
    }

    private function execute(string $sql, array $values): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($values);
        return $statement;
    }

    public function get(): Result
    {
        return new Result($this->execute($this->selectSql($this->columns, true), $this->parameters));
    }

    public function countAllResults(): int
    {
        $sql = $this->groups
            ? 'SELECT COUNT(*) FROM (' . $this->selectSql('1', false) . ') AS grouped_rows'
            : $this->selectSql('COUNT(*)', false);
        return (int) $this->execute($sql, $this->parameters)->fetchColumn();
    }

    public function insert(array $data): int
    {
        $columns = implode(', ', array_map(self::identifier(...), array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $this->execute(
            'INSERT INTO ' . $this->from($this->table) . " ($columns) VALUES ($placeholders)",
            array_values($data),
        );
        return (int) $this->pdo->lastInsertId();
    }

    private function requireCondition(): void
    {
        if (!$this->conditions) {
            throw new LogicException('A write query requires a WHERE condition.');
        }
    }

    public function update(array $data): bool
    {
        $this->requireCondition();
        $assignments = array_map(static fn ($column) => self::identifier($column) . ' = ?', array_keys($data));
        $sql = 'UPDATE ' . $this->from($this->table) . ' SET ' . implode(', ', $assignments) . $this->whereSql();
        $this->execute($sql, [...array_values($data), ...$this->parameters]);
        return true;
    }

    public function increment(string $column, int $amount): void
    {
        $this->requireCondition();
        $field = self::identifier($column);
        $sql = 'UPDATE ' . $this->from($this->table) . " SET $field = $field + ?" . $this->whereSql();
        $this->execute($sql, [$amount, ...$this->parameters]);
    }

    public function delete(): bool
    {
        $this->requireCondition();
        $this->execute('DELETE FROM ' . $this->from($this->table) . $this->whereSql(), $this->parameters);
        return true;
    }
}
