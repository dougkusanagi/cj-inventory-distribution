# Fotos antigas em WebP e testes mais estáveis

- O comando `media:normalize-originals` converte para WebP, no limite de 1600×2000, as fotos de produto que ainda estão em outro formato ou maiores que esse limite. A foto convertida fica na mesma posição, e o arquivo anterior vai para o arquivo morto por 30 dias.
- Se a conversão de uma foto falhar, ela fica como estava e o comando informa qual foto não foi convertida.
- Cada cópia do projeto usa um banco de testes próprio. Antes, testes rodando ao mesmo tempo em cópias diferentes apagavam os dados uns dos outros e falhavam sem defeito real.
- Os testes de navegador criam sozinhos o link das fotos públicas quando ele falta.
- O envio ao GitHub roda as verificações locais e é bloqueado quando alguma falha.
