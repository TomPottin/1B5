<?php

function afficherFilAriane(array $liens): void
{
    if (empty($liens)) {
        return;
    }

    $dernier = array_key_last($liens);
    ?>
    <nav class="breadcrumb" aria-label="Fil d'Ariane" style="font-size: 0.9rem;">
        <?php foreach ($liens as $libelle => $lien): ?>
            <?php if ($libelle === $dernier): ?>
                <span aria-current="page" style="text-decoration: underline;"><strong><?= htmlspecialchars($libelle) ?></strong></span>
            <?php else: ?>
                <a href="<?= htmlspecialchars($lien) ?>"><?= htmlspecialchars($libelle) ?></a> &gt;
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php
}