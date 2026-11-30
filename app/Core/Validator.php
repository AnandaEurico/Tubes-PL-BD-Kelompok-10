<?php
class Validator
{
    private array $errors = [];

    public function required(string $label, mixed $value): mixed
    {
        $value = trim((string)$value);
        if ($value === '') {
            $this->errors[] = $label . ' wajib diisi.';
        }
        return $value === '' ? null : $value;
    }

    public function optional(mixed $value): ?string
    {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function firstError(): string
    {
        return $this->errors[0] ?? 'Data tidak valid.';
    }
}
