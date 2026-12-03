<?php
// Toda consulta filtra pelo usuário: ninguém vê ou altera razão/boleto de outra pessoa.


function razoes_do_usuario(int $usuarioId): array
{
    return consulta('SELECT * FROM razoes WHERE usuario_id = ? ORDER BY nome', [$usuarioId])->fetchAll();
}

function razao_do_usuario(int $usuarioId, int $razaoId): ?array
{
    return consulta('SELECT * FROM razoes WHERE id = ? AND usuario_id = ?', [$razaoId, $usuarioId])->fetch() ?: null;
}

function inserir_razao(int $usuarioId, string $nome, ?string $observacao): int
{
    consulta('INSERT INTO razoes (usuario_id, nome, observacao) VALUES (?, ?, ?)',
        [$usuarioId, $nome, $observacao]);
    return ultimo_id();
}

/** Apaga a razão (e, pelo ON DELETE CASCADE, os boletos dela). Só se for do usuário. */
function remover_razao(int $usuarioId, int $razaoId): void
{
    consulta('DELETE FROM razoes WHERE id = ? AND usuario_id = ?', [$razaoId, $usuarioId]);
}

/** Todos os boletos do usuário, ordenados por pagamento efetivo. */
function boletos_do_usuario(int $usuarioId): array
{
    $l = consulta('SELECT b.* FROM boletos b JOIN razoes r ON r.id = b.razao_id
                   WHERE r.usuario_id = ? ORDER BY b.pagamento_efetivo, b.id', [$usuarioId])->fetchAll();
    foreach ($l as &$b) {
        $b['pago'] = (bool) $b['pago'];
    }
    return $l;
}

function inserir_boleto(int $razaoId, string $beneficiario, int $valorCentavos, string $vencimento,
                        ?string $linhaDigitavel, ?string $codigoBarras): int
{
    consulta('INSERT INTO boletos (razao_id, beneficiario, valor_centavos, vencimento, pagamento_efetivo,
              linha_digitavel, codigo_barras) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$razaoId, $beneficiario, $valorCentavos, $vencimento, data_pagamento_efetiva($vencimento),
            $linhaDigitavel, $codigoBarras]);
    return ultimo_id();
}

/** Mesmo código de barras já salvo nesta razão (a linha digitável vira sempre o mesmo código). */
function boleto_ja_cadastrado(int $razaoId, string $codigoBarras): bool
{
    return (bool) consulta('SELECT 1 FROM boletos WHERE razao_id = ? AND codigo_barras = ?', [$razaoId, $codigoBarras])->fetchColumn();
}

/** Marca como pagos só os boletos dos ids que pertencem à razão e ao usuário. */
function marcar_como_pagos(int $usuarioId, int $razaoId, array $ids): void
{
    if (!$ids) {
        return;
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    // "AND b.pago = 0": marcar de novo não muda o dia em que foi pago.
    consulta("UPDATE boletos b JOIN razoes r ON r.id = b.razao_id SET b.pago = 1, b.pago_em = ?
              WHERE r.usuario_id = ? AND r.id = ? AND b.pago = 0 AND b.id IN ($marcas)",
        [hoje(), $usuarioId, $razaoId, ...array_map('intval', $ids)]);
}

function remover_boletos(int $usuarioId, int $razaoId, array $ids): void
{
    if (!$ids) {
        return;
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    consulta("DELETE b FROM boletos b JOIN razoes r ON r.id = b.razao_id
              WHERE r.usuario_id = ? AND r.id = ? AND b.id IN ($marcas)",
        [$usuarioId, $razaoId, ...array_map('intval', $ids)]);
}
