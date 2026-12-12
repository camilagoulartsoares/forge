<?php

declare(strict_types=1);

require_once __DIR__ . '/Email.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

$email = new Email('  Camila@Exemplo.com  ');
verificarIgual('Camila@Exemplo.com', $email->valor());
verificarIgual('Exemplo.com', $email->dominio());
verificarIgual('Camila@Exemplo.com', (string) $email);

verificarIgual(true, $email->igualA(new Email('camila@exemplo.com')));
verificarIgual(false, $email->igualA(new Email('outra@exemplo.com')));

foreach (['', '   ', 'sem-arroba.com', '@sem-usuario.com', 'sem-dominio@', 'com espaco@exemplo.com', "quebra\n@exemplo.com"] as $invalido) {
    verificarExcecao(InvalidArgumentException::class, function () use ($invalido): void {
        new Email($invalido);
    });
}

echo 'OK: email' . PHP_EOL;
