<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests;

    /**
     * One page of an outside site's list, for a site that says only whether another page follows, not how many there
     * are. The links keep the request's filters and sort. The page goes in as `page[number]`, so the rest of `page`
     * stays out.
     *
     * @template TItem
     *
     * @param  list<TItem>  $items
     * @return Paginator<int, TItem>
     */
    protected function paginateUncounted(Request $request, array $items, int $perPage, int $page, bool $hasMore): Paginator
    {
        $paginator = new Paginator($items, $perPage, $page, ['path' => $request->url(), 'pageName' => 'page[number]']);

        return $paginator->hasMorePagesWhen($hasMore)->appends($request->except('page'));
    }
}
