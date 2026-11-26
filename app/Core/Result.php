<?php

namespace App\Core;

use PDO;
use PDOStatement;

final class Result
{
    public function __construct(private PDOStatement $statement)
    {
    }

    public function getRow(): ?object
    {
        return $this->statement->fetch(PDO::FETCH_OBJ) ?: null;
    }

    public function getResultArray(): array
    {
        return $this->statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
