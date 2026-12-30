<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GenreResource extends JsonResource
{
    /**
     * 公開 API の応答に入れるジャンルの番号と名前を返す。
     *
     * @param  Request  $request  公開 API に送られたリクエスト
     * @return array<string, mixed> 項目の名前と値の組
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
