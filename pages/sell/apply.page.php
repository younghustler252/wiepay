<?php

$method = get_request_method();

if ($method === 'POST') {
    MerchantModule_submit();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_apply();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto max-w-2xl">
    <?php load_template('components/page_header', [
        'title' => 'Apply to sell',
        'subtitle' => 'Every seller is verified before they can list. It takes about five minutes.',
        'back_href' => url('/sell'),
        'back_label' => 'Back',
    ], ''); ?>

    <form id="apply-form" class="card sm:p-8" method="POST" action="<?php echo url('/sell/apply'); ?>" enctype="multipart/form-data">
        <?php csrf_field(); ?>

        <div id="apply-steps"><?php load_template('components/steps', ['steps' => ['Business', 'Documents and bank'], 'current' => 0], ''); ?></div>

        <section data-step="0">
            <h2 class="m-0 text-lg font-bold">About your business</h2>
            <fieldset class="field mt-5">
                <legend class="label">I sell as</legend>
                <div class="flex flex-wrap gap-4">
                    <?php foreach ($sellerTypes as $key => $label): ?>
                        <label class="flex cursor-pointer items-center gap-2 text-sm">
                            <input type="radio" name="seller_type" value="<?php echo htmlspecialchars($key); ?>" <?php echo $key == 'individual' ? 'checked' : ''; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="field">
                <label class="label" for="business_name">Business or shop name</label>
                <input class="input" id="business_name" type="text" name="business_name" required autocomplete="organization">
            </div>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <div class="field" data-business-only>
                    <label class="label" for="registration_number">CAC registration number</label>
                    <input class="input" id="registration_number" type="text" name="registration_number">
                </div>
                <div class="field">
                    <label class="label" for="business_phone">Business phone</label>
                    <input class="input" id="business_phone" type="tel" data-phone name="business_phone" inputmode="tel" autocomplete="tel"
                           value="<?php echo htmlspecialchars($account === null ? '' : $account['phone']); ?>">
                </div>
            </div>
            <div class="field">
                <label class="label" for="business_address">Business address</label>
                <textarea class="input" id="business_address" name="business_address" rows="3" required autocomplete="street-address"><?php echo htmlspecialchars($account === null ? '' : $account['address']); ?></textarea>
            </div>
            <button class="btn btn-block mt-2 min-h-12 text-base" type="button" data-next>Continue to documents</button>
        </section>

        <section data-step="1" class="hidden">
            <h2 class="m-0 text-lg font-bold">Verify your business</h2>
            <p class="muted mb-5 mt-1 text-sm">JPEG, PNG or PDF. Only you and our reviewers can open these files.</p>

            <?php foreach ($documentTypes as $type => $label): ?>
                <?php $required = $type == $requiredDocument; ?>
                <?php $businessOnly = $type == 'registration'; ?>
                <label class="mb-3 flex cursor-pointer items-center gap-4 rounded-2xl border-2 border-dashed p-4 transition-colors hover:border-primary" for="<?php echo htmlspecialchars($type); ?>" <?php echo $businessOnly ? 'data-business-only' : ''; ?>>
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><i class="fas fa-file-arrow-up" aria-hidden="true"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold"><?php echo htmlspecialchars($label); ?>
                            <span class="font-normal text-muted-foreground">(<?php echo $required || $businessOnly ? 'required' : 'optional'; ?>)</span></span>
                        <span class="block truncate text-xs text-muted-foreground" data-file-name>Choose a file</span>
                    </span>
                    <span class="hidden text-success" data-file-ok><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                    <input class="sr-only" id="<?php echo htmlspecialchars($type); ?>" type="file" name="<?php echo htmlspecialchars($type); ?>"
                           accept="image/jpeg,image/png,application/pdf" <?php echo $required ? 'required' : ''; ?>>
                </label>
            <?php endforeach; ?>

            <h2 class="mb-1 mt-6 text-lg font-bold">Where we pay you</h2>
            <p class="muted mb-4 mt-0 text-sm">Your earnings are withdrawn to this account.</p>
            <div class="field">
                <label class="label" for="bank_code">Bank</label>
                <select class="input" id="bank_code" name="bank_code" required>
                    <option value="">Choose your bank</option>
                    <?php foreach ($banks as $bank): ?>
                        <option value="<?php echo htmlspecialchars($bank['code']); ?>"><?php echo htmlspecialchars($bank['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <div class="field">
                    <label class="label" for="account_number">Account number</label>
                    <input class="input" id="account_number" type="text" name="account_number" inputmode="numeric" maxlength="10" required>
                </div>
                <div class="field">
                    <label class="label" for="account_name">Account name</label>
                    <input class="input" id="account_name" type="text" name="account_name" required>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                <button class="btn btn-ghost min-h-12" type="button" data-back>Back</button>
                <button class="btn btn-accent min-h-12 px-8 text-base" type="submit">Submit application</button>
            </div>
        </section>
    </form>
</div>

<script>
    (function () {
        var form = document.getElementById('apply-form');
        var panels = form.querySelectorAll('[data-step]');
        var steps = document.getElementById('apply-steps');
        var stepsHtml = [steps.innerHTML];

        function show(n) {
            panels.forEach(function (p) { p.classList.toggle('hidden', p.getAttribute('data-step') !== String(n)); });
            var items = steps.querySelectorAll('li');
            items.forEach(function (li, i) {
                var disc = li.querySelector('span > span');
                var done = i < n, current = i === n;
                disc.className = 'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold ' +
                    (done ? 'bg-success text-success-foreground' : current ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground');
                disc.innerHTML = done ? '<i class="fas fa-check text-[10px]" aria-hidden="true"></i>' : String(i + 1);
                if (current) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // The CAC number and certificate only apply to a registered business.
        function sellerType() {
            var business = form.querySelector('[name=seller_type]:checked').value === 'business';
            form.querySelectorAll('[data-business-only]').forEach(function (block) {
                block.classList.toggle('hidden', !business);
                block.querySelectorAll('input').forEach(function (input) {
                    input.required = business;
                    input.disabled = !business;
                });
            });
        }
        form.querySelectorAll('[name=seller_type]').forEach(function (radio) { radio.addEventListener('change', sellerType); });
        sellerType();

        form.querySelector('[data-next]').addEventListener('click', function () {
            var fields = panels[0].querySelectorAll('input, textarea');
            for (var i = 0; i < fields.length; i++) {
                if (!fields[i].checkValidity()) { fields[i].reportValidity(); return; }
            }
            show(1);
        });
        form.querySelector('[data-back]').addEventListener('click', function () { show(0); });

        form.querySelectorAll('input[type=file]').forEach(function (input) {
            input.addEventListener('change', function () {
                var label = input.closest('label');
                label.querySelector('[data-file-name]').textContent = input.files[0] ? input.files[0].name : 'Choose a file';
                label.querySelector('[data-file-ok]').classList.toggle('hidden', !input.files[0]);
            });
        });

        form.addEventListener('submit', function () {
            var b = form.querySelector('[type=submit]');
            b.disabled = true; b.textContent = 'Submitting…';
        });
    })();
</script>

<?php
fe_stop();
