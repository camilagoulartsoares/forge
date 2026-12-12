<?php

declare(strict_types=1);

abstract class ExcecaoDominio extends DomainException
{
}

final class TransicaoDeStatusInvalida extends ExcecaoDominio
{
    public function __construct(StatusTarefa $atual, StatusTarefa $proximo)
    {
        parent::__construct(sprintf(
            'Nao e possivel transitar de "%s" para "%s".',
            $atual->value,
            $proximo->value
        ));
    }
}

final class RegraDeNegocioViolada extends ExcecaoDominio
{
}
