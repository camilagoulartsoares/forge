# Consumo de API com falhas explícitas

[buscar-tarefas.mjs](buscar-tarefas.mjs) consulta uma lista e verifica status
HTTP e estrutura do JSON. Requer `fetch` no navegador ou Node.js 18 ou superior.
O contrato exige `id` inteiro positivo seguro, `titulo` não vazio e `concluida` booleano.
O título recebido também deve cumprir o contrato do formulário: Unicode válido
e até 120 unidades UTF-16 após remoção dos espaços das bordas. A resposta é
validada sem modificar os títulos originais.
Os identificadores precisam ser únicos na lista, evitando chaves ambíguas no
render de componentes e atualizações aplicadas à tarefa errada.

```sh
node --test 03-vue/consumo-api/buscar-tarefas.test.mjs
```

Execute da raiz com Node.js 18.13 ou superior para os testes, conforme os
[pré-requisitos do verificador](../../tools/README.md). A versão mínima de `fetch`
não garante a disponibilidade das APIs de mocks utilizadas nas suítes.
Os testes injetam a função de requisição e não acessam a rede.
Cobrem sucesso, vazio, HTTP 503, rede indisponível, JSON inválido e formato inesperado.
O chamador deve capturar a falha, encerrar o estado de carregamento em `finally`
e permitir nova tentativa. Uma falha não deve ser apresentada como lista vazia.

Falhas HTTP lançam `ErroHttp`, com a propriedade numérica `status`. O chamador
pode distinguir uma recusa de acesso de indisponibilidade sem analisar a mensagem.
Erros de rede, cancelamento e JSON continuam sendo propagados com sua identidade.

Para cancelar uma requisição ao desmontar um componente ou mudar a consulta,
passe `{ signal: controller.signal }` como terceiro argumento, usando um
`AbortController`. Ao usar o fetch padrão, o segundo argumento pode ser `undefined`.
O cancelamento é propagado ao chamador; ele pode distinguir o motivo e evitar
exibir uma mensagem de falha de rede para uma ação cancelada pelo usuário.
O sinal é conferido antes da requisição e após cada espera, descartando também
resultados tardios de implementações injetadas que não respeitem o cancelamento.

A opcao `{ timeoutMs: 5000, signal }` limita a consulta completa, incluindo a
leitura do JSON. O tempo limite rejeita com `TimeoutError`; cancelamento externo
preserva seu motivo. Timer e ouvinte externo sao removidos ao encerrar.
A consulta encerra no prazo mesmo se uma fonte injetada ignorar o sinal.
Nesse caso, o trabalho interno da fonte pode continuar; `fetch` respeita o abort.

Mesmo sem `timeoutMs`, abortar `signal` encerra a espera da requisicao ou do
corpo JSON. O motivo original e preservado e os ouvintes sao removidos ao terminar.
Fontes injetadas que ignoram o sinal podem continuar seu trabalho interno.

O prazo tambem e conferido com relogio monotono depois da operacao. Se trabalho
sincrono bloquear o event loop alem do limite, o resultado tardio e recusado mesmo
quando o callback do timer ainda nao executou. Isso nao interrompe o processamento
sincrono enquanto ele roda; a falha e entregue assim que o controle retorna.
