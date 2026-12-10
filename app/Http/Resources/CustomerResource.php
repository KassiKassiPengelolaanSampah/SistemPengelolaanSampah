<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'bank_sampah_id' => $this->bank_id, 'no_induk' => $this->no_induk,
            'nama' => $this->name, 'alamat' => $this->address, 'no_telepon' => $this->phone,
            'jumlah_anggota_kk' => $this->jumlah_anggota_kk,
        ];
    }
}
