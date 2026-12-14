<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'itemId' => $this->menu_item_id,
            'name' => $this->whenLoaded('menuItem', fn() => $this->menuItem->name),
            'quantity' => $this->quantity,
            'unitPrice' => $this->unit_price,
            'specialInstructions' => $this->special_instructions,
        ];
    }
}
