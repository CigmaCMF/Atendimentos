# CIGMA Remoções a Pedido

Aplicação web para registar e gerir pedidos de remoção de resíduos e respetivos agendamentos.

## Ficheiros

- `Gestão REMOÇÕES A PEDIDO.html` — aplicação autónoma, incluindo a interface e a lógica de calendário, pedidos, gestão e relatórios.
- `cigma_remocoes_dados.json` — dados partilhados da aplicação. Contém dados pessoais e não deve ser publicado nem versionado sem autorização e controlos de acesso adequados.

## Dados e utilização

A aplicação guarda dados localmente no browser e pode sincronizá-los com um ficheiro JSON numa pasta partilhada escolhida pelo utilizador. Também inclui importação de dados do Access/CSV e exportação/restauro de cópias de segurança.

Para utilizar a sincronização partilhada, abra a aplicação num browser compatível e ligue-a à pasta que contém `cigma_remocoes_dados.json`.
