<section class="panel p-5">
  <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">READINGS & PREDICTIONS</p><h2 class="text-lg font-semibold mt-1">Recent event history</h2></div>
    <div class="flex flex-wrap items-end gap-2"><label class="muted text-sm">Type<select id="history-type" class="field mt-1"><option value="all">All</option><option value="readings">Readings</option><option value="predictions">Predictions</option></select></label><label class="muted text-sm">Sort<select id="history-sort" class="field mt-1"><option value="newest">Newest first</option><option value="oldest">Oldest first</option><option value="value_desc">Value high to low</option><option value="value_asc">Value low to high</option></select></label><button id="export-csv" class="button">Export CSV</button></div>
  </div>
  <div class="overflow-x-auto mt-5"><table class="data-table"><thead><tr><th>UTC time</th><th>Kind</th><th>Tag / label</th><th>Value / confidence</th><th>Quality / model</th></tr></thead><tbody id="history-rows"></tbody></table></div>
</section>
