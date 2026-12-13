<?php

use CodeIgniter\Pager\PagerRenderer;

/**
 * Pagination MySGRDS : boutons ronds, « précédent / suivant » en flèches,
 * boutons inutilisables grisés. Styles : public/assets/css/pagination.css.
 *
 * @var PagerRenderer $pager
 */
$pager->setSurroundCount(2);

$boutons = [
    ['symbole' => '«', 'label' => lang('Pager.first'), 'actif' => $pager->hasPrevious(), 'uri' => $pager->hasPrevious() ? $pager->getFirst() : ''],
    ['symbole' => '‹', 'label' => lang('Pager.previous'), 'actif' => $pager->hasPrevious(), 'uri' => $pager->hasPrevious() ? $pager->getPrevious() : ''],
];
$boutonsFin = [
    ['symbole' => '›', 'label' => lang('Pager.next'), 'actif' => $pager->hasNext(), 'uri' => $pager->hasNext() ? $pager->getNext() : ''],
    ['symbole' => '»', 'label' => lang('Pager.last'), 'actif' => $pager->hasNext(), 'uri' => $pager->hasNext() ? $pager->getLast() : ''],
];
?>
<nav aria-label="<?= esc(lang('Pager.pageNavigation'), 'attr') ?>">
    <ul class="pagination">
        <?php foreach ($boutons as $b) : ?>
            <li class="<?= $b['actif'] ? '' : 'disabled' ?>">
                <?php if ($b['actif']) : ?>
                    <a href="<?= esc($b['uri'], 'attr') ?>" aria-label="<?= esc($b['label'], 'attr') ?>"><?= $b['symbole'] ?></a>
                <?php else : ?>
                    <span aria-hidden="true"><?= $b['symbole'] ?></span>
                <?php endif ?>
            </li>
        <?php endforeach ?>

        <?php foreach ($pager->links() as $link) : ?>
            <li class="<?= $link['active'] ? 'active' : '' ?>">
                <?php if ($link['active']) : ?>
                    <span aria-current="page"><?= esc($link['title']) ?></span>
                <?php else : ?>
                    <a href="<?= esc($link['uri'], 'attr') ?>"><?= esc($link['title']) ?></a>
                <?php endif ?>
            </li>
        <?php endforeach ?>

        <?php foreach ($boutonsFin as $b) : ?>
            <li class="<?= $b['actif'] ? '' : 'disabled' ?>">
                <?php if ($b['actif']) : ?>
                    <a href="<?= esc($b['uri'], 'attr') ?>" aria-label="<?= esc($b['label'], 'attr') ?>"><?= $b['symbole'] ?></a>
                <?php else : ?>
                    <span aria-hidden="true"><?= $b['symbole'] ?></span>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
</nav>
