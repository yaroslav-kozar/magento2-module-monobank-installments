<?php

namespace Kozar\MonobankInstallments\Api;

interface WebhookInterface
{
    /**
     * Process webhook callback from Monobank on payment status change
     *
     * @return void
     */
    public function callback(): void;
}
