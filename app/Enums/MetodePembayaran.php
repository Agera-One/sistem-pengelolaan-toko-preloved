<?php

namespace App\Enums;

enum MetodePembayaran: string
{
    case TUNAI = 'tunai';
    case EWALLET = 'ewallet';
    case BANK = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::TUNAI => __('enums.metode_pembayaran.tunai'),
            self::EWALLET => __('enums.metode_pembayaran.ewallet'),
            self::BANK => __('enums.metode_pembayaran.bank'),
        };
    }
}
