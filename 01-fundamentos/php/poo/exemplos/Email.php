<?php

declare(strict_types=1);

final class Email
{
    private string $valor;

    public function __construct(string $valor)
    {
        $normalizado = trim($valor);
        if ($normalizado === ''
            || preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/u', $normalizado) !== 1
            || preg_match('//u', $normalizado) !== 1) {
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
