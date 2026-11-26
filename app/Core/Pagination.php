<?php

namespace App\Core;

final class Pagination
{
    public function __construct(private int $total, private int $perPage, private int $page)
    {
        $this->page = min($page, max(1, $this->getPageCount()));
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getCurrentPage(): int
    {
        return $this->page;
    }

    public function getPageCount(): int
    {
        return (int) ceil($this->total / $this->perPage);
    }
}
