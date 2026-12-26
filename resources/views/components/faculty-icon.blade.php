@props(['faculty'])

@php
    $path = match (\Illuminate\Support\Str::slug($faculty)) {
        'business-administration' => 'M9 7V5h6v2 M3 8h18v12H3z M3 13h18 M10 13v2h4v-2',
        'finance-and-banking' => 'M3 9l9-5 9 5 M4 10h16 M6 10v7m4-7v7m4-7v7m4-7v7 M4 18h16 M3 21h18',
        'economics' => 'M4 4v16h16 M7 15l4-5 3 2 6-6 M16 6h4v4',
        'law' => 'M12 4v15 M8 20h8 M5 7h14 M5 7l-3 6h6z M19 7l-3 6h6z',
        'education-arts-and-humanities' => 'M2 9l10-5 10 5-10 5z M6 11v5c4 3 8 3 12 0v-5 M22 9v6',
        'tourism-and-hospitality' => 'M9 6V4h6v2m-7 1v13m8-13v13 M6 7h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z M8 20v2m8-2v2',
        'information-technology-and-science' => 'M3 5h18v12H3z M8 21h8 M12 17v4 M10 8l-3 3 3 3m4-6 3 3-3 3',
        'digital-technology-and-telecommunication' => 'M12 12v8m-4 1h8 M8.5 9a5 5 0 0 1 7 0 M5.5 6a9 9 0 0 1 13 0 M10.5 11a2 2 0 0 1 3 0',
        'engineering' => 'M4 16v-2a8 8 0 0 1 16 0v2 M9 7v5m6-5v5 M3 16h18v4H3z',
        'architecture' => 'M3 21h18 M5 21V4h10v17 M15 11h4v10 M8 8h4 M8 12h4 M8 16h4',
        'international-relations' => 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z M3 12h18 M12 3a14 14 0 0 1 0 18 14 14 0 0 1 0-18z',
        'civil-aviation' => 'M12 3c1 0 2 1 2 2v4l7 4v2l-7-2v4l3 2v2l-5-1-5 1v-2l3-2v-4l-7 2v-2l7-4V5c0-1 1-2 2-2z',
        'chinese-language' => 'M4 7h16v10H4z M12 3v18',
        default => 'M12 6a8 8 0 0 0-8-2v14a8 8 0 0 1 8 2 8 8 0 0 1 8-2V4a8 8 0 0 0-8 2z M12 6v14',
    };
@endphp

<span class="faculty-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor"
         stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round" focusable="false">
        <path d="{{ $path }}" />
    </svg>
</span>
