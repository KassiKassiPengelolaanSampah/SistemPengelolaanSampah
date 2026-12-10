<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WasteTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'nama_jenis' => $this->name, 'kategori' => $this->category,
            'bernilai_jual' => $this->bernilai_jual, 'satuan' => $this->satuan, 'aktif' => $this->is_active,
        ];
    }
}
