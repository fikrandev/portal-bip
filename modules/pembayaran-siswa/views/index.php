<?php
/**
 * View Utama Modul Pembayaran Siswa (Group Keuangan)
 * Tabs: dashboard | broadcast | wa_gateway
 */
$waIsConn = !empty($waConnection['connected']);
$waStatusText = (string)($waConnection['status'] ?? 'offline');
$waPhone = $waConnection['phone'] ?? null;
$waDelaySec = max(0, (int)($waSettings['delay_seconds'] ?? 2));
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
                Broadcast tagihan siswa berbasis import Excel (<code>id_pembayaran</code> &amp; <code>text_1</code>–<code>text_5</code>) dengan Server WA Gateway khusus Keuangan.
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
            <a href="<?= url('pembayaran-siswa?tab=wa_gateway') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors <?= $activeTab === 'wa_gateway' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                📡 WA Gateway
            </a>
        </div>
    </div>

    <?php if ($activeTab === 'dashboard'): ?>
        <!-- ══════════ TAB 1: DASHBOARD ══════════ -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Master ID Pembayaran</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($dashboardData['total_master']) ?></div>
                <div class="text-xs text-slate-500 mt-1"><strong class="text-emerald-700"><?= number_format($dashboardData['master_with_wa']) ?></strong> memiliki No. WA</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-sky-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-sky-600 uppercase">Batch Broadcast</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-sky-700 mt-1"><?= number_format($dashboardData['total_batch']) ?></div>
                <div class="text-xs text-slate-500 mt-1">Total <strong><?= number_format($dashboardData['total_items']) ?></strong> baris tagihan</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-emerald-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-emerald-600 uppercase">Tagihan Terkirim</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1"><?= number_format($dashboardData['sent_items']) ?></div>
                <div class="text-xs text-slate-500 mt-1">Berhasil via WA Keuangan</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-amber-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-amber-600 uppercase">Antrean / Perlu Cek</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-amber-700 mt-1"><?= number_format($dashboardData['pending_items'] + $dashboardData['failed_items']) ?></div>
                <div class="text-xs text-slate-500 mt-1">
                    Gagal: <strong class="text-rose-600"><?= number_format($dashboardData['failed_items']) ?></strong> &bull; Tanpa WA: <strong><?= number_format($dashboardData['no_phone_items']) ?></strong>
                </div>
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
                                Format kolom: <code>no</code>, <code>id_pembayaran</code>, <code>text_1</code> s/d <code>text_5</code> (<code>no_wa</code> opsional bila sudah di Master Keuangan).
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
                            Download format Excel di panel kiri (<code>no</code>, <code>id_pembayaran</code>, <code>text_1</code> s/d <code>text_5</code>), isi data tagihan dari Keuangan, lalu upload untuk mengatur template &amp; memilih text mana saja yang ingin ditampilkan.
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
                                            <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                                <button type="button" onclick='previewItemInBox(<?= json_encode($it, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">
                                                    Preview
                                                </button>
                                                <?php if ($hasPhone): ?>
                                                    <button type="button" onclick="sendSingleItemNow(<?= $iid ?>, this)"
                                                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold cursor-pointer transition-colors">
                                                        Kirim
                                                    </button>
                                                <?php endif; ?>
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
</div>

<script>
var PS_ACTIVE_TAB = <?= json_encode($activeTab) ?>;
var PS_WA_DELAY_MS = <?= (int)($waDelaySec * 1000) ?>;
var PS_CURRENT_PREVIEW_ITEM = <?= json_encode($samplePreviewItem ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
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
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_id: itemId, template_pesan: tpl, active_fields: fields })
        });
        var json = await res.json();
        var stCell = document.getElementById('ps_status_cell_' + itemId);
        if (stCell) {
            stCell.innerHTML = json.success
                ? '<span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Terkirim</span>'
                : '<span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200" title="' + String(json.message || '').replace(/"/g, '&quot;') + '">✕ Gagal</span>';
        }
        if (!json.success && btnEl) {
            alert(json.message || 'Gagal mengirim pesan WA.');
        }
        return !!json.success;
    } catch (e) {
        if (btnEl) alert('Kesalahan jaringan: ' + e.message);
        return false;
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
    for (var i = 0; i < cbs.length; i++) {
        if (psBroadcastStopFlag) {
            if (lbl) lbl.textContent = 'Pengiriman dihentikan oleh pengguna (' + okCnt + ' berhasil, ' + failCnt + ' gagal).';
            break;
        }
        var itemId = parseInt(cbs[i].value, 10);
        if (lbl) lbl.textContent = 'Mengirim pesan ke-' + (i + 1) + ' dari ' + cbs.length + '...';
        var ok = await sendSingleItemNow(itemId, null);
        if (ok) {
            okCnt++;
            cbs[i].checked = false;
            cbs[i].dataset.status = 'sent';
        } else {
            failCnt++;
            cbs[i].dataset.status = 'failed';
        }
        var pct = Math.round(((i + 1) / cbs.length) * 100);
        if (bar) bar.style.width = pct + '%';
        if (stats) stats.textContent = (i + 1) + ' / ' + cbs.length + ' (✓' + okCnt + ' ✕' + failCnt + ')';
        updateSelectedItemsCount();

        if (i < cbs.length - 1 && !psBroadcastStopFlag && PS_WA_DELAY_MS > 0) {
            await new Promise(function (r) { setTimeout(r, PS_WA_DELAY_MS); });
        }
    }

    if (!psBroadcastStopFlag && lbl) {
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
</script>
