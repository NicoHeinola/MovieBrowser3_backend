<?php

namespace App\Models\Download;

use App\Enums\DownloadErrorCode;
use App\Enums\DownloadStatus;
use App\Models\Download\Query\HasDownloadQuery;
use App\Models\Download\Relations\HasDownloadRelations;
use Database\Factories\DownloadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A torrent handed to qBittorrent. qBittorrent holds its progress; this row holds where its files go.
 *
 * @property-read int|null $picked_file_count Loaded with `getPickCounts()`
 * @property-read int|null $imported_file_count Loaded with `getPickCounts()`
 * @property-read int|null $waiting_episode_count Loaded with `getPickCounts()`
 */
#[Fillable(['hash', 'name', 'magnet_url', 'show_id', 'status', 'error_code', 'client_removed_at'])]
class Download extends Model
{
    use HasDownloadQuery;
    use HasDownloadRelations;

    /** @use HasFactory<DownloadFactory> */
    use HasFactory;

    protected $casts = [
        'status' => DownloadStatus::class,
        'error_code' => DownloadErrorCode::class,
        'client_removed_at' => 'immutable_datetime',
    ];

    protected static function newFactory(): DownloadFactory
    {
        return DownloadFactory::new();
    }
}
