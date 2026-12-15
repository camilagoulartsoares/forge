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

$noLimite = str_repeat('a', 64) . '@' . str_repeat('b', 63) . '.' . str_repeat('c', 125);
verificarIgual(254, strlen($noLimite));
verificarIgual($noLimite, (new Email($noLimite))->valor());
foreach (['', '   ', 'sem-arroba.com', '@sem-usuario.com', 'sem-dominio@', 'com espaco@exemplo.com', "quebra\n@exemplo.com",
    'a@b..com', '.a@b.com', 'a.@b.com', 'a@.b.com', 'a@b.com.', 'a@b.', $noLimite . 'x',
    str_repeat('a', 65) . '@exemplo.com', "\0a@b.com", "a@b.com\0", "a\x7fb@exemplo.com",
    "a@b\u{0081}.com", "\xff@b.com"] as $invalido) {
    verificarExcecao(InvalidArgumentException::class, function () use ($invalido): void {
        new Email($invalido);
    });
}

echo 'OK: email' . PHP_EOL;
