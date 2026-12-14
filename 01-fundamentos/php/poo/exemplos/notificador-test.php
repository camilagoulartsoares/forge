<?php

declare(strict_types=1);

require_once __DIR__ . '/Notificador.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

$nulo = new NotificadorNulo();
$servicoNulo = new ServicoAlerta($nulo);
$servicoNulo->alertar('camila@exemplo.com', 'disco cheio');
$servicoNulo->alertar('camila@exemplo.com', 'cpu alta');
verificarIgual(2, $nulo->totalEnviados());

$registrador = new NotificadorRegistrador();
$servicoRegistrador = new ServicoAlerta($registrador);
$servicoRegistrador->alertar('time@exemplo.com', 'deploy falhou');
verificarIgual(1, count($registrador->historico()));
verificarIgual('time@exemplo.com', $registrador->historico()[0]['destinatario']);
verificarIgual('Alerta: deploy falhou', $registrador->historico()[0]['mensagem']);

verificarExcecao(InvalidArgumentException::class, function () use ($registrador): void {
    $registrador->enviar('', 'mensagem');
});
verificarExcecao(InvalidArgumentException::class, function () use ($registrador): void {
    $registrador->enviar('destino@exemplo.com', '   ');
});
verificarExcecao(InvalidArgumentException::class, function () use ($registrador): void {
    $registrador->enviar("\u{00A0}", 'mensagem');
});
verificarExcecao(InvalidArgumentException::class, function () use ($nulo): void {
    $nulo->enviar('destino@exemplo.com', "\u{00A0}");
});
verificarIgual(2, $nulo->totalEnviados());
verificarExcecao(InvalidArgumentException::class, function () use ($servicoRegistrador): void {
    $servicoRegistrador->alertar('time@exemplo.com', "\u{00A0}");
});
verificarIgual(1, count($registrador->historico()));

echo 'OK: notificador' . PHP_EOL;
