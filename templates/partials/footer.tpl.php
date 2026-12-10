<footer class="has-bottom-nav mt-8 border-t bg-surface pt-12 sm:mt-16 sm:pt-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-x-6 gap-y-10 md:grid-cols-5">
            <div class="col-span-2">
                <?php $logo = ['on' => 'light', 'size' => 40, 'name' => $platform, 'src' => $logoSrc]; include 'templates/logo.tpl.php'; ?>
                <p class="mt-4 max-w-[34ch] text-sm leading-relaxed text-muted-foreground">
                    <?php if ($isSeller): ?>
                        List your products, sell online and at your counter, and withdraw what you earn.
                    <?php else: ?>
                        Buy from checked sellers and from our own shelves, pay by card or from your
                        wallet, and follow every order from one place.
                    <?php endif; ?>
                </p>
            </div>
            <?php if (!$isSeller): ?>
            <div>
                <h2 class="mb-5 text-sm font-bold text-foreground">Shopping</h2>
                <!-- Down here there is room for the whole list, so what the header
                     folded into a menu is spelled out rather than hidden twice. -->
                <ul class="m-0 list-none space-y-3 p-0 text-sm">
                    <?php foreach ($main as $link): ?>
                        <?php if (empty($link['children'])): ?>
                            <li><a class="text-muted-foreground hover:text-primary" href="<?php echo url($link['uri']); ?>">
                                <?php echo htmlspecialchars($link['label']); ?>
                            </a></li>
                        <?php else: ?>
                            <?php foreach ($link['children'] as $child): ?>
                                <li><a class="text-muted-foreground hover:text-primary" href="<?php echo url($child['uri']); ?>">
                                    <?php echo htmlspecialchars($child['label']); ?>
                                </a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            <div>
                <h2 class="mb-5 text-sm font-bold text-foreground">Your account</h2>
                <ul class="m-0 list-none space-y-3 p-0 text-sm">
                    <?php foreach ($account as $link): ?>
                        <?php if ($link['method'] == 'GET'): ?>
                            <li><a class="text-muted-foreground hover:text-primary" href="<?php echo url($link['uri']); ?>">
                                <?php echo htmlspecialchars($link['label']); ?>
                            </a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php foreach ($cartAll as $link): ?>
                        <li><a class="text-muted-foreground hover:text-primary" href="<?php echo url($link['uri']); ?>">
                            <?php echo htmlspecialchars($link['label']); ?>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h2 class="mb-5 text-sm font-bold text-foreground">Company</h2>
                <ul class="m-0 list-none space-y-3 p-0 text-sm">
                    <?php foreach ($info as $link): ?>
                        <li><a class="text-muted-foreground hover:text-primary" href="<?php echo url($link['uri']); ?>">
                            <?php echo htmlspecialchars($link['label']); ?>
                        </a></li>
                    <?php endforeach; ?>
                    <?php foreach ($primary as $link): ?>
                        <?php if (in_array($link['uri'], ['/sell', '/merchant'], true)): ?>
                            <li><a class="text-muted-foreground hover:text-primary" href="<?php echo url($link['uri']); ?>">
                                <?php echo htmlspecialchars($link['label']); ?>
                            </a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="mt-12 border-t py-6 font-mono text-[10px] uppercase tracking-widest text-muted-foreground">
            &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($platform); ?>. All rights reserved.
        </div>
    </div>
</footer>
