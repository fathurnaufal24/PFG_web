<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseSetting extends Model
{
    public $timestamps = false;

    protected $fillable = ['trial_sessions', 'private_price', 'regular_price', 'bank', 'account_name', 'account_number'];

    public static function current(): self
    {
        return self::findOrFail(1);
    }

    public function priceFor(string $type): ?int
    {
        return match ($type) {
            'private' => $this->private_price,
            'regular' => $this->regular_price,
            default => null,
        };
    }

    public function destination(): ?array
    {
        return $this->bank && $this->account_number && $this->account_name
            ? $this->only(['bank', 'account_number', 'account_name'])
            : null;
    }
}
