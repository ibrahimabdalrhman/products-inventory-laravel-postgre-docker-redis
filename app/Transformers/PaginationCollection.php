<?php

namespace App\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PaginationCollection extends ResourceCollection
{
    
   public function toArray(Request $request): array
    {
        $paginator = $this->resource;

        return [
            'per_page'       => $paginator->perPage(),
            'next_cursor'    => $paginator->nextCursor()?->encode(),
            'prev_cursor'    => $paginator->previousCursor()?->encode(),
            'next_page_url'  => $paginator->nextPageUrl(),
            'prev_page_url'  => $paginator->previousPageUrl(),
            'path'           => $paginator->path(),
        ];
    }
    
}
