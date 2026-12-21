    <section class="intro">
        <div class="brand"><x-logo /> Campus Equipment</div>
        {{-- Peralatan bergerak keluar dan kembali ke stor. --}}
        <svg class="orbit" viewBox="0 0 360 360" fill="none" aria-hidden="true">
            <circle cx="180" cy="180" r="128" stroke="#34507f" stroke-width="2" stroke-dasharray="3 9" stroke-linecap="round"/>
            <g class="orbit-items">
                @foreach ([['projector', 180, 52], ['camera', 308, 180], ['laptop', 180, 308], ['speaker', 52, 180]] as [$icon, $x, $y])
                    <g transform="translate({{ $x }} {{ $y }})"><g class="orbit-item"><circle r="34" fill="#1b3560" stroke="#3d5f99"/><x-icon :name="$icon" x="-17" y="-17" width="34" height="34" /></g></g>
                @endforeach
            </g>
            <g transform="translate(180 180)"><x-logo x="-50" y="-50" width="100" height="100" /></g>
        </svg>
        <div class="intro-title">
            <h1>Campus Equipment Borrowing System</h1>
            <p>Request equipment for classes, events and projects, and follow each request until the item is returned.</p>
        </div>
    </section>
