<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RVScope | Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="<?= base_url('favicon.svg') ?>">
    <meta name="application-name" content="RVScope">
    <meta name="description" content="RVScope - Inventario historico de VMs por sistema operacional.">
    <?= view('reports/_theme') ?>
</head>
<body>
<div class="container py-4">
    <?php
    $pageSubtitle = $subtitle ?? 'Inventario historico de VMs por sistema operacional.';
    $pageActiveMenu = $activeMenu ?? 'inicio';
    $pageActiveSubmenu = $activeSubmenu ?? '';
    $pageBreadcrumbs = $breadcrumbs ?? [
        ['label' => 'Início', 'active' => true],
    ];
    ?>
    <?= view('reports/_topbar', [
        'subtitle' => $pageSubtitle,
        'activeMenu' => $pageActiveMenu,
        'activeSubmenu' => $pageActiveSubmenu,
        'showAdminShortcut' => true,
        'breadcrumbs' => $pageBreadcrumbs,
    ]) ?>

    <?php if (empty($days)): ?>
        <div class="alert alert-info">Nenhum dado importado.</div>
    <?php else: ?>
        <div class="app-card p-3">
            <div class="accordion" id="inventoryAccordion">
                <?php foreach ($days as $index => $day): ?>
                    <?php $collapseId = 'collapse' . $index; ?>
                    <?php $headingId = 'heading' . $index; ?>
                    <?php
                        $displayDate = $day['reference_date'];
                        $dt = DateTime::createFromFormat('Y-m-d', $displayDate);
                        if ($dt !== false) {
                            $displayDate = $dt->format('d-m-Y');
                        }
                        $newVmCountDay = (int) ($day['new_vm_total'] ?? 0);
                        $removedVmCountDay = (int) ($day['removed_vm_total'] ?? 0);
                    ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="<?= esc($headingId) ?>">
                            <button class="accordion-button <?= $index === 0 ? '' : 'collapsed' ?>" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId) ?>"
                                    aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>"
                                    aria-controls="<?= esc($collapseId) ?>">
<?= esc($displayDate) ?>
                                <?php if ($newVmCountDay > 0): ?>
                                <span class="badge text-bg-danger ms-2" title="<?= esc($newVmCountDay . ($newVmCountDay === 1 ? ' VM nova' : ' VMs novas'), 'attr') ?>">
                                    <?= esc($newVmCountDay) ?>
                                </span>
                                <?php endif; ?>
                                <?php if ($removedVmCountDay > 0): ?>
                                <span class="badge text-bg-secondary ms-2" title="<?= esc($removedVmCountDay . ($removedVmCountDay === 1 ? ' VM removida' : ' VMs removidas'), 'attr') ?>">
                                    -<?= esc($removedVmCountDay) ?>
                                </span>
                                <?php endif; ?>
                            </button>
                        </h2>
                        <div id="<?= esc($collapseId) ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>"
                             aria-labelledby="<?= esc($headingId) ?>" data-bs-parent="#inventoryAccordion"
                             data-reference-date="<?= esc($day['reference_date'], 'attr') ?>"
                             data-day-url="<?= esc(site_url('reports/vm/day/' . $day['reference_date']), 'attr') ?>"
                             data-loaded="<?= isset($day['items']) ? 'true' : 'false' ?>">
                            <div class="accordion-body">
                                <?php if (isset($day['items'])): ?>
                                    <?= view('reports/_inventory_day', ['day' => $day]) ?>
                                <?php else: ?>
                                    <p class="text-muted" role="status">Os dados serão carregados ao expandir esta data.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateChangeBadges(panel, data) {
    const button = document.querySelector('[aria-controls="' + panel.id + '"]');
    button.querySelectorAll('.badge').forEach(badge => badge.remove());
    [['newTotal', 'danger', ''], ['removedTotal', 'secondary', '-']].forEach(([key, color, prefix]) => {
        const count = Number(data[key]);
        if (Number.isInteger(count) && count > 0) {
            const badge = document.createElement('span');
            badge.className = 'badge text-bg-' + color + ' ms-2';
            badge.textContent = prefix + count;
            badge.title = count + (key === 'newTotal'
                ? (count === 1 ? ' VM nova' : ' VMs novas')
                : (count === 1 ? ' VM removida' : ' VMs removidas'));
            button.appendChild(badge);
        }
    });
}

document.querySelectorAll('#inventoryAccordion .accordion-collapse').forEach(panel => {
    const load = async () => {
        if (panel.dataset.loaded === 'true' || panel.dataset.loading === 'true') return;
        panel.dataset.loading = 'true';
        const body = panel.querySelector('.accordion-body');
        body.innerHTML = '<p class="text-muted" role="status">Carregando dados...</p>';
        try {
            const response = await fetch(panel.dataset.dayUrl, {headers: {'Accept': 'application/json'}});
            if (!response.ok) throw new Error('Falha no carregamento');
            const data = await response.json();
            if (typeof data.html !== 'string') throw new Error('Resposta inválida');
            body.innerHTML = data.html;
            updateChangeBadges(panel, data);
            panel.dataset.loaded = 'true';
        } catch (error) {
            body.innerHTML = '<div class="alert alert-warning" role="alert">Não foi possível carregar os dados desta data. <button type="button" class="btn btn-sm btn-outline-secondary">Tentar novamente</button></div>';
            body.querySelector('button').addEventListener('click', load);
        } finally {
            panel.dataset.loading = 'false';
        }
    };
    panel.addEventListener('show.bs.collapse', load);
});
</script>
</body>
</html>
