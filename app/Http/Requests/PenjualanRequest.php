<?php

namespace App\Http\Requests;

use App\Enums\PakaianStatus;
use App\Models\Pakaian;
use App\Models\Penjualan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class PenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ongkir' => $this->input('ongkir') === '' || $this->input('ongkir') === null
                ? 0
                : $this->input('ongkir'),
        ]);
    }

    public function rules(): array
    {
        $pakaianPenjualanIni = $this->pakaianPenjualanIni();

        return [
            'tanggal' => 'required|date',
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'ongkir' => 'required|integer|min:0|max:999999999',
            'items' => 'required|array|min:1',
            'items.*.pakaian_id' => [
                'bail',
                'required',
                'integer',
                'distinct',
                'exists:pakaian,id',
                function (string $attribute, mixed $value, Closure $fail) use ($pakaianPenjualanIni) {
                    $tersedia = Pakaian::query()
                        ->whereKey($value)
                        ->where(function ($query) use ($pakaianPenjualanIni) {
                            $query->where('status', PakaianStatus::TERSEDIA->value);

                            if ($pakaianPenjualanIni !== []) {
                                $query->orWhereIn('id', $pakaianPenjualanIni);
                            }
                        })
                        ->exists();

                    if (! $tersedia) {
                        $fail('Pakaian yang dipilih sudah terjual atau tidak tersedia.');
                    }
                },
            ],
            'items.*.harga_jual' => 'required|integer|min:1|max:999999999',
        ];
    }

    protected function pakaianPenjualanIni(): array
    {
        $penjualan = $this->route('penjualan');

        if (! $penjualan instanceof Penjualan) {
            return [];
        }

        return $penjualan->detailPenjualan()
            ->pluck('pakaian_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal penjualan wajib diisi.',
            'pelanggan_id.required' => 'Pelanggan wajib dipilih.',
            'ongkir.max' => 'Ongkir maksimal Rp999.999.999.',
            'items.required' => 'Tambahkan minimal satu pakaian.',
            'items.min' => 'Tambahkan minimal satu pakaian.',
            'items.*.pakaian_id.required' => 'Pilih pakaian pada setiap baris.',
            'items.*.pakaian_id.distinct' => 'Ada pakaian yang dipilih lebih dari satu kali.',
            'items.*.pakaian_id.exists' => 'Pakaian yang dipilih tidak ditemukan.',
            'items.*.harga_jual.required' => 'Harga jual wajib diisi.',
            'items.*.harga_jual.min' => 'Harga jual harus lebih dari 0.',
            'items.*.harga_jual.max' => 'Harga jual maksimal Rp999.999.999.',
        ];
    }
}
