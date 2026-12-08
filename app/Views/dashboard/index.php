<?php if (session()->get('peran') === 'admin'): ?>
    <?= $this->include('admin/dashboard') ?>
<?php else: ?>
    <?= $this->include('anggota/dashboard') ?>
<?php endif; ?>