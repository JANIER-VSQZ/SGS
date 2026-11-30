@props(['title', 'description' => '', 'eyebrow' => 'Organigrama ASONOG'])
<div class="mb-7 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0 max-w-full">
        <p class="eyebrow text-green-ink">{{ $eyebrow }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight break-words text-foreground">{{ $title }}</h1>
        @if($description)<p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $description }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
