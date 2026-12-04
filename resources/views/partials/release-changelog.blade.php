{{-- Changelog rilis: paragraf + daftar poin (lihat AppRelease::changelogBlocks). --}}
<div class="release-changelog small">
    @foreach ($release->changelogBlocks() as $block)
        @if ($block['type'] === 'list')
            <ul class="mb-2 ps-3">
                @foreach ($block['items'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        @else
            <p class="mb-1 fw-semibold">{{ $block['text'] }}</p>
        @endif
    @endforeach
</div>
