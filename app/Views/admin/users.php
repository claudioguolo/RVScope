<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RVScope | Usuários</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="<?= base_url('favicon.svg') ?>">
    <meta name="application-name" content="RVScope">
    <meta name="description" content="RVScope - Gerenciamento inicial de usuários administrativos.">
    <?= view('reports/_theme') ?>
</head>
<body>
<div class="container py-4">
    <?= view('reports/_topbar', [
        'subtitle' => 'Primeiras configuracoes do espaco administrativo.',
        'activeMenu' => 'usuarios',
        'breadcrumbs' => [
            ['label' => 'Início', 'url' => site_url('/')],
            ['label' => 'Administração'],
            ['label' => 'Usuários', 'active' => true],
        ],
    ]) ?>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/email-test') ?>">Configurar teste de e-mail</a>
        <a class="btn btn-brand" href="<?= site_url('admin/users') ?>">Usuários e configurações</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/catalogs') ?>">Gerências e responsáveis</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/host-management-migration') ?>">Migrar hosts</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/host-responsible-assignment') ?>">Atribuir responsável técnico</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/operating-systems') ?>">Sistemas operacionais</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/erratas') ?>">Dados de erratas</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/coletas/seguranca') ?>">Coleta de segurança dos hosts</a>
    </div>

    <div class="app-card p-4 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-12 col-lg">
                <span class="app-eyebrow">Segurança</span>
                <h1 class="h4 mt-2 mb-2">Acesso autenticado aos relatórios</h1>
                <p class="text-secondary mb-0">
                    Quando habilitado, a página inicial e todos os relatórios exigem uma sessão
                    administrativa autenticada. Quando desabilitado, os relatórios permanecem públicos.
                </p>
            </div>
            <div class="col-12 col-lg-auto">
                <form method="post" action="<?= site_url('admin/settings/authenticated-reports') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="authenticated_reports_enabled" value="0">
                    <div class="form-check form-switch d-flex align-items-center gap-2 mb-3">
                        <input
                            class="form-check-input mt-0"
                            type="checkbox"
                            role="switch"
                            id="authenticated_reports_enabled"
                            name="authenticated_reports_enabled"
                            value="1"
                            <?= ! empty($authenticatedReportsEnabled) ? 'checked' : '' ?>
                        >
                        <label class="form-check-label fw-semibold" for="authenticated_reports_enabled">
                            Exigir login
                        </label>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Salvar configuração</button>
                </form>
            </div>
        </div>

        <?php if ($settingsError): ?>
            <div class="alert alert-danger mt-4 mb-0"><?= esc($settingsError) ?></div>
        <?php endif; ?>

        <?php if ($settingsMessage): ?>
            <div class="alert alert-success mt-4 mb-0"><?= esc($settingsMessage) ?></div>
        <?php endif; ?>
    </div>

    <div class="app-card p-4 mb-4">
        <div class="mb-4">
            <span class="app-eyebrow">Integração</span>
            <h2 class="h4 mt-2 mb-2">Active Directory via LDAPS</h2>
            <p class="text-secondary mb-0">
                Permite que usuários do domínio se autentiquem para acessar os relatórios.
                A conexão usa LDAPS com validação obrigatória do certificado TLS.
                Para uma autoridade certificadora interna, disponibilize o certificado
                em <code>certs/ad-ca.crt</code>.
            </p>
        </div>

        <?php if ($adError): ?>
            <div class="alert alert-danger"><?= esc($adError) ?></div>
        <?php endif; ?>

        <?php if ($adMessage): ?>
            <div class="alert alert-success"><?= esc($adMessage) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('admin/settings/active-directory') ?>" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="ad_enabled" value="0">

            <div class="col-12">
                <div class="form-check form-switch">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="ad_enabled"
                        name="ad_enabled"
                        value="1"
                        <?= ! empty($adConfiguration['enabled']) ? 'checked' : '' ?>
                    >
                    <label class="form-check-label fw-semibold" for="ad_enabled">
                        Habilitar autenticação pelo Active Directory
                    </label>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <label for="ad_host" class="form-label fw-semibold">Host LDAPS</label>
                <input
                    id="ad_host"
                    name="ad_host"
                    class="form-control"
                    type="text"
                    value="<?= esc((string) ($adConfiguration['host'] ?? ''), 'attr') ?>"
                    placeholder="dc01.empresa.local"
                >
                <div class="form-text">Informe somente o hostname ou IP, sem <code>ldaps://</code>.</div>
            </div>

            <div class="col-12 col-sm-4 col-lg-2">
                <label for="ad_port" class="form-label fw-semibold">Porta</label>
                <input
                    id="ad_port"
                    name="ad_port"
                    class="form-control"
                    type="number"
                    min="1"
                    max="65535"
                    value="<?= esc((string) ($adConfiguration['port'] ?? 636), 'attr') ?>"
                >
            </div>

            <div class="col-12 col-sm-8 col-lg-5">
                <label for="ad_domain" class="form-label fw-semibold">Domínio UPN</label>
                <input
                    id="ad_domain"
                    name="ad_domain"
                    class="form-control"
                    type="text"
                    value="<?= esc((string) ($adConfiguration['domain'] ?? ''), 'attr') ?>"
                    placeholder="empresa.local"
                >
                <div class="form-text">O login será enviado como <code>usuario@empresa.local</code>.</div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-brand">Salvar integração</button>
            </div>
        </form>
    </div>

    <div class="app-card p-4 mb-4">
        <div class="mb-4">
            <span class="app-eyebrow">Notificações</span>
            <h2 class="h4 mt-2 mb-2">Conta remetente SMTP</h2>
            <p class="text-secondary mb-0">
                Configure a conta que será usada como remetente das notificações do RVScope.
                A senha é criptografada antes de ser armazenada.
            </p>
        </div>

        <?php if (! $smtpEncryptionKeyConfigured): ?>
            <div class="alert alert-warning">
                Defina <code>security.settingsEncryptionKey</code> no <code>.env</code>
                antes de informar uma senha SMTP.
            </div>
        <?php endif; ?>

        <?php if ($smtpError): ?>
            <div class="alert alert-danger"><?= esc($smtpError) ?></div>
        <?php endif; ?>

        <?php if ($smtpMessage): ?>
            <div class="alert alert-success"><?= esc($smtpMessage) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('admin/settings/smtp') ?>" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="smtp_enabled" value="0">

            <div class="col-12">
                <div class="form-check form-switch">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="smtp_enabled"
                        name="smtp_enabled"
                        value="1"
                        <?= ! empty($smtpConfiguration['enabled']) ? 'checked' : '' ?>
                    >
                    <label class="form-check-label fw-semibold" for="smtp_enabled">
                        Habilitar envio de notificações por SMTP
                    </label>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <label for="smtp_host" class="form-label fw-semibold">Servidor SMTP</label>
                <input
                    id="smtp_host"
                    name="smtp_host"
                    class="form-control"
                    type="text"
                    value="<?= esc((string) ($smtpConfiguration['host'] ?? ''), 'attr') ?>"
                    placeholder="smtp.empresa.com"
                >
            </div>

            <div class="col-6 col-lg-2">
                <label for="smtp_port" class="form-label fw-semibold">Porta</label>
                <input
                    id="smtp_port"
                    name="smtp_port"
                    class="form-control"
                    type="number"
                    min="1"
                    max="65535"
                    value="<?= esc((string) ($smtpConfiguration['port'] ?? 587), 'attr') ?>"
                >
            </div>

            <div class="col-6 col-lg-2">
                <label for="smtp_crypto" class="form-label fw-semibold">Segurança</label>
                <?php $smtpCrypto = (string) ($smtpConfiguration['crypto'] ?? 'tls'); ?>
                <select id="smtp_crypto" name="smtp_crypto" class="form-select">
                    <option value="tls" <?= $smtpCrypto === 'tls' ? 'selected' : '' ?>>STARTTLS (criptografado)</option>
                    <option value="ssl" <?= $smtpCrypto === 'ssl' ? 'selected' : '' ?>>SSL/TLS</option>
                    <option value="none" <?= $smtpCrypto === '' ? 'selected' : '' ?>>Nenhuma</option>
                </select>
                <div class="form-text">Para porta 587 com criptografia, use STARTTLS.</div>
            </div>

            <div class="col-12 col-lg-3">
                <label for="smtp_username" class="form-label fw-semibold">Usuário</label>
                <input
                    id="smtp_username"
                    name="smtp_username"
                    class="form-control"
                    type="text"
                    autocomplete="off"
                    value="<?= esc((string) ($smtpConfiguration['username'] ?? ''), 'attr') ?>"
                >
            </div>

            <div class="col-12 col-lg-4">
                <label for="smtp_password" class="form-label fw-semibold">Senha</label>
                <input
                    id="smtp_password"
                    name="smtp_password"
                    class="form-control"
                    type="password"
                    autocomplete="new-password"
                    placeholder="<?= $smtpPasswordConfigured ? 'Senha já configurada; deixe vazio para manter' : 'Informe a senha SMTP' ?>"
                >
            </div>

            <div class="col-12 col-lg-4">
                <label for="smtp_from_email" class="form-label fw-semibold">E-mail remetente</label>
                <input
                    id="smtp_from_email"
                    name="smtp_from_email"
                    class="form-control"
                    type="email"
                    value="<?= esc((string) ($smtpConfiguration['from_email'] ?? ''), 'attr') ?>"
                    placeholder="rvscope@empresa.com"
                >
            </div>

            <div class="col-12 col-lg-4">
                <label for="smtp_from_name" class="form-label fw-semibold">Nome do remetente</label>
                <input
                    id="smtp_from_name"
                    name="smtp_from_name"
                    class="form-control"
                    type="text"
                    maxlength="120"
                    value="<?= esc((string) ($smtpConfiguration['from_name'] ?? 'RVScope'), 'attr') ?>"
                >
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-brand">Salvar SMTP</button>
            </div>
        </form>

        <hr class="my-4">

        <form method="post" action="<?= site_url('admin/settings/smtp/test') ?>" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-12 col-lg">
                <label for="smtp_test_recipient" class="form-label fw-semibold">Destinatário do teste</label>
                <input
                    id="smtp_test_recipient"
                    name="smtp_test_recipient"
                    class="form-control"
                    type="email"
                    placeholder="usuario@empresa.com"
                    required
                >
            </div>
            <div class="col-12 col-lg-auto">
                <button type="submit" class="btn btn-outline-secondary">Enviar e-mail de teste</button>
            </div>
        </form>
    </div>

    <div class="app-card p-4 mb-4" id="missing-host-alert">
        <h2 class="h5">Alerta diário de cadastro incompleto</h2>
        <p class="text-secondary">Envia ao e-mail do administrador as VMs da coleta mais recente sem gerência ou responsável técnico. Considera somente VMs ligadas e os sistemas operacionais selecionados nos relatórios. Usa o SMTP configurado acima.</p>
        <?php if ($missingHostAlertError): ?><div class="alert alert-danger"><?= esc($missingHostAlertError) ?></div><?php endif; ?>
        <?php if ($missingHostAlertMessage): ?><div class="alert alert-success"><?= esc($missingHostAlertMessage) ?></div><?php endif; ?>
        <?php if ($missingHostAlert['enabled'] && ! $smtpConfiguration['enabled']): ?>
            <div class="alert alert-warning">O alerta está habilitado, mas o SMTP está desabilitado. Habilite o envio SMTP para receber os avisos.</div>
        <?php endif; ?>
        <?php if ($missingHostAlertLastRun): ?>
            <?php $alertStatuses = ['sent' => 'E-mail enviado', 'empty' => 'Nenhuma pendência', 'failed' => 'Falha no envio; verifique o SMTP', 'running' => 'Entrega iniciada; se persistir, confira o servidor SMTP']; ?>
            <p class="small text-secondary">Última verificação: <?= esc($missingHostAlertLastRun['notification_date']) ?> (Cuiabá).
                <?= esc($alertStatuses[$missingHostAlertLastRun['status']] ?? 'Estado desconhecido') ?>.
                VMs com pendências: <?= (int) $missingHostAlertLastRun['vm_count'] ?>.</p>
        <?php endif; ?>
        <form method="post" action="<?= site_url('admin/settings/missing-host-alert') ?>" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-12"><div class="form-check form-switch">
                <input type="checkbox" class="form-check-input" id="missing_host_alert_enabled" name="missing_host_alert_enabled" value="1" <?= $missingHostAlert['enabled'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="missing_host_alert_enabled">Habilitar alerta diário</label>
            </div></div>
            <div class="col-12 col-lg-7">
                <label class="form-label" for="administrator_email">E-mail do administrador</label>
                <input type="email" class="form-control" id="administrator_email" name="administrator_email" maxlength="254" value="<?= esc($missingHostAlert['recipient'], 'attr') ?>" placeholder="administrador@example.org">
            </div>
            <div class="col-12 col-lg-5">
                <label class="form-label" for="missing_host_alert_time">Horário diário (America/Cuiaba)</label>
                <input type="time" class="form-control" id="missing_host_alert_time" name="missing_host_alert_time" value="<?= esc($missingHostAlert['time'], 'attr') ?>" required>
            </div>
            <div class="col-12 small text-secondary">Sem pendências, nenhum e-mail é enviado. Após um envio, as pendências restantes voltam a ser avisadas no dia seguinte. O serviço verifica o horário a cada minuto; falhas permitem nova tentativa após 15 minutos.</div>
            <div class="col-12"><button type="submit" class="btn btn-brand">Salvar alerta diário</button></div>
        </form>
        <form method="post" action="<?= site_url('admin/settings/missing-host-alert/test') ?>" class="mt-3">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary" <?= $missingHostAlert['recipient'] === '' ? 'disabled' : '' ?>>Enviar relatório de teste</button>
            <p class="small text-secondary mt-2 mb-0">Salve o destinatário antes de testar. O teste usa o e-mail salvo, pode ser enviado com o alerta diário desabilitado e não altera o agendamento. Aceita qualquer domínio de destinatário; utiliza o SMTP configurado acima.</p>
        </form>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <div class="app-card p-4 h-100">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                    <div>
                        <span class="app-eyebrow">Novo usuário</span>
                        <h1 class="h4 mt-2 mb-2">Criar usuário local</h1>
                        <p class="text-secondary mb-0">
                            Contas locais e do AD usam os mesmos perfis de autorização.
                        </p>
                    </div>
                    <div class="app-gear-badge" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M19.14 12.94c.04-.31.06-.63.06-.94s-.02-.63-.06-.94l2.03-1.58a.5.5 0 0 0 .12-.64l-1.92-3.32a.5.5 0 0 0-.6-.22l-2.39.96a7.2 7.2 0 0 0-1.63-.94l-.36-2.54a.5.5 0 0 0-.49-.42h-3.84a.5.5 0 0 0-.49.42l-.36 2.54c-.58.23-1.13.54-1.63.94l-2.39-.96a.5.5 0 0 0-.6.22L2.7 8.84a.5.5 0 0 0 .12.64l2.03 1.58c-.04.31-.06.63-.06.94s.02.63.06.94L2.82 14.52a.5.5 0 0 0-.12.64l1.92 3.32a.5.5 0 0 0 .6.22l2.39-.96c.5.4 1.05.71 1.63.94l.36 2.54a.5.5 0 0 0 .49.42h3.84a.5.5 0 0 0 .49-.42l.36-2.54c.58-.23 1.13-.54 1.63-.94l2.39.96a.5.5 0 0 0 .6-.22l1.92-3.32a.5.5 0 0 0-.12-.64l-2.03-1.58ZM12 15.5A3.5 3.5 0 1 1 12 8a3.5 3.5 0 0 1 0 7.5Z"/>
                        </svg>
                    </div>
                </div>

                <?php if ($errorMessage): ?>
                    <div class="alert alert-danger"><?= esc($errorMessage) ?></div>
                <?php endif; ?>

                <?php if ($createdMessage): ?>
                    <div class="alert alert-success"><?= esc($createdMessage) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('admin/users') ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <label for="display_name" class="form-label fw-semibold">Nome</label>
                        <input id="display_name" name="display_name" class="form-control" type="text" required>
                    </div>
                    <div class="col-12">
                        <label for="username" class="form-label fw-semibold">Usuário</label>
                        <input id="username" name="username" class="form-control" type="text" placeholder="admin.local" required>
                    </div>
                    <div class="col-12">
                        <label for="password" class="form-label fw-semibold">Senha</label>
                        <input id="password" name="password" class="form-control" type="password" minlength="8" required>
                    </div>
                    <div class="col-12">
                        <label for="role" class="form-label fw-semibold">Perfil</label>
                        <select id="role" name="role" class="form-select">
                            <option value="user">Usuário</option>
                            <option value="editor">Editor</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex flex-column flex-sm-row gap-2 pt-2">
                        <button type="submit" class="btn btn-brand">Criar usuário</button>
                        <a href="<?= site_url('/') ?>" class="btn btn-outline-secondary">Voltar ao início</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="app-card p-4 h-100">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <span class="app-eyebrow">Acessos</span>
                        <h2 class="h4 mt-2 mb-1">Usuários cadastrados</h2>
                        <p class="text-secondary mb-0">
                            Sessão atual: <strong><?= esc($currentUser) ?></strong>
                        </p>
                    </div>
                    <form method="post" action="<?= site_url('admin/logout') ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-secondary">Sair</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                        <tr>
                            <th>Usuário</th>
                            <th>Nome</th>
                            <th>Origem</th>
                            <th>Perfil</th>
                            <th>Último login</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $userFormId = 'user-permissions-' . (int) ($user['id'] ?? 0); ?>
                            <tr>
                                <td class="fw-semibold"><?= esc((string) ($user['username'] ?? '')) ?></td>
                                <td><?= esc((string) ($user['display_name'] ?? '')) ?></td>
                                <td><?= (string) ($user['auth_source'] ?? 'local') === 'ad' ? 'AD' : 'Local' ?></td>
                                <td>
                                    <?php $userRole = (string) ($user['role'] ?? 'user'); ?>
                                    <select name="role" form="<?= esc($userFormId, 'attr') ?>" class="form-select form-select-sm" aria-label="Perfil de <?= esc((string) ($user['username'] ?? ''), 'attr') ?>">
                                        <option value="user" <?= $userRole === 'user' ? 'selected' : '' ?>>Usuário</option>
                                        <option value="editor" <?= $userRole === 'editor' ? 'selected' : '' ?>>Editor</option>
                                        <option value="admin" <?= $userRole === 'admin' ? 'selected' : '' ?>>Administrador</option>
                                    </select>
                                </td>
                                <td><?= esc((string) (($user['last_login_at'] ?? '') ?: 'Nunca acessou')) ?></td>
                                <td>
                                    <form id="<?= esc($userFormId, 'attr') ?>" method="post" action="<?= site_url('admin/users/' . (int) ($user['id'] ?? 0)) ?>">
                                        <?= csrf_field() ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <select name="is_active" class="form-select form-select-sm" aria-label="Status de <?= esc((string) ($user['username'] ?? ''), 'attr') ?>">
                                                <option value="1" <?= (int) ($user['is_active'] ?? 0) === 1 ? 'selected' : '' ?>>Ativo</option>
                                                <option value="0" <?= (int) ($user['is_active'] ?? 0) !== 1 ? 'selected' : '' ?>>Inativo</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Salvar</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
