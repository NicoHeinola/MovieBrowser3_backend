# How the Risky Flows Protect Themselves

This page lists what can go wrong halfway in each risky flow, and what prevents damage. Each guarantee names the class that holds it and the test that proves it. For install, settings and the host bridge setup, see [deploy/TECHNICAL.md](../deploy/TECHNICAL.md).

A change to one of these guarantees updates this page in the same commit.

## Show Save (Frontend)

The show editor saves a show with many requests, not in one transaction. This is on purpose: uploads can take minutes. When a request fails, the save stops, and the editor keeps the draft. Saving again finishes only what is left.

| If this fails halfway | What protects it | Held by |
| --- | --- | --- |
| A create succeeded, a later request failed | The created id is written onto the draft, so a retry updates it and does not create it twice. | `saveItems.ts`, `saveItems.test.ts` |
| A delete succeeded, a later request failed | The deleted item leaves the saved snapshot, so a retry does not delete it again. | `syncItems.ts`, `deleteRemovedItems.test.ts` |
| An upload succeeded, a later request failed | The draft swaps the picked file for the stored file's details. A retry does not upload it again. | `useShowDraftSave.ts`, "does not upload a file again when a save is retried after a later failure" |
| An episode moved, a later request failed | Its saved copy moves with it, so moving it back is still seen as a change. | "moves an episode back after a failed save, as the first save already moved it" |
| A delete removes a file that an episode still needs | Every upload runs before any delete, and entries are deleted last. A moved episode is updated, not deleted and created again. | "uploads every new episode before deleting any, …", "moves an episode to another entry instead of deleting it, …" |

## Download Picks and Imports

A pick ties one torrent file to one episode. qBittorrent downloads the picked files. Every minute, the sync queues an import for each finished pick. The import copies the file into the video base folder as the episode's video.

| If this fails halfway | What protects it | Held by |
| --- | --- | --- |
| Saving picks: qBittorrent fails | All checks (file exists, not picked elsewhere, episode in the show, disk space) run before any write. The rows change in a transaction, and qBittorrent is told last, inside it. A qBittorrent error rolls the rows back. Another download that loses a pick is told after the commit; a failure there only logs a warning. | `UpdateDownloadFilesAction`. No test makes qBittorrent fail mid-save yet. |
| qBittorrent is closed during a sync | The sync logs it and waits for the next minute. | `SyncDownloadsJob`, "a closed qBittorrent only waits for the next sync" |
| qBittorrent still checks the files | Nothing imports until the check is done. | `SyncUnfinishedDownloadsAction`, "nothing imports while qBittorrent checks the files" |
| The sync queues an import that already waits or runs | The import job is unique per pick for 6 hours. | `ImportDownloadPickJob` (`ShouldBeUnique`), "a big batch queues each file once, apart from everything else" |
| Two imports of one pick | The import skips a pick with `imported_at` set. It sets `imported_at` under a row lock, after it checks again that the pick still waits. | `ImportDownloadPickAction`, "a second job for an imported pick copies nothing" |
| The worker is killed during the copy | The copy goes to `<episode id>.importing`. The next import deletes that leftover and starts over. | "an import that was killed starts over" |
| The copy fails | The episode keeps its old video until the new one is complete. The download is marked failed with a code (`file_missing`, `not_enough_disk_space`, `import_failed`). Its other files still import. The sync does not try a failed download again; the admin does (`RetryDownloadAction`). | "a failed copy leaves the video the episode had", "one file that fails does not hold back the others", "a failed import can be tried again" |
| The episode is deleted, renamed or moved during the copy | The import reads the episode again in a transaction, with the episode locked before its pick. A deleted episode gets nothing, and the copy is deleted. | "an episode deleted during the copy leaves nothing behind", "an episode renamed or moved during the copy …" |
| A video base folder move starts during the copy | The import does not give the video to the episode. The next sync imports it into the new folder. | "a folder move that starts during a copy makes the import wait" |
| The video drive is not mounted | The import waits for the next sync. | "an unmounted video drive makes no video look gone" |

A completed download leaves qBittorrent, files and all, once qBittorrent stops seeding it (`RemoveSeededTorrentsAction`). The episodes have their own copies.

## File Copies

`CopyFileAction` copies every video: for imports and for folder moves. It tries three ways, in this order:

1. On one drive, a hard link: no time and no space. Nobody may change either name in place, because both are the same data.
2. Between Windows drives, the host bridge has robocopy copy it.
3. Otherwise, the backend copies it in 8 MB chunks.

| If this fails halfway | What protects it | Held by |
| --- | --- | --- |
| The copy stops in the middle | The copy is written as `<target>.part`. It gets its real name only when its size matches the original. A failure deletes the `.part` file. | "a failed copy leaves no half of it" |
| The worker is killed | The next copy to that target deletes the old `.part` file first. | "a copy that was killed halfway starts over" |
| A file is already at the target | The copy refuses to overwrite it. | "it never overwrites or deletes a file already at the target" |
| The host bridge stops during a copy | The backend copies the file itself, then deletes the bridge's half copy. | "a bridge that can not copy leaves the copy to the app, and its half copy goes" |
| The disk is full | The free space is checked before a real copy. A link needs none. | `EnsureDiskSpaceAction` |

## Video Base Folder Move

A move takes every video to a new video base folder. The setting changes only at the end. Code: `app/Actions/VideoBaseFolderMove/`.

- **Start** refuses while a check runs, and while another move runs. A unique index on `running` decides two clicks at once.
- **Continue**: `MoveVideoBaseFolderJob` moves one episode's video per job, then queues the next. VLC tracking shares the worker and runs in between.
- **Finish** changes the setting and ends the move in one transaction.
- **Revert**: any failure turns the move around and moves every file back. The setting stays. The move ends as `video_base_folder_move_failed`.

| If this fails halfway | What protects it | Held by |
| --- | --- | --- |
| A file fails, for example a player has it open | The move reverts. The error names the file. | "a failed folder move moves the moved files back and keeps the setting" |
| The worker is killed mid-file | The job comes back after `retry_after`, fails on the attempt limit, and the move reverts. A `.part` file left behind is deleted on the way back. | `MoveVideoBaseFolderJob::failed()`, "moving back removes the part file a killed copy left …" |
| The copy finished, but the original was not deleted | A rerun sees a copy of the same size at the target and only deletes the original. A different file at the target is never overwritten. | `MoveEpisodeVideoToTargetFolderAction`, "a copy that finished before its original was deleted only deletes the original" |
| The move back fails too | The move ends as `video_base_folder_move_revert_failed`. Files may be in both folders, and the setting names the old one. Fix by hand. | "a failed move back ends the folder move as revert failed" |
| A failure is reported after the move finished | It changes nothing. | `RevertVideoBaseFolderMoveAction`, "a failure reported after the folder move finished changes nothing" |
| A user request touches videos during the move | It is turned away (middleware `video-files-idle`). Imports wait, and the scheduled check skips. | `EnsureNoVideoBaseFolderMoveRunning`, "requests that touch video files are turned away while a folder move runs" |
| The target is the same folder by another name | The move finishes without moving or deleting anything. | "another spelling of the current folder moves and deletes nothing" |

## Queues and Workers

Production runs one `queue` worker and one `imports` worker (`deploy/compose.yml`). `composer dev` runs the same two.

- **`queue`**: the download sync, VLC tracking, folder moves, checks and backups.
- **`imports`**: only imports. Copies take minutes, and VLC tracking must not wait for them.
- **No timeout**: long jobs set `$timeout = 0`.
- **`retry_after` 90 seconds** (`config/queue.php`): the database queue gives a job that still runs after 90 seconds to the next free worker.
- **`--tries=1`**: a job that comes back counts as failed.

So a second worker on the same queue breaks things. It takes a job that still runs after 90 seconds and fails it while the first worker still runs it. A folder move would then revert during a copy. Two imports could copy the same file.

A killed worker is safe with one worker per queue. Its job comes back and fails. A folder move job then reverts the move in `failed()`. A killed import has no such handler: its download stays `importing`, so the next sync queues the pick again.

## Scheduler

`schedule:work` only queues jobs; the `queue` worker runs them (`routes/console.php`).

- **Every minute**: `SyncDownloadsJob`. With no unfinished downloads it does nothing.
- **Hourly**: `CreateScheduledBackupJob`. It dumps only when the newest dump is older than `BACKUP_INTERVAL_HOURS` (24), so a PC that is off at night still gets a backup. A dump is written as `.partial` and renamed when complete.
- **Daily**: the check of video files (`StartVideoFileCheckAction`). It skips while a folder move runs. A unique index decides two starts at once. A check without progress for 5 minutes counts as dead, so a killed worker does not block the next one (`check_stale_after_seconds`).

## VLC Playback

Playing an episode starts a new VLC window with the rest of its entry as the playlist (`OpenVlcPlaylistAction`).

- **Port**: free, from 40000 to 49151, below Windows' dynamic range. Linux's ephemeral range is skipped, because with WSL mirrored networking those ports belong to Linux. Test: "the port skips Linux' …", "the ephemeral range is read from Linux".
- **Password**: each window gets a random 32-character web interface password. The web interface listens on 127.0.0.1 only. Test: `VlcServiceTest`, "it returns null when VLC rejects the password".
- **Launch fails**: VLC starts before the transaction, so a failed launch saves no progress. The app waits up to 10 seconds for VLC to answer. Test: "it fails when VLC never starts answering".
- **Tracking**: `TrackVlcPlaybackJob` asks VLC every 5 seconds what it plays (`VLC_TRACK_INTERVAL_SECONDS`). It queues the next check before it saves, so one failed save does not end tracking. A closed VLC ends it. Tests: "a failed progress save keeps the tracking going", "tracking stops once VLC is closed".

## Host Bridge

`deploy/host_bridge.py` runs outside the containers. It does the things a container cannot do: start VLC, convert paths to Windows form, and copy between Windows drives.

- **Access**: it listens on 127.0.0.1 only, and needs the bearer token from `.env`. A bad token gets 403.
- **Start**: it starts only a binary named `vlc` or `vlc.exe`, and nothing else.
- **Folders**: it copies only inside the media folders (`MOVIEBROWSER3_MEDIA_DIRS`, read again for every copy). Paths are resolved first, so a symlink cannot lead out. The target must not exist.
- **Half copies**: robocopy writes into `<target>.copying/`. A second request while that copy runs fails, and the backend copies the file itself.
- **Bridge down**: playback answers 503, and copies fall back to the backend. Tests: "it fails when the bridge is not running", "a bridge that can not copy leaves the copy to the app, …".

The bridge itself has no tests yet.
