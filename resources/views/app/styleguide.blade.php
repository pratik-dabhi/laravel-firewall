@extends('firewall::app.layout', ['active' => null])

@section('title', 'Styleguide')
@section('heading', 'Styleguide')

@section('content')
    <div class="fw-page-head">
        <div>
            <h1>Components</h1>
            <p>Every dashboard component in the current theme. Use the toggle in the top bar to switch between light and dark.</p>
        </div>
    </div>

    <section class="fw-card" aria-labelledby="sg-stats">
        <div class="fw-card-head"><h2 id="sg-stats">Stat cards</h2></div>
        <div class="fw-card-body fw-grid fw-grid-stats">
            <x-firewall::stat-card label="Blocks today" value="128" href="#"><x-firewall::badge tone="danger" icon="alert">+12%</x-firewall::badge> vs yesterday</x-firewall::stat-card>
            <x-firewall::stat-card label="Active rules" value="14"><x-firewall::badge tone="warning">2 expiring</x-firewall::badge></x-firewall::stat-card>
            <x-firewall::stat-card label="Top reason" value="bot_detected">46 blocks</x-firewall::stat-card>
        </div>
    </section>

    <section class="fw-card" aria-labelledby="sg-buttons">
        <div class="fw-card-head"><h2 id="sg-buttons">Buttons and badges</h2></div>
        <div class="fw-card-body fw-stack">
            <div class="fw-row">
                <x-firewall::button variant="primary" icon="plus">Add rule</x-firewall::button>
                <x-firewall::button>Secondary</x-firewall::button>
                <x-firewall::button variant="danger" icon="trash">Delete</x-firewall::button>
                <x-firewall::button variant="ghost">Ghost</x-firewall::button>
                <x-firewall::button size="sm">Small</x-firewall::button>
                <x-firewall::button disabled>Disabled</x-firewall::button>
                <x-firewall::icon-button icon="edit" label="Edit"/>
                <x-firewall::copy-button text="203.0.113.7" label="Copy IP"/>
            </div>
            <div class="fw-row">
                <x-firewall::badge>neutral</x-firewall::badge>
                <x-firewall::badge tone="accent">accent</x-firewall::badge>
                <x-firewall::badge tone="danger" icon="ban">blocked</x-firewall::badge>
                <x-firewall::badge tone="warning" icon="alert">warning</x-firewall::badge>
                <x-firewall::badge tone="success" icon="check">active</x-firewall::badge>
                <x-firewall::badge tone="info" icon="info">info</x-firewall::badge>
            </div>
        </div>
    </section>

    <section class="fw-card" aria-labelledby="sg-forms">
        <div class="fw-card-head"><h2 id="sg-forms">Form controls</h2></div>
        <div class="fw-card-body fw-grid fw-grid-2">
            <x-firewall::field label="IP or range" name="sg_ip" hint="IPv4, IPv6 or CIDR, for example 10.0.0.0/8.">
                <x-firewall::input name="sg_ip" placeholder="203.0.113.7"/>
            </x-firewall::field>
            <x-firewall::field label="Type" name="sg_type">
                <x-firewall::select name="sg_type"><option>Blacklist</option><option>Whitelist</option><option>CIDR</option></x-firewall::select>
            </x-firewall::field>
            <x-firewall::field label="With an error" name="sg_bad" error="Enter a valid IPv4 or IPv6 address.">
                <x-firewall::input name="sg_bad" value="garbage" aria-invalid="true" aria-describedby="sg_bad-error"/>
            </x-firewall::field>
        </div>
    </section>

    <section class="fw-card" aria-labelledby="sg-table">
        <div class="fw-card-head"><h2 id="sg-table">Table, tabs and filters</h2></div>
        <x-firewall::tabs label="Rule types" :items="[['label' => 'All', 'href' => '#', 'active' => true, 'count' => 14], ['label' => 'Blacklist', 'href' => '#', 'count' => 9], ['label' => 'Whitelist', 'href' => '#', 'count' => 2]]"/>
        <x-firewall::filter-bar action="#" :chips="[['label' => 'Reason: bot_detected', 'remove' => '#'], ['label' => 'IP: 203.0.113', 'remove' => '#']]">
            <x-firewall::field label="Search" name="sg_search"><x-firewall::input name="sg_search" type="search" placeholder="Search IP"/></x-firewall::field>
            <x-firewall::button type="submit" variant="primary" icon="search">Filter</x-firewall::button>
        </x-firewall::filter-bar>
        <x-firewall::table caption="Sample rules" :cards="true">
            <thead><tr><th scope="col">Type</th><th scope="col">IP / range</th><th scope="col">Status</th><th scope="col" class="fw-col-end">Actions</th></tr></thead>
            <tbody>
                <tr><td data-label="Type"><x-firewall::badge>blacklist</x-firewall::badge></td><td data-label="IP / range" class="fw-mono">203.0.113.7</td><td data-label="Status"><x-firewall::badge tone="success" icon="check">Active</x-firewall::badge></td><td class="fw-col-end"><x-firewall::icon-button icon="edit" label="Edit"/><x-firewall::icon-button icon="trash" label="Delete"/></td></tr>
                <tr><td data-label="Type"><x-firewall::badge tone="info">cidr</x-firewall::badge></td><td data-label="IP / range" class="fw-mono">2001:db8::/32</td><td data-label="Status"><x-firewall::badge tone="warning" icon="alert">Expires in 2 h</x-firewall::badge></td><td class="fw-col-end"><x-firewall::icon-button icon="edit" label="Edit"/><x-firewall::icon-button icon="trash" label="Delete"/></td></tr>
            </tbody>
        </x-firewall::table>
        <div class="fw-pager"><span>Showing 1 to 2 of 14</span><div class="fw-pager-links"><span class="fw-btn fw-btn-sm" aria-disabled="true">Previous</span><a class="fw-btn fw-btn-sm" href="#">Next</a></div></div>
    </section>

    <div class="fw-grid fw-grid-2">
        <section class="fw-card" aria-labelledby="sg-chart">
            <div class="fw-card-head"><h2 id="sg-chart">Bar chart</h2></div>
            <div class="fw-card-body">
                <x-firewall::bar-chart title="Blocks per hour" :series="collect(range(0, 23))->map(fn ($h) => ['label' => sprintf('%02d:00', $h), 'value' => ($h * 37 + 11) % 29])->all()"/>
            </div>
        </section>
        <section class="fw-card" aria-labelledby="sg-bars">
            <div class="fw-card-head"><h2 id="sg-bars">Horizontal bars</h2></div>
            <div class="fw-card-body">
                <x-firewall::bars :items="[['label' => 'bot_detected', 'value' => 46, 'href' => '#'], ['label' => 'rate_limit', 'value' => 31], ['label' => 'blacklist', 'value' => 12], ['label' => 'country_block', 'value' => 3]]"/>
            </div>
        </section>
    </div>

    <div class="fw-grid fw-grid-2">
        <section class="fw-card" aria-labelledby="sg-checks">
            <div class="fw-card-head"><h2 id="sg-checks">Setup checks</h2></div>
            <ul class="fw-checks fw-card-body">
                <x-firewall::health-check state="ok" title="Migrations are up to date"/>
                <x-firewall::health-check state="warning" title="Proxy headers are ignored" href="#">Requests carry X-Forwarded-For but every visitor appears as the proxy.</x-firewall::health-check>
                <x-firewall::health-check state="info" title="Log pruning is not scheduled">Add <code>firewall:prune</code> to your scheduler.</x-firewall::health-check>
            </ul>
        </section>
        <section class="fw-card" aria-labelledby="sg-code">
            <div class="fw-card-head"><h2 id="sg-code">Code, empty state, dialog</h2></div>
            <div class="fw-card-body fw-stack">
                <x-firewall::code>Route::middleware('firewall')->group(function () {
    Route::get('/', fn () => 'Protected');
});</x-firewall::code>
                <x-firewall::empty-state title="No rules yet" icon="sliders">Add a rule to block or allow an address.</x-firewall::empty-state>
                <div class="fw-row">
                    <x-firewall::button data-fw-open="sg-dialog">Open dialog</x-firewall::button>
                    <x-firewall::button data-fw-open="sg-drawer" variant="primary">Open drawer</x-firewall::button>
                </div>
            </div>
        </section>
    </div>

    <div class="fw-stack">
        <x-firewall::toast tone="success">Rule added successfully.</x-firewall::toast>
        <x-firewall::toast tone="danger">Enter a valid IPv4 or IPv6 address.</x-firewall::toast>
        <x-firewall::toast tone="warning">This rule would block your own address.</x-firewall::toast>
        <x-firewall::toast tone="info">3 rules expire within 24 hours.</x-firewall::toast>
    </div>
@endsection

@push('fw-dialogs')
    <x-firewall::dialog id="sg-dialog" title="Delete 3 rules?">
        <p>This removes the selected rules immediately. It can not be undone.</p>
        <x-slot:footer>
            <x-firewall::button data-fw-close>Cancel</x-firewall::button>
            <x-firewall::button variant="danger" data-fw-close>Delete</x-firewall::button>
        </x-slot:footer>
    </x-firewall::dialog>

    <x-firewall::drawer id="sg-drawer" title="Add rule">
        <div class="fw-stack">
            <x-firewall::field label="IP or range" name="dr_ip"><x-firewall::input name="dr_ip"/></x-firewall::field>
        </div>
        <x-slot:footer>
            <x-firewall::button data-fw-close>Cancel</x-firewall::button>
            <x-firewall::button variant="primary" data-fw-close>Save</x-firewall::button>
        </x-slot:footer>
    </x-firewall::drawer>
@endpush
