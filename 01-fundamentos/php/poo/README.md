# Programação Orientada a Objetos

## Objetivo

Estudar abstração, encapsulamento, herança e polimorfismo em PHP.

## Conceitos abordados

- Classes e objetos
- Contratos e composição

## Pré-requisitos

Introdução ao PHP.

## Como executar

Na raiz do repositorio, execute `php 01-fundamentos/php/poo/exemplos/executar.php`.
O resultado esperado é `Saldo: 3`. Requer PHP 7.4 ou superior.

## Exemplos

Veja a [classe Estoque](exemplos/Estoque.php) e o [programa executavel](exemplos/executar.php).

O [value object Email](exemplos/Email.php) encapsula validação e normalização de
um endereço de e-mail: a instância é imutável e só existe em estado válido.
Compare instâncias com `igualA`, que ignora caixa, em vez de comparar strings
diretamente.

O [enum StatusTarefa](exemplos/StatusTarefa.php) modela um ciclo de vida com
transições restritas: `podeTransitarPara` consulta as transições válidas a
partir do caso atual, e estados finais (`Concluida`, `Cancelada`) não aceitam
nenhuma transição seguinte.

[ExcecoesDominio](exemplos/ExcecoesDominio.php) define uma hierarquia de
exceções de domínio (`ExcecaoDominio`) e [TransicaoTarefa](exemplos/TransicaoTarefa.php)
a utiliza para impedir, com `TransicaoDeStatusInvalida`, qualquer mudança de
`StatusTarefa` fora das transições permitidas.

[FiltroColecao](exemplos/FiltroColecao.php) combina vários predicados sobre uma
coleção: `combinar` exige que todos sejam satisfeitos (E lógico) e
`combinarQualquer` exige que ao menos um seja (OU lógico).

[Paginador](exemplos/Paginador.php) recorta uma coleção em páginas de tamanho
fixo. `pagina` valida o número solicitado contra o total calculado, inclusive
quando a coleção está vazia, e nunca devolve itens fora do intervalo.

[Notificador](exemplos/Notificador.php) é um contrato implementado por
`NotificadorNulo` e `NotificadorRegistrador`; `ServicoAlerta` depende apenas da
interface, então a implementação pode ser trocada sem alterar o serviço
(inversão de dependência).

[Prazo](exemplos/Prazo.php) encapsula uma data de vencimento calculada a partir
de uma referência explícita (nunca `new DateTimeImmutable('now')`), o que torna
`estaVencido` e `diasRestantes` determinísticos e fáceis de testar.

O saldo privado só muda pela operação validada da classe. Como exercício,
tente adicionar zero e um número negativo: ambos devem ser rejeitados sem
alterar o saldo. Crie duas instâncias e confira que os saldos são independentes.
Uma adição que ultrapasse `PHP_INT_MAX` lança `OverflowException` e preserva
o saldo anterior; esse limite acompanha a plataforma onde o PHP é executado.

A operação `retirar` exige quantidade positiva e saldo suficiente. Quantidade
inválida lança `InvalidArgumentException`; insuficiência lança `UnderflowException`.
Ambas preservam o estado. Retirar exatamente o saldo é válido e deixa zero.
Os testes cobrem retirada parcial, total, de estoque vazio e acima do disponível.
`transferirPara` movimenta unidades entre duas instâncias distintas. Valida
saldo e capacidade antes de mudar qualquer uma delas; falhas preservam ambas.
Essa garantia vale para os objetos em memória e não substitui transações de banco.

## Exercícios

Veja a pasta `exercicios`.

## Aprendizados

Registre aprendizados.

## Dúvidas

Registre dúvidas a revisar.

## Referências

Adicione referências utilizadas.
