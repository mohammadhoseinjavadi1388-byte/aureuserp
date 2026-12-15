<?php

namespace Webkul\Support\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrencyResource extends JsonResource
{
    /**
     * Transform the resource into an array. The name (the ISO code) and full_name are the stored values,
     * stable for machines to filter, sort and match on; display_name is the currency's name in the
     * request's language, for example «ریال ایران» for IRR with Accept-Language: fa.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'symbol'         => $this->symbol,
            'iso_numeric'    => $this->iso_numeric,
            'decimal_places' => $this->decimal_places,
            'full_name'      => $this->full_name,
            'display_name'   => $this->display_name,
            'rounding'       => $this->rounding,
            'active'         => $this->active,
            'created_at'     => $this->created_at,
            'updated_at'     => $this->updated_at,
        ];
    }
}
