<?php

namespace App\Enums;

enum KategoriPakaian: string
{
    case ATASAN = 'atasan';
    case BAWAHAN = 'bawahan';
    case TERUSAN = 'terusan';
    case LUARAN = 'luaran';

    public function label(): string
    {
        return match ($this) {
            self::ATASAN => __('enums.kategori_pakaian.atasan'),
            self::BAWAHAN => __('enums.kategori_pakaian.bawahan'),
            self::TERUSAN => __('enums.kategori_pakaian.terusan'),
            self::LUARAN => __('enums.kategori_pakaian.luaran'),
        };
    }
}
