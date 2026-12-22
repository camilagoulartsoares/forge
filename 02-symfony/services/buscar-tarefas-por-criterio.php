<?php

declare(strict_types=1);

namespace Forge\Painel;

require_once __DIR__ . '/painel-tarefas.php';

final class CriterioBusca
{
    private ?Prioridade $prioridade;
    private ?bool $concluida;
    private ?string $texto;

    public function __construct(?Prioridade $prioridade = null, ?bool $concluida = null, ?string $texto = null)
    {
        if ($texto !== null && (trim($texto) === '' || preg_match('//u', $texto) !== 1)) {
            throw new \InvalidArgumentException('Texto de busca deve ser UTF-8 valido e nao pode ser vazio.');
        }
        $this->prioridade = $prioridade;
        $this->concluida = $concluida;
        $this->texto = $texto === null ? null : strtolower(trim($texto));
    }

    public static function semFiltros(): self
    {
        return new self();
    }

    public function combina(TarefaPainel $tarefa): bool
    {
        if ($this->prioridade !== null && $tarefa->prioridade() !== $this->prioridade) {
            return false;
        }
        if ($this->concluida !== null && $tarefa->concluida() !== $this->concluida) {
            return false;
        }
        if ($this->texto !== null && !str_contains(strtolower($tarefa->titulo()), $this->texto)) {
            return false;
        }

        return true;
    }
}

final class BuscarTarefasPorCriterio
{
    private RepositorioPainel $repositorio;

    public function __construct(RepositorioPainel $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    /** @return list<TarefaPainel> */
    public function executar(CriterioBusca $criterio): array
    {
        $encontradas = [];
        foreach ($this->repositorio->listarTodas() as $tarefa) {
            if ($criterio->combina($tarefa)) {
                $encontradas[] = $tarefa;
            }
        }

        return $encontradas;
    }
}
