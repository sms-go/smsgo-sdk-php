<?php

declare(strict_types=1);

namespace Orynlabs\SMSGo\Model;

/**
 * Resultado de uma compra de créditos (`billing->purchase()`).
 */
final class PurchaseResult
{
    /**
     * @param string $status `succeeded` já creditou o saldo; `processing` confirma via webhook.
     * @param float $total Valor cobrado, na moeda da conta (BRL ou USD; veja `currency`).
     * @param string|null $currency Moeda da cobrança (ISO 4217 minúsculo: `brl` ou `usd`);
     *                              null em servidores anteriores a esse campo.
     */
    public function __construct(
        public readonly string $status,
        public readonly string $invoiceUuid,
        public readonly float $total,
        public readonly int $quantity,
        public readonly string $paymentIntentId,
        public readonly ?string $currency = null,
    ) {
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: (string) ($data['status'] ?? ''),
            invoiceUuid: (string) ($data['invoiceUuid'] ?? ''),
            total: (float) ($data['total'] ?? 0),
            quantity: (int) ($data['quantity'] ?? 0),
            paymentIntentId: (string) ($data['paymentIntentId'] ?? ''),
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
        );
    }
}
