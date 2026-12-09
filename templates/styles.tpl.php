<!--
    WiePay design system for the PHP templates.

    Same look as the React reference: deep trust blue (primary) + energetic orange
    (accent), oklch semantic tokens, Inter for text and headings.

    Tailwind v4 browser build: it reads the <style type="text/tailwindcss"> block
    below, so @theme, @apply and @utility all work with no build step.
    Never hardcode colours in templates. Use the tokens: bg-primary, text-muted-foreground,
    bg-brand-orange, border-border, and so on.
-->
<meta name="theme-color" content="#ffffff">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

<script>
    // Apply a saved dark theme before first paint, so there is no flash.
    // Set it with: localStorage.setItem('theme', 'dark') (or remove the key for light).
    try {
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    } catch (e) {}
</script>

<style type="text/tailwindcss">
    @custom-variant dark (&:is(.dark *));

    @theme inline {
        --radius-sm: calc(var(--radius) - 4px);
        --radius-md: calc(var(--radius) - 2px);
        --radius-lg: var(--radius);
        --radius-xl: calc(var(--radius) + 4px);
        --radius-2xl: calc(var(--radius) + 8px);
        --radius-3xl: calc(var(--radius) + 12px);
        --font-sans: "Inter", ui-sans-serif, system-ui, sans-serif;
        --font-display: "Inter", ui-sans-serif, system-ui, sans-serif;
        --font-mono: "JetBrains Mono", ui-monospace, monospace;
        --color-background: var(--background);
        --color-foreground: var(--foreground);
        --color-card: var(--card);
        --color-card-foreground: var(--card-foreground);
        --color-popover: var(--popover);
        --color-popover-foreground: var(--popover-foreground);
        --color-primary: var(--primary);
        --color-primary-foreground: var(--primary-foreground);
        --color-primary-soft: var(--primary-soft);
        --color-secondary: var(--secondary);
        --color-secondary-foreground: var(--secondary-foreground);
        --color-brand-orange: var(--brand-orange);
        --color-brand-orange-foreground: var(--brand-orange-foreground);
        --color-brand-orange-soft: var(--brand-orange-soft);
        --color-muted: var(--muted);
        --color-muted-foreground: var(--muted-foreground);
        --color-accent: var(--accent);
        --color-accent-foreground: var(--accent-foreground);
        --color-destructive: var(--destructive);
        --color-destructive-foreground: var(--destructive-foreground);
        --color-success: var(--success);
        --color-success-foreground: var(--success-foreground);
        --color-success-soft: var(--success-soft);
        --color-warning: var(--warning);
        --color-warning-foreground: var(--warning-foreground);
        --color-warning-soft: var(--warning-soft);
        --color-info: var(--info);
        --color-info-foreground: var(--info-foreground);
        --color-info-soft: var(--info-soft);
        --color-surface: var(--surface);
        --color-brand-deep: var(--brand-deep);
        --color-brand-deep-foreground: var(--brand-deep-foreground);
        --color-border: var(--border);
        --color-input: var(--input);
        --color-ring: var(--ring);
        --color-chart-1: var(--chart-1);
        --color-chart-2: var(--chart-2);
        --color-chart-3: var(--chart-3);
        --color-chart-4: var(--chart-4);
        --color-chart-5: var(--chart-5);
        --shadow-card: 0 1px 1px oklch(0.3 0.09 257 / 0.03), 0 2px 4px oklch(0.3 0.09 257 / 0.03), 0 14px 32px -18px oklch(0.3 0.09 257 / 0.14);
        --shadow-pop: 0 1px 2px oklch(0.3 0.09 257 / 0.06), 0 24px 56px -16px oklch(0.3 0.09 257 / 0.28);
    }

    :root {
        --radius: 0.75rem;
        --brand-deep: oklch(0.22 0.05 260);
        --brand-deep-foreground: oklch(0.985 0.003 240);
        --background: oklch(0.985 0.003 240);
        --foreground: oklch(0.19 0.04 260);
        --surface: oklch(1 0 0);
        --card: oklch(1 0 0);
        --card-foreground: oklch(0.19 0.04 260);
        --popover: oklch(1 0 0);
        --popover-foreground: oklch(0.19 0.04 260);
        --primary: oklch(0.22 0.05 260);
        --primary-foreground: oklch(0.985 0.003 240);
        --primary-soft: oklch(0.955 0.012 250);
        --secondary: oklch(0.68 0.15 158);
        --secondary-foreground: oklch(0.19 0.04 260);
        --brand-orange: oklch(0.72 0.18 45);
        --brand-orange-foreground: oklch(0.19 0.04 260);
        --brand-orange-soft: oklch(0.96 0.04 60);
        --muted: oklch(0.96 0.005 240);
        --muted-foreground: oklch(0.5 0.02 260);
        --accent: oklch(0.95 0.008 250);
        --accent-foreground: oklch(0.22 0.05 260);
        --destructive: oklch(0.6 0.22 27);
        --destructive-foreground: oklch(1 0 0);
        --success: oklch(0.58 0.14 158);
        --success-foreground: oklch(1 0 0);
        --success-soft: oklch(0.96 0.04 158);
        --warning: oklch(0.78 0.15 75);
        --warning-foreground: oklch(0.24 0.05 70);
        --warning-soft: oklch(0.96 0.05 82);
        --info: oklch(0.58 0.12 245);
        --info-foreground: oklch(0.99 0.002 250);
        --info-soft: oklch(0.95 0.03 245);
        --border: oklch(0.19 0.04 260 / 0.08);
        --input: oklch(0.19 0.04 260 / 0.12);
        --ring: oklch(0.68 0.15 158 / 0.4);
        --chart-1: oklch(0.22 0.05 260);
        --chart-2: oklch(0.72 0.18 45);
        --chart-3: oklch(0.68 0.15 158);
        --chart-4: oklch(0.62 0.1 245);
        --chart-5: oklch(0.78 0.15 75);
    }

    .dark {
        --brand-deep: oklch(0.2 0.035 260);
        --brand-deep-foreground: oklch(0.98 0.003 240);
        --background: oklch(0.16 0.03 260);
        --foreground: oklch(0.98 0.003 240);
        --surface: oklch(0.21 0.04 260);
        --card: oklch(0.21 0.04 260);
        --card-foreground: oklch(0.98 0.003 240);
        --popover: oklch(0.21 0.04 260);
        --popover-foreground: oklch(0.98 0.003 240);
        --primary: oklch(0.98 0.003 240);
        --primary-foreground: oklch(0.19 0.04 260);
        --primary-soft: oklch(0.3 0.04 260);
        --secondary: oklch(0.72 0.15 158);
        --secondary-foreground: oklch(0.19 0.04 260);
        --brand-orange: oklch(0.74 0.17 48);
        --brand-orange-foreground: oklch(0.19 0.04 260);
        --brand-orange-soft: oklch(0.32 0.07 55);
        --muted: oklch(0.25 0.03 260);
        --muted-foreground: oklch(0.72 0.02 260);
        --accent: oklch(0.29 0.035 260);
        --accent-foreground: oklch(0.98 0.003 240);
        --destructive: oklch(0.65 0.22 27);
        --destructive-foreground: oklch(1 0 0);
        --success: oklch(0.72 0.15 158);
        --success-foreground: oklch(0.15 0.03 262);
        --success-soft: oklch(0.3 0.06 158);
        --warning: oklch(0.78 0.14 75);
        --warning-foreground: oklch(0.2 0.04 70);
        --warning-soft: oklch(0.32 0.06 82);
        --info: oklch(0.68 0.11 245);
        --info-foreground: oklch(0.15 0.03 262);
        --info-soft: oklch(0.3 0.05 245);
        --border: oklch(1 0 0 / 0.08);
        --input: oklch(1 0 0 / 0.14);
        --ring: oklch(0.72 0.15 158 / 0.4);
    }

    @keyframes wp-slide-up {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes wp-marquee {
        from { transform: translateX(0); }
        to { transform: translateX(-50%); }
    }

    @utility animate-reveal {
        animation: wp-slide-up 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    @utility animate-marquee {
        animation: wp-marquee 30s linear infinite;
    }

    @layer base {
        * { border-color: var(--color-border); }

        html {
            -webkit-text-size-adjust: 100%;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: var(--color-background);
            color: var(--color-foreground);
            font-family: var(--font-sans);
            font-feature-settings: "cv11", "ss03";
            font-optical-sizing: auto;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        /* Inter's optical-size axis switches to its tighter display cut as type grows;
           the tracking below finishes the job. Body copy keeps normal spacing. */
        h1, h2, h3 { font-family: var(--font-display); text-wrap: balance; }
        h1 { letter-spacing: -0.032em; }
        h2 { letter-spacing: -0.024em; }
        h3 { letter-spacing: -0.014em; }
        p { text-wrap: pretty; }

        input, select, textarea { min-width: 0; }

        :focus-visible {
            outline: 2px solid var(--color-secondary);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition-duration: .01ms !important;
                scroll-behavior: auto !important;
            }
        }
    }

    @utility amount {
        font-variant-numeric: tabular-nums;
        letter-spacing: 0;
    }

    @utility no-scrollbar {
        scrollbar-width: none;
        &::-webkit-scrollbar { display: none; }
    }

    @layer components {

        /* ---------- Surfaces ---------- */
        .card {
            @apply bg-card text-card-foreground rounded-2xl border shadow-card p-4 sm:p-6;
        }
        .card-flush {
            @apply bg-card text-card-foreground rounded-2xl border shadow-card overflow-hidden;
        }

        /* ---------- Text ---------- */
        .muted { @apply text-muted-foreground; }
        .price { @apply text-primary font-display font-bold amount; letter-spacing: -0.018em; }
        .was   { @apply text-muted-foreground text-sm line-through amount; }
        .stars { @apply text-warning text-[13px] tracking-wide; }

        .section-title {
            @apply font-display text-lg font-bold text-foreground sm:text-xl;
        }

        /* ---------- Forms ----------
           16px on phones stops iOS zooming into a focused field. */
        .field { @apply mb-4; }
        .label { @apply block text-sm font-semibold text-foreground mb-1.5; }
        .input {
            @apply block w-full min-h-11 px-3.5 py-2 rounded-xl bg-surface text-foreground
                   border border-input text-base sm:text-sm font-[inherit]
                   placeholder:text-muted-foreground transition-colors;
        }
        .input:focus {
            @apply outline-none border-secondary ring-4 ring-secondary/20;
        }
        .input[type=file] { @apply bg-muted py-2; }
        textarea.input { @apply min-h-24; }

        /* ---------- Buttons ---------- */
        .btn {
            @apply inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2 rounded-xl
                   bg-primary text-primary-foreground text-sm font-bold leading-snug text-center
                   cursor-pointer select-none border border-transparent
                   transition active:scale-[.98] hover:bg-primary/90 hover:no-underline
                   disabled:opacity-50 disabled:pointer-events-none;
        }
        .btn-accent { @apply bg-brand-orange text-brand-orange-foreground hover:bg-brand-orange/90; }
        .btn-ghost  { @apply bg-surface text-foreground border-input hover:bg-accent; }
        .btn-danger { @apply bg-destructive text-destructive-foreground hover:bg-destructive/90; }
        .btn-sm     { @apply min-h-9 px-3 py-1 text-xs rounded-lg; }
        .btn-block  { @apply flex w-full; }
        .btn-link {
            @apply p-0 bg-transparent border-0 text-primary font-semibold cursor-pointer
                   hover:underline;
            font: inherit;
            font-weight: 600;
        }

        /* ---------- Status pills ---------- */
        .pill {
            @apply inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                   bg-muted text-muted-foreground whitespace-nowrap;
        }
        .pill.paid, .pill.approved, .pill.visible, .pill.published, .pill.success,
        .pill.settled, .pill.delivered {
            @apply bg-success-soft text-success;
        }
        .pill.pending, .pill.due, .pill.unassigned, .pill.processing {
            @apply bg-warning-soft text-warning-foreground;
        }
        .pill.failed, .pill.rejected, .pill.blacklisted, .pill.flagged, .pill.unpublished,
        .pill.hidden, .pill.defaulted, .pill.cancelled, .pill.sale {
            @apply bg-destructive/10 text-destructive;
        }
        .pill.active, .pill.running, .pill.out_for_delivery {
            @apply bg-primary-soft text-primary;
        }

        /* ---------- Order timeline ---------- */
        .order-timeline-dot {
            @apply flex-none w-3 h-3 mt-1 rounded-full bg-muted border-2 border-input;
        }
        .order-timeline-dot.done { @apply bg-success border-success; }
        .order-timeline-dot.current {
            @apply bg-primary border-primary;
            box-shadow: 0 0 0 4px color-mix(in oklch, var(--primary) 18%, transparent);
        }

        /* ---------- Tables ----------
           Wrap a table in .table-wrap and it scrolls sideways on a phone
           instead of stretching the page. */
        .table-wrap { @apply overflow-x-auto no-scrollbar rounded-2xl border bg-card; }
        .table, .admin-table { @apply w-full text-sm; }
        .table th, .admin-table th {
            @apply px-4 py-3 text-left text-xs font-semibold text-muted-foreground
                   bg-muted/60 whitespace-nowrap;
        }
        .table td, .admin-table td {
            @apply px-4 py-3 text-sm text-foreground align-top border-t;
        }
        .table tbody tr, .admin-table tbody tr { transition: background-color .12s ease; }
        .table tbody tr:hover, .admin-table tbody tr:hover { @apply bg-primary-soft/60; }
        .table td.plain { @apply text-sm; }

        /* Responsive table: a normal table from md up; on a phone each row becomes a
           card. The first cell is the card's title, every other cell shows its
           data-label, and a cell with class "row-actions" sits at the bottom. */
        @media (max-width: 767px) {
            .rtable, .rtable tbody { display: block; }
            .rtable thead { display: none; }
            .rtable tbody tr { display: grid; grid-template-columns: 1fr 1fr; gap: .625rem 1rem;
                               padding: .875rem 1rem; border-top: 1px solid var(--border); }
            .rtable tbody tr:first-child { border-top: 0; }
            .rtable td { display: flex; flex-direction: column; align-items: flex-start; gap: .125rem;
                         padding: 0; border: 0; text-align: left; min-width: 0; }
            .rtable td:first-child, .rtable td.row-actions { grid-column: 1 / -1; }
            .rtable td[data-label]::before { content: attr(data-label); color: var(--muted-foreground);
                         font-size: .6875rem; font-weight: 500; }
            .rtable td.row-actions { flex-direction: row; justify-content: flex-end; padding-top: .125rem; }
            .rtable td.row-actions::before { content: none; }
            .rtable tbody tr:hover { background: transparent; }
        }

        /* ---------- Images ---------- */
        .thumb {
            @apply block w-full h-44 sm:h-48 object-cover rounded-xl bg-muted;
        }
        .thumb-sm { @apply h-24; }
        .noimage {
            @apply flex items-center justify-center w-full h-44 sm:h-48 rounded-xl
                   bg-muted text-muted-foreground text-[13px];
        }

        /* ---------- Flash messages ---------- */
        .flash {
            @apply px-4 py-3 mb-6 rounded-xl border border-transparent text-sm font-semibold;
        }
        .flash.success { @apply bg-success-soft text-success; }
        .flash.error   { @apply bg-destructive/10 text-destructive; }
        .flash.info    { @apply bg-info-soft text-info; }

        /* ---------- Chips and product cards ---------- */
        .chip {
            @apply inline-flex items-center gap-1.5 min-h-9 px-3.5 rounded-full border bg-surface
                   text-sm font-bold text-muted-foreground whitespace-nowrap
                   transition-colors hover:bg-accent hover:text-primary;
        }
        .chip.active { @apply bg-primary text-primary-foreground border-primary; }

        .product-card { @apply flex flex-col; }
        .product-media {
            @apply relative overflow-hidden rounded-2xl bg-muted;
            box-shadow: inset 0 0 0 1px color-mix(in oklch, var(--foreground) 6%, transparent);
        }
        .product-media .thumb, .product-media .noimage {
            @apply aspect-[4/5] h-auto rounded-none sm:aspect-square sm:h-auto;
        }
        .glass-chip {
            @apply inline-flex items-center rounded-full bg-surface/90 px-2.5 py-1 text-[11px] font-bold
                   leading-none text-foreground shadow-card backdrop-blur;
        }
        .card-cart-btn {
            @apply inline-flex size-10 cursor-pointer items-center justify-center rounded-full border-0
                   bg-surface/90 text-primary shadow-card backdrop-blur transition
                   hover:bg-primary hover:text-primary-foreground active:scale-95;
        }

        /* The payment plan, drawn: one segment per payment, the first (today) filled. */
        .split { @apply flex gap-1; }
        .split > i { @apply h-1 flex-1 rounded-full bg-foreground/10; }
        .split > i:first-child { @apply bg-secondary; }
        .split-lg > i { @apply h-1.5; }

        .skeleton {
            @apply rounded-xl bg-muted animate-pulse;
        }

        /* ---------- Pagination ---------- */
        .page-link {
            @apply inline-flex size-11 items-center justify-center rounded-xl border bg-surface
                   text-sm font-semibold text-primary transition-colors hover:bg-accent hover:no-underline;
        }
        .page-link.current {
            @apply bg-primary text-primary-foreground border-primary;
        }

        /* ---------- Quantity controls ---------- */
        .qty-btn {
            @apply inline-flex size-11 cursor-pointer items-center justify-center rounded-xl border-0
                   bg-transparent text-primary transition-colors hover:bg-accent
                   disabled:pointer-events-none disabled:opacity-40;
        }
        .qty-field {
            @apply min-h-11 w-12 border-0 bg-transparent p-0 text-center text-base font-bold
                   text-foreground amount focus:outline-none;
            -moz-appearance: textfield;
        }
        .qty-field::-webkit-outer-spin-button,
        .qty-field::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* ---------- Option cards (payment methods) ---------- */
        .option {
            @apply rounded-2xl border bg-surface transition-colors;
        }
        .option:has(.option-input:checked) {
            @apply border-primary bg-primary-soft ring-2 ring-primary/15;
        }
        .option:has(.option-input:focus-visible) {
            outline: 2px solid var(--color-secondary);
            outline-offset: 2px;
        }
        .option-card {
            @apply flex cursor-pointer items-center gap-3 p-4;
        }
        .option-icon {
            @apply flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft
                   text-lg text-primary transition-colors;
        }
        .option:has(.option-input:checked) .option-icon {
            @apply bg-primary text-primary-foreground;
        }
        .option-dot {
            @apply size-5 shrink-0 rounded-full border-2 border-input bg-surface transition-colors;
        }
        .option:has(.option-input:checked) .option-dot {
            @apply border-primary bg-primary;
            box-shadow: inset 0 0 0 3px var(--surface);
        }
        .option-fields {
            @apply hidden border-t px-4 pb-4 pt-4;
        }
        .option:has(.option-input:checked) .option-fields {
            @apply block;
        }

        /* ---------- Star rating ---------- */
        .rating-picker {
            @apply inline-flex flex-row-reverse;
        }
        .rating-star {
            @apply flex size-11 cursor-pointer items-center justify-center text-3xl
                   text-muted-foreground/30 transition-colors;
        }
        .rating-picker .rating-input:checked ~ .rating-star,
        .rating-picker .rating-star:hover,
        .rating-picker .rating-star:hover ~ .rating-star {
            @apply text-warning;
        }
        .rating-picker .rating-input:focus-visible + .rating-star {
            outline: 2px solid var(--color-secondary);
            outline-offset: 2px;
            border-radius: 0.75rem;
        }

        /* ---------- Filter bottom sheet ---------- */
        .filter-sheet {
            @apply fixed inset-x-0 bottom-0 z-[60] max-h-[85dvh] overflow-y-auto rounded-t-3xl
                   bg-surface p-5 shadow-pop invisible translate-y-full
                   transition-transform duration-200;
            padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));
        }
        .filter-sheet.is-open {
            @apply visible translate-y-0;
        }
        .filter-backdrop {
            @apply fixed inset-0 z-[55] bg-primary/40 opacity-0 pointer-events-none
                   transition-opacity duration-200;
        }
        .filter-backdrop.is-open {
            @apply opacity-100 pointer-events-auto;
        }
                @media (min-width: 64rem) {
            .filter-sheet {
                @apply absolute left-0 right-auto top-full bottom-auto mt-2 max-h-none w-80
                       translate-y-0 rounded-2xl border;
                padding-bottom: 1.25rem;
            }
            .filter-backdrop {
                @apply bg-transparent;
            }
        }

        /* ---------- Header and navigation ---------- */
        .app-header {
            @apply sticky top-0 z-40 border-b bg-surface/95 backdrop-blur-xl;
            box-shadow: 0 8px 28px color-mix(in oklch, var(--primary) 6%, transparent);
        }
        .nav-link {
            @apply relative inline-flex items-center gap-1.5 px-3 py-3 text-sm font-bold whitespace-nowrap
                   text-muted-foreground transition-colors hover:text-foreground hover:no-underline
                   bg-transparent border-0 cursor-pointer;
        }
        .nav-link::after {
            content: "";
            position: absolute;
            left: .75rem; right: .75rem; bottom: 0;
            height: 3px;
            border-radius: 3px 3px 0 0;
            background: var(--brand-orange);
            transform: scaleX(0);
            transition: transform .2s ease;
        }
        .nav-link.active { @apply text-foreground; }
        .nav-link.active::after { transform: scaleX(1); }
        .action-link {
            @apply inline-flex min-h-10 items-center gap-2 rounded-xl px-3.5 text-sm font-bold
                   text-muted-foreground transition-colors hover:bg-accent hover:text-foreground
                   hover:no-underline bg-transparent border-0 cursor-pointer;
        }
        .action-link.active { @apply bg-accent text-foreground; }

        /* Brand band: the deep blue header and footer, with a warm glow in one corner. */
        .brand-band {
            color: var(--brand-deep-foreground);
            background:
                radial-gradient(60% 130% at 100% 0%, color-mix(in oklch, var(--brand-orange) 40%, transparent), transparent 62%),
                radial-gradient(55% 100% at 0% 100%, color-mix(in oklch, var(--secondary) 30%, transparent), transparent 70%),
                var(--brand-deep);
        }

        /* Floating tab bar for phones: inset from the edges, the open tab filled with ink. */
        .bottom-nav {
            @apply fixed inset-x-3 z-40 grid auto-cols-fr grid-flow-col rounded-[1.75rem] border
                   bg-surface/85 p-1.5 shadow-pop backdrop-blur-2xl lg:hidden;
            bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px));
        }
        .bottom-nav a, .bottom-nav button {
            @apply relative flex min-h-14 min-w-0 cursor-pointer flex-col items-center justify-center gap-1
                   rounded-3xl border-0 bg-transparent text-[10px] font-semibold text-muted-foreground
                   transition-colors hover:no-underline;
        }
        .bottom-nav i { @apply text-[17px]; }
        .bottom-nav .active { @apply bg-primary text-primary-foreground; }

        /* Keeps page content clear of the tab bar. */
        .has-bottom-nav { padding-bottom: calc(6.5rem + env(safe-area-inset-bottom, 0px)); }
        @media (min-width: 1024px) { .has-bottom-nav { padding-bottom: 4rem; } }

        /* ---------- Back office shell ----------
           A dark sidebar on desktop, the same panel as a drawer on phones. */
        .admin-sidebar {
            @apply fixed inset-y-0 left-0 z-[60] flex w-72 max-w-[85vw] -translate-x-full flex-col
                   bg-brand-deep text-white shadow-pop transition-transform duration-200
                   lg:sticky lg:top-0 lg:z-20 lg:h-dvh lg:w-auto lg:max-w-none lg:translate-x-0 lg:shadow-none;
        }
        /* Settings group switcher: pills on a phone, a vertical list from lg up. */
        .settings-tab {
            @apply inline-flex shrink-0 items-center gap-2.5 whitespace-nowrap rounded-full border bg-card px-4 py-2
                   text-sm font-semibold text-muted-foreground transition-colors hover:text-foreground hover:no-underline;
        }
        .settings-tab[aria-current="page"] { @apply border-primary bg-primary text-primary-foreground hover:text-primary-foreground; }
        @media (min-width: 1024px) {
            .settings-tab { @apply rounded-xl border-transparent bg-transparent px-3 py-2.5 hover:bg-accent; }
            .settings-tab[aria-current="page"] { @apply border-transparent bg-card text-foreground shadow-sm hover:bg-card hover:text-foreground; }
        }
        .admin-sidebar { height: 100vh; height: 100dvh; }
        .admin-sidebar.is-open { @apply translate-x-0; }
        /* The link list scrolls on its own while the header and footer stay put.
           The scrollbar is kept thin but visible, and the bottom edge fades out so
           it is obvious there is more below. */
        .admin-nav {
            min-height: 0; overflow-y: auto; overscroll-behavior: contain;
            scrollbar-width: thin; scrollbar-color: rgb(255 255 255 / .28) transparent;
            -webkit-mask-image: linear-gradient(to bottom, #000 calc(100% - 1.5rem), transparent);
                    mask-image: linear-gradient(to bottom, #000 calc(100% - 1.5rem), transparent);
        }
        .admin-nav::-webkit-scrollbar { width: 6px; }
        .admin-nav::-webkit-scrollbar-thumb { background: rgb(255 255 255 / .28); border-radius: 999px; }
        .admin-link {
            @apply relative flex min-h-10 cursor-pointer items-center gap-3 rounded-xl px-3 text-sm font-medium
                   text-white/70 transition-colors hover:bg-white/10 hover:text-white hover:no-underline;
        }
        .admin-link.on { @apply bg-white/12 font-semibold text-white; }
        .admin-link.on::before {
            content: "";
            position: absolute;
            left: -0.75rem; top: 0.5rem; bottom: 0.5rem;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: var(--secondary);
        }

        /* Header menus are <details>, so they open with no script. */
        .nav-menu > summary { list-style: none; }
        .nav-menu > summary::-webkit-details-marker { display: none; }
        .nav-menu[open] > summary .fa-chevron-down { transform: rotate(180deg); }
        .nav-menu > summary .fa-chevron-down { transition: transform .15s ease; }
        .nav-menu-panel {
            @apply absolute mt-2 rounded-2xl border bg-popover text-popover-foreground shadow-pop py-2 z-50;
        }
    }

    /* Unlayered on purpose. A status pill takes its state as a class name, and one
       state is "hidden", which is also the Tailwind utility for display:none.
       Utilities sit in a later layer than components, so only unlayered CSS beats it. */
    .pill.hidden { display: inline-flex; }

    @media (max-width: 639px) {
        input, textarea, select { font-size: 16px; }
    }
</style>