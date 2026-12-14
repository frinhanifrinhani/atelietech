<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('status');

        return [
            'id' => $this->id,
            'company_name' => $this->company_name,
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'phone' => $this->phone,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'street' => $this->street,
            'city' => $this->city,
            'state' => $this->state,
            'email' => $this->email,
            'business_area' => $this->business_area,
            'initial_project_summary' => $this->initial_project_summary,
            'registered_at' => $this->registered_at,
            'status' => new StatusResource($this->whenLoaded('status')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
