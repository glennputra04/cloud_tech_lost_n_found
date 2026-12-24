<?php /** @var string[] $error */ if ($error): ?>
<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    <?php foreach ($error as $isi): ?><p><?= e($isi) ?></p><?php endforeach ?>
</div>
<?php endif ?>
