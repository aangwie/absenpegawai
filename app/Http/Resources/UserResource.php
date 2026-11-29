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
            'salary_setting' => $this->salarySetting ? [
                'pay_mode' => $this->salarySetting->pay_mode,
                'mode_label' => $this->salarySetting->modeLabel(),
                'base_rate' => $this->salarySetting->baseRateAmount(),
                'base_rate_label' => $this->salarySetting->baseRateLabel(),
                'work_hours_per_day' => $this->salarySetting->work_hours_per_day,
                'overtime_rate' => (float) $this->salarySetting->overtime_rate,
                'overtime_threshold_hours' => (float) $this->salarySetting->overtime_threshold_hours,
            ] : null,
        ];
    }
}
