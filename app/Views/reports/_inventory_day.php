                                <div class="d-flex justify-content-end mb-3">
                                    <a class="btn btn-brand" href="<?= site_url('reports/vm?date=' . urlencode($day['reference_date']) . '&export=csv') ?>">Exportar CSV</a>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped align-middle">
                                        <thead>
                                        <tr>
                                            <th>Sistema Operacional</th>
                                            <th class="text-end">Quantidade de VMs</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($day['items'] as $row): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= site_url('reports/detail?date=' . urlencode($day['reference_date']) . '&os=' . urlencode($row['os_name'])) ?>">
                                                        <?= esc($row['os_name']) ?>
                                                    </a>
                                                    <?php $newVmCount = (int) ($row['new_vm_count'] ?? 0); ?>
                                                    <?php $removedVmCount = (int) ($row['removed_vm_count'] ?? 0); ?>
                                                    <?php if ($newVmCount > 0): ?>
                                                        <span class="badge text-bg-danger ms-2" title="<?= esc($newVmCount . ($newVmCount === 1 ? ' VM nova' : ' VMs novas'), 'attr') ?>">
                                                            <?= esc($newVmCount) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($removedVmCount > 0): ?>
                                                        <span class="badge text-bg-secondary ms-2" title="<?= esc($removedVmCount . ($removedVmCount === 1 ? ' VM removida' : ' VMs removidas'), 'attr') ?>">
                                                            -<?= esc($removedVmCount) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end"><?= esc($row['vm_count']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                        <tr class="table-light fw-semibold">
                                            <td>Total</td>
                                            <td class="text-end"><?= esc($day['total']) ?></td>
                                        </tr>
                                        </tfoot>
                                    </table>
                                </div>
