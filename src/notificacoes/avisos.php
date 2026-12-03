<?php

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

function salvar_inscricao(int $usuarioId, string $endpoint, string $p256dh, string $auth): void
{
    consulta('INSERT INTO inscricoes_push (usuario_id, endpoint, p256dh, auth) VALUES (?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE usuario_id = VALUES(usuario_id), p256dh = VALUES(p256dh), auth = VALUES(auth)',
        [$usuarioId, $endpoint, $p256dh, $auth]);
}

/** Avisos do dia: [usuario_id => texto], só para quem tem boleto em aberto com pagamento hoje. */
function avisos_do_dia(string $dia): array
{
    $linhas = consulta('SELECT r.usuario_id, b.valor_centavos, b.pago, b.pagamento_efetivo
                        FROM boletos b JOIN razoes r ON r.id = b.razao_id
                        WHERE b.pagamento_efetivo = ? AND b.pago = 0', [$dia])->fetchAll();
    $porUsuario = [];
    foreach ($linhas as $l) {
        $porUsuario[$l['usuario_id']][] = $l;
    }
    return array_map('texto_aviso', $porUsuario);
}

/** Envia os avisos do dia. Roda pelo cron às 8h (bin/enviar_avisos.php). */
function enviar_avisos(string $dia): int
{
    $avisos = avisos_do_dia($dia);
    if (!$avisos) {
        return 0;
    }
    $p = config()['push'];
    $push = new WebPush(['VAPID' => ['subject' => $p['assunto'], 'publicKey' => $p['chave_publica'], 'privateKey' => $p['chave_privada']]]);
    $marcas = implode(',', array_fill(0, count($avisos), '?'));
    $inscricoes = consulta("SELECT * FROM inscricoes_push WHERE usuario_id IN ($marcas)", array_keys($avisos))->fetchAll();
    foreach ($inscricoes as $i) {
        $push->queueNotification(
            Subscription::create(['endpoint' => $i['endpoint'], 'keys' => ['p256dh' => $i['p256dh'], 'auth' => $i['auth']]]),
            json_encode(['titulo' => 'Conta Boletos', 'texto' => $avisos[$i['usuario_id']]], JSON_UNESCAPED_UNICODE)
        );
    }
    $enviados = 0;
    foreach ($push->flush() as $r) {
        if ($r->isSuccess()) {
            $enviados++;
        } elseif ($r->isSubscriptionExpired()) {
            consulta('DELETE FROM inscricoes_push WHERE endpoint = ?', [$r->getEndpoint()]);
        }
    }
    return $enviados;
}
