# Controller como adaptador HTTP

O controller lê a requisição, chama a operação da aplicação e produz uma
resposta. Para praticar sem misturar responsabilidades, use o
[contrato de tarefas](../api/README.md) como entrada do exercício.

## Divisão proposta

| Etapa | Responsabilidade |
| --- | --- |
| Decodificar corpo | Identificar JSON malformado e formato esperado |
| Preparar entrada | Extrair somente campos aceitos; não persistir o corpo inteiro |
| Executar operação | Delegar validação de negócio e coordenação ao serviço |
| Formar resposta | Mapear resultado ou falha conhecida para o contrato HTTP |

Não coloque a seleção de regras de negócio dentro da serialização. Retorne
um objeto de resposta com os campos públicos necessários, evitando expor
automaticamente entidades completas e suas associações.

## Exercício de teste

Substitua o serviço por um fake que registra a entrada recebida. Verifique
que JSON inválido não chama o serviço; campos extras não viram propriedades
persistidas; e o sucesso devolve somente os campos previstos no contrato.
Uma falha inesperada deve seguir o tratamento de erro da aplicação sem
transformar uma operação malsucedida em resposta de sucesso.

Este roteiro não instala Symfony. Referência: [Symfony Controllers](https://symfony.com/doc/current/controller.html).

## Adaptador executável

[lerCriacaoTarefa](ler-criacao-tarefa.php) decodifica o objeto JSON, valida o
Content-Type e o título, e devolve somente os campos permitidos. Não instala
servidor nem persiste dados. Execute `php 02-symfony/controllers/criacao-test.php`.

[criarTarefaHttp](criar-tarefa.php) compoe o leitor com uma funcao de criacao
injetada. O servico recebe somente o titulo; a resposta valida o resultado,
seleciona campos publicos e inclui `201` e `Location`. Entradas invalidas nao
chamam o servico. Falhas do servico nao viram sucesso. Nao ha servidor instalado.

[concluirTarefaHttp](concluir-tarefa.php) recebe o segmento da rota, a identidade
ja obtida pelo adaptador de autenticacao e o servico existente. Recusa identidade
invalida antes de interpretar o ID, delega a autorizacao por proprietario e
retorna apenas ID e conclusao. Testes cobrem 200, 403, 404, 422 e 500.

[atualizarTarefaHttp](atualizar-tarefa.php) implementa `PATCH /painel/tarefas/{id}`:
decodifica o corpo, monta o [DTO de atualização](../api/atualizar-tarefa-dto.php)
e delega a `AtualizarTarefaParcial`. Retorna `200` com a tarefa atualizada,
`404` se o ID não existir no painel e `422` para um corpo sem campos válidos.

[removerTarefaHttp](remover-tarefa.php) implementa `DELETE /painel/tarefas/{id}`:
retorna `204` sem corpo quando a tarefa está concluída e pode ser removida,
`409` quando ela ainda está em aberto (regra de negócio) e `404` quando o ID
não existe no painel.
