<?php
/**
 * View Utama Modul Pembayaran Siswa (Group Keuangan)
 * Tabs: dashboard | broadcast | history | surat | wa_gateway
 */
$waIsConn = !empty($waConnection['connected']);
$waStatusText = (string)($waConnection['status'] ?? 'offline');
$waPhone = $waConnection['phone'] ?? null;
$waDelaySec = max(0, (int)($waSettings['delay_seconds'] ?? 2));
$schoolConfigs = $schoolConfigs ?? PembayaranSiswaModel::getSystemSchoolConfigs();
$bendaharaInfo = $bendaharaInfo ?? PembayaranSiswaModel::getBendaharaInfo();
$importedStudentOptions = $importedStudentOptions ?? [];
$nextNomorTagihan = $nextNomorTagihan ?? PembayaranSiswaModel::generateNextNomorSurat('tagihan', 'SD');
$nextNomorPanggilanByUnit = $nextNomorPanggilanByUnit ?? [];
?>
<div class="space-y-6 pb-10">

    <!-- Header Modul -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                    Group Keuangan
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $waIsConn ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' ?>">
                    <?= $waIsConn ? '🟢 WA Keuangan Terhubung (+' . e($waPhone ?: 'Aktif') . ')' : '🟡 WA Keuangan: ' . strtoupper(e($waStatusText)) ?>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Modul Pembayaran Siswa</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Broadcast tagihan Excel, riwayat penagihan terbanyak per siswa, Surat Tagihan &amp; Surat Panggilan Kepala Sekolah, serta WA Gateway khusus Keuangan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="<?= url('pembayaran-siswa?tab=dashboard') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors <?= $activeTab === 'dashboard' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                📊 Dashboard
            </a>
            <a href="<?= url('pembayaran-siswa?tab=broadcast') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors <?= $activeTab === 'broadcast' ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                🚀 Broadcast Tagihan
            </a>
            <a href="<?= url('pembayaran-siswa?tab=history') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors <?= $activeTab === 'history' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                🕒 Riwayat Penagihan
            </a>
            <a href="<?= url('pembayaran-siswa?tab=surat') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors <?= $activeTab === 'surat' ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                📄 Surat Tagihan &amp; Panggilan
            </a>
            <a href="<?= url('pembayaran-siswa?tab=wa_gateway') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors <?= $activeTab === 'wa_gateway' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                📡 WA Gateway
            </a>
        </div>
    </div>

    <?php if ($activeTab === 'dashboard'): ?>
        <!-- ══════════ TAB 1: DASHBOARD ══════════ -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[10.5px] font-bold text-slate-400 uppercase">Master ID Pembayaran</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= number_format($dashboardData['total_master']) ?></div>
                <div class="text-[11px] text-slate-500 mt-1"><strong class="text-emerald-700"><?= number_format($dashboardData['master_with_wa']) ?></strong> punya No. WA</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-sky-200/80 shadow-xs">
                <div class="text-[10.5px] font-bold text-sky-600 uppercase">Batch Import</div>
                <div class="text-2xl font-extrabold text-sky-700 mt-1"><?= number_format($dashboardData['total_batch']) ?></div>
                <div class="text-[11px] text-slate-500 mt-1"><strong><?= number_format($dashboardData['total_items']) ?></strong> baris tagihan</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-emerald-200/80 shadow-xs">
                <div class="text-[10.5px] font-bold text-emerald-600 uppercase">WA Terkirim</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-1"><?= number_format($dashboardData['sent_items']) ?></div>
                <div class="text-[11px] text-slate-500 mt-1">Antrean: <strong class="text-amber-600"><?= number_format($dashboardData['pending_items']) ?></strong></div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-indigo-200/80 shadow-xs">
                <div class="text-[10.5px] font-bold text-indigo-600 uppercase">Siswa Ditagih</div>
                <div class="text-2xl font-extrabold text-indigo-700 mt-1"><?= number_format($dashboardData['total_siswa_ditagih'] ?? 0) ?></div>
                <div class="text-[11px] text-slate-500 mt-1">Tercatat di riwayat</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-amber-200/80 shadow-xs">
                <div class="text-[10.5px] font-bold text-amber-600 uppercase">Surat Tagihan</div>
                <div class="text-2xl font-extrabold text-amber-700 mt-1"><?= number_format($dashboardData['total_surat_tagihan'] ?? 0) ?></div>
                <div class="text-[11px] text-slate-500 mt-1">Resmi tercetak</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-rose-200/80 shadow-xs">
                <div class="text-[10.5px] font-bold text-rose-600 uppercase">Surat Panggilan</div>
                <div class="text-2xl font-extrabold text-rose-700 mt-1"><?= number_format($dashboardData['total_surat_panggilan'] ?? 0) ?></div>
                <div class="text-[11px] text-slate-500 mt-1">Oleh Kepala Sekolah</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Kartu Status Server WA Keuangan -->
            <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 rounded-3xl p-6 text-white shadow-lg flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-extrabold bg-white/10 border border-white/15">
                        <span class="w-2 h-2 rounded-full <?= $waIsConn ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' ?>"></span>
                        Server Khusus Keuangan (Port 8002)
                    </span>
                    <h2 class="text-lg font-extrabold"><?= e($waSettings['server_name'] ?: 'WA Gateway Keuangan BIP') ?></h2>
                    <p class="text-xs text-slate-300 leading-relaxed">
                        <?= e($waConnection['message'] ?? 'Status server WA Keuangan.') ?>
                    </p>
                </div>
                <div class="space-y-2 pt-3 border-t border-white/10">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-400">Nomor Tertaut</span>
                        <span class="font-mono font-bold text-emerald-300"><?= $waPhone ? ('+' . e($waPhone)) : 'Belum Tertaut' ?></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-400">Mode Gateway</span>
                        <span class="font-bold text-white"><?= strtoupper(e($waSettings['provider'] ?? 'self_hosted')) ?></span>
                    </div>
                    <div class="pt-2 flex gap-2">
                        <a href="<?= url('pembayaran-siswa?tab=wa_gateway') ?>" class="flex-1 text-center px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold transition-colors">
                            Kelola WA Gateway
                        </a>
                        <a href="<?= url('pembayaran-siswa?tab=broadcast') ?>" class="flex-1 text-center px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-colors">
                            Buat Broadcast
                        </a>
                    </div>
                </div>
            </div>

            <!-- Riwayat Batch Broadcast Terbaru -->
            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Riwayat Batch Broadcast Tagihan Terbaru</h3>
                        <p class="text-xs text-slate-500">Klik batch untuk membuka preview &amp; kirim ulang tagihan.</p>
                    </div>
                    <a href="<?= url('pembayaran-siswa?tab=broadcast') ?>" class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-bold">
                        + Import Excel Baru
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10.5px] border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Nama Batch &amp; Periode</th>
                                <th class="py-3 px-3 text-center">Total</th>
                                <th class="py-3 px-3 text-center">Terkirim</th>
                                <th class="py-3 px-3 text-center">Antrean</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($dashboardData['recent_batches'])): ?>
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-slate-400">
                                        Belum ada batch broadcast tagihan. Buka tab <strong>Broadcast Tagihan</strong> untuk mengimport file Excel.
                                    </td>
                                </tr>
                            <?php else: foreach ($dashboardData['recent_batches'] as $rb): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4">
                                        <div class="font-extrabold text-slate-900"><?= e($rb['nama_batch']) ?></div>
                                        <div class="text-[10.5px] text-slate-400">
                                            <?= e($rb['kode_batch']) ?> &bull; <?= e($rb['periode_label'] ?: '-') ?> &bull; <?= date('d/m/Y H:i', strtotime($rb['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-center font-bold text-slate-800"><?= (int)$rb['real_total'] ?></td>
                                    <td class="py-3 px-3 text-center font-extrabold text-emerald-700"><?= (int)$rb['real_sent'] ?></td>
                                    <td class="py-3 px-3 text-center font-bold text-amber-700"><?= (int)$rb['real_pending'] ?></td>
                                    <td class="py-3 px-4 text-right">
                                        <a href="<?= url('pembayaran-siswa?tab=broadcast&batch_id=' . (int)$rb['id']) ?>"
                                           class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold">
                                            Buka
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Baris Dashboard 2: Siswa Paling Banyak Ditagih + Riwayat Surat Terbaru -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Top Siswa Paling Banyak Ditagih -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">🔥 Siswa Paling Banyak Ditagih</h3>
                        <p class="text-xs text-slate-500">Diurutkan otomatis dari frekuensi penagihan (Import + Surat) tertinggi.</p>
                    </div>
                    <a href="<?= url('pembayaran-siswa?tab=history') ?>" class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold shrink-0">
                        Lihat Semua &rarr;
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10.5px] border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3 text-center w-10">#</th>
                                <th class="py-2.5 px-3">Siswa &amp; ID</th>
                                <th class="py-2.5 px-3 text-center">Total Ditagih</th>
                                <th class="py-2.5 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($dashboardData['top_billed_students'])): ?>
                                <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada riwayat penagihan siswa.</td></tr>
                            <?php else: foreach ($dashboardData['top_billed_students'] as $idx => $tb): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3 text-center font-black <?= $idx === 0 ? 'text-rose-600' : ($idx === 1 ? 'text-amber-600' : 'text-slate-400') ?>">
                                        #<?= $idx + 1 ?>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-extrabold text-slate-900"><?= e($tb['nama_siswa'] ?: $tb['id_pembayaran']) ?></div>
                                        <div class="text-[10.5px] text-slate-500 font-mono">
                                            <?= e($tb['id_pembayaran']) ?> &bull; <?= e($tb['unit_resolved']) ?><?= !empty($tb['kelas']) ? (' • ' . e($tb['kelas'])) : '' ?>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-rose-50 text-rose-700 border border-rose-200">
                                            <?= (int)$tb['total_penagihan'] ?>x
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            WA: <?= (int)$tb['total_wa_sent'] ?> &bull; Surat: <?= (int)$tb['total_surat'] ?>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                        <button type="button" onclick="openSiswaHistoryModal('<?= e($tb['id_pembayaran']) ?>')"
                                                class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold cursor-pointer text-[11px]">
                                            Riwayat
                                        </button>
                                        <button type="button" onclick="openGenerateSuratModal('panggilan_kepsek', null, '<?= e($tb['id_pembayaran']) ?>')"
                                                class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer text-[11px]">
                                            Panggilan
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Riwayat Surat Resmi Terbaru -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">📄 Riwayat Surat Tagihan &amp; Panggilan Terbaru</h3>
                        <p class="text-xs text-slate-500">Surat resmi tercetak beserta nama Kepala Sekolah dari Pengaturan Sistem.</p>
                    </div>
                    <a href="<?= url('pembayaran-siswa?tab=surat') ?>" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold shrink-0">
                        Kelola Surat &rarr;
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10.5px] border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">Nomor &amp; Jenis</th>
                                <th class="py-2.5 px-3">Siswa</th>
                                <th class="py-2.5 px-3 text-right">Cetak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($dashboardData['recent_surat'])): ?>
                                <tr><td colspan="3" class="py-8 text-center text-slate-400">Belum ada surat tagihan atau surat panggilan yang diterbitkan.</td></tr>
                            <?php else: foreach ($dashboardData['recent_surat'] as $rs): $isPgl = ($rs['jenis_surat'] === 'panggilan_kepsek'); ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $isPgl ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-sky-50 text-sky-700 border border-sky-200' ?>">
                                            <?= $isPgl ? ('Panggilan Ke-' . PembayaranSiswaModel::toRoman((int)$rs['panggilan_ke'])) : 'Surat Tagihan' ?>
                                        </span>
                                        <div class="font-mono font-bold text-slate-800 text-[11px] mt-0.5"><?= e($rs['nomor_surat']) ?></div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-slate-900"><?= e($rs['nama_siswa'] ?: $rs['id_pembayaran']) ?></div>
                                        <div class="text-[10.5px] text-slate-400"><?= e($rs['unit']) ?> &bull; <?= date('d/m/Y', strtotime($rs['tanggal_surat'])) ?></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        <a href="<?= url('pembayaran-siswa/surat/cetak?id=' . (int)$rs['id']) ?>" target="_blank"
                                           class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[11px]">
                                            🖨️ Cetak
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($activeTab === 'broadcast'): ?>
        <!-- ══════════ TAB 2: BROADCAST TAGIHAN ══════════ -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- Kiri (4 col): Import Excel Tagihan + Master ID + Daftar Batch -->
            <div class="xl:col-span-4 space-y-5">
                <!-- Card Import Excel Broadcast -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">1. Import Excel Tagihan</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Format kolom: <code>no</code>, <code>id_pembayaran</code>, <code>nama_siswa</code>, <code>unit</code>, <code>kelas</code>, <code>no_wa</code>, <code>text_1</code> s/d <code>text_5</code> (<code>no_wa</code> opsional bila sudah di Master Keuangan).
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="<?= url('pembayaran-siswa/template-broadcast') ?>" data-no-pjax
                           class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition-colors">
                            📥 Download Format Excel
                        </a>
                        <button type="button" onclick="openMasterModal()"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold cursor-pointer transition-colors">
                            📇 Master ID (<?= number_format($dashboardData['total_master']) ?>)
                        </button>
                    </div>

                    <form method="POST" action="<?= url('pembayaran-siswa/broadcast/import') ?>" enctype="multipart/form-data" data-no-pjax class="space-y-3 pt-2 border-t border-slate-100 text-xs">
                        <?= CSRF::field() ?>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Batch Tagihan *</label>
                            <input type="text" name="nama_batch" required placeholder="Misal: Tagihan SPP Desember 2026"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none focus:border-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Periode / Keterangan</label>
                            <input type="text" name="periode_label" value="<?= e(date('F Y')) ?>" placeholder="Desember 2026"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none focus:border-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">File Excel (.xlsx / .xls / .csv) *</label>
                            <input type="file" name="excel_file" accept=".xlsx,.xls,.csv" required
                                   class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-sky-50 file:text-sky-700 file:font-bold border border-slate-200 rounded-xl p-1.5 bg-slate-50">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-extrabold shadow-xs cursor-pointer transition-colors">
                            ⬆️ Import &amp; Muat Data Tagihan
                        </button>
                    </form>
                </div>

                <!-- Card Daftar Batch Import -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                        <h3 class="text-xs font-extrabold text-slate-700 uppercase">Daftar Batch Tagihan (<?= count($batchList) ?>)</h3>
                    </div>
                    <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                        <?php if (empty($batchList)): ?>
                            <div class="p-6 text-center text-xs text-slate-400">Belum ada batch import.</div>
                        <?php else: foreach ($batchList as $bl):
                            $isSel = ((int)$bl['id'] === (int)$selectedBatchId);
                        ?>
                            <div class="p-3.5 flex items-start justify-between gap-2 <?= $isSel ? 'bg-sky-50/80 border-l-4 border-sky-600' : 'hover:bg-slate-50' ?>">
                                <a href="<?= url('pembayaran-siswa?tab=broadcast&batch_id=' . (int)$bl['id']) ?>" class="min-w-0 flex-1">
                                    <div class="font-extrabold text-xs text-slate-900 truncate"><?= e($bl['nama_batch']) ?></div>
                                    <div class="text-[10.5px] text-slate-500 mt-0.5">
                                        <?= (int)$bl['real_sent'] ?>/<?= (int)$bl['real_total'] ?> terkirim
                                        <?php if ((int)$bl['real_no_phone'] > 0): ?>
                                            &bull; <span class="text-rose-600 font-bold"><?= (int)$bl['real_no_phone'] ?> tanpa WA</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                                <form method="POST" action="<?= url('pembayaran-siswa/broadcast/delete') ?>" data-no-pjax
                                      onsubmit="return confirm('Hapus batch tagihan ini beserta seluruh barisnya?')">
                                    <?= CSRF::field() ?>
                                    <input type="hidden" name="batch_id" value="<?= (int)$bl['id'] ?>">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10.5px] font-bold cursor-pointer" title="Hapus batch">✕</button>
                                </form>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <!-- Kanan (8 col): Template Selector text_1..text_5 + Live Preview + Tabel Penerima & Broadcast Queue -->
            <div class="xl:col-span-8 space-y-5">
                <?php if (!$selectedBatch): ?>
                    <div class="bg-white rounded-3xl p-12 border border-slate-200/80 text-center space-y-3">
                        <div class="w-16 h-16 mx-auto rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-3xl">📑</div>
                        <h3 class="text-base font-extrabold text-slate-800">Import Excel untuk Memulai Broadcast Tagihan</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            Download format Excel di panel kiri (<code>no</code>, <code>id_pembayaran</code>, <code>nama_siswa</code>, <code>unit</code>, <code>kelas</code>, <code>no_wa</code>, <code>text_1</code> s/d <code>text_5</code>), isi data tagihan dari Keuangan, lalu upload untuk mengatur template &amp; memilih text mana saja yang ingin ditampilkan.
                        </p>
                    </div>
                <?php else:
                    $activeFieldsNow = $selectedBatch['active_fields'] ?? ['text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
                    $samplePreviewItem = !empty($batchItems) ? $batchItems[0] : [
                        'no_urut' => 1, 'id_pembayaran' => '20260001', 'nama_siswa' => 'Contoh Siswa', 'kelas' => '3 Abdurrahman', 'no_wa' => '6281234567890',
                        'text_1' => 'Contoh isi text_1', 'text_2' => 'Contoh isi text_2', 'text_3' => 'Contoh isi text_3', 'text_4' => 'Contoh isi text_4', 'text_5' => 'Contoh isi text_5'
                    ];
                ?>
                    <!-- Card 2: Template Broadcast & Pilih text_1..text_5 -->
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">2. Template Broadcast &amp; Pilih Kolom Teks</h2>
                                <p class="text-[11px] text-slate-500">
                                    Batch aktif: <strong class="text-slate-800"><?= e($selectedBatch['nama_batch']) ?></strong> &bull; Centang <code>text_1</code>–<code>text_5</code> yang ingin dimunculkan di pesan WA.
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-mono text-[10.5px] font-bold">
                                <?= e($selectedBatch['kode_batch']) ?>
                            </span>
                        </div>

                        <form method="POST" action="<?= url('pembayaran-siswa/broadcast/template') ?>" id="formBroadcastTemplate" class="grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="batch_id" value="<?= (int)$selectedBatch['id'] ?>">

                            <div class="lg:col-span-7 space-y-3">
                                <!-- Toggle Pilih text_1..text_5 -->
                                <div class="p-3 rounded-2xl bg-sky-50/70 border border-sky-200 space-y-2">
                                    <div class="text-[11px] font-extrabold text-sky-900 uppercase">Pilih Text dari Excel yang Ditampilkan:</div>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach (['text_1', 'text_2', 'text_3', 'text_4', 'text_5'] as $tf):
                                            $isChecked = in_array($tf, $activeFieldsNow, true);
                                        ?>
                                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-sky-200 font-bold text-slate-800 cursor-pointer shadow-2xs">
                                                <input type="checkbox" name="active_fields[]" value="<?= $tf ?>"
                                                       <?= $isChecked ? 'checked' : '' ?>
                                                       onchange="updateBroadcastLivePreview()"
                                                       class="w-4 h-4 rounded text-sky-600 ps-field-cb">
                                                <span><?= $tf ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1 text-[10.5px] text-slate-500">
                                        <span>Sisipkan variabel:</span>
                                        <?php foreach (['{id_pembayaran}', '{nama_siswa}', '{kelas}', '{text_1}', '{text_2}', '{text_3}', '{text_4}', '{text_5}', '{text_fields}'] as $varTag): ?>
                                            <button type="button" onclick="insertTemplateVar('<?= $varTag ?>')"
                                                    class="px-2 py-0.5 rounded-md bg-white hover:bg-sky-100 border border-slate-200 font-mono text-[10px] font-bold text-sky-800 cursor-pointer">
                                                <?= $varTag ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Isi Template Pesan WhatsApp</label>
                                    <textarea name="template_pesan" id="ps_template_pesan" rows="8" oninput="updateBroadcastLivePreview()"
                                              class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white font-mono text-xs leading-relaxed outline-none focus:border-sky-500"><?= e($selectedBatch['template_pesan']) ?></textarea>
                                </div>

                                <div class="flex items-center justify-end gap-2">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold cursor-pointer">
                                        💾 Simpan Template &amp; Pilihan Text
                                    </button>
                                </div>
                            </div>

                            <!-- Live WhatsApp Preview -->
                            <div class="lg:col-span-5 flex flex-col">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="font-extrabold text-slate-700">📱 Preview Pesan WA</span>
                                    <span id="ps_preview_who" class="text-[10.5px] font-bold text-sky-700 truncate max-w-[170px]">
                                        ID: <?= e($samplePreviewItem['id_pembayaran']) ?>
                                    </span>
                                </div>
                                <div class="flex-1 rounded-2xl bg-[#e5ddd5] p-3.5 border border-slate-200 overflow-y-auto max-h-[310px]">
                                    <div class="bg-[#dcf8c6] rounded-2xl rounded-tl-xs p-3 shadow-xs text-[11.5px] text-slate-800 whitespace-pre-wrap leading-relaxed" id="ps_live_preview_box"></div>
                                    <?php if (trim((string)($waSettings['footer_note'] ?? '')) !== ''): ?>
                                        <div class="mt-2 text-[10px] text-slate-500 italic">+ Footer otomatis: <?= e($waSettings['footer_note']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Card 3: Daftar Data Tagihan & Kirim Broadcast -->
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div class="p-5 border-b border-slate-100 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-sm font-extrabold text-slate-900">3. Daftar Penerima &amp; Kirim Broadcast Tagihan</h2>
                                    <p class="text-[11px] text-slate-500">
                                        Jeda kirim aman: <strong><?= $waDelaySec ?> detik/pesan</strong> via <strong><?= e($waSettings['server_name'] ?: 'WA Gateway Keuangan BIP') ?></strong>.
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="selectPendingItems(true)"
                                            class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                        ☑️ Pilih Siap Kirim
                                    </button>
                                    <button type="button" id="btnStartBroadcast" onclick="startBroadcastQueue()"
                                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                                        🚀 Kirim Broadcast Terpilih (<span id="ps_selected_cnt">0</span>)
                                    </button>
                                    <button type="button" id="btnStopBroadcast" onclick="stopBroadcastQueue()"
                                            class="hidden px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold cursor-pointer">
                                        ⏹️ Hentikan
                                    </button>
                                </div>
                            </div>

                            <!-- Live Progress Bar Broadcast -->
                            <div id="ps_progress_wrap" class="hidden p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2 text-xs">
                                <div class="flex items-center justify-between font-bold text-emerald-900">
                                    <span id="ps_progress_label">Memulai pengiriman broadcast...</span>
                                    <span id="ps_progress_stats" class="font-mono">0 / 0</span>
                                </div>
                                <div class="w-full h-2.5 bg-emerald-200/70 rounded-full overflow-hidden">
                                    <div id="ps_progress_bar" class="h-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
                                </div>
                            </div>

                            <!-- Filter & Search -->
                            <form method="GET" action="<?= url('pembayaran-siswa') ?>" class="flex flex-wrap items-center gap-2 text-xs">
                                <input type="hidden" name="tab" value="broadcast">
                                <input type="hidden" name="batch_id" value="<?= (int)$selectedBatch['id'] ?>">
                                <input type="text" name="q" value="<?= e($itemSearch) ?>" placeholder="🔍 Cari ID Pembayaran, nama, No. WA, atau text..."
                                       class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none focus:border-sky-500">
                                <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold outline-none">
                                    <option value="">Semua Status</option>
                                    <option value="pending" <?= $itemFilterStatus === 'pending' ? 'selected' : '' ?>>Siap Kirim (Pending)</option>
                                    <option value="sent" <?= $itemFilterStatus === 'sent' ? 'selected' : '' ?>>Sudah Terkirim</option>
                                    <option value="failed" <?= $itemFilterStatus === 'failed' ? 'selected' : '' ?>>Gagal Kirim</option>
                                    <option value="no_phone" <?= $itemFilterStatus === 'no_phone' ? 'selected' : '' ?>>Belum Ada No. WA</option>
                                </select>
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white font-bold cursor-pointer">Cari</button>
                            </form>
                        </div>

                        <div class="overflow-x-auto max-h-[540px]">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10.5px] border-b border-slate-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="py-3 px-3 text-center w-10">
                                            <input type="checkbox" id="ps_chk_all" onchange="toggleCheckAllItems(this.checked)" class="w-4 h-4 rounded text-emerald-600">
                                        </th>
                                        <th class="py-3 px-3 w-10">No</th>
                                        <th class="py-3 px-3">ID Pembayaran &amp; WA</th>
                                        <th class="py-3 px-3">Isi text_1 s/d text_5</th>
                                        <th class="py-3 px-3 text-center">Status</th>
                                        <th class="py-3 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (empty($batchItems)): ?>
                                        <tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data baris tagihan pada filter ini.</td></tr>
                                    <?php else: foreach ($batchItems as $it):
                                        $iid = (int)$it['id'];
                                        $hasPhone = trim((string)($it['no_wa'] ?? '')) !== '';
                                    ?>
                                        <tr class="hover:bg-slate-50/70 align-top" id="ps_row_<?= $iid ?>">
                                            <td class="py-3 px-3 text-center">
                                                <input type="checkbox" value="<?= $iid ?>"
                                                       data-status="<?= e($it['status']) ?>"
                                                       data-has-phone="<?= $hasPhone ? '1' : '0' ?>"
                                                       onchange="updateSelectedItemsCount()"
                                                       <?= !$hasPhone ? 'disabled' : '' ?>
                                                       class="w-4 h-4 rounded text-emerald-600 ps-item-cb">
                                            </td>
                                            <td class="py-3 px-3 font-bold text-slate-400"><?= (int)$it['no_urut'] ?></td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                <div class="font-mono font-extrabold text-slate-900"><?= e($it['id_pembayaran']) ?></div>
                                                <?php if (!empty($it['nama_siswa'])): ?>
                                                    <div class="text-[11px] font-bold text-slate-700"><?= e($it['nama_siswa']) ?></div>
                                                <?php endif; ?>
                                                <div class="mt-1 flex items-center gap-1.5" id="ps_phone_cell_<?= $iid ?>">
                                                    <?php if ($hasPhone): ?>
                                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[10.5px] font-bold">
                                                            +<?= e($it['no_wa']) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <button type="button" onclick="promptSetPhone(<?= $iid ?>, '<?= e($it['id_pembayaran']) ?>')"
                                                                class="px-2 py-0.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[10.5px] font-bold cursor-pointer">
                                                            + Isi No. WA
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 max-w-md">
                                                <div class="space-y-0.5 text-[11px]">
                                                    <?php foreach (['text_1', 'text_2', 'text_3', 'text_4', 'text_5'] as $tf):
                                                        if (trim((string)($it[$tf] ?? '')) !== ''): ?>
                                                            <div class="truncate max-w-sm" title="<?= e($it[$tf]) ?>">
                                                                <span class="px-1 py-0.2 rounded bg-slate-100 text-slate-500 font-mono text-[9.5px] font-bold mr-1"><?= $tf ?></span>
                                                                <span class="text-slate-700"><?= e($it[$tf]) ?></span>
                                                            </div>
                                                    <?php endif; endforeach; ?>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 text-center whitespace-nowrap" id="ps_status_cell_<?= $iid ?>">
                                                <?php if ($it['status'] === 'sent'): ?>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Terkirim</span>
                                                    <?php if (!empty($it['sent_at'])): ?>
                                                        <div class="text-[9.5px] text-slate-400 mt-0.5"><?= date('d/m H:i', strtotime($it['sent_at'])) ?></div>
                                                    <?php endif; ?>
                                                <?php elseif ($it['status'] === 'failed'): ?>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200" title="<?= e($it['last_error'] ?? '') ?>">✕ Gagal</span>
                                                <?php elseif ($it['status'] === 'no_phone'): ?>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-slate-100 text-slate-500 border border-slate-200">Tanpa WA</span>
                                                <?php else: ?>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200">Siap Kirim</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <div class="flex flex-wrap items-center justify-end gap-1">
                                                    <button type="button" onclick='previewItemInBox(<?= json_encode($it, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                            class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer text-[11px]" title="Preview pesan WA">
                                                        Preview
                                                    </button>
                                                    <?php if ($hasPhone): ?>
                                                        <button type="button" onclick="sendSingleItemNow(<?= $iid ?>, this)"
                                                                class="px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold cursor-pointer transition-colors text-[11px]">
                                                            Kirim
                                                        </button>
                                                    <?php endif; ?>
                                                    <button type="button" onclick="openGenerateSuratModal('tagihan', <?= $iid ?>, '<?= e($it['id_pembayaran']) ?>')"
                                                            class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 font-bold cursor-pointer transition-colors text-[11px]" title="Generate Surat Tagihan dari baris ini">
                                                        📄 Tagihan
                                                    </button>
                                                    <button type="button" onclick="openGenerateSuratModal('panggilan_kepsek', <?= $iid ?>, '<?= e($it['id_pembayaran']) ?>')"
                                                            class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold cursor-pointer transition-colors text-[11px]" title="Generate Surat Panggilan Kepala Sekolah">
                                                        📩 Panggilan
                                                    </button>
                                                    <button type="button" onclick="openSiswaHistoryModal('<?= e($it['id_pembayaran']) ?>')"
                                                            class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 font-bold cursor-pointer transition-colors text-[11px]" title="Lihat Riwayat Penagihan Siswa">
                                                        🕒
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modal Kelola Master ID Pembayaran Keuangan -->
        <div id="modalMasterPembayaran" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden my-6">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">📇 Master ID Pembayaran &amp; Kontak WA (Keuangan)</h3>
                        <p class="text-xs text-slate-500">Import daftar <code>id_pembayaran</code> &amp; <code>no_wa</code> dari Bagian Keuangan agar upload tagihan bulanan otomatis cocok.</p>
                    </div>
                    <button type="button" onclick="closeMasterModal()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 cursor-pointer">✕</button>
                </div>
                <div class="p-6 space-y-5 max-h-[78vh] overflow-y-auto text-xs">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Import Excel Master -->
                        <form method="POST" action="<?= url('pembayaran-siswa/master/import') ?>" enctype="multipart/form-data" data-no-pjax
                              class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 space-y-3">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="batch_id" value="<?= (int)$selectedBatchId ?>">
                            <div class="flex items-center justify-between">
                                <span class="font-extrabold text-indigo-950">Import Excel Master ID</span>
                                <a href="<?= url('pembayaran-siswa/template-master') ?>" data-no-pjax class="text-[11px] font-bold text-indigo-700 hover:underline">📥 Format Excel</a>
                            </div>
                            <input type="file" name="master_file" accept=".xlsx,.xls,.csv" required
                                   class="w-full text-xs bg-white border border-indigo-200 rounded-xl p-1.5">
                            <button type="submit" class="w-full py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
                                ⬆️ Import Master ID Pembayaran
                            </button>
                        </form>

                        <!-- Tambah 1 Master Manual -->
                        <form method="POST" action="<?= url('pembayaran-siswa/master/store') ?>" data-no-pjax
                              class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="batch_id" value="<?= (int)$selectedBatchId ?>">
                            <div class="font-extrabold text-slate-800">Tambah / Update 1 Data Manual</div>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="id_pembayaran" required placeholder="ID Pembayaran *" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white">
                                <input type="text" name="no_wa" required placeholder="No. WA (08...) *" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white">
                                <input type="text" name="nama_siswa" placeholder="Nama Siswa" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white">
                                <input type="text" name="kelas" placeholder="Kelas / Unit" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                            <button type="submit" class="w-full py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold cursor-pointer">
                                + Simpan Kontak ID
                            </button>
                        </form>
                    </div>

                    <!-- Daftar Master Tersimpan -->
                    <div class="border border-slate-200 rounded-2xl overflow-hidden">
                        <div class="max-h-64 overflow-y-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-200 sticky top-0">
                                    <tr>
                                        <th class="py-2.5 px-3">ID Pembayaran</th>
                                        <th class="py-2.5 px-3">Nama Siswa</th>
                                        <th class="py-2.5 px-3">Kelas</th>
                                        <th class="py-2.5 px-3">No. WA</th>
                                        <th class="py-2.5 px-3 text-right">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (empty($masterList)): ?>
                                        <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada Master ID Pembayaran Keuangan.</td></tr>
                                    <?php else: foreach ($masterList as $ml): ?>
                                        <tr>
                                            <td class="py-2 px-3 font-mono font-bold text-slate-900"><?= e($ml['id_pembayaran']) ?></td>
                                            <td class="py-2 px-3 font-semibold text-slate-700"><?= e($ml['nama_siswa'] ?: '-') ?></td>
                                            <td class="py-2 px-3 text-slate-500"><?= e($ml['kelas'] ?: '-') ?></td>
                                            <td class="py-2 px-3 font-mono text-emerald-700 font-bold"><?= !empty($ml['no_wa']) ? ('+' . e($ml['no_wa'])) : '-' ?></td>
                                            <td class="py-2 px-3 text-right">
                                                <form method="POST" action="<?= url('pembayaran-siswa/master/delete') ?>" data-no-pjax class="inline"
                                                      onsubmit="return confirm('Hapus Master ID ini?')">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="batch_id" value="<?= (int)$selectedBatchId ?>">
                                                    <input type="hidden" name="id" value="<?= (int)$ml['id'] ?>">
                                                    <button type="submit" class="px-2 py-0.5 rounded bg-rose-50 text-rose-600 font-bold cursor-pointer">✕</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($activeTab === 'history'): ?>
        <!-- ══════════ TAB 3: RIWAYAT PENAGIHAN PER SISWA (URUTAN PALING BANYAK DITAGIH) ══════════ -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900">🕒 Riwayat Penagihan Siswa (Diurutkan dari Paling Banyak Ditagih)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Merekam otomatis setiap kali siswa masuk import Excel tagihan, broadcast WA, Surat Tagihan, dan Surat Panggilan Kepala Sekolah.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <?php
                    $cetakRekapUrl = url('pembayaran-siswa/history/cetak-rekap?' . http_build_query([
                        'hq'    => $historySearch ?? '',
                        'hunit' => $historyUnit ?? '',
                        'hsort' => $historySort ?? 'most_billed',
                    ]));
                    ?>
                    <a href="<?= e($cetakRekapUrl) ?>" target="_blank"
                       class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-700 text-white text-xs font-extrabold shadow-xs">
                        🖨️ Cetak Rekap Laporan Kepsek
                    </a>
                    <button type="button" onclick="openGenerateSuratModal('tagihan', null, '')"
                            class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-extrabold cursor-pointer shadow-xs">
                        + Buat Surat Tagihan
                    </button>
                    <button type="button" onclick="openGenerateSuratModal('panggilan_kepsek', null, '')"
                            class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold cursor-pointer shadow-xs">
                        + Buat Surat Panggilan Kepsek
                    </button>
                </div>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="<?= url('pembayaran-siswa') ?>" class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                <input type="hidden" name="tab" value="history">
                <div class="lg:col-span-5">
                    <label class="block text-[10.5px] font-bold text-slate-500 uppercase mb-1">Cari Siswa / ID Pembayaran / Kelas / No WA</label>
                    <input type="text" name="hq" value="<?= e($historySearch ?? '') ?>" placeholder="Ketik ID pembayaran, nama siswa, atau kelas..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:ring-2 focus:ring-indigo-500/30 outline-none">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[10.5px] font-bold text-slate-500 uppercase mb-1">Unit Sekolah</label>
                    <select name="hunit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold">
                        <option value="">Semua Unit</option>
                        <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $uOpt): ?>
                            <option value="<?= $uOpt ?>" <?= ($historyUnit ?? '') === $uOpt ? 'selected' : '' ?>><?= $uOpt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-[10.5px] font-bold text-slate-500 uppercase mb-1">Urutkan Berdasarkan</label>
                    <select name="hsort" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold">
                        <option value="most_billed" <?= ($historySort ?? 'most_billed') === 'most_billed' ? 'selected' : '' ?>>🔥 Paling Banyak Ditagih (Total)</option>
                        <option value="most_wa" <?= ($historySort ?? '') === 'most_wa' ? 'selected' : '' ?>>💬 WA Terkirim Terbanyak</option>
                        <option value="most_import" <?= ($historySort ?? '') === 'most_import' ? 'selected' : '' ?>>📥 Paling Sering Di-Import</option>
                        <option value="most_surat" <?= ($historySort ?? '') === 'most_surat' ? 'selected' : '' ?>>📄 Surat Tagihan/Panggilan Terbanyak</option>
                        <option value="latest" <?= ($historySort ?? '') === 'latest' ? 'selected' : '' ?>>🕒 Terakhir Ditagih</option>
                    </select>
                </div>
                <div class="lg:col-span-2 flex gap-1.5">
                    <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer">
                        Terapkan
                    </button>
                    <a href="<?= url('pembayaran-siswa?tab=history') ?>" class="py-2 px-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-600 text-xs font-bold">
                        Reset
                    </a>
                </div>
            </form>

            <!-- Tabel Ranking Penagihan -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10.5px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 text-center w-12">Rank</th>
                            <th class="py-3 px-3">ID Pembayaran &amp; Siswa</th>
                            <th class="py-3 px-3 text-center">Total Penagihan</th>
                            <th class="py-3 px-3">Rincian Frekuensi</th>
                            <th class="py-3 px-3">Tagihan Terakhir (Import)</th>
                            <th class="py-3 px-4 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($historyRanking)): ?>
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    Belum ada riwayat penagihan siswa. Import Excel di tab <strong>Broadcast Tagihan</strong> terlebih dahulu.
                                </td>
                            </tr>
                        <?php else: foreach ($historyRanking as $rankIdx => $hr):
                            $rankNo = $rankIdx + 1;
                            $rankBadgeClass = match ($rankNo) {
                                1 => 'bg-rose-600 text-white shadow-xs',
                                2 => 'bg-amber-500 text-white shadow-xs',
                                3 => 'bg-orange-400 text-white shadow-xs',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl font-black text-[11px] <?= $rankBadgeClass ?>">
                                        #<?= $rankNo ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($hr['nama_siswa'] ?: '(Belum ada nama di Master)') ?></div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span class="font-mono font-bold text-[11px] text-sky-700 bg-sky-50 px-1.5 py-0.5 rounded"><?= e($hr['id_pembayaran']) ?></span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]"><?= e($hr['unit_resolved']) ?></span>
                                        <?php if (!empty($hr['kelas'])): ?>
                                            <span class="text-[11px] text-slate-500"><?= e($hr['kelas']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($hr['no_wa'])): ?>
                                        <div class="text-[10.5px] font-mono text-emerald-700 mt-0.5">+<?= e($hr['no_wa']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex flex-col items-center px-3 py-1 rounded-2xl <?= $hr['total_penagihan'] >= 3 ? 'bg-rose-50 border border-rose-200 text-rose-700' : 'bg-indigo-50 border border-indigo-200 text-indigo-700' ?>">
                                        <span class="text-base font-black leading-none"><?= (int)$hr['total_penagihan'] ?>x</span>
                                        <span class="text-[9.5px] font-bold uppercase mt-0.5">Ditagih</span>
                                    </div>
                                    <?php if (!empty($hr['last_billed_at']) && $hr['last_billed_at'] !== '1970-01-01 00:00:00'): ?>
                                        <div class="text-[10px] text-slate-400 mt-1"><?= date('d/m/Y H:i', strtotime($hr['last_billed_at'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <div class="flex flex-wrap gap-1.5 text-[10.5px]">
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold">
                                            📥 Import: <?= (int)$hr['total_import'] ?>x
                                        </span>
                                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                                            💬 WA Terkirim: <?= (int)$hr['total_wa_sent'] ?>x
                                        </span>
                                        <span class="px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 font-bold">
                                            📄 Surat Tagihan: <?= (int)$hr['total_surat_tagihan'] ?>x
                                        </span>
                                        <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold">
                                            📩 Panggilan Kepsek: <?= (int)$hr['total_surat_panggilan'] ?>x
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 max-w-xs">
                                    <?php if (!empty($hr['latest_batch_name'])): ?>
                                        <div class="text-[10.5px] font-bold text-slate-500 mb-0.5"><?= e($hr['latest_batch_name']) ?></div>
                                    <?php endif; ?>
                                    <?php
                                    $previewSnips = array_filter([
                                        $hr['latest_text_1'] ?? '',
                                        $hr['latest_text_2'] ?? '',
                                        $hr['latest_text_3'] ?? '',
                                    ], static fn($v) => trim((string)$v) !== '');
                                    ?>
                                    <?php if (!empty($previewSnips)): ?>
                                        <?php foreach (array_slice($previewSnips, 0, 2) as $sn): ?>
                                            <div class="truncate text-[11px] text-slate-700" title="<?= e($sn) ?>">&bull; <?= e($sn) ?></div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-slate-400 text-[11px]">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                        <button type="button" onclick="openSiswaHistoryModal('<?= e($hr['id_pembayaran']) ?>')"
                                                class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer text-[11px]">
                                            🕒 Detail Riwayat
                                        </button>
                                        <a href="<?= url('pembayaran-siswa/history/cetak?id_pembayaran=' . urlencode((string)$hr['id_pembayaran'])) ?>" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[11px]" title="Cetak Laporan Detail Riwayat ke Kepala Sekolah">
                                            🖨️ Cetak Laporan
                                        </a>
                                        <button type="button" onclick="openGenerateSuratModal('tagihan', <?= (int)($hr['latest_item_id'] ?: 0) ?>, '<?= e($hr['id_pembayaran']) ?>')"
                                                class="px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 font-bold cursor-pointer transition-colors text-[11px]">
                                            📄 Surat Tagihan
                                        </button>
                                        <button type="button" onclick="openGenerateSuratModal('panggilan_kepsek', <?= (int)($hr['latest_item_id'] ?: 0) ?>, '<?= e($hr['id_pembayaran']) ?>')"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold cursor-pointer transition-colors text-[11px]">
                                            📩 Panggilan Kepsek
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($activeTab === 'surat'): ?>
        <!-- ══════════ TAB 4: SURAT TAGIHAN & SURAT PANGGILAN KEPALA SEKOLAH + HISTORY ══════════ -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Panel Aksi Generate Surat -->
            <div class="lg:col-span-7 bg-gradient-to-br from-slate-900 via-slate-900 to-sky-950 rounded-3xl p-6 text-white shadow-lg flex flex-col justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold text-sky-200">
                        📄 Generator Surat Resmi A4 (Otomatis Tersimpan ke History)
                    </span>
                    <h2 class="text-xl font-black mt-2.5">Surat Tagihan &amp; Surat Panggilan Kepala Sekolah</h2>
                    <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                        Generate surat resmi langsung berdasarkan data siswa hasil import Excel (<code>text_1</code>–<code>text_5</code>).
                        Kop surat, nomor surat otomatis, serta <strong>Nama Kepala Sekolah diambil langsung dari Pengaturan Sistem</strong> sesuai unit sekolah siswa.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5 pt-2">
                    <button type="button" onclick="openGenerateSuratModal('tagihan', null, '')"
                            class="px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs font-black cursor-pointer shadow-md transition-colors">
                        📄 + Generate Surat Tagihan
                    </button>
                    <button type="button" onclick="openGenerateSuratModal('panggilan_kepsek', null, '')"
                            class="px-4 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-black cursor-pointer shadow-md transition-colors">
                        📩 + Generate Surat Panggilan Kepsek
                    </button>
                </div>
            </div>

            <!-- Panel Referensi Kepala Sekolah dari Pengaturan Sistem -->
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">🏫 Kepala Sekolah Aktif (Pengaturan Sistem)</h3>
                        <p class="text-[11px] text-slate-500">Digunakan otomatis pada tanda tangan surat per unit.</p>
                    </div>
                    <a href="<?= url('pengaturan-sistem?tab=identitas') ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold shrink-0">
                        Ubah di Pengaturan
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $uKey):
                        $sc = $schoolConfigs[$uKey] ?? [];
                    ?>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                            <div class="text-[10px] font-extrabold text-sky-700 uppercase"><?= e($uKey) ?> &bull; <?= e($sc['kode_unit'] ?? '') ?></div>
                            <div class="font-extrabold text-slate-900 truncate mt-0.5"><?= e(($sc['kepala_sekolah'] ?? '') ?: '(Belum diatur)') ?></div>
                            <div class="text-[10px] text-slate-400 truncate"><?= e($sc['nama_sekolah'] ?? '') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Tabel History Surat Resmi -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">🗂️ History Surat Tagihan &amp; Surat Panggilan</h3>
                    <p class="text-xs text-slate-500">Seluruh surat yang pernah di-generate tersimpan permanen dan dapat dicetak ulang kapan saja.</p>
                </div>
                <form method="GET" action="<?= url('pembayaran-siswa') ?>" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="surat">
                    <select name="sjenis" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold bg-white">
                        <option value="">Semua Jenis Surat</option>
                        <option value="tagihan" <?= ($suratFilterJenis ?? '') === 'tagihan' ? 'selected' : '' ?>>📄 Surat Tagihan</option>
                        <option value="panggilan_kepsek" <?= ($suratFilterJenis ?? '') === 'panggilan_kepsek' ? 'selected' : '' ?>>📩 Surat Panggilan Kepsek</option>
                    </select>
                    <select name="sunit" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold bg-white">
                        <option value="">Semua Unit</option>
                        <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $uOpt): ?>
                            <option value="<?= $uOpt ?>" <?= ($suratFilterUnit ?? '') === $uOpt ? 'selected' : '' ?>><?= $uOpt ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="sq" value="<?= e($suratSearch ?? '') ?>" placeholder="Cari nomor surat / siswa..."
                           class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs w-48">
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-700 text-white text-xs font-bold cursor-pointer">
                        Filter
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10.5px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Nomor &amp; Tanggal Surat</th>
                            <th class="py-3 px-3">Jenis Surat</th>
                            <th class="py-3 px-3">Siswa &amp; Unit</th>
                            <th class="py-3 px-3">Kepala Sekolah / Penandatangan</th>
                            <th class="py-3 px-3">Ringkasan / Jadwal</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($suratList)): ?>
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    Belum ada riwayat surat. Klik tombol <strong>+ Generate Surat Tagihan</strong> atau <strong>+ Generate Surat Panggilan Kepsek</strong> di atas.
                                </td>
                            </tr>
                        <?php else: foreach ($suratList as $sl):
                            $isPgl = ($sl['jenis_surat'] === 'panggilan_kepsek');
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-mono font-extrabold text-slate-900"><?= e($sl['nomor_surat']) ?></div>
                                    <div class="text-[10.5px] text-slate-400 mt-0.5">
                                        <?= PembayaranSiswaModel::formatTanggalIndo($sl['tanggal_surat']) ?>
                                        <?php if (!empty($sl['creator_name'])): ?> &bull; oleh <?= e($sl['creator_name']) ?><?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <?php if ($isPgl): ?>
                                        <span class="px-2.5 py-1 rounded-full text-[10.5px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                            📩 Panggilan Kepsek Ke-<?= PembayaranSiswaModel::toRoman((int)$sl['panggilan_ke']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-1 rounded-full text-[10.5px] font-extrabold bg-sky-50 text-sky-700 border border-sky-200">
                                            📄 Surat Tagihan
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($sl['nama_siswa'] ?: '-') ?></div>
                                    <div class="text-[10.5px] text-slate-500">
                                        <span class="font-mono font-bold text-sky-700"><?= e($sl['id_pembayaran']) ?></span>
                                        &bull; <span class="font-bold"><?= e($sl['unit']) ?></span>
                                        <?php if (!empty($sl['kelas'])): ?> &bull; <?= e($sl['kelas']) ?><?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="font-bold text-slate-800"><?= e($sl['kepala_sekolah_nama'] ?: '-') ?></div>
                                    <div class="text-[10.5px] text-slate-400">
                                        <?= $isPgl ? 'Kepala Sekolah (' . e($sl['unit']) . ')' : ('Kepsek &amp; ' . e($sl['penandatangan_keuangan_nama'] ?: 'Bagian Keuangan')) ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 max-w-xs">
                                    <?php if ($isPgl): ?>
                                        <div class="font-semibold text-rose-700 text-[11px]">
                                            📅 <?= e($sl['jadwal_hari_tanggal'] ?: '-') ?> <?= e($sl['jadwal_waktu'] ? ('• ' . $sl['jadwal_waktu']) : '') ?>
                                        </div>
                                        <div class="truncate text-[10.5px] text-slate-500" title="<?= e($sl['jadwal_tempat'] ?? '') ?>">
                                            📍 <?= e($sl['jadwal_tempat'] ?: '-') ?>
                                        </div>
                                    <?php else: ?>
                                        <?php if (!empty($sl['total_tagihan_teks'])): ?>
                                            <div class="font-bold text-slate-800 text-[11px]"><?= e($sl['total_tagihan_teks']) ?></div>
                                        <?php elseif (!empty($sl['text_1'])): ?>
                                            <div class="truncate text-[11px] text-slate-700" title="<?= e($sl['text_1']) ?>"><?= e($sl['text_1']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($sl['jatuh_tempo'])): ?>
                                            <div class="text-[10.5px] text-amber-700 font-semibold">Jatuh Tempo: <?= e($sl['jatuh_tempo']) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="<?= url('pembayaran-siswa/surat/cetak?id=' . (int)$sl['id']) ?>" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[11px]">
                                            🖨️ Cetak A4
                                        </a>
                                        <button type="button" onclick="openSiswaHistoryModal('<?= e($sl['id_pembayaran']) ?>')"
                                                class="px-2 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] cursor-pointer" title="Lihat Riwayat Siswa">
                                            🕒
                                        </button>
                                        <form method="POST" action="<?= url('pembayaran-siswa/surat/delete') ?>" data-no-pjax class="inline"
                                              onsubmit="return confirm('Hapus riwayat surat <?= e($sl['nomor_surat']) ?>?')">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="surat_id" value="<?= (int)$sl['id'] ?>">
                                            <button type="submit" class="px-2 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-[11px] cursor-pointer" title="Hapus">
                                                ✕
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <!-- ══════════ TAB 3: WA GATEWAY KHUSUS KEUANGAN (PORT 8002 — TERPISAH DARI PENGATURAN SISTEM) ══════════ -->
        <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-sky-950 to-emerald-950 text-white p-6 sm:p-8 shadow-xl border border-emerald-500/20">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-bold">
                        <span id="psWaHeroDot" class="w-2.5 h-2.5 rounded-full <?= $waIsConn ? 'bg-emerald-400 animate-ping' : ($waStatusText === 'qr_ready' ? 'bg-amber-400 animate-pulse' : 'bg-rose-400') ?>"></span>
                        <span id="psWaHeroStatus"><?= $waIsConn ? 'TERHUBUNG (CONNECTED)' : ($waStatusText === 'qr_ready' ? 'MENUNGGU SCAN QR CODE' : 'SERVER WA KEUANGAN OFFLINE') ?></span>
                        <span class="text-white/40">&bull;</span>
                        <span class="font-mono text-emerald-200">Port 8002 (Terpisah)</span>
                    </div>
                    <h2 class="text-2xl font-black tracking-tight"><?= e($waSettings['server_name'] ?: 'WA Gateway Keuangan BIP') ?></h2>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Server WhatsApp Gateway <strong>khusus Bagian Keuangan / Pembayaran Siswa</strong>. Memiliki sesi login &amp; nomor WhatsApp sendiri yang sepenuhnya terpisah dari WA Gateway Pengaturan Sistem (Port 8001).
                    </p>
                </div>
                <div class="bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/15 shrink-0 min-w-[220px]">
                    <div class="text-[10.5px] font-bold text-slate-300 uppercase">Nomor WA Keuangan</div>
                    <div id="psWaHeroPhone" class="text-base font-mono font-extrabold text-white mt-1">
                        <?= $waPhone ? ('+' . e($waPhone)) : 'Belum Tertaut' ?>
                    </div>
                    <div id="psWaHeroSub" class="text-[11px] text-emerald-300 mt-0.5">
                        <?= $waIsConn ? 'Siap Kirim Broadcast Tagihan' : 'Perlu Scan QR WhatsApp Keuangan' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Koneksi Scan QR Code (Mode Self-Hosted Port 8002) -->
        <?php if (($waSettings['provider'] ?? 'self_hosted') === 'self_hosted'): ?>
            <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">📡 Koneksi WhatsApp Khusus Keuangan (Scan QR Code — Port 8002)</h3>
                        <p class="text-xs text-slate-500">Folder server mandiri: <code>wa-server-keuangan/</code> (sesi auth terpisah di <code>auth_info_keuangan/</code>).</p>
                    </div>
                    <button type="button" onclick="pollKeuanganWaStatus(true)"
                            class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer">
                        🔄 Segarkan Status / QR
                    </button>
                </div>

                <div class="p-6 sm:p-8">
                    <!-- State Offline -->
                    <div id="psWaStateOffline" class="<?= $waStatusText === 'offline' ? '' : 'hidden' ?> max-w-xl mx-auto text-center space-y-4 py-4">
                        <div class="w-16 h-16 mx-auto rounded-3xl bg-rose-100 text-rose-600 flex items-center justify-center text-3xl">⚠️</div>
                        <div>
                            <h4 class="text-lg font-extrabold text-slate-900">Server WA Gateway Keuangan (Port 8002) Belum Aktif</h4>
                            <p class="text-xs text-slate-500 mt-1">Klik tombol di bawah untuk menyalakan server khusus Keuangan di background, atau jalankan via PM2: <code>pm2 start wa-server-keuangan/ecosystem.config.js</code>.</p>
                        </div>
                        <button type="button" id="btnPsWaStart" onclick="startKeuanganWaServer()"
                                class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md cursor-pointer">
                            ▶️ Nyalakan Server WA Keuangan (Port 8002)
                        </button>
                    </div>

                    <!-- State Connected -->
                    <div id="psWaStateConnected" class="<?= $waIsConn ? '' : 'hidden' ?> max-w-xl mx-auto text-center space-y-4 py-4">
                        <div class="p-6 rounded-3xl bg-emerald-50 border border-emerald-200 space-y-3">
                            <div class="w-16 h-16 mx-auto rounded-full bg-emerald-500 text-white flex items-center justify-center text-3xl font-bold shadow-md">✓</div>
                            <h4 class="text-lg font-extrabold text-emerald-950">WA Gateway Keuangan Siap Digunakan!</h4>
                            <div class="text-sm font-mono font-extrabold text-emerald-800" id="psWaConnPhone"><?= $waPhone ? ('+' . e($waPhone)) : '-' ?></div>
                            <p class="text-xs text-emerald-700">Akun WhatsApp khusus Keuangan sudah terhubung dan siap mengirim broadcast tagihan siswa.</p>
                            <div class="pt-2">
                                <button type="button" onclick="logoutKeuanganWaServer()"
                                        class="px-5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                    🔌 Putuskan Koneksi / Ganti Nomor WA
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- State Scan QR -->
                    <div id="psWaStateQr" class="<?= (!$waIsConn && $waStatusText !== 'offline') ? '' : 'hidden' ?> grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 flex flex-col items-center text-center space-y-3">
                            <div class="p-4 rounded-3xl bg-slate-900 border-2 border-emerald-500/40 shadow-xl">
                                <div class="w-64 h-64 bg-white rounded-2xl flex items-center justify-center overflow-hidden">
                                    <img id="psWaQrImg" src="" alt="QR WA Keuangan" class="w-full h-full object-contain p-2 hidden">
                                    <div id="psWaQrSpinner" class="flex flex-col items-center gap-2 p-4">
                                        <div class="w-9 h-9 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
                                        <span class="text-xs font-bold text-slate-500">Menyiapkan QR Code Port 8002...</span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs font-bold text-slate-600">Scan menggunakan WhatsApp HP Bagian Keuangan</p>
                        </div>
                        <div class="lg:col-span-7 space-y-3 text-xs">
                            <h4 class="text-lg font-extrabold text-slate-900">Cara Menautkan WhatsApp Bagian Keuangan</h4>
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200"><strong>1.</strong> Buka aplikasi <strong>WhatsApp</strong> di HP khusus Bagian Keuangan.</div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200"><strong>2.</strong> Pilih menu <strong>Perangkat Tertaut (Linked Devices)</strong> → <strong>Tautkan Perangkat</strong>.</div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200"><strong>3.</strong> Arahkan kamera ke QR Code di samping — status otomatis berubah menjadi <strong>TERHUBUNG</strong>.</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Pengaturan Server + Test Kirim WA -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <form method="POST" action="<?= url('pembayaran-siswa/wa/settings') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-4 text-xs">
                <?= CSRF::field() ?>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">⚙️ Konfigurasi Server WA Gateway Keuangan</h3>
                    <p class="text-[11px] text-slate-500">Pengaturan ini berdiri sendiri dan tidak memengaruhi WA Gateway Pengaturan Sistem.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Server</label>
                        <input type="text" name="server_name" value="<?= e($waSettings['server_name'] ?? 'WA Gateway Keuangan BIP') ?>"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Mode Provider</label>
                        <select name="provider" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold outline-none">
                            <option value="self_hosted" <?= ($waSettings['provider'] ?? 'self_hosted') === 'self_hosted' ? 'selected' : '' ?>>Self-Hosted Scan QR (Port 8002)</option>
                            <option value="fonnte" <?= ($waSettings['provider'] ?? '') === 'fonnte' ? 'selected' : '' ?>>Fonnte API</option>
                            <option value="wablas" <?= ($waSettings['provider'] ?? '') === 'wablas' ? 'selected' : '' ?>>Wablas API</option>
                            <option value="custom" <?= ($waSettings['provider'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom REST Server</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">URL Server WA Keuangan</label>
                        <input type="text" name="api_url" value="<?= e($waSettings['api_url'] ?? 'http://127.0.0.1:8002') ?>"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">API Key / Token (Opsional)</label>
                        <input type="text" name="api_key" value="<?= e($waSettings['api_key'] ?? '') ?>" placeholder="Kosongkan untuk Self-Hosted"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jeda Antar Broadcast (Detik)</label>
                        <input type="number" name="delay_seconds" min="0" max="30" value="<?= (int)($waSettings['delay_seconds'] ?? 2) ?>"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold outline-none">
                    </div>
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer pt-4">
                        <input type="checkbox" name="enabled" value="1" <?= ($waSettings['enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded text-emerald-600">
                        <span>Aktifkan WA Gateway Keuangan</span>
                    </label>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Footer Otomatis Pesan (Opsional)</label>
                    <input type="text" name="footer_note" value="<?= e($waSettings['footer_note'] ?? '') ?>"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                </div>

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                    💾 Simpan Konfigurasi WA Keuangan
                </button>
            </form>

            <!-- Test Kirim WA -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-4 text-xs">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">🧪 Uji Coba Kirim Pesan WA Keuangan</h3>
                    <p class="text-[11px] text-slate-500">Pastikan pesan terkirim melalui nomor WhatsApp Keuangan sebelum menjalankan broadcast massal.</p>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nomor WA Tujuan</label>
                    <input type="text" id="ps_test_phone" placeholder="Contoh: 081234567890"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white font-mono outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pesan Tes</label>
                    <textarea id="ps_test_msg" rows="4" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none">Assalamu'alaikum, ini adalah pesan uji coba dari Server WA Gateway Keuangan Portal BIP (Port 8002).</textarea>
                </div>
                <div id="ps_test_res" class="hidden p-3 rounded-xl text-xs font-bold"></div>
                <button type="button" id="btnPsTestSend" onclick="sendKeuanganWaTest()"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">
                    📤 Kirim Pesan Uji Coba
                </button>
            </div>
        </div>

        <!-- Log Pengiriman WA Keuangan -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900">📜 Riwayat Log Pengiriman WA Keuangan (40 Terbaru)</h3>
                <?php if (!empty($waLogs)): ?>
                    <form method="POST" action="<?= url('pembayaran-siswa/wa/logs/clear') ?>" data-no-pjax onsubmit="return confirm('Bersihkan semua log pengiriman WA Keuangan?')">
                        <?= CSRF::field() ?>
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">Bersihkan Log</button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="py-2.5 px-4">Waktu</th>
                            <th class="py-2.5 px-3">ID Pembayaran</th>
                            <th class="py-2.5 px-3">No. WA</th>
                            <th class="py-2.5 px-3">Cuplikan Pesan</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($waLogs)): ?>
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada riwayat pengiriman WA Keuangan.</td></tr>
                        <?php else: foreach ($waLogs as $lg): ?>
                            <tr>
                                <td class="py-2.5 px-4 whitespace-nowrap text-slate-500"><?= date('d/m/Y H:i:s', strtotime($lg['created_at'])) ?></td>
                                <td class="py-2.5 px-3 font-mono font-bold text-slate-800"><?= e($lg['id_pembayaran'] ?: '-') ?></td>
                                <td class="py-2.5 px-3 font-mono text-slate-700"><?= e($lg['phone_number']) ?></td>
                                <td class="py-2.5 px-3 max-w-md truncate text-slate-600" title="<?= e($lg['message']) ?>"><?= e(mb_substr($lg['message'], 0, 90)) ?></td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $lg['status'] === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                        <?= strtoupper(e($lg['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- ══════════ MODAL GLOBAL 1: GENERATE SURAT TAGIHAN & SURAT PANGGILAN KEPALA SEKOLAH ══════════ -->
    <div id="modalGenerateSurat" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden my-6">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <h3 id="gsModalTitle" class="text-base font-extrabold text-slate-900">📄 Generate Surat Tagihan Resmi</h3>
                    <p id="gsModalSubtitle" class="text-xs text-slate-500">Data rincian tagihan ditarik dari hasil import Excel &amp; nama Kepala Sekolah otomatis dari Pengaturan Sistem.</p>
                </div>
                <button type="button" onclick="closeGenerateSuratModal()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 cursor-pointer shrink-0">✕</button>
            </div>

            <form id="formGenerateSurat" method="POST" action="<?= url('pembayaran-siswa/surat/generate') ?>" data-no-pjax class="p-6 space-y-4 max-h-[82vh] overflow-y-auto text-xs">
                <?= CSRF::field() ?>
                <input type="hidden" name="return_tab" value="<?= e($activeTab) ?>">
                <input type="hidden" name="batch_id" id="gs_batch_id" value="">
                <input type="hidden" name="item_id" id="gs_item_id" value="">
                <input type="hidden" name="ajax" value="1">

                <!-- Switch Jenis Surat -->
                <div class="grid grid-cols-2 gap-2 p-1.5 rounded-2xl bg-slate-100">
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_surat" value="tagihan" id="gs_jenis_tagihan" checked onchange="onSuratJenisChange()" class="peer hidden">
                        <div class="py-2.5 px-3 rounded-xl text-center font-extrabold text-slate-600 peer-checked:bg-sky-600 peer-checked:text-white transition-all">
                            📄 Surat Tagihan Pembayaran
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_surat" value="panggilan_kepsek" id="gs_jenis_panggilan" onchange="onSuratJenisChange()" class="peer hidden">
                        <div class="py-2.5 px-3 rounded-xl text-center font-extrabold text-slate-600 peer-checked:bg-rose-600 peer-checked:text-white transition-all">
                            📩 Surat Panggilan Kepala Sekolah
                        </div>
                    </label>
                </div>

                <!-- Live Search Dropdown Siswa (seperti di Persuratan) + Auto-Fill Nama Orang Tua -->
                <div class="p-3.5 rounded-2xl bg-indigo-50/75 border border-indigo-200/90 space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                        <div>
                            <label for="gs_siswa_search_input" class="block text-[11.5px] font-extrabold text-indigo-950">🔍 Cari &amp; Pilih Siswa (Auto-Fill Nama Siswa &amp; Nama Orang Tua)</label>
                            <p class="text-[10.5px] text-indigo-700/90">Berlaku untuk Surat Tagihan &amp; Surat Panggilan Kepsek — ketik nama siswa, kelas, NIS/NISN, atau nama orang tua.</p>
                        </div>
                        <select id="gs_siswa_search_unit" onchange="onGsSearchUnitChange()"
                                class="px-2.5 py-1.5 rounded-xl border border-indigo-200 bg-white text-[11px] font-bold text-indigo-900 shrink-0">
                            <option value="">Semua Unit</option>
                            <option value="PAUD">Unit PAUD</option>
                            <option value="SD">Unit SD</option>
                            <option value="SMP">Unit SMP</option>
                            <option value="SMA">Unit SMA</option>
                        </select>
                    </div>

                    <div class="relative" id="gs_siswa_search_wrap">
                        <input type="text"
                               id="gs_siswa_search_input"
                               autocomplete="off"
                               placeholder="Ketik nama siswa, kelas, NIS/NISN, nama orang tua, atau ID pembayaran..."
                               onfocus="triggerGsSiswaSearch(true)"
                               oninput="triggerGsSiswaSearch(false)"
                               class="w-full pl-9 pr-9 py-2.5 rounded-xl border border-indigo-300 bg-white text-xs font-semibold text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-indigo-500 shadow-xs">
                        <svg class="w-4 h-4 text-indigo-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <button type="button" id="gs_siswa_search_clear" onclick="clearGsSiswaSearch()"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-600 text-[10px] font-bold items-center justify-center cursor-pointer"
                                title="Bersihkan pencarian">✕</button>

                        <div id="gs_siswa_search_dropdown"
                             class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-indigo-200 rounded-2xl shadow-xl max-h-64 overflow-y-auto z-50 divide-y divide-slate-100">
                        </div>
                    </div>

                    <?php if (!empty($importedStudentOptions)): ?>
                    <div class="pt-1 border-t border-indigo-200/60">
                        <label for="gs_student_picker" class="block text-[10.5px] font-bold text-indigo-800 mb-1">Atau pilih cepat dari daftar siswa hasil Import Excel:</label>
                        <select id="gs_student_picker" onchange="onStudentPickerChange(this.value)"
                                class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-[11.5px] font-semibold">
                            <option value="">-- Pilih Siswa Hasil Import (diurutkan dari paling banyak ditagih) --</option>
                            <?php foreach ($importedStudentOptions as $opt): ?>
                                <option value="<?= e($opt['id_pembayaran']) ?>">
                                    <?= e($opt['id_pembayaran']) ?> — <?= e($opt['nama_siswa'] ?: 'Tanpa Nama') ?> (<?= e($opt['unit_resolved']) ?><?= !empty($opt['kelas']) ? (' • ' . e($opt['kelas'])) : '' ?>) [Ditagih <?= (int)$opt['total_penagihan'] ?>x]
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div id="gs_prefill_status" class="text-[11px] text-indigo-800 font-semibold hidden"></div>
                </div>

                <!-- Identitas Siswa & Unit -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">ID Pembayaran *</label>
                        <input type="text" name="id_pembayaran" id="gs_id_pembayaran" required placeholder="Contoh: 20260001"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Siswa</label>
                        <input type="text" name="nama_siswa" id="gs_nama_siswa" placeholder="Nama lengkap siswa"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Unit Sekolah (Penentu Kepala Sekolah) *</label>
                        <select name="unit" id="gs_unit" onchange="onSuratUnitChange()" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold bg-white">
                            <option value="PAUD">PAUD</option>
                            <option value="SD" selected>SD</option>
                            <option value="SMP">SMP</option>
                            <option value="SMA">SMA</option>
                        </select>
                    </div>
                </div>

                <!-- Info Otomatis Kepala Sekolah dari Pengaturan Sistem -->
                <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="text-[10.5px] font-extrabold text-emerald-700 uppercase">Kepala Sekolah (Otomatis dari Pengaturan Sistem)</div>
                        <div id="gs_kepsek_preview_name" class="text-sm font-black text-emerald-950 mt-0.5">-</div>
                        <div id="gs_kepsek_preview_school" class="text-[11px] text-emerald-800">-</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-emerald-700 border border-emerald-200 text-[10.5px] font-bold self-start sm:self-center">
                        Sinkron Pengaturan Sistem
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Kelas</label>
                        <input type="text" name="kelas" id="gs_kelas" placeholder="Misal: 3 Abdurrahman"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Orang Tua / Wali (Tujuan)</label>
                        <input type="text" name="nama_wali" id="gs_nama_wali" value="Bapak/Ibu Orang Tua / Wali Murid"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">No. WA (Opsional)</label>
                        <input type="text" name="no_wa" id="gs_no_wa" placeholder="08..."
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
                    </div>
                </div>

                <!-- Nomor, Tanggal & Perihal Surat -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nomor Surat (Otomatis / Bisa Edit)</label>
                        <input type="text" name="nomor_surat" id="gs_nomor_surat"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" id="gs_tanggal_surat" value="<?= date('Y-m-d') ?>"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Lampiran</label>
                        <input type="text" name="lampiran" id="gs_lampiran" value="1 (Satu) Lembar Rincian Tagihan"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Perihal Surat</label>
                    <input type="text" name="perihal" id="gs_perihal" value="Pemberitahuan & Tagihan Pembayaran Biaya Pendidikan"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
                </div>

                <!-- Blok Khusus SURAT TAGIHAN -->
                <div id="gs_section_tagihan" class="p-4 rounded-2xl bg-sky-50/70 border border-sky-200 space-y-3">
                    <div class="font-extrabold text-sky-900">Detail Khusus Surat Tagihan</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Total / Ringkasan Tagihan (Opsional)</label>
                            <input type="text" name="total_tagihan_teks" id="gs_total_tagihan_teks" placeholder="Contoh: Rp 1.350.000 (3 Bulan)"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Batas Waktu / Jatuh Tempo</label>
                            <input type="text" name="jatuh_tempo" id="gs_jatuh_tempo" placeholder="Contoh: 15 Desember 2026"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Penandatangan Bagian Keuangan</label>
                            <input type="text" name="penandatangan_keuangan_nama" id="gs_keu_nama" value="<?= e($bendaharaInfo['nama'] ?? '') ?>" placeholder="Nama Bendahara Yayasan"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jabatan Bagian Keuangan</label>
                            <input type="text" name="penandatangan_keuangan_jabatan" id="gs_keu_jab" value="<?= e($bendaharaInfo['jabatan'] ?? 'Bendahara Yayasan / Bagian Keuangan') ?>"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Informasi Rekening / Cara Pembayaran</label>
                        <textarea name="info_rekening" id="gs_info_rekening" rows="2" placeholder="Misal: Pembayaran dapat dilakukan langsung ke loket Keuangan Yayasan atau transfer BSI a.n. Yayasan Bina Insan Palu..."
                                  class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                    </div>
                </div>

                <!-- Blok Khusus SURAT PANGGILAN KEPALA SEKOLAH -->
                <div id="gs_section_panggilan" class="hidden p-4 rounded-2xl bg-rose-50/70 border border-rose-200 space-y-3">
                    <div class="font-extrabold text-rose-900">Detail Jadwal Surat Panggilan Kepala Sekolah</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Panggilan Ke-</label>
                            <select name="panggilan_ke" id="gs_panggilan_ke" onchange="onPanggilanKeChange()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
                                <option value="1">Panggilan Ke-I (Pertama)</option>
                                <option value="2">Panggilan Ke-II (Kedua)</option>
                                <option value="3">Panggilan Ke-III (Ketiga)</option>
                                <option value="4">Panggilan Ke-IV</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Hari / Tanggal Pertemuan *</label>
                            <input type="text" name="jadwal_hari_tanggal" id="gs_jadwal_hari_tanggal" placeholder="Misal: Rabu, 10 Desember 2026"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Waktu *</label>
                            <input type="text" name="jadwal_waktu" id="gs_jadwal_waktu" value="08.30 WITA s.d. Selesai"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tempat Pertemuan</label>
                            <input type="text" name="jadwal_tempat" id="gs_jadwal_tempat" value="Ruang Kepala Sekolah"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Agenda Pertemuan</label>
                            <input type="text" name="jadwal_agenda" id="gs_jadwal_agenda" value="Silaturahmi dan Koordinasi Penyelesaian Administrasi Pembayaran Pendidikan Ananda"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        </div>
                    </div>
                </div>

                <!-- Rincian Tagihan dari Import Excel (text_1..text_5) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <span class="font-extrabold text-slate-800">Rincian / Detail Tagihan (Dicetak di Lembar Kedua / Lampiran)</span>
                        <span class="text-[10.5px] text-sky-700 font-semibold">Otomatis rapi di Halaman 2 A4</span>
                    </div>
                    <div class="grid grid-cols-1 gap-2">
                        <?php for ($ti = 1; $ti <= 5; $ti++): ?>
                            <div class="flex items-center gap-2">
                                <span class="w-12 text-center py-1 rounded bg-slate-200 text-slate-700 font-mono text-[10px] font-bold shrink-0">text_<?= $ti ?></span>
                                <input type="text" name="text_<?= $ti ?>" id="gs_text_<?= $ti ?>" placeholder="Rincian tagihan baris <?= $ti ?> (opsional)"
                                       class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white">
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Tambahan di Surat (Opsional)</label>
                    <textarea name="catatan_tambahan" id="gs_catatan_tambahan" rows="2" placeholder="Catatan khusus bila diperlukan..."
                              class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" onclick="closeGenerateSuratModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" id="btnGsSaveOnly" onclick="submitGenerateSurat(false)"
                            class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold cursor-pointer">
                        💾 Simpan ke Riwayat
                    </button>
                    <button type="button" id="btnGsSaveAndPrint" onclick="submitGenerateSurat(true)"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold shadow-md cursor-pointer">
                        🖨️ Simpan &amp; Cetak Surat (A4)
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══════════ MODAL GLOBAL 2: TIMELINE RIWAYAT PENAGIHAN SISWA ══════════ -->
    <div id="modalSiswaHistory" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden my-6">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <h3 id="shModalTitle" class="text-base font-extrabold text-slate-900">🕒 Detail Riwayat Penagihan Siswa</h3>
                    <p id="shModalSub" class="text-xs text-slate-500">Memuat data riwayat...</p>
                </div>
                <button type="button" onclick="closeSiswaHistoryModal()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 cursor-pointer shrink-0">✕</button>
            </div>
            <div id="shModalBody" class="p-6 max-h-[80vh] overflow-y-auto space-y-4 text-xs">
                <div class="py-10 text-center text-slate-400">Memuat riwayat penagihan siswa...</div>
            </div>
        </div>
    </div>
</div>

<script>
var PS_ACTIVE_TAB = <?= json_encode($activeTab) ?>;
var PS_WA_DELAY_MS = <?= (int)($waDelaySec * 1000) ?>;
var PS_CURRENT_PREVIEW_ITEM = <?= json_encode($samplePreviewItem ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
var PS_SCHOOL_CONFIGS = <?= json_encode($schoolConfigs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
var PS_NEXT_NOMOR_TAGIHAN = <?= json_encode($nextNomorTagihan) ?>;
var PS_NEXT_NOMOR_TAGIHAN_BY_UNIT = <?= json_encode($nextNomorTagihanByUnit ?? ['PAUD' => $nextNomorTagihan, 'SD' => $nextNomorTagihan, 'SMP' => $nextNomorTagihan, 'SMA' => $nextNomorTagihan], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
var PS_NEXT_NOMOR_PANGGILAN = <?= json_encode($nextNomorPanggilanByUnit, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
var PS_CETAK_SURAT_BASE = <?= json_encode(url('pembayaran-siswa/surat/cetak?id=')) ?>;
var PS_CETAK_HISTORY_BASE = <?= json_encode(url('pembayaran-siswa/history/cetak?id_pembayaran=')) ?>;
var psBroadcastRunning = false;
var psBroadcastStopFlag = false;

if (window.__psWaPollTimer) {
    clearInterval(window.__psWaPollTimer);
    window.__psWaPollTimer = null;
}

function getCheckedBroadcastFields() {
    return Array.from(document.querySelectorAll('.ps-field-cb'))
        .filter(function (cb) { return cb.checked; })
        .map(function (cb) { return cb.value; });
}

function renderBroadcastMessageJS(template, item, activeFields) {
    if (!item) return '';
    var allFields = ['text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
    var activeSet = {};
    (activeFields || []).forEach(function (f) { activeSet[f] = true; });

    var activeLines = [];
    allFields.forEach(function (tf) {
        var v = String(item[tf] ?? '').trim();
        if (activeSet[tf] && v !== '') activeLines.push(v);
    });

    var lines = String(template || '').split(/\r?\n/);
    var out = [];
    lines.forEach(function (line) {
        var matches = line.match(/\{(text_[1-5])\}/gi);
        var processed = line;
        if (matches && matches.length) {
            var allEmptyOrOff = true;
            matches.forEach(function (tok) {
                var fk = tok.slice(1, -1).toLowerCase();
                var val = activeSet[fk] ? String(item[fk] ?? '').trim() : '';
                if (val !== '') allEmptyOrOff = false;
                processed = processed.replace(new RegExp('\\{' + fk + '\\}', 'gi'), val);
            });
            if (allEmptyOrOff) return;
        }
        processed = processed
            .replace(/\{text_fields\}/gi, activeLines.join('\n'))
            .replace(/\{no\}/gi, String(item.no_urut ?? ''))
            .replace(/\{id_pembayaran\}/gi, String(item.id_pembayaran ?? ''))
            .replace(/\{nama_siswa\}/gi, String(item.nama_siswa || '-'))
            .replace(/\{kelas\}/gi, String(item.kelas || '-'))
            .replace(/\{no_wa\}/gi, String(item.no_wa || '-'));
        out.push(processed);
    });

    return out.join('\n').replace(/\n{3,}/g, '\n\n').trim();
}

function updateBroadcastLivePreview() {
    var box = document.getElementById('ps_live_preview_box');
    var tplEl = document.getElementById('ps_template_pesan');
    if (!box || !tplEl || !PS_CURRENT_PREVIEW_ITEM) return;
    var rendered = renderBroadcastMessageJS(tplEl.value, PS_CURRENT_PREVIEW_ITEM, getCheckedBroadcastFields());
    box.textContent = rendered || '(Pesan kosong — centang minimal satu text_1..text_5 yang berisi data)';
}

function previewItemInBox(item) {
    PS_CURRENT_PREVIEW_ITEM = item;
    var who = document.getElementById('ps_preview_who');
    if (who) who.textContent = 'ID: ' + (item.id_pembayaran || '-') + (item.nama_siswa ? ' • ' + item.nama_siswa : '');
    updateBroadcastLivePreview();
    document.getElementById('formBroadcastTemplate')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function insertTemplateVar(tag) {
    var ta = document.getElementById('ps_template_pesan');
    if (!ta) return;
    var start = ta.selectionStart || ta.value.length;
    var end = ta.selectionEnd || ta.value.length;
    ta.value = ta.value.slice(0, start) + tag + ta.value.slice(end);
    ta.focus();
    ta.setSelectionRange(start + tag.length, start + tag.length);
    updateBroadcastLivePreview();
}

function openMasterModal() {
    var m = document.getElementById('modalMasterPembayaran');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}
function closeMasterModal() {
    var m = document.getElementById('modalMasterPembayaran');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}

function updateSelectedItemsCount() {
    var cnt = document.querySelectorAll('.ps-item-cb:checked').length;
    var el = document.getElementById('ps_selected_cnt');
    if (el) el.textContent = String(cnt);
}

function toggleCheckAllItems(checked) {
    document.querySelectorAll('.ps-item-cb:not(:disabled)').forEach(function (cb) {
        cb.checked = !!checked;
    });
    updateSelectedItemsCount();
}

function selectPendingItems(onlyUnsent) {
    document.querySelectorAll('.ps-item-cb:not(:disabled)').forEach(function (cb) {
        var st = cb.dataset.status;
        cb.checked = onlyUnsent ? (st === 'pending' || st === 'failed') : true;
    });
    updateSelectedItemsCount();
}

async function promptSetPhone(itemId, idPembayaran) {
    var phone = prompt('Masukkan Nomor WhatsApp untuk ID Pembayaran ' + idPembayaran + ' (contoh: 081234567890):');
    if (!phone || !phone.trim()) return;
    try {
        var res = await fetch('<?= url('pembayaran-siswa/api/item-phone') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_id: itemId, no_wa: phone.trim() })
        });
        var json = await res.json();
        if (!json.success) {
            alert(json.message || 'Gagal menyimpan nomor WA.');
            return;
        }
        var cell = document.getElementById('ps_phone_cell_' + itemId);
        if (cell && json.item) {
            cell.innerHTML = '<span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[10.5px] font-bold">+' + json.item.no_wa + '</span>';
        }
        var stCell = document.getElementById('ps_status_cell_' + itemId);
        if (stCell) {
            stCell.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200">Siap Kirim</span>';
        }
        var row = document.getElementById('ps_row_' + itemId);
        var cb = row ? row.querySelector('.ps-item-cb') : null;
        if (cb) {
            cb.disabled = false;
            cb.dataset.status = 'pending';
            cb.dataset.hasPhone = '1';
            cb.checked = true;
            updateSelectedItemsCount();
        }
    } catch (e) {
        alert('Gagal menyimpan nomor WA: ' + e.message);
    }
}

async function sendSingleItemNow(itemId, btnEl) {
    var tpl = document.getElementById('ps_template_pesan')?.value || '';
    var fields = getCheckedBroadcastFields();
    if (btnEl) { btnEl.disabled = true; btnEl.textContent = '...'; }
    try {
        var res = await fetch('<?= url('pembayaran-siswa/api/send-item') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ item_id: itemId, template_pesan: tpl, active_fields: fields })
        });
        var rawText = await res.text();
        var json = null;
        try { json = JSON.parse(rawText); } catch (parseErr) {}
        if (!json) {
            json = {
                success: false,
                http_code: res.status,
                message: (res.status === 502 || res.status === 503 || res.status === 504)
                    ? ('HTTP ' + res.status + ' Bad Gateway — Server WA Gateway Keuangan sedang sibuk/offline. Pastikan WA Keuangan (Port 8002) aktif.')
                    : ('Respon server tidak valid (HTTP ' + res.status + ').')
            };
        } else {
            json.http_code = res.status;
        }
        var stCell = document.getElementById('ps_status_cell_' + itemId);
        if (stCell) {
            stCell.innerHTML = json.success
                ? '<span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Terkirim</span>'
                : '<span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200" title="' + String(json.message || '').replace(/"/g, '&quot;') + '">✕ Gagal</span>';
        }
        if (!json.success && btnEl) {
            alert(json.message || 'Gagal mengirim pesan WA.');
        }
        return json;
    } catch (e) {
        if (btnEl) alert('Kesalahan jaringan: ' + e.message);
        return { success: false, http_code: 0, message: 'Kesalahan jaringan: ' + e.message };
    } finally {
        if (btnEl) { btnEl.disabled = false; btnEl.textContent = 'Kirim'; }
    }
}

function stopBroadcastQueue() {
    psBroadcastStopFlag = true;
}

async function startBroadcastQueue() {
    if (psBroadcastRunning) return;
    var cbs = Array.from(document.querySelectorAll('.ps-item-cb:checked'));
    if (cbs.length === 0) {
        alert('Centang minimal satu baris tagihan terlebih dahulu (atau klik "Pilih Siap Kirim").');
        return;
    }

    // Pra-cek status WA Gateway Keuangan sebelum memulai antrean broadcast
    try {
        var stRes = await fetch('<?= url('pembayaran-siswa/wa/api/status') ?>?_=' + Date.now(), { cache: 'no-store' });
        if (stRes.ok) {
            var stJson = await stRes.json();
            if (stJson && !stJson.connected) {
                alert('WA Gateway Keuangan belum terhubung (' + (stJson.message || stJson.status || 'Offline') + '). Silakan buka tab "WA Gateway Keuangan" untuk menyalakan server / scan QR terlebih dahulu.');
                return;
            }
        }
    } catch (preErr) {}

    if (!confirm('Kirim broadcast tagihan WA ke ' + cbs.length + ' penerima terpilih melalui Server WA Gateway Keuangan?')) return;

    psBroadcastRunning = true;
    psBroadcastStopFlag = false;
    document.getElementById('btnStartBroadcast')?.classList.add('hidden');
    document.getElementById('btnStopBroadcast')?.classList.remove('hidden');

    var wrap = document.getElementById('ps_progress_wrap');
    var lbl = document.getElementById('ps_progress_label');
    var stats = document.getElementById('ps_progress_stats');
    var bar = document.getElementById('ps_progress_bar');
    if (wrap) wrap.classList.remove('hidden');

    var okCnt = 0;
    var failCnt = 0;
    var consecutiveGatewayErr = 0;
    for (var i = 0; i < cbs.length; i++) {
        if (psBroadcastStopFlag) {
            if (lbl) lbl.textContent = 'Pengiriman dihentikan oleh pengguna (' + okCnt + ' berhasil, ' + failCnt + ' gagal).';
            break;
        }
        var itemId = parseInt(cbs[i].value, 10);
        if (lbl) lbl.textContent = 'Mengirim pesan ke-' + (i + 1) + ' dari ' + cbs.length + '...';
        var resObj = await sendSingleItemNow(itemId, null);
        var ok = !!(resObj && resObj.success);
        if (ok) {
            okCnt++;
            consecutiveGatewayErr = 0;
            cbs[i].checked = false;
            cbs[i].dataset.status = 'sent';
        } else {
            failCnt++;
            cbs[i].dataset.status = 'failed';
            var errMsg = (resObj && resObj.message) ? resObj.message : 'Gagal kirim';
            if (lbl) lbl.textContent = 'Gagal pesan ke-' + (i + 1) + ': ' + errMsg;
            if (resObj && (resObj.http_code === 502 || resObj.http_code === 503 || resObj.http_code === 504 || /Bad Gateway|tidak dapat dihubungi|belum terhubung/i.test(errMsg))) {
                consecutiveGatewayErr++;
                if (consecutiveGatewayErr >= 3) {
                    if (lbl) lbl.textContent = 'Antrean dihentikan otomatis: WA Gateway Keuangan bermasalah (' + errMsg + ').';
                    alert('Broadcast dihentikan sementara karena WA Gateway Keuangan tidak merespon:\n' + errMsg);
                    break;
                }
            }
        }
        var pct = Math.round(((i + 1) / cbs.length) * 100);
        if (bar) bar.style.width = pct + '%';
        if (stats) stats.textContent = (i + 1) + ' / ' + cbs.length + ' (✓' + okCnt + ' ✕' + failCnt + ')';
        updateSelectedItemsCount();

        if (i < cbs.length - 1 && !psBroadcastStopFlag && PS_WA_DELAY_MS > 0) {
            await new Promise(function (r) { setTimeout(r, PS_WA_DELAY_MS); });
        }
    }

    if (!psBroadcastStopFlag && consecutiveGatewayErr < 3 && lbl) {
        lbl.textContent = 'Broadcast selesai! Berhasil: ' + okCnt + ', Gagal: ' + failCnt + '.';
    }
    psBroadcastRunning = false;
    document.getElementById('btnStartBroadcast')?.classList.remove('hidden');
    document.getElementById('btnStopBroadcast')?.classList.add('hidden');
}

// ── WA Gateway Keuangan Polling & Controls ──
async function pollKeuanganWaStatus(fetchQrNow) {
    if (!document.getElementById('psWaHeroStatus')) return;
    try {
        var res = await fetch('<?= url('pembayaran-siswa/wa/api/status') ?>?_=' + Date.now(), { cache: 'no-store' });
        var st = await res.json();
        var connected = !!st.connected;
        var status = st.status || 'offline';

        var heroDot = document.getElementById('psWaHeroDot');
        var heroStatus = document.getElementById('psWaHeroStatus');
        var heroPhone = document.getElementById('psWaHeroPhone');
        var heroSub = document.getElementById('psWaHeroSub');

        if (heroDot) {
            heroDot.className = 'w-2.5 h-2.5 rounded-full ' + (connected ? 'bg-emerald-400 animate-ping' : (status === 'qr_ready' ? 'bg-amber-400 animate-pulse' : 'bg-rose-400'));
        }
        if (heroStatus) {
            heroStatus.textContent = connected ? 'TERHUBUNG (CONNECTED)' : (status === 'qr_ready' ? 'MENUNGGU SCAN QR CODE' : (status === 'offline' ? 'SERVER WA KEUANGAN OFFLINE' : status.toUpperCase()));
        }
        if (heroPhone) heroPhone.textContent = st.phone ? ('+' + st.phone) : 'Belum Tertaut';
        if (heroSub) heroSub.textContent = connected ? 'Siap Kirim Broadcast Tagihan' : (st.message || 'Perlu Scan QR');

        var stOff = document.getElementById('psWaStateOffline');
        var stConn = document.getElementById('psWaStateConnected');
        var stQr = document.getElementById('psWaStateQr');
        if (stOff && stConn && stQr) {
            stOff.classList.toggle('hidden', status !== 'offline');
            stConn.classList.toggle('hidden', !connected);
            stQr.classList.toggle('hidden', connected || status === 'offline');
            var connPhone = document.getElementById('psWaConnPhone');
            if (connPhone && st.phone) connPhone.textContent = '+' + st.phone;

            if (!connected && status !== 'offline' && (fetchQrNow || st.has_qr)) {
                var qrRes = await fetch('<?= url('pembayaran-siswa/wa/api/qr') ?>?_=' + Date.now(), { cache: 'no-store' });
                var qrJson = await qrRes.json();
                var qrImg = document.getElementById('psWaQrImg');
                var qrSpin = document.getElementById('psWaQrSpinner');
                if (qrJson.success && qrJson.qr_image && qrImg) {
                    qrImg.src = qrJson.qr_image;
                    qrImg.classList.remove('hidden');
                    if (qrSpin) qrSpin.classList.add('hidden');
                }
            }
        }
    } catch (e) {}
}

async function startKeuanganWaServer() {
    var btn = document.getElementById('btnPsWaStart');
    if (btn) { btn.disabled = true; btn.textContent = 'Menyalakan server Port 8002...'; }
    try {
        var res = await fetch('<?= url('pembayaran-siswa/wa/api/start') ?>', { method: 'POST' });
        var json = await res.json();
        alert(json.message || 'Perintah start dikirim.');
        setTimeout(function () { pollKeuanganWaStatus(true); }, 1500);
    } catch (e) {
        alert('Gagal menghubungi server: ' + e.message);
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = '▶️ Nyalakan Server WA Keuangan (Port 8002)'; }
    }
}

async function logoutKeuanganWaServer() {
    if (!confirm('Putuskan sesi WhatsApp Keuangan saat ini dan buat QR Code baru?')) return;
    try {
        var res = await fetch('<?= url('pembayaran-siswa/wa/api/logout') ?>', { method: 'POST' });
        var json = await res.json();
        alert(json.message || 'Koneksi diputuskan.');
        setTimeout(function () { pollKeuanganWaStatus(true); }, 1200);
    } catch (e) {
        alert('Gagal logout: ' + e.message);
    }
}

async function sendKeuanganWaTest() {
    var phone = document.getElementById('ps_test_phone')?.value.trim() || '';
    var msg = document.getElementById('ps_test_msg')?.value.trim() || '';
    var resBox = document.getElementById('ps_test_res');
    var btn = document.getElementById('btnPsTestSend');
    if (!phone || !msg) {
        alert('Isi nomor WA tujuan dan pesan tes terlebih dahulu.');
        return;
    }
    if (btn) { btn.disabled = true; btn.textContent = 'Mengirim...'; }
    try {
        var res = await fetch('<?= url('pembayaran-siswa/wa/api/test') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ phone: phone, message: msg })
        });
        var json = await res.json();
        if (resBox) {
            resBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'bg-rose-50', 'text-rose-800');
            resBox.classList.add(json.success ? 'bg-emerald-50' : 'bg-rose-50', json.success ? 'text-emerald-800' : 'text-rose-800');
            resBox.textContent = (json.success ? '✅ ' : '❌ ') + (json.message || '');
        }
    } catch (e) {
        alert('Error: ' + e.message);
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = '📤 Kirim Pesan Uji Coba'; }
    }
}

if (PS_ACTIVE_TAB === 'broadcast') {
    updateBroadcastLivePreview();
    updateSelectedItemsCount();
} else if (PS_ACTIVE_TAB === 'wa_gateway') {
    pollKeuanganWaStatus(true);
    window.__psWaPollTimer = setInterval(function () {
        if (!document.getElementById('psWaHeroStatus')) {
            clearInterval(window.__psWaPollTimer);
            window.__psWaPollTimer = null;
            return;
        }
        pollKeuanganWaStatus(false);
    }, 3500);
}

// ══════════ MODAL GENERATE SURAT TAGIHAN & PANGGILAN KEPSEK ══════════
function psToRomanJS(n) {
    var map = { 1: 'I', 2: 'II', 3: 'III', 4: 'IV', 5: 'V' };
    return map[n] || String(n);
}

function psEscapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getSelectedSuratJenis() {
    var pgl = document.getElementById('gs_jenis_panggilan');
    return (pgl && pgl.checked) ? 'panggilan_kepsek' : 'tagihan';
}

function updateKepsekPreviewAndNomor(forceNomor) {
    var unitEl = document.getElementById('gs_unit');
    var unit = String(unitEl ? unitEl.value : 'SD').toUpperCase().trim() || 'SD';
    var cfg = (PS_SCHOOL_CONFIGS && PS_SCHOOL_CONFIGS[unit]) ? PS_SCHOOL_CONFIGS[unit] : {};
    var nameEl = document.getElementById('gs_kepsek_preview_name');
    var schoolEl = document.getElementById('gs_kepsek_preview_school');
    if (nameEl) {
        nameEl.textContent = (cfg.kepala_sekolah && cfg.kepala_sekolah.trim())
            ? cfg.kepala_sekolah
            : '(Nama Kepala Sekolah Unit ' + unit + ' belum diisi di Pengaturan Sistem)';
    }
    if (schoolEl) {
        schoolEl.textContent = (cfg.nama_sekolah || ('Unit ' + unit)) + (cfg.nip_kepsek ? (' • NIP/NIY: ' + cfg.nip_kepsek) : '');
    }

    var tempatEl = document.getElementById('gs_jadwal_tempat');
    if (tempatEl && (!tempatEl.value || tempatEl.value.indexOf('Ruang Kepala Sekolah') === 0)) {
        tempatEl.value = 'Ruang Kepala Sekolah ' + (cfg.nama_sekolah || unit);
    }

    var nomorEl = document.getElementById('gs_nomor_surat');
    if (nomorEl && forceNomor) {
        var jenis = getSelectedSuratJenis();
        nomorEl.value = (jenis === 'panggilan_kepsek')
            ? ((PS_NEXT_NOMOR_PANGGILAN && PS_NEXT_NOMOR_PANGGILAN[unit]) ? PS_NEXT_NOMOR_PANGGILAN[unit] : '')
            : ((PS_NEXT_NOMOR_TAGIHAN_BY_UNIT && PS_NEXT_NOMOR_TAGIHAN_BY_UNIT[unit]) ? PS_NEXT_NOMOR_TAGIHAN_BY_UNIT[unit] : (PS_NEXT_NOMOR_TAGIHAN || ''));
    }
}

function onGsSearchUnitChange() {
    var searchUnitEl = document.getElementById('gs_siswa_search_unit');
    var unitEl = document.getElementById('gs_unit');
    var picked = String(searchUnitEl ? searchUnitEl.value : '').toUpperCase().trim();
    if (unitEl && (picked === 'PAUD' || picked === 'SD' || picked === 'SMP' || picked === 'SMA')) {
        unitEl.value = picked;
        updateKepsekPreviewAndNomor(true);
    }
    triggerGsSiswaSearch(true);
}

function onSuratUnitChange() {
    updateKepsekPreviewAndNomor(true);
}

function onPanggilanKeChange() {
    if (getSelectedSuratJenis() !== 'panggilan_kepsek') return;
    var ke = parseInt(document.getElementById('gs_panggilan_ke')?.value || '1', 10);
    var perihalEl = document.getElementById('gs_perihal');
    if (perihalEl) {
        perihalEl.value = 'Surat Panggilan Orang Tua / Wali Murid (Panggilan Ke-' + psToRomanJS(ke) + ')';
    }
}

function onSuratJenisChange() {
    var jenis = getSelectedSuratJenis();
    var isPgl = (jenis === 'panggilan_kepsek');
    document.getElementById('gs_section_tagihan')?.classList.toggle('hidden', isPgl);
    document.getElementById('gs_section_panggilan')?.classList.toggle('hidden', !isPgl);

    var titleEl = document.getElementById('gsModalTitle');
    if (titleEl) {
        titleEl.textContent = isPgl ? '📩 Generate Surat Panggilan Kepala Sekolah' : '📄 Generate Surat Tagihan Resmi';
    }

    var perihalEl = document.getElementById('gs_perihal');
    if (perihalEl) {
        if (isPgl) {
            var ke = parseInt(document.getElementById('gs_panggilan_ke')?.value || '1', 10);
            perihalEl.value = 'Surat Panggilan Orang Tua / Wali Murid (Panggilan Ke-' + psToRomanJS(ke) + ')';
        } else {
            perihalEl.value = 'Pemberitahuan & Tagihan Pembayaran Biaya Pendidikan';
        }
    }

    var lampEl = document.getElementById('gs_lampiran');
    if (lampEl) {
        var curLamp = (lampEl.value || '').trim();
        if (!isPgl) {
            if (curLamp === '' || curLamp === '-') {
                lampEl.value = '1 (Satu) Lembar Rincian Tagihan';
            }
        } else {
            var hasRincian = false;
            for (var rIdx = 1; rIdx <= 5; rIdx++) {
                if ((document.getElementById('gs_text_' + rIdx)?.value || '').trim() !== '') {
                    hasRincian = true;
                    break;
                }
            }
            if ((document.getElementById('gs_total_tagihan_teks')?.value || '').trim() !== '') {
                hasRincian = true;
            }
            if (!hasRincian && curLamp === '1 (Satu) Lembar Rincian Tagihan') {
                lampEl.value = '-';
            } else if (hasRincian && (curLamp === '' || curLamp === '-')) {
                lampEl.value = '1 (Satu) Lembar Rincian Tagihan';
            }
        }
    }
    updateKepsekPreviewAndNomor(true);
}

// ══════════ LIVE SEARCH DROPDOWN SISWA (SEPERTI PERSURATAN) + AUTO NAMA ORANG TUA ══════════
var gsSiswaSearchTimer = null;
var gsSiswaSearchItems = [];
var gsSiswaSearchReqSeq = 0;

function clearGsSiswaSearch() {
    var inp = document.getElementById('gs_siswa_search_input');
    var dd = document.getElementById('gs_siswa_search_dropdown');
    var clr = document.getElementById('gs_siswa_search_clear');
    if (inp) inp.value = '';
    if (dd) dd.classList.add('hidden');
    if (clr) { clr.classList.add('hidden'); clr.classList.remove('flex'); }
}

function triggerGsSiswaSearch(immediate) {
    var inp = document.getElementById('gs_siswa_search_input');
    var clr = document.getElementById('gs_siswa_search_clear');
    var q = inp ? inp.value.trim() : '';
    if (clr) {
        if (q.length > 0) { clr.classList.remove('hidden'); clr.classList.add('flex'); }
        else { clr.classList.add('hidden'); clr.classList.remove('flex'); }
    }
    if (gsSiswaSearchTimer) {
        clearTimeout(gsSiswaSearchTimer);
        gsSiswaSearchTimer = null;
    }
    gsSiswaSearchTimer = setTimeout(function () {
        runGsSiswaSearchFetch();
    }, immediate ? 40 : 220);
}

async function runGsSiswaSearchFetch() {
    var inp = document.getElementById('gs_siswa_search_input');
    var unitSel = document.getElementById('gs_siswa_search_unit');
    var dd = document.getElementById('gs_siswa_search_dropdown');
    if (!dd) return;

    var q = inp ? inp.value.trim() : '';
    var unit = unitSel ? unitSel.value.trim() : '';
    var seq = ++gsSiswaSearchReqSeq;

    dd.innerHTML = '<div class="px-4 py-3 text-xs text-slate-400">Mencari data siswa...</div>';
    dd.classList.remove('hidden');

    try {
        var qs = 'q=' + encodeURIComponent(q) + '&unit=' + encodeURIComponent(unit) + '&limit=40';
        var res = await fetch('<?= url('pembayaran-siswa/api/search-siswa') ?>?' + qs, { cache: 'no-store' });
        var json = await res.json();
        if (seq !== gsSiswaSearchReqSeq) return;

        var items = (json && json.success && Array.isArray(json.items)) ? json.items : [];
        gsSiswaSearchItems = items;

        if (!items.length) {
            dd.innerHTML = '<div class="px-4 py-3 text-xs text-slate-500">Siswa tidak ditemukan' + (q ? (' untuk kata kunci "' + psEscapeHtml(q) + '"') : '') + '.</div>';
            return;
        }

        dd.innerHTML = items.map(function (it, idx) {
            var ortuTxt = it.nama_wali && it.nama_wali !== 'Bapak/Ibu Orang Tua / Wali Murid'
                ? ('<span class="text-emerald-700 font-bold">👤 Orang Tua: ' + psEscapeHtml(it.nama_wali) + '</span>')
                : '<span class="text-slate-400">Nama orang tua belum tercatat di master siswa</span>';
            var importBadge = it.has_import
                ? '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-bold">✓ Data Import (' + (it.total_import || 1) + 'x)</span>'
                : '<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">Master Siswa</span>';
            return ''
                + '<button type="button" onclick="selectGsSiswaItem(' + idx + ')" '
                + 'class="w-full text-left px-3.5 py-2.5 hover:bg-indigo-50/80 transition-colors cursor-pointer block">'
                + '  <div class="flex items-start justify-between gap-2">'
                + '    <div class="font-extrabold text-xs text-slate-900">' + psEscapeHtml(it.label || it.nama_siswa || '-') + '</div>'
                + '    <div class="shrink-0">' + importBadge + '</div>'
                + '  </div>'
                + '  <div class="text-[11px] mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">'
                + '    ' + ortuTxt
                + (it.id_pembayaran ? (' <span class="text-slate-400">&bull;</span> <span class="font-mono text-[10.5px] text-slate-600">ID: ' + psEscapeHtml(it.id_pembayaran) + '</span>') : '')
                + '  </div>'
                + '</button>';
        }).join('');
    } catch (e) {
        if (seq !== gsSiswaSearchReqSeq) return;
        dd.innerHTML = '<div class="px-4 py-3 text-xs text-rose-600 font-semibold">Gagal memuat daftar siswa: ' + psEscapeHtml(e.message) + '</div>';
    }
}

function selectGsSiswaItem(idx) {
    var d = gsSiswaSearchItems[idx];
    if (!d) return;

    var dd = document.getElementById('gs_siswa_search_dropdown');
    if (dd) dd.classList.add('hidden');

    var inp = document.getElementById('gs_siswa_search_input');
    if (inp) inp.value = d.nama_siswa || d.label || '';
    var clr = document.getElementById('gs_siswa_search_clear');
    if (clr) { clr.classList.remove('hidden'); clr.classList.add('flex'); }

    document.getElementById('gs_batch_id').value = d.batch_id || '';
    document.getElementById('gs_item_id').value = d.item_id || '';
    document.getElementById('gs_id_pembayaran').value = d.id_pembayaran || '';
    document.getElementById('gs_nama_siswa').value = d.nama_siswa || '';
    document.getElementById('gs_kelas').value = d.kelas || '';
    document.getElementById('gs_no_wa').value = d.no_wa || '';

    var waliEl = document.getElementById('gs_nama_wali');
    if (waliEl) {
        waliEl.value = (d.nama_wali && d.nama_wali.trim()) ? d.nama_wali.trim() : 'Bapak/Ibu Orang Tua / Wali Murid';
    }

    var unitEl = document.getElementById('gs_unit');
    var detUnit = String(d.unit || '').toUpperCase().trim();
    if (unitEl && (detUnit === 'PAUD' || detUnit === 'SD' || detUnit === 'SMP' || detUnit === 'SMA')) {
        if (d.source === 'siswa' || d.unit_detected !== false) {
            unitEl.value = detUnit;
        }
    }

    for (var i = 1; i <= 5; i++) {
        var ti = document.getElementById('gs_text_' + i);
        if (ti) ti.value = d['text_' + i] || '';
    }

    var keEl = document.getElementById('gs_panggilan_ke');
    if (keEl && d.next_panggilan_ke) {
        var nextKe = Math.min(4, Math.max(1, parseInt(d.next_panggilan_ke, 10)));
        keEl.value = String(nextKe);
    }

    var picker = document.getElementById('gs_student_picker');
    if (picker && d.id_pembayaran) {
        picker.value = d.id_pembayaran;
    }

    onSuratJenisChange();

    var statusEl = document.getElementById('gs_prefill_status');
    if (statusEl) {
        statusEl.classList.remove('hidden');
        statusEl.textContent = '✓ Siswa "' + (d.nama_siswa || d.id_pembayaran) + '" dipilih • Orang Tua: '
            + (d.nama_wali || 'Bapak/Ibu Orang Tua / Wali Murid')
            + (d.has_import
                ? (' • Rincian tagihan terisi dari import' + (d.nama_batch ? (' "' + d.nama_batch + '"') : '') + ' (' + (d.total_import || 0) + 'x import, ' + (d.total_wa_sent || 0) + 'x WA).')
                : ' • Belum ada data import Excel (silakan isi rincian tagihan di bawah bila diperlukan).');
    }
}

document.addEventListener('click', function (ev) {
    var wrap = document.getElementById('gs_siswa_search_wrap');
    var dd = document.getElementById('gs_siswa_search_dropdown');
    if (wrap && dd && !wrap.contains(ev.target)) {
        dd.classList.add('hidden');
    }
});

async function fetchPrefillForSurat(itemId, idPembayaran) {
    var statusEl = document.getElementById('gs_prefill_status');
    if (statusEl) {
        statusEl.classList.remove('hidden');
        statusEl.textContent = 'Mengambil data import terbaru siswa...';
    }
    try {
        var qs = [];
        if (itemId) qs.push('item_id=' + encodeURIComponent(itemId));
        if (idPembayaran) qs.push('id_pembayaran=' + encodeURIComponent(idPembayaran));
        var res = await fetch('<?= url('pembayaran-siswa/api/import-data') ?>?' + qs.join('&'), { cache: 'no-store' });
        var json = await res.json();
        if (!json.success || !json.data) {
            if (statusEl) statusEl.textContent = 'Data import tidak ditemukan, silakan isi manual.';
            return;
        }
        var d = json.data;
        if (json.next_nomor_tagihan) PS_NEXT_NOMOR_TAGIHAN = json.next_nomor_tagihan;
        if (json.next_nomor_panggilan && d.unit) {
            PS_NEXT_NOMOR_PANGGILAN[d.unit] = json.next_nomor_panggilan;
        }

        document.getElementById('gs_batch_id').value = d.batch_id || '';
        document.getElementById('gs_item_id').value = d.item_id || '';
        document.getElementById('gs_id_pembayaran').value = d.id_pembayaran || '';
        document.getElementById('gs_nama_siswa').value = d.nama_siswa || '';
        document.getElementById('gs_kelas').value = d.kelas || '';
        document.getElementById('gs_no_wa').value = d.no_wa || '';

        var waliEl = document.getElementById('gs_nama_wali');
        if (waliEl) {
            waliEl.value = (d.nama_wali && d.nama_wali.trim()) ? d.nama_wali.trim() : 'Bapak/Ibu Orang Tua / Wali Murid';
        }
        var searchInp = document.getElementById('gs_siswa_search_input');
        if (searchInp && d.nama_siswa) {
            searchInp.value = d.nama_siswa;
            var clr = document.getElementById('gs_siswa_search_clear');
            if (clr) { clr.classList.remove('hidden'); clr.classList.add('flex'); }
        }

        var unitEl = document.getElementById('gs_unit');
        var detUnit = String(d.unit || '').toUpperCase().trim();
        if (unitEl && (detUnit === 'PAUD' || detUnit === 'SD' || detUnit === 'SMP' || detUnit === 'SMA')) {
            if (d.unit_detected !== false) {
                unitEl.value = detUnit;
            }
        }

        for (var i = 1; i <= 5; i++) {
            var ti = document.getElementById('gs_text_' + i);
            if (ti) ti.value = d['text_' + i] || '';
        }

        var keEl = document.getElementById('gs_panggilan_ke');
        if (keEl && d.next_panggilan_ke) {
            var nextKe = Math.min(4, Math.max(1, parseInt(d.next_panggilan_ke, 10)));
            keEl.value = String(nextKe);
        }

        var picker = document.getElementById('gs_student_picker');
        if (picker && d.id_pembayaran) picker.value = d.id_pembayaran;

        onSuratJenisChange();

        if (statusEl) {
            statusEl.textContent = '✓ Data terisi otomatis'
                + (d.nama_batch ? (' dari batch "' + d.nama_batch + '"') : '')
                + ' • Riwayat sebelumnya: ' + (d.total_import || 0) + 'x import, '
                + (d.total_wa_sent || 0) + 'x WA terkirim, '
                + (d.total_surat_tagihan || 0) + 'x Surat Tagihan, '
                + (d.total_surat_panggilan || 0) + 'x Surat Panggilan.';
        }
    } catch (e) {
        if (statusEl) statusEl.textContent = 'Gagal memuat data otomatis: ' + e.message;
    }
}

function onStudentPickerChange(idPembayaran) {
    if (!idPembayaran) return;
    fetchPrefillForSurat(null, idPembayaran);
}

function openGenerateSuratModal(jenis, itemId, idPembayaran) {
    closeSiswaHistoryModal();
    var m = document.getElementById('modalGenerateSurat');
    if (!m) return;

    var rTag = document.getElementById('gs_jenis_tagihan');
    var rPgl = document.getElementById('gs_jenis_panggilan');
    if (jenis === 'panggilan_kepsek' && rPgl) {
        rPgl.checked = true;
    } else if (rTag) {
        rTag.checked = true;
    }

    // Reset ringkas jika dibuka kosong
    if (!itemId && !idPembayaran) {
        clearGsSiswaSearch();
        document.getElementById('gs_batch_id').value = '';
        document.getElementById('gs_item_id').value = '';
        document.getElementById('gs_id_pembayaran').value = '';
        document.getElementById('gs_nama_siswa').value = '';
        document.getElementById('gs_nama_wali').value = 'Bapak/Ibu Orang Tua / Wali Murid';
        document.getElementById('gs_kelas').value = '';
        document.getElementById('gs_no_wa').value = '';
        for (var i = 1; i <= 5; i++) {
            var ti = document.getElementById('gs_text_' + i);
            if (ti) ti.value = '';
        }
        var picker = document.getElementById('gs_student_picker');
        if (picker) picker.value = '';
        document.getElementById('gs_prefill_status')?.classList.add('hidden');
        onSuratJenisChange();
    } else {
        onSuratJenisChange();
        fetchPrefillForSurat(itemId, idPembayaran);
    }

    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeGenerateSuratModal() {
    var m = document.getElementById('modalGenerateSurat');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}

async function submitGenerateSurat(openPrintAfter) {
    var form = document.getElementById('formGenerateSurat');
    if (!form) return;
    var idPay = document.getElementById('gs_id_pembayaran')?.value.trim() || '';
    if (!idPay) {
        alert('ID Pembayaran siswa wajib diisi (atau pilih siswa dari dropdown di atas).');
        return;
    }

    var btnSave = document.getElementById('btnGsSaveOnly');
    var btnPrint = document.getElementById('btnGsSaveAndPrint');
    if (btnSave) btnSave.disabled = true;
    if (btnPrint) { btnPrint.disabled = true; btnPrint.textContent = 'Menyimpan & menyiapkan surat...'; }

    try {
        var fd = new FormData(form);
        var res = await fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        var json = await res.json();
        if (!json.success) {
            alert(json.message || 'Gagal menyimpan surat.');
            return;
        }
        closeGenerateSuratModal();
        if (openPrintAfter && json.cetak_url) {
            window.open(json.cetak_url, '_blank');
        }
        window.location.reload();
    } catch (e) {
        alert('Kesalahan jaringan saat menyimpan surat: ' + e.message);
    } finally {
        if (btnSave) btnSave.disabled = false;
        if (btnPrint) { btnPrint.disabled = false; btnPrint.textContent = '🖨️ Simpan & Cetak Surat (A4)'; }
    }
}

// ══════════ MODAL TIMELINE RIWAYAT PENAGIHAN SISWA ══════════
async function openSiswaHistoryModal(idPembayaran) {
    var m = document.getElementById('modalSiswaHistory');
    var titleEl = document.getElementById('shModalTitle');
    var subEl = document.getElementById('shModalSub');
    var bodyEl = document.getElementById('shModalBody');
    if (!m || !bodyEl) return;

    if (titleEl) titleEl.textContent = '🕒 Riwayat Penagihan — ' + idPembayaran;
    if (subEl) subEl.textContent = 'Memuat seluruh riwayat import, broadcast WA, dan surat resmi...';
    bodyEl.innerHTML = '<div class="py-10 text-center text-slate-400">Memuat riwayat penagihan...</div>';
    m.classList.remove('hidden');
    m.classList.add('flex');

    try {
        var res = await fetch('<?= url('pembayaran-siswa/api/siswa-history') ?>?id_pembayaran=' + encodeURIComponent(idPembayaran), { cache: 'no-store' });
        var json = await res.json();
        if (!json.success || !json.data) {
            bodyEl.innerHTML = '<div class="py-8 text-center text-rose-500 font-bold">Gagal memuat riwayat siswa.</div>';
            return;
        }
        var d = json.data;
        if (titleEl) titleEl.textContent = '🕒 ' + (d.nama_siswa || d.id_pembayaran);
        if (subEl) {
            subEl.textContent = 'ID: ' + d.id_pembayaran + ' • Unit ' + (d.unit || '-')
                + (d.kelas ? (' • Kelas ' + d.kelas) : '')
                + (d.no_wa ? (' • WA +' + d.no_wa) : '');
        }

        var latestItemId = d.latest_import ? d.latest_import.id : 0;
        var html = '';
        html += '<div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">';
        html += '  <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200"><div class="text-[10px] font-bold text-slate-400 uppercase">Masuk Import</div><div class="text-xl font-black text-slate-900 mt-0.5">' + (d.total_import || 0) + 'x</div></div>';
        html += '  <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200"><div class="text-[10px] font-bold text-emerald-600 uppercase">WA Terkirim</div><div class="text-xl font-black text-emerald-700 mt-0.5">' + (d.total_wa_sent || 0) + 'x</div></div>';
        html += '  <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200"><div class="text-[10px] font-bold text-sky-600 uppercase">Surat Tagihan</div><div class="text-xl font-black text-sky-700 mt-0.5">' + (d.total_surat_tagihan || 0) + 'x</div></div>';
        html += '  <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200"><div class="text-[10px] font-bold text-rose-600 uppercase">Surat Panggilan</div><div class="text-xl font-black text-rose-700 mt-0.5">' + (d.total_surat_panggilan || 0) + 'x</div></div>';
        html += '</div>';

        html += '<div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-2xl bg-indigo-50/70 border border-indigo-200">';
        html += '  <div class="font-bold text-indigo-900">Total Aktivitas Penagihan: <span class="text-rose-600 font-black">' + (d.total_penagihan || 0) + ' kali</span></div>';
        html += '  <div class="flex flex-wrap gap-1.5">';
        html += '    <a href="' + PS_CETAK_HISTORY_BASE + encodeURIComponent(d.id_pembayaran) + '" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-700 text-white font-extrabold">🖨️ Cetak Laporan ke Kepsek</a>';
        html += '    <button type="button" onclick="openGenerateSuratModal(\'tagihan\', ' + latestItemId + ', \'' + psEscapeHtml(d.id_pembayaran) + '\')" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer">📄 + Surat Tagihan</button>';
        html += '    <button type="button" onclick="openGenerateSuratModal(\'panggilan_kepsek\', ' + latestItemId + ', \'' + psEscapeHtml(d.id_pembayaran) + '\')" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">📩 + Panggilan Kepsek</button>';
        html += '  </div>';
        html += '</div>';

        var tl = d.timeline || [];
        if (!tl.length) {
            html += '<div class="py-8 text-center text-slate-400">Belum ada aktivitas penagihan tercatat.</div>';
        } else {
            html += '<div class="space-y-2.5">';
            tl.forEach(function (ev) {
                var badge = '';
                var borderCls = 'border-slate-200 bg-white';
                var extraBtn = '';
                if (ev.type === 'broadcast') {
                    var stMap = {
                        sent: '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ WA Terkirim</span>',
                        failed: '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">✕ WA Gagal</span>',
                        no_phone: '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">Tanpa WA</span>',
                        pending: '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200">Menunggu Kirim</span>'
                    };
                    badge = stMap[ev.status] || stMap.pending;
                } else if (ev.type === 'surat_tagihan') {
                    borderCls = 'border-sky-200 bg-sky-50/30';
                    badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800">📄 Surat Tagihan</span>';
                    extraBtn = '<a href="' + PS_CETAK_SURAT_BASE + ev.surat_id + '" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[10.5px]">🖨️ Cetak A4</a>';
                } else {
                    borderCls = 'border-rose-200 bg-rose-50/30';
                    badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">📩 Panggilan Kepsek</span>';
                    extraBtn = '<a href="' + PS_CETAK_SURAT_BASE + ev.surat_id + '" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[10.5px]">🖨️ Cetak A4</a>';
                }

                html += '<div class="p-3.5 rounded-2xl border ' + borderCls + ' space-y-1.5">';
                html += '  <div class="flex flex-wrap items-center justify-between gap-2">';
                html += '    <div class="flex flex-wrap items-center gap-2">' + badge + '<span class="font-extrabold text-slate-900">' + psEscapeHtml(ev.title) + '</span></div>';
                html += '    <div class="flex items-center gap-2"><span class="text-[10.5px] text-slate-400 font-mono">' + psEscapeHtml(ev.timestamp || '') + '</span>' + extraBtn + '</div>';
                html += '  </div>';
                if (ev.subtitle) {
                    html += '  <div class="text-[11px] text-slate-500 font-semibold">' + psEscapeHtml(ev.subtitle) + '</div>';
                }
                if (ev.kepsek) {
                    html += '  <div class="text-[11px] text-slate-600">Kepala Sekolah (' + psEscapeHtml(ev.unit || '') + '): <strong>' + psEscapeHtml(ev.kepsek) + '</strong>' + (ev.jadwal ? (' • Jadwal: <strong>' + psEscapeHtml(ev.jadwal) + '</strong>') : '') + '</div>';
                }
                if (ev.texts && ev.texts.length) {
                    html += '  <div class="mt-1 pl-2.5 border-l-2 border-slate-200 space-y-0.5 text-[11px] text-slate-600">';
                    ev.texts.forEach(function (t) {
                        html += '<div>&bull; ' + psEscapeHtml(t) + '</div>';
                    });
                    html += '  </div>';
                }
                if (ev.last_error) {
                    html += '  <div class="text-[10.5px] text-rose-600">Error: ' + psEscapeHtml(ev.last_error) + '</div>';
                }
                html += '</div>';
            });
            html += '</div>';
        }
        bodyEl.innerHTML = html;
    } catch (e) {
        bodyEl.innerHTML = '<div class="py-8 text-center text-rose-500 font-bold">Kesalahan jaringan: ' + psEscapeHtml(e.message) + '</div>';
    }
}

function closeSiswaHistoryModal() {
    var m = document.getElementById('modalSiswaHistory');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}
</script>
