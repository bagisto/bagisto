<?php

namespace Webkul\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {

        return [
            'id' => $this->id,
            'name' => $this->name,
            'title' => $this->title,
            'comment' => $this->comment,
            'rating' => $this->rating,
            'images' => $this->images,
            'profile' => $this->customer?->image_url,
            'created_at' => $this->created_at->format('M d, Y'),
        ];
    }
}
