# Verificação da documentação

## Todas as verificações

Com Python 3.10+, Git, PHP 8.1+ (64 bits) e Node.js 18.13+, execute `python tools/check.py`
na raiz. O comando roda o verificador Markdown, os testes Python/SQL, a sintaxe
de todos os arquivos PHP, as suítes PHP e os testes JavaScript. Não instala
dependências nem exige banco ou acesso à rede. Interrompe na primeira falha
e retorna um código diferente de zero; runtime ausente não conta como sucesso.
Os caminhos são resolvidos a partir do script, permitindo executá-lo por
caminho absoluto a partir de outro diretório.

Para trabalhar em uma área isolada, use `--only docs`, `--only python`,
`--only php` ou `--only js`. Somente os runtimes da área selecionada são exigidos.
Uma execução parcial não substitui o comando completo antes de publicar código.
Todos os módulos `.mjs` também passam por `node --check`, mesmo quando ainda
não são importados por uma suíte de testes.
Use `--timeout 30` para limitar cada comando a 30 segundos. Um timeout retorna
`124` e interrompe a sequência; valores não positivos, infinitos ou NaN são recusados.
Sem a opção, o tempo de execução não recebe limite adicional.
Uma interrupção por teclado encerra o executor com código `130`, sem indicar
sucesso ou continuar para os comandos seguintes.
A execução completa também confere `git diff --check` e a área de preparação
com `git diff --cached --check`, antes de rodar as suítes. Assim, erros de
whitespace nas mudanças locais não passam despercebidos por testes funcionais.
Os scripts Python também passam por `py_compile`, inclusive quando não são
importados pelos testes. O cache de bytecode permanece ignorado pelo Git.
O grupo Python valida as fixtures JSON em UTF-8, recusando chaves duplicadas
e números não padronizados como NaN, que podem causar diferenças entre runtimes.

## Integração contínua

O workflow [Repository checks](../.github/workflows/checks.yml) executa a suíte
completa em pushes e pull requests para `main`. A matriz cobre Ubuntu 24.04 com
Node.js 18.13.0, Python 3.10 e PHP 8.1 (mínimos suportados); o job Windows
Server 2022 usa Node.js 24, Python 3.11 e PHP 8.3. Ambos usam PHP de 64 bits.
O piso de PHP é 8.1 porque os exemplos usam enums respaldados e `match`.
Assim, mudanças não podem exigir silenciosamente uma versão acima do mínimo
documentado. Isso não valida todas as combinações de
versões aceitas pelo executor. Cada comando tem prazo de 60 segundos e cada
job tem limite de 10 minutos. Os testes continuam sem banco ou dependências
do projeto; a preparação dos runtimes pelo GitHub Actions usa a rede.

As actions estão fixadas por SHA e o token tem somente leitura do conteúdo.
O workflow verifica o código, sem publicar aplicações ou alterar arquivos.

## Somente documentação

Requer Python 3.10 ou superior e Git. Na raiz do repositório:

```sh
python tools/check_docs.py
python -m unittest discover -s tools -p "test_*.py"
```

O comando lê documentos Markdown versionados e novos arquivos não ignorados.
Verifica UTF-8, fechamento de blocos cercados por crases ou tils e existência
dos destinos de links e imagens locais escritos na forma `[texto](caminho)`.
Blocos de código e código inline não são tratados como links.

Links externos não são acessados. Âncoras, links por referência e sintaxe
Markdown com parênteses aninhados no destino precisam de revisão manual.
Links fora do repositório são rejeitados para manter o material portável.
Os nomes de arquivos e diretórios nos links devem ter a capitalização exata,
inclusive em Windows, para evitar links quebrados ao publicar no GitHub.
O código de saída é zero em caso de sucesso e diferente de zero em caso de erro.
Falhas de conteúdo retornam `1`; problemas operacionais, como Git ausente ou
`--root` fora de um repositório, retornam `2` com diagnóstico no stderr.
Os testes usam diretórios temporários e cobrem falhas de links, UTF-8,
blocos aninhados, imagens e o código de saída da interface de linha de comando.

Os testes `test_pedidos_concorrencia.py` iniciam dois processos PHP com uma
barreira antes da gravacao: verificam ausencia de perda entre IDs distintos e
rejeicao de duplicidade mesmo quando ambas as consultas iniciais indicam ausencia.
Usam somente arquivos temporarios locais; sem PHP CLI, esses dois casos sao
marcados como ignorados. A verificacao completa continua exigindo PHP.

Arquivos removidos da arvore de trabalho nao sao enviados aos linters, mesmo
quando ainda aparecem no indice Git. Links de documentos existentes para esses
arquivos continuam sendo erros. Isso permite verificar uma remocao antes do
commit sem mascarar referencias quebradas.

O executor confere PHP 8.1+ (64 bits) e Node.js 18.13+ antes dos linters da area.
O minimo de Node inclui as APIs de mocks utilizadas pelos testes, introduzidas
na versao 18.13, conforme a [documentacao do test runner](https://nodejs.org/download/release/latest-v18.x/docs/api/test.html#class-mocktracker).
Runtime presente mas antigo retorna codigo 2 com diagnostico explicito.

Com `--timeout`, cada verificacao roda em um grupo de processos proprio.
Ao expirar ou interromper, o executor encerra tambem descendentes (por exemplo,
os workers de `node --test`), usando o grupo no POSIX e `taskkill /T` no Windows.
O teste de regressao cria um filho real e comprova que ele nao sobrevive ao prazo.

O prazo maximo e 4294967 segundos, abaixo do limite de espera em milissegundos
do Windows. Valores finitos maiores tambem sao recusados na CLI, antes de criar
processos, evitando `OverflowError` em vez do diagnostico de argumento invalido.

Caminhos locais em links usam `/`, inclusive quando o verificador roda no Windows.
Barras invertidas literais ou codificadas como `%5C` sao recusadas para nao
aprovar um link que so resolve como caminho local em uma plataforma.

A suite PHP exige build de 64 bits: os testes de interoperabilidade exercitam
IDs ate `9007199254740991`. O preflight verifica `PHP_INT_SIZE` antes das suites;
um PHP de 32 bits nao consegue representar esses IDs como `int`, mesmo quando
a versao e recente. O parser de rota continua respeitando tambem `PHP_INT_MAX`.

URLs `file:` e caminhos absolutos com unidade Windows nao sao links externos
portaveis: o verificador os recusa. Use um destino relativo ao documento para
que o link aponte para o mesmo arquivo no clone local e no GitHub.

Referencias de caracteres nos destinos seguem os limites do
[CommonMark](https://spec.commonmark.org/0.31.2/#entity-and-numeric-character-references):
nomes HTML5 completos, 1 a 7 digitos decimais ou 1 a 6 hexadecimais, com ponto
e virgula. Sequencias invalidas permanecem literais e nao podem apontar por
engano para outro arquivo existente.
