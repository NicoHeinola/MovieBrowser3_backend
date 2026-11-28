<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tag names for the sites that the old entry links point to. Other sites get their name from the address, such as
     * "Anilist" for anilist.co.
     */
    private const SITE_TAG_NAMES = [
        'myanimelist.net' => 'MyAnimeList',
        'tvmaze.com' => 'TVmaze',
    ];

    /**
     * Each entry's single link becomes its first link in show_entry_links. A link always has a tag, so each link gets
     * the tag of its site, which this creates once per site.
     */
    public function up(): void
    {
        $now = now();
        $tagIdsByName = [];

        DB::table('show_entries')->whereNotNull('url')->orderBy('id')->each(function (object $entry) use ($now, &$tagIdsByName): void {
            $linkId = DB::table('show_entry_links')->insertGetId([
                'show_entry_id' => $entry->id,
                'url' => $entry->url,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $tagName = $this->getSiteTagName($entry->url);
            $tagIdsByName[$tagName] ??= DB::table('tags')->insertGetId([
                'type' => 'show_entry_link',
                'name' => $tagName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('taggables')->insert([
                'tag_id' => $tagIdsByName[$tagName],
                'taggable_type' => 'show_entry_link',
                'taggable_id' => $linkId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        Schema::table('show_entries', function (Blueprint $table): void {
            $table->dropColumn('url');
        });
    }

    /**
     * Each entry gets its first link back as its single link. The other links stay in show_entry_links until that
     * table is dropped. The link tags go, with their `taggables` rows, as the links lose them.
     */
    public function down(): void
    {
        Schema::table('show_entries', function (Blueprint $table): void {
            $table->string('url', 2048)->nullable()->after('name')
                ->comment('An outside page about this entry, such as its MyAnimeList page');
        });

        DB::table('show_entry_links')->orderBy('show_entry_id')->orderBy('sort_order')->orderBy('id')
            ->each(function (object $link): void {
                DB::table('show_entries')->where('id', $link->show_entry_id)->whereNull('url')
                    ->update(['url' => $link->url]);
            });

        DB::table('tags')->where('type', 'show_entry_link')->delete();
    }

    /**
     * Names the tag of a link's site.
     */
    private function getSiteTagName(string $url): string
    {
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
        $labels = explode('.', $host);
        $siteLabel = $labels[max(0, count($labels) - 2)];

        return self::SITE_TAG_NAMES[$host] ?? ucfirst($siteLabel);
    }
};
