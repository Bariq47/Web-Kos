<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            // Internal storage filenames are never exposed; clients get a URL.
            'photo_url' => $this->encrypted_photoname
                ? asset('storage/files/DocumentPhotoKost/'.$this->encrypted_photoname)
                : null,
            'rooms' => RoomResource::collection($this->whenLoaded('rooms')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
