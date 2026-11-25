# ADR 0040 — Acesso das lojas

## Status

Aceito.

## Contexto

O catálogo reservava estoque sem autenticar a vendedora. O cadastro de lojas
do ADR 0038 já oferece uma identidade estável para os destinos. O piloto
considera cerca de três lojas.

## Decisão

- O catálogo exige login para consulta e pedido. Usuários internos mantêm as
  permissões existentes. O perfil Loja acessa o catálogo e o histórico da
  própria loja. O painel interno continua restrito à equipe.
- O administrador cadastra uma conta por vendedora e vincula uma loja. O
  WhatsApp brasileiro com DDD é normalizado e único. O e-mail é opcional.
- O administrador gera um convite assinado válido por 24 horas e abre o
  WhatsApp para enviá-lo manualmente. A aplicação guarda somente o hash do
  token. Um novo convite invalida o anterior. A aceitação em transação define
  a senha e consome o convite. A vendedora pode cadastrar uma chave de acesso
  do Fortify em Minha loja.
- A identidade no pedido vem da conta e da loja. São preservados o nome
  informado nos pedidos anteriores e o vínculo de loja quando já existe. O
  evento do pedido registra a vendedora.
- A desativação bloqueia acesso. Alterar o WhatsApp ou transferir a conta para
  outra loja revoga as credenciais e exige novo convite. Ações administrativas
  que alteram o acesso removem as sessões quando armazenadas no banco.

## Alternativas consideradas

Uma conta compartilhada reduziria o número de cadastros, mas impediria
identificar a vendedora e revogar seu acesso individual. Enviar mensagens
automaticamente exigiria integrar outro serviço. O piloto usa o WhatsApp
já disponível para a equipe.

## Consequências

As vendedoras precisam ativar suas contas antes de consultar o catálogo.
Pedidos anteriores sem vínculo continuam fora do histórico de Minha loja
até uma correção aplicável conforme o ADR 0038. As chaves de acesso exigem
um navegador compatível e HTTPS no ambiente publicado.
