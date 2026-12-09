# ADR 0047 — Arquivo morto e hash das fotos de produto

## Status

Aceito — 09/12/2026. Complementa o ADR 0005.

## Contexto

O backup planejado no Regente guarda cada arquivo uma vez, pelo SHA-256 do
conteúdo, e cada ponto de restauração tem um índice caminho→hash. Até aqui, a
remoção de uma foto movia os arquivos para `product-media-cleanup/` no disco
público e os apagava quando a edição dava certo. Ao restaurar um banco anterior
à remoção, a foto não existia mais em disco. As fotos também não tinham hash
registrado, e os seeders gravavam PNGs de cerca de 2 MB sem a normalização do
upload.

Em 09/12, na produção, três miniaturas tinham sido ampliadas a partir de
originais menores que 480 × 600 px, e duas delas eram maiores que o original.

## Decisão

- Ao remover ou substituir uma foto, os arquivos (original e conversões) vão
  para o disco `media-archive` (`storage/app/media-archive`), fora da pasta
  pública, em `<AAAA-MM-DD>/<id da mídia>-<uuid>/<disco>/<caminho original>`,
  com um `manifest.json` (motivo, identidade da mídia e SHA-256).
- O mesmo vale para qualquer exclusão feita pela Media Library: o
  `file_remover_class` aponta para `ArchivingFileRemover`. A lixeira de
  produtos (soft delete) continua mantendo as fotos no lugar.
- Se a edição falhar, os arquivos voltam ao lugar de origem. Se o arquivo morto
  falhar, a edição é interrompida e nada é apagado.
- `media:prune-archive` apaga os dias com mais de 30 dias. O agendador do
  Laravel o executa diariamente às 03:30.
- Cada original novo guarda em `custom_properties` os campos `sha256`, `size`,
  `width` e `height`. `media:record-hashes` preenche as fotos antigas.
- A miniatura `thumb` só é gerada quando o original cobre 480 × 600 px. Uma
  miniatura ampliada ou que não fique menor em bytes vai para o arquivo morto, e
  a interface usa o original. `media:record-hashes` também descarta as antigas.
- Os seeders usam a mesma normalização WebP do upload.

## Alternativas

- Manter a exclusão imediata: mais simples, mas a restauração de um banco
  anterior não encontra os arquivos.
- Guardar o arquivo morto no disco público: evita cópia entre discos, mas deixa
  fotos removidas acessíveis pela URL.
- Usar `media-library:clean` para as miniaturas antigas: o comando também apaga
  diretórios órfãos sem passar pelo arquivo morto.

## Consequências

- Fotos removidas ocupam espaço por até 30 dias além do dia da remoção.
- A produção precisa de um agendador (`schedule:run` a cada minuto); sem ele,
  o arquivo morto cresce sem limite.
- Restaurar uma foto é manual: copiar o arquivo do lote no arquivo morto para o
  caminho registrado no `manifest.json`.
- Uploads desfeitos por falha na criação ou edição também passam pelo arquivo
  morto, porque usam a exclusão da Media Library.
