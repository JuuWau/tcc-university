<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentAppointmentsResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $data = ['meta' => []];

        foreach ($this->resource as $section => $page) {
            $data[$section] = StudentAppointmentResource::collection($page->getCollection())->resolve($request);
            $data['meta'][$section] = [
                'current_page' => $page->currentPage(),
                'from' => $page->firstItem(),
                'last_page' => $page->lastPage(),
                'to' => $page->lastItem(),
                'total' => $page->total(),
            ];
        }

        return $data;
    }
}
