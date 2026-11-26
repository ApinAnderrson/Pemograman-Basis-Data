<?php

namespace App\Core;

final class Request
{
    private ?array $json = null;

    public function getJSON(): ?array
    {
        $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($contentType !== 'application/json') {
            return null;
        }

        if ($this->json !== null) {
            return $this->json;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Format JSON tidak valid.');
        }
        return $this->json = $data;
    }

    public function getPost(): array
    {
        return $_POST;
    }

    public function getGet(string $key): ?string
    {
        $value = $_GET[$key] ?? null;
        return is_string($value) ? $value : null;
    }
}
