<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_landing();
extract($data);
fe_start($data);

$platform = (load_config('app')['name'] ?? 'WiePay');
$hold = rtrim(rtrim(number_format($holdDays, 2, '.', ''), '0'), '.');
$status = $application['status'] ?? null;

// One primary action, whoever is looking. A customer is offered a seller
// account too: it is separate from the one they shop with.
if (!$isSeller) {
    $cta = ['Create your seller account', url('/seller/register')];
    $second = ['Seller sign in', url('/seller/login')];
} elseif ($application === null) {
    $cta = ['Start your application', url('/sell/apply')];
    $second = null;
} else {
    $cta = [$status === 'approved' ? 'Open your store' : 'See your application', url('/merchant')];
    $second = null;
}

$benefits = [
    ['fa-users', 'Customers already here', 'Your products appear in one marketplace with your business name on every listing.'],
    ['fa-calendar-check', 'Pay later, paid now', 'Shoppers can split a purchase into instalments. You are settled in full, not in pieces.'],
    ['fa-wallet', 'Paid into your wallet', 'Earnings land in your wallet ' . $hold . ' day' . (abs($holdDays - 1.0) < 0.001 ? '' : 's') . ' after delivery. Withdraw to your bank when you like.'],
    ['fa-store', 'A counter for walk-ins', 'Sell in person with the built-in point of sale and give customers a receipt.'],
];
$steps = [
    ['Create a seller account', 'Name, phone number and a password. Confirm your number with a six digit code.'],
    ['Apply', 'Send your ID and bank account. Registered businesses add their CAC number and certificate.'],
    ['We review, you list', 'A reviewer checks your details. Once approved, add products and start selling.'],
];
$faq = [
    ['Who can sell?', 'Individual traders and registered businesses. Everyone gives an ID and a bank account; businesses also give their CAC registration.'],
    ['Can I shop with my seller account?', 'No. A seller account only sells. To buy, create a customer account; the same phone number works.'],
    ['What does it cost?', $commission > 0 ? 'We keep ' . rtrim(rtrim(number_format($commission, 2, '.', ''), '0'), '.') . '% of each sale. The rest is yours.' : 'There is no commission on sales at the moment.'],
    ['How long does review take?', 'Applications are checked by a person. You will see the status on your store page as soon as it changes.'],
    ['When do I get paid?', 'Each order settles to your wallet ' . $hold . ' day' . (abs($holdDays - 1.0) < 0.001 ? '' : 's') . ' after it is delivered. From the wallet you can withdraw to your bank account.'],
    ['What are my documents used for?', 'Only you and our reviewers can open them. They are used to verify your business and nothing else.'],
    ['Can I be removed?', 'Sellers who break the rules can be blacklisted. Their products stop showing straight away, and nothing is deleted.'],
];
?>
<div class="mx-auto max-w-5xl space-y-12 sm:space-y-16">

    <section class="brand-band relative overflow-hidden rounded-3xl px-6 py-12 sm:px-12 sm:py-16">
        <svg class="pointer-events-none absolute -bottom-24 -right-16 h-96 w-96 opacity-[.07]" viewBox="6 6 28 28" fill="none" aria-hidden="true">
            <path d="M10 15l5.2 12 4.8-8 4.8 8 5.2-12" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <div class="relative max-w-2xl">
            <p class="m-0 font-mono text-xs font-semibold uppercase tracking-widest text-secondary">Sell on <?php echo htmlspecialchars($platform); ?></p>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tighter text-white sm:text-5xl">Put your products in front of people who are ready to buy.</h1>
            <p class="mt-5 text-base leading-relaxed text-white/75 sm:text-lg">
                One marketplace, your name on every listing, and buy now pay later built in, so customers say yes more often.
            </p>

            <?php if ($status === 'pending'): ?>
                <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm text-white"><i class="fas fa-hourglass-half" aria-hidden="true"></i> Your application is being reviewed</p>
            <?php elseif ($status === 'rejected' || $status === 'blacklisted'): ?>
                <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm text-white"><i class="fas fa-circle-info" aria-hidden="true"></i> Your application needs attention</p>
            <?php endif; ?>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                <a class="btn btn-accent min-h-12 px-7 text-base" href="<?php echo $cta[1]; ?>"><?php echo htmlspecialchars($cta[0]); ?> <i class="fas fa-arrow-right text-sm" aria-hidden="true"></i></a>
                <?php if ($second): ?>
                    <a class="inline-flex min-h-12 items-center justify-center text-sm font-semibold text-white/85 hover:text-white hover:no-underline" href="<?php echo $second[1]; ?>"><?php echo htmlspecialchars($second[0]); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section aria-labelledby="why">
        <p class="m-0 font-mono text-xs font-semibold uppercase tracking-widest text-secondary">Why sell here</p>
        <h2 id="why" class="mt-2 text-2xl font-extrabold tracking-tighter sm:text-4xl">Everything a small shop needs, in one place.</h2>
        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            <?php foreach ($benefits as [$icon, $title, $text]): ?>
                <div class="card flex gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><i class="fas <?php echo $icon; ?>" aria-hidden="true"></i></span>
                    <div>
                        <h3 class="m-0 text-base font-bold"><?php echo htmlspecialchars($title); ?></h3>
                        <p class="mb-0 mt-1 text-sm leading-relaxed text-muted-foreground"><?php echo htmlspecialchars($text); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section aria-labelledby="how">
        <p class="m-0 font-mono text-xs font-semibold uppercase tracking-widest text-secondary">How it works</p>
        <h2 id="how" class="mt-2 text-2xl font-extrabold tracking-tighter sm:text-4xl">From sign up to first sale in three steps.</h2>
        <ol class="m-0 mt-8 grid list-none gap-4 p-0 md:grid-cols-3">
            <?php foreach ($steps as $i => [$title, $text]): ?>
                <li class="card">
                    <span class="grid size-9 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground"><?php echo $i + 1; ?></span>
                    <h3 class="mb-0 mt-4 text-base font-bold"><?php echo htmlspecialchars($title); ?></h3>
                    <p class="mb-0 mt-1 text-sm leading-relaxed text-muted-foreground"><?php echo htmlspecialchars($text); ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section aria-labelledby="faq" class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
        <div>
            <p class="m-0 font-mono text-xs font-semibold uppercase tracking-widest text-secondary">Questions</p>
            <h2 id="faq" class="mt-2 text-2xl font-extrabold tracking-tighter sm:text-4xl">Good to know before you apply.</h2>
        </div>
        <div class="card-flush divide-y">
            <?php foreach ($faq as [$q, $a]): ?>
                <details class="group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-semibold [&::-webkit-details-marker]:hidden">
                        <?php echo htmlspecialchars($q); ?>
                        <i class="fas fa-plus text-xs text-muted-foreground transition-transform group-open:rotate-45" aria-hidden="true"></i>
                    </summary>
                    <p class="m-0 px-5 pb-5 text-sm leading-relaxed text-muted-foreground"><?php echo htmlspecialchars($a); ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div>
            <h2 class="m-0 text-xl font-extrabold tracking-tight sm:text-2xl">Ready when you are.</h2>
            <p class="mb-0 mt-1 text-sm text-muted-foreground">It is free to apply, and nothing goes live until you are approved.</p>
        </div>
        <a class="btn btn-accent shrink-0" href="<?php echo $cta[1]; ?>"><?php echo htmlspecialchars($cta[0]); ?></a>
    </section>
</div>

<?php
fe_stop();
