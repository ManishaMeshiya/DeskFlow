<?php

namespace App\Http\Resources\V1;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ticket */
class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isStaff = $request->user()?->isStaff() ?? false;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'subject' => $this->subject,
            'body' => $this->whenHas('body'),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'created_at' => $this->created_at->toIso8601String(),
            'customer' => new UserResource($this->whenLoaded('customer')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'replies_count' => $this->whenCounted('replies'),

            // Internal fields: staff only
            'priority' => $this->when($isStaff, fn () => $this->priority?->value),
            'category' => $this->when($isStaff, fn () => $this->category),
            'assignee' => $this->when($isStaff, fn () => new UserResource($this->whenLoaded('assignee'))),
            'first_responded_at' => $this->when($isStaff, fn () => $this->first_responded_at?->toIso8601String()),
        ];
    }
}
