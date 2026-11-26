# ADR 0044 — Código fixo do modelo no SKU

## Status

Aceito.

## Contexto

O ADR 0042 forma o SKU pai com o código do modelo e o da categoria. O
produto já tem um campo Modelo em texto livre, usado nas referências
antigas, e esse texto não garante um código único nem as categorias em que
o modelo pode ser usado.

## Decisão

Os modelos do novo SKU ficam em um cadastro próprio, separado do campo
Modelo do produto. Cada modelo tem um código único de três letras, um nome
e uma ou mais categorias válidas. A equipe de Administrador ou Estoque
mantém o cadastro.

O código não muda depois do cadastro e continua reservado quando o modelo
é desativado. Nome, categorias e situação podem ser alterados. Um novo
vínculo exige categoria ativa com código de SKU. Um vínculo existente
continua salvo se a categoria for desativada depois.

## Alternativas consideradas

Reaproveitar o campo Modelo do produto exigiria normalizar textos antigos
e misturaria referências legadas com o novo padrão. Permitir editar o
código facilitaria corrigir erros de digitação, mas mudaria a identidade de
SKUs que já tivessem sido emitidos.

## Consequências

Um código cadastrado com erro precisa ser substituído por outro modelo e o
antigo desativado. A emissão de SKU deverá conferir a situação do modelo, da
categoria e o vínculo entre eles antes de gerar o código.
