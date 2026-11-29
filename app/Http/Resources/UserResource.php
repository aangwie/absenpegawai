<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Data gaji sengaja tidak disertakan: aplikasi Android untuk pegawai
     * tidak boleh menampilkan gaji pokok, tarif lembur, maupun estimasi upah.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'employee_code' => $this->employee_code,
            'phone' => $this->phone,
            'position' => $this->position,
            'is_active' => (bool) $this->is_active,
            'joined_at' => $this->joined_at?->toDateString(),
        ];
    }
}
