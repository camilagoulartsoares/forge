<?php

declare(strict_types=1);

interface Notificador
{
    public function enviar(string $destinatario, string $mensagem): void;
}

function alertaTextoEmBranco(string $valor): bool
{
    if (preg_match('//u', $valor) !== 1) {
        return true;
    }
    // Mesma classe de String.trim usada na validação de título.
    $espacos = '\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}';

    return preg_match('/\A[' . $espacos . ']*\z/u', $valor) === 1;
}

final class NotificadorNulo implements Notificador
{
    private int $enviados = 0;

    public function enviar(string $destinatario, string $mensagem): void
    {
        if (alertaTextoEmBranco($destinatario) || alertaTextoEmBranco($mensagem)) {
            throw new InvalidArgumentException('Destinatario e mensagem sao obrigatorios.');
        }
        $this->enviados++;
    }

    public function totalEnviados(): int
    {
        return $this->enviados;
    }
}

final class NotificadorRegistrador implements Notificador
{
    /** @var list<array{destinatario: string, mensagem: string}> */
    private array $historico = [];

    public function enviar(string $destinatario, string $mensagem): void
    {
        if (alertaTextoEmBranco($destinatario) || alertaTextoEmBranco($mensagem)) {
            throw new InvalidArgumentException('Destinatario e mensagem sao obrigatorios.');
        }
        $this->historico[] = ['destinatario' => $destinatario, 'mensagem' => $mensagem];
    }

    /** @return list<array{destinatario: string, mensagem: string}> */
    public function historico(): array
    {
        return $this->historico;
    }
}

final class ServicoAlerta
{
    private Notificador $notificador;

    public function __construct(Notificador $notificador)
    {
        $this->notificador = $notificador;
    }

    public function alertar(string $destinatario, string $evento): void
    {
        if (alertaTextoEmBranco($destinatario) || alertaTextoEmBranco($evento)) {
            throw new InvalidArgumentException('Destinatario e evento sao obrigatorios.');
        }
        $this->notificador->enviar($destinatario, sprintf('Alerta: %s', $evento));
    }
}
