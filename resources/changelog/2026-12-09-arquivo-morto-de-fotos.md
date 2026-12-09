# Fotos guardadas após a remoção

- Ao remover ou substituir uma foto de produto, o arquivo vai para um arquivo morto fora da pasta pública e fica guardado por 30 dias. Uma limpeza diária apaga o que passou do prazo.
- Se a edição das fotos falhar, as fotos voltam ao lugar e nada se perde.
- Cada foto nova registra a impressão digital (SHA-256), o tamanho e as dimensões. As fotos antigas recebem esses dados por um comando de manutenção.
- Fotos menores que a miniatura não geram mais uma miniatura ampliada; a tela mostra a foto original. Miniaturas que ficariam maiores que a foto também são descartadas.
- As fotos de demonstração usam a mesma conversão para WebP do cadastro.
