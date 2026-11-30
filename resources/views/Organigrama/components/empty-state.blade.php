@props(['icon' => 'info', 'title'])

<div {{ $attributes->class(['flex flex-col items-center px-5 py-10 text-center']) }}>
    <span class="mb-4 flex size-12 items-center justify-center rounded-xl bg-background text-muted-foreground"><x-organigrama::icon :name="$icon" class="size-6" /></span>
    <h3 class="text-sm font-semibold text-foreground">{{ $title }}</h3>
    <div class="mt-2 max-w-sm text-sm leading-relaxed text-muted-foreground">{{ $slot }}</div>
</div>
