<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $rwList
 * @var list<array<string, mixed>> $rtList
 * @var list<array<string, mixed>> $users
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Manajemen Akun Pengurus</h1>
        <p class="updated-at">Buat akun dan atur peran serta wilayah akses (`super_admin`, `admin_kelurahan`, `admin_rw`, `admin_rt`).</p>
    </div>
</div>

<section class="card panel" style="margin-bottom:1.25rem;">
    <div class="panel-header">
        <h2>Daftar Akun Terdaftar</h2>
        <span class="panel-subtitle"><?= e(count($users)) ?> akun</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Scope Wilayah</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?= e($u['nama']) ?></strong></td>
                        <td><code><?= e($u['username']) ?></code></td>
                        <td><span class="pill pill-info"><?= e($u['role']) ?></span></td>
                        <td>
                            <?php
                            if ($u['nomor_rt'] !== null) {
                                echo e(sprintf('RW %02d / RT %02d', (int) $u['nomor_rw'], (int) $u['nomor_rt']));
                            } elseif ($u['nomor_rw'] !== null) {
                                echo e(sprintf('RW %02d', (int) $u['nomor_rw']));
                            } else {
                                echo e($u['nama_kelurahan'] ?? 'Semua Wilayah');
                            }
                            ?>
                        </td>
                        <td>
                            <span class="pill <?= !empty($u['is_active']) ? 'pill-success' : 'pill-danger' ?>">
                                <?= !empty($u['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td><?= e($u['last_login_at'] ?? '-') ?></td>
                        <td class="text-right">
                            <?php if ((int) $u['id'] !== (int) ($user['id'] ?? 0)): ?>
                                <form method="post" action="/admin/users/toggle" style="display:inline;">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= e((int) $u['id']) ?>">
                                    <button type="submit" class="btn-outline btn-sm"><?= !empty($u['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                </form>
                            <?php else: ?>
                                <span class="updated-at">Anda</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card panel">
    <div class="panel-header">
        <h2>Buat Akun Pengurus Baru</h2>
    </div>
    <form method="post" action="/admin/users/store">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-grid">
            <div class="form-field">
                <label for="u_nama">Nama Lengkap *</label>
                <input id="u_nama" name="nama" type="text" class="form-control" required>
            </div>
            <div class="form-field">
                <label for="u_username">Username *</label>
                <input id="u_username" name="username" type="text" class="form-control" required>
            </div>
            <div class="form-field">
                <label for="u_email">Email (opsional)</label>
                <input id="u_email" name="email" type="email" class="form-control">
            </div>
            <div class="form-field">
                <label for="u_pass">Password *</label>
                <input id="u_pass" name="password" type="password" class="form-control" required minlength="6">
            </div>
            <div class="form-field">
                <label for="u_role">Role</label>
                <select id="u_role" name="role" class="form-control">
                    <option value="admin_rt">Admin RT</option>
                    <option value="admin_rw">Admin RW</option>
                    <option value="admin_kelurahan">Admin Kelurahan</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
            <div class="form-field">
                <label for="u_rw">Scope RW (untuk Admin RW / RT)</label>
                <select id="u_rw" name="rw_id" class="form-control">
                    <option value="">— Tidak dibatasi —</option>
                    <?php foreach ($rwList as $rw): ?>
                        <option value="<?= e((int) $rw['id']) ?>">RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="u_rt">Scope RT (khusus Admin RT)</label>
                <select id="u_rt" name="rt_id" class="form-control">
                    <option value="">— Tidak dibatasi —</option>
                    <?php foreach ($rtList as $rt): ?>
                        <option value="<?= e((int) $rt['id']) ?>">RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">+ Buat Akun</button>
        </div>
    </form>
</section>

<?php render_site_footer($appConfig); ?>
