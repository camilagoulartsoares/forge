<?php

declare(strict_types=1);

final class Email
{
    private string $valor;

    public function __construct(string $valor)
    {
        $normalizado = trim($valor, " \t\n\r\v");
        if ($normalizado === ''
            || strlen($normalizado) > 254
            || preg_match('/\A[^@\s\p{Cc}]+@[^@\s\p{Cc}]+\.[^@\s\p{Cc}]+\z/u', $normalizado) !== 1
            || str_contains($normalizado, "\0")) {
            throw new InvalidArgumentException('Email invalido.');
        }
        [$local, $dominio] = explode('@', $normalizado);
        if (strlen($local) > 64
            || str_contains($local, '..')
            || str_contains($dominio, '..')
            || str_starts_with($local, '.')
            || str_ends_with($local, '.')
            || str_starts_with($dominio, '.')
            || str_ends_with($dominio, '.')) {
            throw new InvalidArgumentException('Email invalido.');
        }
        $this->valor = $normalizado;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function dominio(): string
    {
        return substr($this->valor, strrpos($this->valor, '@') + 1);
    }

    public function igualA(self $outro): bool
    {
        return strcasecmp($this->valor, $outro->valor) === 0;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
