<?php

namespace App\Services\Payments;

/**
 * $5 price steps. Har tier ka ek consumable product: "bca_130" = $130.
 * Course / consultation ki qeemat $5 ka multiple honi chahiye (admin form validate karta hai).
 */
class PriceTiers
{
    public static function step(): int
    {
        return max(1, (int) config('services.revenuecat.tier_step', 5));
    }

    public static function max(): int
    {
        return (int) config('services.revenuecat.tier_max', 1000);
    }

    public static function prefix(): string
    {
        return (string) config('services.revenuecat.tier_prefix', 'bca_');
    }

    /** Kya ye amount kisi product se khareeda ja sakta hai? */
    public static function isTier(float $amount): bool
    {
        $cents = (int) round($amount * 100);

        return $cents > 0 && $cents % (self::step() * 100) === 0 && $amount <= self::max();
    }

    /** Qeemat valid hai? (0 = free bhi valid) */
    public static function isValidPrice(float $amount): bool
    {
        return round($amount, 2) == 0 || self::isTier($amount);
    }

    public static function productId(float $amount): string
    {
        return self::prefix() . (int) round($amount);
    }

    public static function amountFromProduct(string $productId): ?int
    {
        $prefix = preg_quote(self::prefix(), '/');

        return preg_match("/^{$prefix}(\d+)$/", $productId, $m) ? (int) $m[1] : null;
    }

    /**
     * Wallet se kitna lag sakta hai: $5 ke multiples mein, aur kam az kam ek tier ($5)
     * hamesha in-app purchase se (Apple rule). Misal: price 150, wallet 23 → 20.
     */
    public static function walletUsable(float $price, float $walletBalance): int
    {
        $step = self::step();
        $maxFromWallet = (int) floor(($price - $step) / $step) * $step;

        return (int) max(0, min((int) floor($walletBalance / $step) * $step, $maxFromWallet));
    }

    /** Saare products ki list (mobile developer ko banane ke liye). */
    public static function allProductIds(): array
    {
        return array_map(fn ($a) => self::productId($a), range(self::step(), self::max(), self::step()));
    }
}
