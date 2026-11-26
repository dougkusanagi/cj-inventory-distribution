# ADR 0043 — Identidade da aparência no SKU

## Status

Aceito.

## Contexto

O ADR 0042 usa a aparência como parte do SKU. O inventário já tem cadastros
separados de cores e tipos de lavagem.

## Decisão

Cada par de cor e tipo de lavagem recebe um código único de três letras.
A equipe de Administrador ou Estoque registra o código aprovado. O cadastro
reserva o código e o par mesmo quando desativado, preservando sua identidade.
A criação e a reativação exigem cor e lavagem ativas. A listagem identifica
aparências cujo cadastro de origem está inativo. A lavagem vinculada pode
ser desativada e fica protegida contra exclusão.

## Consequências

A equipe pode corrigir nomes da cor e da lavagem preservando o código da
aparência. A emissão de SKU usará o par cadastrado e deverá verificar a
situação da aparência, da cor e da lavagem.
