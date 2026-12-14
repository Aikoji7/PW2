<?php /** @var string $what  @var string $back */ ?>
<section class="section">
    <div class="container narrow">
        <h1>Confirm deletion</h1>
        <p>Delete <?= e($what) ?>? This cannot be undone.</p>
        <form method="post" class="toolbar">
            <?= csrf_field() ?>
            <button class="btn" type="submit">Yes, delete</button>
            <a href="<?= e($back) ?>">Cancel</a>
        </form>
    </div>
</section>
