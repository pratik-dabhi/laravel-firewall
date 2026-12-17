@props(['paginator'])
@if ($paginator->total() > 0)
    <div class="fw-pager">
        <span>{{ __('firewall::dashboard.pagination.summary', ['from' => number_format($paginator->firstItem()), 'to' => number_format($paginator->lastItem()), 'total' => number_format($paginator->total())]) }}</span>
        <nav class="fw-pager-links" aria-label="{{ __('firewall::dashboard.pagination.navigation') }}">
            @if ($paginator->onFirstPage())
                <span class="fw-btn fw-btn-sm" aria-disabled="true"><x-firewall::icon name="chevron-left"/>{{ __('firewall::dashboard.pagination.previous') }}</span>
            @else
                <a class="fw-btn fw-btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-firewall::icon name="chevron-left"/>{{ __('firewall::dashboard.pagination.previous') }}</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="fw-btn fw-btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('firewall::dashboard.pagination.next') }}<x-firewall::icon name="chevron-right"/></a>
            @else
                <span class="fw-btn fw-btn-sm" aria-disabled="true">{{ __('firewall::dashboard.pagination.next') }}<x-firewall::icon name="chevron-right"/></span>
            @endif
        </nav>
    </div>
@endif
