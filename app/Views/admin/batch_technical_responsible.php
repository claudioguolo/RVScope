<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RVScope | Atribuir responsável técnico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="<?= base_url('favicon.svg') ?>">
    <?= view('reports/_theme') ?>
</head>
<body>
<div class="container py-4">
    <?= view('reports/_topbar', [
        'subtitle' => 'Atribuição e troca de responsável técnico em lote.',
        'activeMenu' => 'administracao',
        'breadcrumbs' => [
            ['label' => 'Início', 'url' => site_url('/')],
            ['label' => 'Administração'],
            ['label' => 'Atribuir responsável técnico', 'active' => true],
        ],
    ]) ?>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/users') ?>">Usuários e configurações</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/catalogs') ?>">Gerências e responsáveis</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/host-management-migration') ?>">Migrar hosts</a>
        <a class="btn btn-brand" href="<?= site_url('admin/host-responsible-assignment') ?>">Atribuir responsável técnico</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/operating-systems') ?>">Sistemas operacionais</a>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= esc($message) ?></div><?php endif; ?>
    <div class="app-card p-4 mb-4">
        <span class="app-eyebrow">Origem</span>
        <h1 class="h4 mt-2 mb-3">Selecionar gerência e responsável atual</h1>
        <form method="get" action="<?= site_url('admin/host-responsible-assignment') ?>" class="row g-3 align-items-end">
            <div class="col-12 col-lg-6">
                <label for="management_unit_id" class="form-label fw-semibold">Gerência</label>
                <select id="management_unit_id" name="management_unit_id" class="form-select" required>
                    <option value="">Selecione uma gerência ativa</option>
                    <?php foreach ($managementUnits as $unit): ?>
                        <option value="<?= (int) $unit['id'] ?>" <?= $managementId === (int) $unit['id'] ? 'selected' : '' ?>><?= esc($unit['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-4">
                <label for="source_responsible_id" class="form-label fw-semibold">Responsável técnico atual</label>
                <select id="source_responsible_id" name="source_responsible_id" class="form-select">
                    <option value="0" <?= $sourceId === 0 ? 'selected' : '' ?>>Sem responsável técnico</option>
                    <?php foreach ($responsibles as $responsible): ?>
                        <?php $active = in_array($responsible['is_active'], [true, 1, '1', 't', 'true'], true); ?>
                        <option value="<?= (int) $responsible['id'] ?>" <?= $sourceId === (int) $responsible['id'] ? 'selected' : '' ?>><?= esc($responsible['name']) ?><?= $active ? '' : ' (Inativo)' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-2"><button type="submit" class="btn btn-brand">Carregar hosts</button></div>
        </form>
        <p class="small text-secondary mt-3 mb-0">Somente VMs ligadas e incluídas nos relatórios, da coleta mais recente. Para atribuir um responsável, o host precisa ter uma gerência ativa. Cadastre o vínculo entre a gerência e o responsável em “Gerências e responsáveis”.</p>
    </div>
    <?php if ($managementId > 0): ?>
        <div class="app-card p-4">
            <span class="app-eyebrow">Destino</span>
            <h2 class="h4 mt-2 mb-3">Atribuir responsável aos hosts selecionados</h2>
            <?php if ($hosts === []): ?>
                <div class="alert alert-info mb-0">Nenhum host corresponde aos filtros selecionados na coleta mais recente.</div>
            <?php else: ?>
                <p class="text-secondary">Coleta: <?= esc($date) ?>. <?= count($hosts) ?> host(s). Selecione até 500 hosts por operação.</p>
                <form method="post" action="<?= site_url('admin/host-responsible-assignment') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="management_unit_id" value="<?= $managementId ?>">
                    <input type="hidden" name="source_responsible_id" value="<?= $sourceId ?>">
                    <div class="row g-3 mb-4"><div class="col-12 col-lg-8">
                        <label for="destination_responsible_id" class="form-label fw-semibold">Responsável técnico de destino</label>
                        <select id="destination_responsible_id" name="destination_responsible_id" class="form-select" required>
                            <option value="">Selecione um responsável ativo vinculado à gerência</option>
                            <?php foreach ($responsibles as $responsible): ?>
                                <?php if ((int) $responsible['id'] !== $sourceId && in_array($responsible['is_active'], [true, 1, '1', 't', 'true'], true)): ?>
                                    <option value="<?= (int) $responsible['id'] ?>"><?= esc($responsible['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div></div>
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
                    <p class="small text-secondary">A operação altera somente o responsável técnico. A gerência e os demais dados dos hosts são preservados.</p>
                    <button type="submit" class="btn btn-brand" onclick="return confirm('Atribuir o responsável técnico de destino aos hosts selecionados?');">Atribuir responsável técnico</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('management_unit_id').addEventListener('change', event => {
    document.getElementById('source_responsible_id').value = '0';
    event.target.form.submit();
});
const selectAllHosts = document.getElementById('selectAllHosts');
if (selectAllHosts) {
    const checkboxes = Array.from(document.querySelectorAll('.host-checkbox'));
    const updateSelection = () => {
        selectAllHosts.checked = checkboxes.length > 0 && checkboxes.every(box => box.checked);
        selectAllHosts.indeterminate = checkboxes.some(box => box.checked) && !selectAllHosts.checked;
    };
    selectAllHosts.addEventListener('change', () => {
        checkboxes.forEach(box => { box.checked = selectAllHosts.checked; });
        updateSelection();
    });
    checkboxes.forEach(box => box.addEventListener('change', updateSelection));
}
</script>
</body>
</html>
