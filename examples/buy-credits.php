<?php

declare(strict_types=1);

/**
 * Compra de créditos off-session (cartão salvo) + recarga automática.
 *
 * Uso:
 *   SMSGO_KEY=suachave php examples/buy-credits.php
 *
 * ⚠️ Idempotência: cada purchase gera uma cobrança nova. Em timeout, consulte
 * billing->invoices() antes de repetir — não faça retry cego.
 */

require __DIR__ . '/../vendor/autoload.php';

use Orynlabs\SMSGo\Client;
use Orynlabs\SMSGo\SMSGoError;

$apiKey = getenv('SMSGO_KEY');
if ($apiKey === false || $apiKey === '') {
    fwrite(STDERR, "Defina SMSGO_KEY no ambiente.\n");
    exit(1);
}

$client = new Client($apiKey);

try {
    // Pacotes por faixa + cartões salvos (4 últimos dígitos).
    foreach ($client->billing->plans() as $plan) {
        // Valores na moeda da conta (BRL ou USD).
        printf("Pacote %s: %d créditos por %s %.2f%s\n", $plan->id, $plan->quantity, strtoupper($plan->currency ?? 'brl'), $plan->total, $plan->popular ? ' (popular)' : '');
    }

    $cards = $client->billing->cards();
    if ($cards === []) {
        echo "Nenhum cartão salvo — cadastre um no painel antes de comprar.\n";
    }

    // Compra 5000 créditos no cartão padrão.
    $receipt = $client->billing->purchase(quantity: 5000);
    printf(
        "Compra: status=%s fatura=%s total=%s %.2f (%d créditos)\n",
        $receipt->status,
        $receipt->invoiceUuid,
        strtoupper($receipt->currency ?? 'brl'),
        $receipt->total,
        $receipt->quantity,
    );

    // Liga a recarga automática + alerta de saldo (exige cardId + planQuantity).
    if ($cards !== []) {
        $cfg = $client->setAutoRecharge(
            enabled: true,
            threshold: 500,
            planQuantity: 5000,
            cardId: $cards[0]->id,
            alertEnabled: true,
            alertThreshold: 1000,
        );
        printf("Recarga automática: %s (limiar %s créditos)\n", $cfg->enabled ? 'ligada' : 'desligada', number_format($cfg->threshold, 0, ',', '.'));
    }
} catch (SMSGoError $e) {
    fwrite(STDERR, sprintf("Erro %d/%s: %s\n", $e->status, $e->code, $e->getMessage()));
    exit(1);
}
