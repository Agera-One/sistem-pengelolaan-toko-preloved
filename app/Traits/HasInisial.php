<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait HasInisial
{
    protected function inisial(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $nama = trim($this->nama ?? $this->name ?? '?');

                return str_word_count($nama) === 1
                    ? Str::upper(Str::substr($nama, 0, 2))
                    : Str::of($nama)
                        ->explode(' ')
                        ->filter()
                        ->take(2)
                        ->map(fn (string $kata) => Str::upper(Str::substr($kata, 0, 1)))
                        ->implode('');
            },
        );
    }
}
