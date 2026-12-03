<?php
/** Bagian bawah layout + modal konfirmasi hapus + script. */
$layout = $layout ?? (is_logged_in() ? 'app' : 'guest');
?>
<?php if ($layout === 'app' && current_user()): ?>
        </main>
        <footer class="px-4 sm:px-6 lg:px-8 pb-6 text-xs text-slate-400">
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · <?= e(__('footer_text')) ?>
        </footer>
    </div>
</div>
<?php else: ?>
</main>
<?php endif; ?>

<!-- Modal konfirmasi (dipakai oleh form dengan atribut data-confirm) -->
<div id="confirm-modal" class="fixed inset-0 z-[70] hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" data-confirm-cancel></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 shrink-0 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center"><?= icon('warning', 'w-6 h-6') ?></div>
            <div>
                <h3 class="text-lg font-semibold text-slate-900"><?= e(__('confirm_title')) ?></h3>
                <p id="confirm-message" class="mt-1 text-sm text-slate-500"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50" data-confirm-cancel><?= e(__('cancel')) ?></button>
            <button type="button" id="confirm-ok" class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-500"><?= e(__('yes_continue')) ?></button>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
