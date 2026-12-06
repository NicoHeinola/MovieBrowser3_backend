<?php

namespace App\Http\Resources\PirateBay;

use App\Dtos\PirateBay\PirateBayTorrentData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PirateBayTorrentData */
class PirateBayTorrentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'size_bytes' => $this->sizeBytes,
            'uploaded_at' => $this->uploadedAt->toJSON(),
            'seeders' => $this->seeders,
            'leechers' => $this->leechers,
            'file_count' => $this->fileCount,
            'uploader' => $this->uploader,
            'uploader_status' => $this->uploaderStatus?->value,
            'kind' => $this->kind->value,
            'imdb_id' => $this->imdbId,
            'magnet_url' => $this->magnetUrl,
            // The site has no `.torrent` files, and no show page the app can read yet
            'torrent_url' => null,
            'view_url' => $this->viewUrl,
            'media_url' => null,
        ];
    }
}
