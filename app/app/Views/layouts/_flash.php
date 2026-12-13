<?php
/**
 * Messages flash (succès, erreur, erreurs de validation), toujours échappés.
 * Inclus une seule fois par le layout au lieu d'être recopié dans chaque vue.
 */
$flashTypes = ['success' => 'success', 'message' => 'success', 'error' => 'danger'];
?>
<?php foreach ($flashTypes as $flashKey => $flashClass): ?>
    <?php if (session()->getFlashdata($flashKey)): ?>
        <div class="alert alert-<?= $flashClass ?>" role="alert"><?= esc(session()->getFlashdata($flashKey)) ?></div>
    <?php endif; ?>
<?php endforeach; ?>
<?php if (is_array(session()->getFlashdata('errors'))): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach (session()->getFlashdata('errors') as $flashError): ?>
            <div><?= esc($flashError) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
