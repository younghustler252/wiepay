<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = StoreModule_counter();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php $appConfig = load_config('app'); ?>
<?php $platform = $appConfig['name'] ?? 'the store'; ?>
<?php
// $images = ProductImage_primaryForProducts(array_column($shelf, 'id'));
$stockOf = [];
foreach ($shelf as $row) {
    $stockOf[(int) $row['id']] = (int) $row['stock'];
}
$count = 0;
foreach ($items as $item) {
    $count += (int) $item['quantity'];
}
?>

<header class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <p class="m-0 font-mono text-[10px] uppercase tracking-[0.2em] text-muted-foreground">Merchant terminal</p>
        <h1 class="mt-1 mb-0 text-3xl font-extrabold tracking-tight text-primary"><?php echo htmlspecialchars($platform); ?> POS</h1>
        <p class="mt-2 mb-0 text-sm text-muted-foreground">
            <?php echo htmlspecialchars($application['business_name']); ?> &middot;
            ring up what the customer is holding, then scan the QR code on their wallet page.
        </p>
    </div>
    <div class="text-right">
        <p class="m-0 font-mono text-[10px] uppercase tracking-wider text-muted-foreground">Taken at this counter</p>
        <p class="mt-1 mb-0 text-2xl font-extrabold text-primary amount"><?php echo format_money($takings); ?></p>
    </div>
</header>

<div class="grid gap-6 lg:grid-cols-[1.5fr_1fr] lg:items-start">

    <div class="min-w-0">
        <section>
            <?php if (empty($shelf)): ?>
                <?php load_template('components/empty_state', [
                    'icon' => 'fa-box-open',
                    'title' => 'Nothing published to sell yet',
                    'text' => 'List a product first, then it appears here.',
                    'action_label' => 'List a product',
                    'action_href' => url('/merchant/products/new'),
                ], ''); ?>
            <?php else: ?>
                <div class="relative mb-5">
                    <i class="fas fa-search pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
                    <input class="input pl-11" id="pos-search" type="search" autocomplete="off"
                           placeholder="Search your shelf…" aria-label="Search your shelf">
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                    <?php foreach ($shelf as $row): ?>
                        <?php $soldOut = (int) $row['stock'] < 1; ?>
                        <?php $thumb = $images[(int) $row['id']] ?? null; ?>
                        <form method="POST" action="<?php echo url('/merchant/store/add'); ?>"
                              data-pos-item data-name="<?php echo htmlspecialchars(strtolower($row['name'])); ?>">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo (int) $row['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button class="block h-full w-full cursor-pointer rounded-2xl border bg-surface p-3 text-left transition hover:border-secondary/50 disabled:cursor-not-allowed disabled:opacity-50"
                                    type="submit" <?php echo $soldOut ? 'disabled' : ''; ?>
                                    aria-label="Add <?php echo htmlspecialchars($row['name']); ?>">
                                <?php if ($thumb !== null): ?>
                                    <img class="mb-3 aspect-square w-full rounded-xl bg-muted object-cover"
                                         src="<?php echo url('/media/product-image?id=' . (int) $thumb['id']); ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="mb-3 grid aspect-square w-full place-items-center rounded-xl bg-muted text-muted-foreground">
                                        <i class="fas fa-box" aria-hidden="true"></i>
                                    </span>
                                <?php endif; ?>
                                <span class="block truncate text-sm font-semibold text-foreground"><?php echo htmlspecialchars($row['name']); ?></span>
                                <span class="block font-mono text-[10px] uppercase tracking-wider text-muted-foreground">
                                    <?php echo $soldOut ? 'Out of stock' : (int) $row['stock'] . ' in stock'; ?>
                                </span>
                                <span class="mt-1 block text-sm font-bold text-primary amount"><?php echo format_money((float) $row['price']); ?></span>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
                <p class="mt-3 mb-0 hidden text-sm text-muted-foreground" id="pos-none">No matches.</p>
            <?php endif; ?>
        </section>

        <?php if (!empty($sales)): ?>
            <section class="mt-8">
                <h2 class="mb-3 text-base font-bold text-primary">Recent counter sales</h2>
                <ul class="card-flush m-0 list-none divide-y p-0">
                    <?php foreach ($sales as $sale): ?>
                        <li class="flex items-center justify-between gap-3 p-3 sm:p-4">
                            <div class="min-w-0">
                                <p class="m-0 truncate font-mono text-xs text-foreground"><?php echo htmlspecialchars($sale['reference']); ?></p>
                                <p class="mt-1 mb-0 truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($sale['name']); ?></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <span class="text-sm font-bold text-primary amount"><?php echo format_money((float) $sale['total']); ?></span>
                                <a class="btn btn-ghost btn-sm"
                                   href="<?php echo url('/merchant/store/receipt?reference=' . urlencode($sale['reference'])); ?>">
                                    <i class="fas fa-print" aria-hidden="true"></i> Print
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>

    <aside class="card h-fit lg:sticky lg:top-28" aria-label="Current ticket">
        <h2 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-primary">
            <i class="fas fa-store text-secondary" aria-hidden="true"></i> Current ticket
        </h2>

        <?php if (empty($items)): ?>
            <p class="py-6 text-center text-sm text-muted-foreground">Tap a product to start a ticket.</p>
        <?php else: ?>
            <ul class="m-0 list-none space-y-4 p-0">
                <?php foreach ($items as $item): ?>
                    <?php $lineThumb = $images[(int) $item['product_id']] ?? null; ?>
                    <?php $each = (float) $item['subtotal'] / max(1, (int) $item['quantity']); ?>
                    <?php $atLimit = isset($stockOf[(int) $item['product_id']]) && (int) $item['quantity'] >= $stockOf[(int) $item['product_id']]; ?>
                    <li class="flex gap-3">
                        <?php if ($lineThumb !== null): ?>
                            <img class="size-12 shrink-0 rounded-xl bg-muted object-cover"
                                 src="<?php echo url('/media/product-image?id=' . (int) $lineThumb['id']); ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-muted text-muted-foreground">
                                <i class="fas fa-box" aria-hidden="true"></i>
                            </span>
                        <?php endif; ?>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="m-0 truncate text-sm font-semibold text-foreground"><?php echo htmlspecialchars($item['name']); ?></p>
                                    <p class="mt-0.5 mb-0 text-xs text-muted-foreground amount"><?php echo format_money($each); ?> each</p>
                                </div>
                                <span class="shrink-0 text-sm font-bold text-primary amount"><?php echo format_money((float) $item['subtotal']); ?></span>
                            </div>

                            <div class="mt-2 flex items-center gap-1">
                                <form method="POST" action="<?php echo url('/merchant/store/remove'); ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo (int) $item['product_id']; ?>">
                                    <button class="qty-btn border" type="submit" aria-label="Remove <?php echo htmlspecialchars($item['name']); ?>">
                                        <i class="fas fa-trash-can text-xs" aria-hidden="true"></i>
                                    </button>
                                </form>
                                <span class="w-8 text-center text-sm font-bold amount"><?php echo (int) $item['quantity']; ?></span>
                                <form method="POST" action="<?php echo url('/merchant/store/add'); ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo (int) $item['product_id']; ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="qty-btn border" type="submit" <?php echo $atLimit ? 'disabled' : ''; ?>
                                            aria-label="Add one more <?php echo htmlspecialchars($item['name']); ?>">
                                        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="mt-5 border-t pt-4">
                <?php load_template('components/summary_rows', [
                    'rows' => [['label' => 'Items', 'value' => (string) $count]],
                    'total_label' => 'Total',
                    'total_value' => format_money($total),
                ], ''); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($pending)): ?>
        <form class="mt-5 border-t pt-5" method="POST" action="<?php echo url('/merchant/store/charge'); ?>">
            <?php csrf_field(); ?>
            <div class="field">
                <label class="label" for="code">Customer's approval code</label>
                <input class="input text-center font-mono text-xl tracking-[0.4em]" id="code" name="code" type="text"
                       inputmode="numeric" autocomplete="off" maxlength="<?php echo (int) $codeLength; ?>" autofocus required>
                <p class="mt-1 mb-0 text-xs text-muted-foreground">Texted to the customer. Ask them to read it to you.</p>
            </div>
            <button class="btn btn-accent btn-block min-h-12 text-base" type="submit">
                <i class="fas fa-lock" aria-hidden="true"></i> Take <?php echo format_money($total); ?>
            </button>
        </form>
        <form class="mt-3 text-center" method="POST" action="<?php echo url('/merchant/store/cancel'); ?>">
            <?php csrf_field(); ?>
            <button class="action-link" type="submit">Cancel and scan again</button>
        </form>
        <?php else: ?>
        <form class="mt-5 border-t pt-5" id="charge-form" method="POST" action="<?php echo url('/merchant/store/request'); ?>">
            <?php csrf_field(); ?>

            <div class="field">
                <label class="label" for="wallet_code">Customer wallet code</label>
                <input class="input font-mono tracking-wider" id="wallet_code" name="wallet_code" type="text"
                       autocomplete="off" autofocus required
                       placeholder="Scan the QR or type the code">
                <p class="mt-1 mb-0 text-xs text-muted-foreground">
                    A handheld scanner types it for you, or use the camera below. Either the code
                    itself or the whole <span class="font-mono">wallet:</span> payload is understood.
                </p>
            </div>

            <button class="btn btn-ghost btn-block mb-3" type="button" id="scan-open"
                <?php echo empty($items) ? 'disabled' : ''; ?>>
                <i class="fas fa-qrcode" aria-hidden="true"></i> Scan the customer's QR with the camera
            </button>

            <div class="mb-3 hidden" id="scanner">
                <div class="relative overflow-hidden rounded-2xl bg-brand-deep">
                    <video class="max-h-72 w-full object-cover" id="scanner-video" playsinline muted></video>
                    <button class="absolute right-2 top-2 inline-flex min-h-9 cursor-pointer items-center rounded-lg border-0 bg-surface/90 px-3 text-sm font-semibold text-foreground"
                            type="button" id="scan-close">Close</button>
                </div>
                <p class="mt-2 mb-0 text-xs text-muted-foreground" id="scanner-status" role="status" aria-live="polite"></p>
            </div>

            <button class="btn btn-accent btn-block min-h-12 text-base" type="submit" <?php echo empty($items) ? 'disabled' : ''; ?>>
                <i class="fas fa-comment-sms" aria-hidden="true"></i> Text the customer to approve <?php echo format_money($total); ?>
            </button>
        </form>

        <?php endif; ?>

        <?php if (!empty($items)): ?>
            <form class="mt-3 text-center" method="POST" action="<?php echo url('/merchant/store/clear'); ?>">
                <?php csrf_field(); ?>
                <button class="action-link" type="submit">Clear the basket</button>
            </form>
        <?php endif; ?>

        <?php if ($settings['max_sale'] > 0): ?>
            <p class="mt-4 mb-0 text-xs text-muted-foreground">
                A single counter sale is capped at <?php echo format_money($settings['max_sale']); ?>.
            </p>
        <?php endif; ?>
    </aside>
</div>

<script>
    (function () {
        const input = document.getElementById('pos-search');
        const tiles = document.querySelectorAll('[data-pos-item]');
        const none = document.getElementById('pos-none');

        if (!input) {
            return;
        }

        input.addEventListener('input', function () {
            const term = input.value.trim().toLowerCase();
            let shown = 0;

            tiles.forEach(function (tile) {
                const match = term === '' || tile.getAttribute('data-name').indexOf(term) !== -1;
                tile.classList.toggle('hidden', !match);
                if (match) {
                    shown++;
                }
            });

            none.classList.toggle('hidden', shown > 0);
        });
    })();
</script>

<script>
    // Reading the customer's wallet QR with whatever camera the till has. A
    // decoded code is typed into the same field a handheld scanner would fill and
    // the same form is submitted, so the server sees one kind of counter sale and
    // every refusal it already makes still applies.
    //
    // Decoding is the browser's job: BarcodeDetector where it exists, and jsQR
    // fetched only when it does not. Neither is required to take a payment — the
    // code can always be typed — so every failure here says so and stops.
    (function () {
        const openButton = document.getElementById('scan-open');
        const closeButton = document.getElementById('scan-close');
        const panel = document.getElementById('scanner');
        const video = document.getElementById('scanner-video');
        const status = document.getElementById('scanner-status');
        const field = document.getElementById('wallet_code');
        const form = document.getElementById('charge-form');

        if (!openButton) {
            return;
        }

        const walletCode = /^(wallet:)?[A-Za-z0-9][A-Za-z0-9-]{5,}$/;
        let stream = null;
        let ticking = null;
        let reading = false;

        function say(message) {
            status.textContent = message;
        }

        function stop() {
            if (ticking) {
                clearInterval(ticking);
                ticking = null;
            }

            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }

            video.srcObject = null;
        }

        function close() {
            stop();
            panel.classList.add('hidden');
            openButton.classList.remove('hidden');
        }

        function loadFallbackDecoder() {
            return new Promise(function (resolve, reject) {
                if (window.jsQR) {
                    resolve();
                    return;
                }

                const tag = document.createElement('script');
                tag.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js';
                tag.onload = resolve;
                tag.onerror = function () {
                    reject(new Error('This browser cannot read QR codes and the reader could not be fetched.'));
                };
                document.head.appendChild(tag);
            });
        }

        async function buildReader() {
            if ('BarcodeDetector' in window) {
                const formats = await window.BarcodeDetector.getSupportedFormats();

                if (formats.indexOf('qr_code') !== -1) {
                    const detector = new window.BarcodeDetector({ formats: ['qr_code'] });

                    return async function () {
                        const found = await detector.detect(video);
                        return found.length ? found[0].rawValue : '';
                    };
                }
            }

            await loadFallbackDecoder();

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', { willReadFrequently: true });

            return async function () {
                if (!video.videoWidth) {
                    return '';
                }

                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                context.drawImage(video, 0, 0, canvas.width, canvas.height);

                const frame = context.getImageData(0, 0, canvas.width, canvas.height);
                const found = window.jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'dontInvert' });

                return found ? found.data : '';
            };
        }

        function charge(payload) {
            reading = true;
            stop();
            field.value = payload.trim();
            say('Read ' + field.value + '. Texting the customer.');
            panel.classList.add('hidden');
            form.submit();
        }

        async function open() {
            openButton.classList.add('hidden');
            panel.classList.remove('hidden');
            panel.scrollIntoView({ block: 'center', behavior: 'smooth' });
            reading = false;
            say('Starting the camera.');

            if (!window.isSecureContext) {
                say('A camera only opens over https, or on this machine itself. Type the code instead.');
                return;
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                say('This browser will not hand over a camera. Type the code instead.');
                return;
            }

            let read;

            try {
                read = await buildReader();
            } catch (error) {
                say(error.message + ' Type the code instead.');
                return;
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false
                });
            } catch (error) {
                say('The camera was refused or is in use elsewhere. Type the code instead.');
                return;
            }

            video.srcObject = stream;
            video.setAttribute('playsinline', 'true');
            await video.play();

            say('Point the camera at the QR code on the customer\'s wallet page.');

            ticking = setInterval(async function () {
                if (reading) {
                    return;
                }

                let payload = '';

                try {
                    payload = await read();
                } catch (error) {
                    return;
                }

                if (payload === '') {
                    return;
                }

                if (!walletCode.test(payload.trim())) {
                    say('That QR is not a wallet code. Still looking.');
                    return;
                }

                charge(payload);
            }, 250);
        }

        openButton.addEventListener('click', open);
        closeButton.addEventListener('click', close);
        window.addEventListener('pagehide', stop);
    })();
</script>

<?php
fe_stop();