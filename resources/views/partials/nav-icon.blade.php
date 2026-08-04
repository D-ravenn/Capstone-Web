@switch($icon)
    @case('dashboard')
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
        @break
    @case('house')
        <svg viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5V21a1 1 0 01-1 1h-5v-7H9v7H4a1 1 0 01-1-1v-10.5z"/></svg>
        @break
    @case('batch')
        <svg viewBox="0 0 24 24"><circle cx="8" cy="8" r="2"/><circle cx="16" cy="10" r="2"/><path d="M4 20c1.5-3 4-4.5 8-4.5s6.5 1.5 8 4.5"/></svg>
        @break
    @case('feed')
        <svg viewBox="0 0 24 24"><path d="M4 8h16v10a2 2 0 01-2 2H6a2 2 0 01-2-2V8z"/><path d="M8 8V6a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
        @break
    @case('medicine')
        <svg viewBox="0 0 24 24"><path d="M9 3h6v4H9z"/><path d="M8 7h8v12a2 2 0 01-2 2h-4a2 2 0 01-2-2V7z"/><path d="M11 11h2M12 10v4"/></svg>
        @break
    @case('mortality')
        <svg viewBox="0 0 24 24"><path d="M12 9v4m0 4h.01"/><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        @break
    @case('environment')
        <svg viewBox="0 0 24 24"><path d="M12 2a7 7 0 00-4 12.7V18h8v-3.3A7 7 0 0012 2z"/><path d="M9 20h6"/></svg>
        @break
    @case('health')
        <svg viewBox="0 0 24 24"><path d="M12 21s-7-4.5-9-9a5 5 0 019-4 5 5 0 019 4c-2 4.5-9 9-9 9z"/></svg>
        @break
    @case('visitor')
        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"/><path d="M5 20c1.5-3 4-4.5 7-4.5s5.5 1.5 7 4.5"/></svg>
        @break
    @case('qr')
        <svg viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2zM18 14h2v6h-6v-2h4zM14 18h2v2h-2z"/></svg>
        @break
    @case('finance')
        <svg viewBox="0 0 24 24"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        @break
    @case('inventory')
        <svg viewBox="0 0 24 24"><path d="M4 7h16v12H4z"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
        @break
    @case('report')
        <svg viewBox="0 0 24 24"><path d="M6 4h9l3 3v13H6z"/><path d="M9 13h6M9 17h6M9 9h3"/></svg>
        @break
    @case('bell')
        <svg viewBox="0 0 24 24"><path d="M15 17H9l-1-2H6a4 4 0 018 0h-2l-1 2z"/><path d="M10 19a2 2 0 004 0"/></svg>
        @break
    @case('analytics')
        <svg viewBox="0 0 24 24"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/></svg>
        @break
    @case('users')
        <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20c1.5-2.5 3.5-4 6-4"/><circle cx="17" cy="9" r="2"/><path d="M14 20c.8-2 2.2-3.5 4-3.5"/></svg>
        @break
    @case('settings')
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M2 12h2M20 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/></svg>
        @break
    @default
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="2"/></svg>
@endswitch
