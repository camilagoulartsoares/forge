<?php

declare(strict_types=1);

final class FiltroColecao
{
    /**
     * @param array<int, mixed> $itens
     * @param callable(mixed): bool ...$predicados
     * @return array<int, mixed>
     */
    public static function combinar(array $itens, callable ...$predicados): array
    {
        if ($predicados === []) {
            throw new InvalidArgumentException('Informe ao menos um predicado.');
        }
        if (!array_is_list($itens)) {
            throw new InvalidArgumentException('A colecao deve ser uma lista.');
        }

        return array_values(array_filter($itens, static function ($item) use ($predicados): bool {
            foreach ($predicados as $predicado) {
                if (!$predicado($item)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param array<int, mixed> $itens
     * @param callable(mixed): bool ...$predicados
     * @return array<int, mixed>
     */
    public static function combinarQualquer(array $itens, callable ...$predicados): array
    {
        if ($predicados === []) {
            throw new InvalidArgumentException('Informe ao menos um predicado.');
        }
        if (!array_is_list($itens)) {
            throw new InvalidArgumentException('A colecao deve ser uma lista.');
        }

        return array_values(array_filter($itens, static function ($item) use ($predicados): bool {
            foreach ($predicados as $predicado) {
                if ($predicado($item)) {
                    return true;
                }
            }

            return false;
        }));
    }
}
