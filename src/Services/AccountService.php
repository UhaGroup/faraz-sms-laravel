<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;
use FarazSms\Laravel\Data\BalanceData;

class AccountService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function profile(): array
    {
        return $this->client->get('/ws/v1/account/profile');
    }

    public function balance(): BalanceData
    {
        return BalanceData::fromApiResponse(
            $this->client->get('/ws/v1/account/balance')
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(array $data): array
    {
        return $this->client->post('/ws/v1/account/update', $data);
    }

    /** @return array<string, mixed> */
    public function createWalletChargeLink(int $amount, int $bankCardId, ?string $redirectUrl = null): array
    {
        return $this->client->post('/ws/v1/account/wallet/charge', array_filter([
            'amount' => $amount,
            'bank_card_id' => $bankCardId,
            'redirectUrl' => $redirectUrl,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function walletChargeStatus(string $key): array
    {
        return $this->client->get("/ws/v1/account/wallet/charge/{$key}");
    }

    /** @return array<string, mixed> */
    public function bankCards(): array
    {
        return $this->client->get('/ws/v1/customer_bank_cards');
    }

    /** @return array<string, mixed> */
    public function registerBankCard(string $cardNumber): array
    {
        return $this->client->post('/ws/v1/customer_bank_cards', [
            'card_number' => $cardNumber,
        ]);
    }

    /** @return array<string, mixed> */
    public function accessibleLines(?string $search = null, ?bool $isDedicated = null): array
    {
        return $this->client->get('/ws/v1/lines/accessible', array_filter([
            'search' => $search,
            'is_dedicated' => $isDedicated === null ? null : ($isDedicated ? '1' : '0'),
        ], static fn (mixed $v): bool => $v !== null), useBearer: true);
    }
}
