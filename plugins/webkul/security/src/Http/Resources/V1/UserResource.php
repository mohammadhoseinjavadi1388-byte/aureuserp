<?php

namespace Webkul\Security\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Webkul\Partner\Rules\ReachableRecord;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array. A user outside the current user's record scope,
     * such as a colleague assigned to the same task, shows only the id and name the panel shows.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (! ReachableRecord::reaches($this->resource)) {
            return [
                'id'   => $this->id,
                'name' => $this->name,
            ];
        }

        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,
            'avatar'     => $this->avatar,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
