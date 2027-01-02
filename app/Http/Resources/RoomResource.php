<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kost_id' => $this->kost_id,
            'room_name' => $this->room_name,
            // Contract: money is a decimal string ("750000.00") on every driver.
            'price' => number_format((float) $this->price, 2, '.', ''),
            'availability' => (bool) $this->availability,
            'description' => $this->description,
            'price_per_day' => $this->price_per_day === null ? null : number_format((float) $this->price_per_day, 2, '.', ''),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
