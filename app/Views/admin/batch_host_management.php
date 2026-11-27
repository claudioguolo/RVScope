<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RVScope | Migrar hosts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="<?= base_url('favicon.svg') ?>">
    <meta name="application-name" content="RVScope">
    <meta name="description" content="RVScope - Migração de gerências e responsáveis técnicos em lote.">
    <?= view('reports/_theme') ?>
</head>
<body>
<?php $truthy = static fn(mixed $value): bool => in_array($value, [true, 1, '1', 't', 'true'], true); ?>
<div class="container py-4">
    <?= view('reports/_topbar', [
        'subtitle' => 'Migração de gerência e responsável técnico em lote.', 'activeMenu' => 'administracao',
        'breadcrumbs' => [['label' => 'Início', 'url' => site_url('/')], ['label' => 'Administração'], ['label' => 'Migrar hosts', 'active' => true]],
    ]) ?>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/users') ?>">Usuários e configurações</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/catalogs') ?>">Gerências e responsáveis</a>
        <a class="btn btn-brand" href="<?= site_url('admin/host-management-migration') ?>">Migrar hosts</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/operating-systems') ?>">Sistemas operacionais</a>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= esc($message) ?></div><?php endif; ?>
    <div class="app-card p-4 mb-4">
        <span class="app-eyebrow">Origem</span>
        <h1 class="h4 mt-2 mb-3">Selecionar gerência e responsável atual</h1>
        <form method="get" action="<?= site_url('admin/host-management-migration') ?>" class="row g-3 align-items-end">
            <div class="col-12 col-lg-6">
                <label for="source_management_unit_id" class="form-label fw-semibold">Gerência de origem</label>
                <select id="source_management_unit_id" name="source_management_unit_id" class="form-select" required>
                    <option value="">Selecione</option>
                    <option value="0" <?= $sourceId === 0 ? 'selected' : '' ?>>Sem gerência</option>
                    <?php foreach ($managementUnits as $unit): ?>
                        <option value="<?= (int) $unit['id'] ?>" <?= $sourceId === (int) $unit['id'] ? 'selected' : '' ?>><?= esc($unit['name']) ?><?= $truthy($unit['is_active']) ? '' : ' (Inativa)' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-4">
                <label for="source_responsible_id" class="form-label fw-semibold">Responsável técnico atual</label>
                <select id="source_responsible_id" name="source_responsible_id" class="form-select">
                    <option value="all" <?= $sourceResponsibleId === null ? 'selected' : '' ?>>Todos</option>
                    <option value="0" <?= $sourceResponsibleId === 0 ? 'selected' : '' ?>>Sem responsável técnico</option>
                    <?php foreach ($relationships as $responsible): ?>
                        <?php if ((int) $responsible['management_unit_id'] === $sourceId): ?>
                            <option value="<?= (int) $responsible['id'] ?>" <?= $sourceResponsibleId === (int) $responsible['id'] ? 'selected' : '' ?>><?= esc($responsible['name']) ?><?= $truthy($responsible['is_active']) ? '' : ' (Inativo)' ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-2"><button type="submit" class="btn btn-brand">Carregar hosts</button></div>
        </form>
        <p class="small text-secondary mt-3 mb-0">Somente VMs ligadas e incluídas nos relatórios, da coleta mais recente.</p>
    </div>
    <?php if ($sourceId >= 0): ?>
        <div class="app-card p-4">
            <span class="app-eyebrow">Destino</span>
            <h2 class="h4 mt-2 mb-3">Migrar hosts selecionados</h2>
            <?php if ($hosts === []): ?>
                <div class="alert alert-info mb-0">Nenhum host corresponde aos filtros selecionados na coleta mais recente.</div>
            <?php else: ?>
                <p class="text-secondary">Coleta: <?= esc($date) ?>. <?= count($hosts) ?> host(s). Selecione até 500 hosts por operação.</p>
                <form method="post" action="<?= site_url('admin/host-management-migration') ?>" id="batchMigrationForm"
                      data-source-id="<?= $sourceId ?>" data-responsibles="<?= esc(json_encode($relationships, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="source_management_unit_id" value="<?= $sourceId ?>">
                    <input type="hidden" name="source_responsible_id" value="<?= $sourceResponsibleId === null ? 'all' : $sourceResponsibleId ?>">
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-4">
                            <label for="destination_management_unit_id" class="form-label fw-semibold">Gerência de destino</label>
                            <select id="destination_management_unit_id" name="destination_management_unit_id" class="form-select" required>
                                <option value="">Selecione uma gerência ativa</option>
                                <?php foreach ($managementUnits as $unit): ?>
                                    <?php if ($truthy($unit['is_active'])): ?>
                                        <option value="<?= (int) $unit['id'] ?>" <?= $sourceId === (int) $unit['id'] ? 'selected' : '' ?>><?= esc($unit['name']) ?><?= $sourceId === (int) $unit['id'] ? ' (manter gerência atual)' : '' ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-lg-4">
                            <label for="responsible_action" class="form-label fw-semibold">Responsável técnico</label>
                            <select id="responsible_action" name="responsible_action" class="form-select" required>
                                <option value="preserve">Manter quando compatível com o destino</option>
                                <option value="assign">Atribuir / substituir responsável</option>
                                <option value="clear">Remover responsável técnico</option>
                            </select>
                        </div>
                        <div class="col-12 col-lg-4" id="destinationResponsibleField" hidden>
                            <label for="destination_responsible_id" class="form-label fw-semibold">Responsável de destino</label>
                            <select id="destination_responsible_id" name="destination_responsible_id" class="form-select" disabled></select>
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input id="selectAllHosts" type="checkbox" class="form-check-input">
                        <label for="selectAllHosts" class="form-check-label fw-semibold">Selecionar todos os hosts</label>
                    </div>
                    <div class="table-responsive mb-3"><table class="table table-sm table-striped align-middle">
                        <thead><tr><th>Selecionar</th><th>Host</th><th>Sistema operacional</th><th>Responsável técnico atual</th><th>Ação</th></tr></thead>
                        <tbody>
                        <?php foreach ($hosts as $host): ?>
                            <tr>
                                <td><input name="vms[]" value="<?= esc($host['vm'], 'attr') ?>" type="checkbox" class="form-check-input host-checkbox"></td>
                                <td><?= esc($host['vm']) ?></td><td><?= esc($host['os_name']) ?></td>
                                <td><?= esc($host['technical_responsible_name'] ?? 'Sem responsável técnico') ?></td>
                                <td><a class="btn btn-sm btn-outline-secondary" href="<?= esc(site_url('reports/buscar?' . http_build_query(['date' => $date, 'q' => $host['vm']])), 'attr') ?>" target="_blank" rel="noopener">Detalhes</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                    <div class="alert alert-warning">Na opção “Manter”, responsáveis inativos ou sem vínculo com a gerência de destino serão removidos. Para alterar somente o responsável, mantenha a gerência atual e escolha “Atribuir” ou “Remover”.</div>
                    <button type="submit" class="btn btn-brand" onclick="return confirm('Aplicar a gerência e a ação de responsável técnico aos hosts selecionados?');">Migrar hosts</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('source_management_unit_id').addEventListener('change', event => {
    document.getElementById('source_responsible_id').value = 'all';
    event.target.form.submit();
});
const migrationForm = document.getElementById('batchMigrationForm');
if (migrationForm) {
    const relationships = JSON.parse(migrationForm.dataset.responsibles);
    const destination = document.getElementById('destination_management_unit_id');
    const action = document.getElementById('responsible_action');
    const responsible = document.getElementById('destination_responsible_id');
    const refreshResponsibles = () => {
        const previous = responsible.value;
        responsible.replaceChildren(new Option('Selecione um responsável ativo vinculado à gerência', ''));
        relationships.filter(row => String(row.management_unit_id) === destination.value
            && [true, 1, '1', 't', 'true'].includes(row.is_active)).forEach(row => {
                responsible.add(new Option(row.name, String(row.id)));
            });
        responsible.value = Array.from(responsible.options).some(option => option.value === previous) ? previous : '';
        const assigning = action.value === 'assign';
        document.getElementById('destinationResponsibleField').hidden = !assigning;
        responsible.disabled = !assigning;
        responsible.required = assigning;
    };
    destination.addEventListener('change', refreshResponsibles);
    action.addEventListener('change', refreshResponsibles);
    refreshResponsibles();
    const selectAll = document.getElementById('selectAllHosts');
    const checkboxes = Array.from(document.querySelectorAll('.host-checkbox'));
    const updateSelection = () => {
        selectAll.checked = checkboxes.length > 0 && checkboxes.every(box => box.checked);
        selectAll.indeterminate = checkboxes.some(box => box.checked) && !selectAll.checked;
    };
    selectAll.addEventListener('change', () => {
        checkboxes.forEach(box => { box.checked = selectAll.checked; });
        updateSelection();
    });
    checkboxes.forEach(box => box.addEventListener('change', updateSelection));
}
</script>
</body>
</html>
