<?php

declare(strict_types=1);

interface Notificador
{
    public function enviar(string $destinatario, string $mensagem): void;
}

final class NotificadorNulo implements Notificador
{
    private int $enviados = 0;

    public function enviar(string $destinatario, string $mensagem): void
    {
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
        if (trim($destinatario) === '' || trim($mensagem) === '') {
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
        $this->notificador->enviar($destinatario, sprintf('Alerta: %s', $evento));
    }
}
