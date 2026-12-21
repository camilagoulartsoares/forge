<?php

declare(strict_types=1);

namespace Forge\Painel;

use function Forge\Identidade\identificadorValido;
use function Forge\Tarefas\validarTitulo;
use Forge\Identidade\IdentificadorInvalido;

require_once __DIR__ . '/../api/identificador.php';
require_once __DIR__ . '/../api/validar-titulo.php';

enum Prioridade: string
{
    case Baixa = 'baixa';
    case Media = 'media';
    case Alta = 'alta';
}

final class TarefaPainelNaoEncontrada extends \OutOfBoundsException {}

final class TarefaPainel
{
    private readonly int $id;
    private readonly string $titulo;
    private readonly Prioridade $prioridade;
    private readonly bool $concluida;

    public function __construct(int $id, string $titulo, Prioridade $prioridade, bool $concluida = false)
    {
        if (!identificadorValido($id)) {
            throw new IdentificadorInvalido('Identificador deve ser um inteiro positivo seguro.');
        }
        $validado = validarTitulo($titulo);
        if (!$validado['valido']) {
            throw new \InvalidArgumentException($validado['erro']);
        }
        $this->id = $id;
        $this->titulo = $validado['titulo'];
        $this->prioridade = $prioridade;
        $this->concluida = $concluida;
    }

    public function id(): int
    {
        return $this->id;
    }

    public function titulo(): string
    {
        return $this->titulo;
    }

    public function prioridade(): Prioridade
    {
        return $this->prioridade;
    }

    public function concluida(): bool
    {
        return $this->concluida;
    }

    public function comTitulo(string $titulo): self
    {
        return new self($this->id, $titulo, $this->prioridade, $this->concluida);
    }

    public function comPrioridade(Prioridade $prioridade): self
    {
        return new self($this->id, $this->titulo, $prioridade, $this->concluida);
    }

    public function comConcluida(bool $concluida): self
    {
        return new self($this->id, $this->titulo, $this->prioridade, $concluida);
    }
}

interface RepositorioPainel
{
    public function buscar(int $id): ?TarefaPainel;

    public function salvar(TarefaPainel $tarefa): void;

    public function remover(int $id): void;

    /** @return list<TarefaPainel> */
    public function listarTodas(): array;
}

function exigirTarefaPainel(RepositorioPainel $repositorio, int $id): TarefaPainel
{
    try {
        $tarefa = $repositorio->buscar($id);
    } catch (\Throwable $erro) {
        throw new \RuntimeException('Falha ao consultar tarefas do painel.', 0, $erro);
    }
    if ($tarefa === null) {
        throw new TarefaPainelNaoEncontrada('Tarefa do painel nao encontrada.');
    }
    if ($tarefa->id() !== $id) {
        throw new \UnexpectedValueException('Repositorio retornou outra tarefa.');
    }

    return $tarefa;
}

final class PainelEmMemoria implements RepositorioPainel
{
    /** @var array<int, TarefaPainel> */
    private array $tarefas = [];

    public function __construct(array $tarefas = [])
    {
        foreach ($tarefas as $tarefa) {
            if (!$tarefa instanceof TarefaPainel || isset($this->tarefas[$tarefa->id()])) {
                throw new \InvalidArgumentException('Carga inicial invalida ou duplicada.');
            }
            $this->tarefas[$tarefa->id()] = $tarefa;
        }
    }

    public function buscar(int $id): ?TarefaPainel
    {
        return $this->tarefas[$id] ?? null;
    }

    public function salvar(TarefaPainel $tarefa): void
    {
        $this->tarefas[$tarefa->id()] = $tarefa;
    }

    public function remover(int $id): void
    {
        unset($this->tarefas[$id]);
    }

    public function listarTodas(): array
    {
        return array_values($this->tarefas);
    }
}
