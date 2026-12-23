<?php
/**
 * Pengajuan Izin Guru View (Mobile)
 * Supports Full-Day Absence (Izin Tidak Masuk) & Partial Class Leaving (Izin Keluar/Tidak Mengajar)
 */
?>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="font-black text-slate-900 text-base leading-tight">Pengajuan Izin</h2>
            <p class="text-[10px] text-slate-400 font-medium">Izin Tidak Masuk & Keluar Mengajar</p>
        </div>
    </div>

    <!-- Right Quick Badge -->
    <span id="izin-pending-badge" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
        <?= (int)($summary['pending'] ?? 0) ?> Menunggu
    </span>
</div>

<div class="p-4 space-y-3.5">

    <!-- 1. Quick Info Banner -->
    <div class="bg-gradient-to-r from-primary-700 via-indigo-700 to-primary-800 rounded-3xl p-4 text-white shadow-lg shadow-primary-700/20 relative overflow-hidden flex items-center justify-between">
        <div class="relative z-10 min-w-0">
            <p class="text-[10px] text-primary-200 font-bold uppercase tracking-wider">Layanan Kepegawaian</p>
            <h3 class="text-sm font-black mt-0.5">Pengajuan Izin Online</h3>
            <p class="text-[10px] text-primary-100/90 mt-0.5">Ajukan izin tidak masuk atau izin keluar sementara secara digital.</p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center text-2xl shrink-0 shadow-inner">
            📄
        </div>
    </div>

    <?php if (!empty($pendingApproveIzinCount) || !empty($hasIzinSubordinates)): ?>
    <!-- Shortcut Approve Izin Bawahan -->
    <a href="<?= url('mobile/approve-izin') ?>" class="flex items-center justify-between gap-3 bg-amber-50 hover:bg-amber-100/80 border border-amber-200 rounded-2xl p-3 press-bounce">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center text-base shrink-0">✅</div>
            <div class="min-w-0">
                <div class="text-xs font-extrabold text-amber-950 truncate">Approve Izin Bawahan</div>
                <div class="text-[10.5px] text-amber-800/85 truncate">
                    <?= !empty($pendingApproveIzinCount) ? ((int)$pendingApproveIzinCount . ' pengajuan menunggu persetujuan Anda') : 'Lihat & proses izin tim / bawahan Anda' ?>
                </div>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-full <?= !empty($pendingApproveIzinCount) ? 'bg-rose-500 text-white' : 'bg-white text-amber-800 border border-amber-200' ?> text-[10px] font-extrabold shrink-0">
            <?= !empty($pendingApproveIzinCount) ? ((int)$pendingApproveIzinCount . ' Menunggu') : 'Buka' ?>
        </span>
    </a>
    <?php endif; ?>

    <!-- 2. Dual Action Buttons (2 Jenis Izin) -->
    <div class="grid grid-cols-2 gap-2.5">
        
        <!-- Button 1: Izin Tidak Masuk (Full Day) -->
        <button type="button" onclick="openFormIzinModal('tidak_masuk')" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-amber-200 text-left transition-all press-bounce space-y-2 group">
            <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg group-hover:scale-110 transition-transform">
                🏥
            </div>
            <div>
                <h4 class="font-black text-slate-900 text-xs leading-tight">Izin Tidak Masuk</h4>
                <p class="text-[10px] text-slate-400 mt-0.5 leading-tight">Sakit, Dinas, atau Keperluan Seharian</p>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold text-amber-700 pt-1 border-t border-slate-50">
                <span>+ Ajukan Izin</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </div>
        </button>

        <!-- Button 2: Izin Keluar Mengajar (Partial) -->
        <button type="button" onclick="openFormIzinModal('keluar_mengajar')" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 text-left transition-all press-bounce space-y-2 group">
            <div class="w-10 h-10 rounded-2xl bg-primary-50 text-primary-600 flex items-center justify-center font-bold text-lg group-hover:scale-110 transition-transform">
                🚪
            </div>
            <div>
                <h4 class="font-black text-slate-900 text-xs leading-tight">Izin Keluar / Kelas</h4>
                <p class="text-[10px] text-slate-400 mt-0.5 leading-tight">Meninggalkan Jam Mengajar Tertentu</p>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold text-primary-700 pt-1 border-t border-slate-50">
                <span>+ Ajukan Izin</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </div>
        </button>

    </div>

    <!-- 3. Filter Tabs (Semua, Tidak Masuk, Keluar) -->
    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1">
        <button type="button" onclick="setIzinTypeFilter('all')" id="tab-izin-all" class="tab-izin px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-primary-600 text-white shadow-xs">Semua Izin</button>
        <button type="button" onclick="setIzinTypeFilter('tidak_masuk')" id="tab-izin-tidak_masuk" class="tab-izin px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200">Izin Tidak Masuk</button>
        <button type="button" onclick="setIzinTypeFilter('keluar_mengajar')" id="tab-izin-keluar_mengajar" class="tab-izin px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200">Izin Keluar / Mengajar</button>
    </div>

    <!-- 4. Riwayat Pengajuan Izin List -->
    <div class="space-y-3 pt-1">
        <div class="flex items-center justify-between px-1 text-xs">
            <h3 class="font-bold text-slate-800 text-xs">Riwayat Pengajuan Izin</h3>
            <span id="izin-count-label" class="text-[10px] text-slate-400 font-semibold"><?= count($records) ?> Pengajuan</span>
        </div>

        <div id="izin-list-container" class="space-y-3">
            <?php if (empty($records)): ?>
                <div id="izin-empty-state" class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm text-center space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl">
                        📄
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Belum Ada Pengajuan Izin</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto">Anda belum memiliki riwayat pengajuan izin tidak masuk atau izin keluar. Klik tombol di atas untuk mengajukan permohonan baru.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($records as $r): ?>
                    <div class="izin-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3 transition-all" data-type="<?= htmlspecialchars($r['type']) ?>" data-izin-id="<?= (int)($r['rawId'] ?? 0) ?>" data-status="<?= htmlspecialchars($r['status']) ?>">
                        
                        <!-- Header Bar: Type & Status Badge -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-8 h-8 rounded-xl bg-<?= $r['badgeColor'] ?>-50 text-<?= $r['badgeColor'] ?>-700 flex items-center justify-center text-sm font-bold shrink-0">
                                    <?= $r['type'] === 'tidak_masuk' ? '🏥' : '🚪' ?>
                                </span>
                                <div class="min-w-0">
                                    <h4 class="font-black text-slate-900 text-xs truncate leading-tight"><?= htmlspecialchars($r['typeLabel']) ?></h4>
                                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5"><?= htmlspecialchars($r['id']) ?></p>
                                </div>
                            </div>

                            <!-- Status Badge -->
                            <?php if ($r['status'] === 'Disetujui'): ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-primary-100 text-primary-800 shrink-0 flex items-center gap-1">
                                    <i data-lucide="check-circle" class="w-3 h-3 text-primary-600"></i> Disetujui
                                </span>
                            <?php elseif ($r['status'] === 'Menunggu Persetujuan'): ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0 flex items-center gap-1">
                                    <i data-lucide="clock" class="w-3 h-3 text-amber-600"></i> Menunggu
                                </span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 shrink-0 flex items-center gap-1">
                                    <i data-lucide="x-circle" class="w-3 h-3 text-rose-600"></i> Ditolak
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Information Details Box -->
                        <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-2 text-xs">
                            
                            <!-- Waktu & Durasi -->
                            <div class="flex items-center justify-between text-slate-700">
                                <span class="text-slate-400 font-semibold text-[11px]">Waktu:</span>
                                <span class="font-bold text-slate-800">
                                    <?= htmlspecialchars($r['startDate']) ?> <?= $r['startDate'] !== $r['endDate'] ? ' s.d. ' . htmlspecialchars($r['endDate']) : '' ?>
                                    <?= $r['timeRange'] ? ' (' . htmlspecialchars($r['timeRange']) . ')' : '' ?>
                                </span>
                            </div>

                            <?php if (!empty($r['classAffected'])): ?>
                                <div class="flex items-center justify-between text-slate-700">
                                    <span class="text-slate-400 font-semibold text-[11px]">Kelas Terdampak:</span>
                                    <span class="font-bold text-primary-700"><?= htmlspecialchars($r['classAffected']) ?></span>
                                </div>
                            <?php endif; ?>

                            <!-- Alasan -->
                            <div class="text-slate-700 pt-1 border-t border-slate-200/60">
                                <span class="text-slate-400 font-semibold text-[11px] block mb-0.5">Alasan:</span>
                                <p class="font-medium text-slate-800 leading-relaxed"><?= htmlspecialchars($r['reason']) ?></p>
                            </div>

                            <?php if (!empty($r['taskGiven'])): ?>
                                <div class="text-slate-700 pt-1 border-t border-slate-200/60">
                                    <span class="text-slate-400 font-semibold text-[11px] block mb-0.5">Tugas untuk Siswa:</span>
                                    <p class="font-semibold text-primary-800 leading-relaxed"><?= htmlspecialchars($r['taskGiven']) ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($r['approvalSteps'])): ?>
                                <div class="pt-1.5 border-t border-slate-200/60">
                                    <span class="text-slate-400 font-semibold text-[11px] block mb-1">Progres Approval Hierarki:</span>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($r['approvalSteps'] as $ast):
                                            $asCls = match ($ast['status'] ?? 'Pending') {
                                                'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'Ditolak'   => 'bg-rose-50 text-rose-700 border-rose-200',
                                                'Dilewati'  => 'bg-slate-100 text-slate-400 border-slate-200 line-through',
                                                default     => 'bg-amber-50 text-amber-800 border-amber-200',
                                            };
                                            $asIcon = match ($ast['status'] ?? 'Pending') {
                                                'Disetujui' => '✓',
                                                'Ditolak'   => '✕',
                                                'Dilewati'  => '–',
                                                default     => '⏳',
                                            };
                                        ?>
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold border <?= $asCls ?>">
                                                <?= $asIcon ?> T<?= (int)$ast['step_order'] ?>: <?= htmlspecialchars($ast['approver_pegawai_nama'] ?: ($ast['approver_role'] ?: $ast['step_nama'])) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Guru Pengganti -->
                            <div class="flex items-center justify-between text-slate-700 pt-1 border-t border-slate-200/60">
                                <span class="text-slate-400 font-semibold text-[11px]">Guru Pengganti:</span>
                                <span class="font-bold text-slate-800"><?= htmlspecialchars($r['substituteTeacher']) ?></span>
                            </div>

                        </div>

                        <!-- Card Footer: Submitted Time & Cancel Action -->
                        <div class="flex items-center justify-between gap-2 text-[10px] text-slate-400 px-1 pt-0.5">
                            <div class="flex items-center gap-2 min-w-0 flex-wrap">
                                <span>Diajukan: <?= htmlspecialchars($r['submittedAt']) ?></span>
                                <?php if (!empty($r['document'])): ?>
                                    <span class="font-bold text-primary-600 flex items-center gap-1">
                                        <i data-lucide="paperclip" class="w-3 h-3"></i> Lampiran
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if ($r['status'] === 'Menunggu Persetujuan' && !empty($r['rawId'])): ?>
                                <button type="button"
                                        onclick="confirmCancelIzin(<?= (int)$r['rawId'] ?>, <?= htmlspecialchars(json_encode($r['id']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($r['typeLabel']), ENT_QUOTES, 'UTF-8') ?>)"
                                        class="px-2.5 py-1 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[10.5px] shrink-0 press-bounce cursor-pointer">
                                    ✕ Batalkan
                                </button>
                            <?php endif; ?>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
    let activeIzinFilter = 'all';
    window.TEACHERS_LIST = <?= json_encode(array_map(function($t) {
        return trim(($t['nama'] ?? '') . (!empty($t['gelar']) ? (', ' . $t['gelar']) : ''));
    }, $teachersList ?? [])) ?>;

    function setIzinTypeFilter(type) {
        activeIzinFilter = type;
        document.querySelectorAll('.tab-izin').forEach(b => {
            b.className = 'tab-izin px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200';
        });

        const activeBtn = document.getElementById(`tab-izin-${type}`);
        if (activeBtn) {
            activeBtn.className = 'tab-izin px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-primary-600 text-white shadow-xs';
        }

        document.querySelectorAll('.izin-card').forEach(card => {
            const cardType = card.getAttribute('data-type');
            if (type === 'all' || cardType === type) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    }

    function openFormIzinModal(type) {
        const isFullDay = type === 'tidak_masuk';
        const todayStr = new Date().toISOString().split('T')[0];

        let teacherOpts = '<option value="Guru Piket yang Bertugas">Guru Piket yang Bertugas Hari Ini</option>';
        if (Array.isArray(window.TEACHERS_LIST) && window.TEACHERS_LIST.length > 0) {
            window.TEACHERS_LIST.forEach(name => {
                if (name) teacherOpts += `<option value="${name}">${name}</option>`;
            });
        }

        AndroidUI.bottomSheet({
            title: isFullDay ? 'Izin Tidak Masuk (Full Day)' : 'Izin Keluar / Tidak Mengajar',
            subtitle: isFullDay ? 'Sakit, Dinas Luar, atau Keperluan Pribadi' : 'Meninggalkan sekolah pada jam pelajaran tertentu',
            icon: isFullDay ? '🏥' : '🚪',
            iconBg: isFullDay ? 'bg-amber-100 text-amber-600' : 'bg-primary-100 text-primary-600',
            content: `
                <div class="space-y-3 pt-1 text-left">
                    
                    ${isFullDay ? `
                        <!-- Kategori Izin Tidak Masuk -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Izin <span class="text-rose-500">*</span></label>
                            <select id="modal-izin-kategori" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-inner">
                                <option value="Sakit">Sakit (Dengan / Tanpa Surat Dokter)</option>
                                <option value="Dinas Luar">Dinas Luar / Pelatihan / Tugas Sekolah</option>
                                <option value="Keperluan Keluarga">Keperluan Keluarga / Mendesak</option>
                                <option value="Lainnya">Lain-lain</option>
                            </select>
                        </div>

                        <!-- Rentang Tanggal -->
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mulai <span class="text-rose-500">*</span></label>
                                <input type="date" id="modal-izin-start" value="${todayStr}" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-inner">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Sampai <span class="text-rose-500">*</span></label>
                                <input type="date" id="modal-izin-end" value="${todayStr}" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-inner">
                            </div>
                        </div>
                    ` : `
                        <!-- Izin Keluar Sementara -->
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jam Keluar <span class="text-rose-500">*</span></label>
                                <input type="time" id="modal-izin-time-out" value="10:00" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-inner">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Estimasi Kembali</label>
                                <input type="time" id="modal-izin-time-in" value="12:00" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-inner">
                            </div>
                        </div>

                        <!-- Kelas & Jam Pelajaran Terdampak -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kelas & Jam Mengajar Ditinggalkan <span class="text-rose-500">*</span></label>
                            <input type="text" id="modal-izin-class-impact" placeholder="Contoh: Kelas 7A (Jam ke 1-2)" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-inner">
                        </div>

                        <!-- Tugas untuk Siswa -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tugas / Materi Titipan Siswa</label>
                            <textarea id="modal-izin-task" rows="2" placeholder="Tuliskan tugas yang harus dikerjakan siswa selama ditinggal..." class="w-full px-3.5 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-inner resize-none"></textarea>
                        </div>
                    `}

                    <!-- Alasan Lengkap (Textarea) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Izin <span class="text-rose-500">*</span></label>
                        <textarea id="modal-izin-reason" rows="2" placeholder="Tuliskan alasan pengajuan izin secara jelas..." class="w-full px-3.5 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-${isFullDay ? 'amber' : 'blue'}-500 shadow-inner resize-none"></textarea>
                    </div>

                    <!-- Guru Pengganti / Pendamping -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Guru Pengganti / Guru Piket</label>
                        <select id="modal-izin-substitute" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-${isFullDay ? 'amber' : 'blue'}-500 shadow-inner">
                            ${teacherOpts}
                        </select>
                    </div>

                    <!-- Upload Dokumen / Surat Dokter -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran Dokumen / Surat (Opsional)</label>
                        <div class="flex items-center gap-2">
                            <input type="file" id="modal-izin-file" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                        </div>
                    </div>

                </div>
            `,
            actions: [
                {
                    text: 'Batal',
                    className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
                },
                {
                    text: 'Kirim Pengajuan',
                    className: `flex-1 py-3 ${isFullDay ? 'bg-amber-500 hover:bg-amber-600 shadow-amber-500/20' : 'bg-primary-600 hover:bg-primary-700 shadow-primary-600/20'} text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce`,
                    autoClose: false,
                    onClick: (e, btn) => {
                        submitIzin(type, btn);
                    }
                }
            ]
        });

        setTimeout(() => {
            const reasonArea = document.getElementById('modal-izin-reason');
            if (reasonArea) reasonArea.focus();
        }, 350);
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function updateIzinCounters() {
        const container = document.getElementById('izin-list-container');
        const cards = container ? container.querySelectorAll('.izin-card') : [];
        let pendingCount = 0;
        cards.forEach(c => {
            if (c.getAttribute('data-status') === 'Menunggu Persetujuan') {
                pendingCount++;
            }
        });
        const countLabel = document.getElementById('izin-count-label');
        if (countLabel) {
            countLabel.textContent = `${cards.length} Pengajuan`;
        }
        const pendingBadge = document.getElementById('izin-pending-badge');
        if (pendingBadge) {
            pendingBadge.textContent = `${pendingCount} Menunggu`;
        }
    }

    function ensureEmptyStateIfNeeded() {
        const container = document.getElementById('izin-list-container');
        if (!container) return;
        const hasCards = container.querySelectorAll('.izin-card').length > 0;
        const existingEmpty = document.getElementById('izin-empty-state');
        if (!hasCards && !existingEmpty) {
            container.innerHTML = `
                <div id="izin-empty-state" class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm text-center space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl">
                        📄
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Belum Ada Pengajuan Izin</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto">Anda belum memiliki riwayat pengajuan izin tidak masuk atau izin keluar. Klik tombol di atas untuk mengajukan permohonan baru.</p>
                    </div>
                </div>
            `;
        }
    }

    function renderIzinCardElement(rec, highlightNew) {
        const rawId = Number(rec.rawId || 0);
        const type = rec.type || 'tidak_masuk';
        const status = rec.status || 'Menunggu Persetujuan';
        const badgeColor = rec.badgeColor || (type === 'tidak_masuk' ? 'amber' : 'blue');
        const typeIcon = type === 'tidak_masuk' ? '🏥' : '🚪';

        let statusBadgeHtml = '';
        if (status === 'Disetujui') {
            statusBadgeHtml = `<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-primary-100 text-primary-800 shrink-0 flex items-center gap-1"><i data-lucide="check-circle" class="w-3 h-3 text-primary-600"></i> Disetujui</span>`;
        } else if (status === 'Menunggu Persetujuan') {
            statusBadgeHtml = `<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0 flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3 text-amber-600"></i> Menunggu</span>`;
        } else {
            statusBadgeHtml = `<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 shrink-0 flex items-center gap-1"><i data-lucide="x-circle" class="w-3 h-3 text-rose-600"></i> Ditolak</span>`;
        }

        const dateDisplay = escapeHtml(rec.startDate || '-')
            + (rec.startDate && rec.endDate && rec.startDate !== rec.endDate ? ` s.d. ${escapeHtml(rec.endDate)}` : '')
            + (rec.timeRange ? ` (${escapeHtml(rec.timeRange)})` : '');

        const classHtml = rec.classAffected
            ? `<div class="flex items-center justify-between text-slate-700"><span class="text-slate-400 font-semibold text-[11px]">Kelas Terdampak:</span><span class="font-bold text-primary-700">${escapeHtml(rec.classAffected)}</span></div>`
            : '';

        const taskHtml = rec.taskGiven
            ? `<div class="text-slate-700 pt-1 border-t border-slate-200/60"><span class="text-slate-400 font-semibold text-[11px] block mb-0.5">Tugas untuk Siswa:</span><p class="font-semibold text-primary-800 leading-relaxed">${escapeHtml(rec.taskGiven)}</p></div>`
            : '';

        let stepsHtml = '';
        if (Array.isArray(rec.approvalSteps) && rec.approvalSteps.length > 0) {
            const pills = rec.approvalSteps.map(ast => {
                const st = ast.status || 'Pending';
                let asCls = 'bg-amber-50 text-amber-800 border-amber-200';
                let asIcon = '⏳';
                if (st === 'Disetujui') { asCls = 'bg-emerald-50 text-emerald-700 border-emerald-200'; asIcon = '✓'; }
                else if (st === 'Ditolak') { asCls = 'bg-rose-50 text-rose-700 border-rose-200'; asIcon = '✕'; }
                else if (st === 'Dilewati') { asCls = 'bg-slate-100 text-slate-400 border-slate-200 line-through'; asIcon = '–'; }
                const label = ast.approver_pegawai_nama || ast.approver_role || ast.step_nama || '';
                return `<span class="px-2 py-0.5 rounded-lg text-[10px] font-bold border ${asCls}">${asIcon} T${Number(ast.step_order || 1)}: ${escapeHtml(label)}</span>`;
            }).join('');
            stepsHtml = `<div class="pt-1.5 border-t border-slate-200/60"><span class="text-slate-400 font-semibold text-[11px] block mb-1">Progres Approval Hierarki:</span><div class="flex flex-wrap gap-1">${pills}</div></div>`;
        }

        const docHtml = rec.document
            ? `<span class="font-bold text-primary-600 flex items-center gap-1"><i data-lucide="paperclip" class="w-3 h-3"></i> Lampiran</span>`
            : '';

        const cancelBtnHtml = (status === 'Menunggu Persetujuan' && rawId > 0)
            ? `<button type="button" class="btn-cancel-izin px-2.5 py-1 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[10.5px] shrink-0 press-bounce cursor-pointer">✕ Batalkan</button>`
            : '';

        const card = document.createElement('div');
        card.className = 'izin-card bg-white rounded-3xl p-4 space-y-3 transition-all ' + (highlightNew ? 'shadow-md border-2 border-primary-500/50 bg-primary-50/20' : 'shadow-sm border border-slate-100');
        card.setAttribute('data-type', type);
        card.setAttribute('data-izin-id', String(rawId));
        card.setAttribute('data-status', status);

        card.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-${escapeHtml(badgeColor)}-50 text-${escapeHtml(badgeColor)}-700 flex items-center justify-center text-sm font-bold shrink-0">
                        ${typeIcon}
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h4 class="font-black text-slate-900 text-xs truncate leading-tight">${escapeHtml(rec.typeLabel || 'Pengajuan Izin')}</h4>
                            ${highlightNew ? '<span class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-700 font-extrabold text-[9px]">Baru</span>' : ''}
                        </div>
                        <p class="text-[10px] text-slate-400 font-semibold mt-0.5">${escapeHtml(rec.id || '')}</p>
                    </div>
                </div>
                ${statusBadgeHtml}
            </div>
            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-2 text-xs">
                <div class="flex items-center justify-between text-slate-700">
                    <span class="text-slate-400 font-semibold text-[11px]">Waktu:</span>
                    <span class="font-bold text-slate-800">${dateDisplay}</span>
                </div>
                ${classHtml}
                <div class="text-slate-700 pt-1 border-t border-slate-200/60">
                    <span class="text-slate-400 font-semibold text-[11px] block mb-0.5">Alasan:</span>
                    <p class="font-medium text-slate-800 leading-relaxed">${escapeHtml(rec.reason || '-')}</p>
                </div>
                ${taskHtml}
                ${stepsHtml}
                <div class="flex items-center justify-between text-slate-700 pt-1 border-t border-slate-200/60">
                    <span class="text-slate-400 font-semibold text-[11px]">Guru Pengganti:</span>
                    <span class="font-bold text-slate-800">${escapeHtml(rec.substituteTeacher || '-')}</span>
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 text-[10px] text-slate-400 px-1 pt-0.5">
                <div class="flex items-center gap-2 min-w-0 flex-wrap">
                    <span>Diajukan: ${escapeHtml(rec.submittedAt || 'Baru saja')}</span>
                    ${docHtml}
                </div>
                ${cancelBtnHtml}
            </div>
        `;

        const cancelBtn = card.querySelector('.btn-cancel-izin');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => {
                confirmCancelIzin(rawId, rec.id || ('IZN-' + rawId), rec.typeLabel || 'Pengajuan Izin');
            });
        }
        return card;
    }

    function prependIzinCard(rec) {
        if (!rec) return;
        const container = document.getElementById('izin-list-container');
        if (!container) return;

        const emptyState = document.getElementById('izin-empty-state');
        if (emptyState) emptyState.remove();

        const card = renderIzinCardElement(rec, true);
        container.insertBefore(card, container.firstChild);

        setIzinTypeFilter(activeIzinFilter);
        updateIzinCounters();
        if (window.lucide) window.lucide.createIcons();

        setTimeout(() => {
            card.classList.remove('border-2', 'border-primary-500/50', 'bg-primary-50/20', 'shadow-md');
            card.classList.add('border', 'border-slate-100', 'shadow-sm');
        }, 3500);

        setTimeout(() => {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 120);
    }

    function confirmCancelIzin(rawId, nomorIzin, typeLabel) {
        if (!rawId) {
            AndroidUI.toast('ID pengajuan izin tidak valid.', 'error');
            return;
        }
        AndroidUI.bottomSheet({
            title: 'Batalkan Pengajuan Izin?',
            subtitle: `${nomorIzin || ('#' + rawId)} • ${typeLabel || 'Izin'}`,
            icon: '⚠️',
            iconBg: 'bg-rose-100 text-rose-600',
            content: `
                <div class="space-y-3 pt-1 text-left">
                    <p class="text-xs text-slate-600 leading-relaxed bg-rose-50/70 border border-rose-100 rounded-2xl p-3">
                        Pengajuan izin yang dibatalkan akan <strong>dihapus dari daftar approval</strong> dan notifikasi pembatalan akan dikirim ke admin.
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Pembatalan (Opsional)</label>
                        <textarea id="modal-batal-izin-alasan" rows="2" placeholder="Contoh: Salah input tanggal / jadwal berubah..." class="w-full px-3.5 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500 shadow-inner resize-none"></textarea>
                    </div>
                </div>
            `,
            actions: [
                {
                    text: 'Tutup',
                    className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
                },
                {
                    text: 'Ya, Batalkan',
                    className: 'flex-1 py-3 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-2xl shadow-md shadow-rose-600/20 text-center press-bounce',
                    autoClose: false,
                    onClick: (e, btn) => {
                        executeCancelIzin(rawId, btn);
                    }
                }
            ]
        });
    }

    async function executeCancelIzin(rawId, btn) {
        if (window._izinCancelling) return;
        window._izinCancelling = true;
        const alasanBatal = (document.getElementById('modal-batal-izin-alasan')?.value || '').trim();
        AndroidUI.setButtonLoading(btn, 'Membatalkan...');

        try {
            const formData = new FormData();
            formData.append('izin_id', String(rawId));
            formData.append('alasan_batal', alasanBatal);

            const res = await fetch('<?= url("mobile/izin/cancel") ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });
            const data = await res.json();
            AndroidUI.resetButton(btn);

            if (data && data.success) {
                AndroidUI.closeBottomSheet();
                const card = document.querySelector(`.izin-card[data-izin-id="${rawId}"]`);
                if (card) {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.96)';
                    setTimeout(() => {
                        card.remove();
                        updateIzinCounters();
                        ensureEmptyStateIfNeeded();
                    }, 220);
                } else {
                    updateIzinCounters();
                    ensureEmptyStateIfNeeded();
                }
                AndroidUI.toast(data.message || 'Pengajuan izin berhasil dibatalkan.', 'success');
            } else {
                AndroidUI.toast((data && data.message) || 'Gagal membatalkan pengajuan izin.', 'error');
            }
        } catch (err) {
            AndroidUI.resetButton(btn);
            AndroidUI.toast('Terjadi kesalahan koneksi saat membatalkan izin.', 'error');
        } finally {
            window._izinCancelling = false;
        }
    }

    async function submitIzin(type, btn) {
        if (window._izinSubmitting) return;
        const isFullDay = type === 'tidak_masuk';
        const reason = document.getElementById('modal-izin-reason')?.value.trim();
        const substitute = document.getElementById('modal-izin-substitute')?.value || '';
        const fileInput = document.getElementById('modal-izin-file');

        if (!reason) {
            AndroidUI.toast('Mohon isi alasan pengajuan izin!', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('jenis_izin', type);
        formData.append('alasan', reason);
        formData.append('guru_pengganti', substitute);

        let fallbackStart = new Date().toISOString().split('T')[0];
        let fallbackEnd = fallbackStart;
        let fallbackKat = 'Sakit';
        let fallbackTimeRange = null;
        let fallbackClass = null;
        let fallbackTask = null;

        if (isFullDay) {
            const kategori = document.getElementById('modal-izin-kategori')?.value || 'Sakit';
            const startDate = document.getElementById('modal-izin-start')?.value || fallbackStart;
            const endDate = document.getElementById('modal-izin-end')?.value || startDate;
            fallbackKat = kategori;
            fallbackStart = startDate;
            fallbackEnd = endDate;
            formData.append('kategori', kategori);
            formData.append('tanggal_mulai', startDate);
            formData.append('tanggal_selesai', endDate);
        } else {
            const timeOut = document.getElementById('modal-izin-time-out')?.value || '';
            const timeIn = document.getElementById('modal-izin-time-in')?.value || '';
            const classImpact = document.getElementById('modal-izin-class-impact')?.value || '';
            const task = document.getElementById('modal-izin-task')?.value || '';
            if (timeOut && timeIn) fallbackTimeRange = `${timeOut} - ${timeIn} WITA`;
            fallbackClass = classImpact || null;
            fallbackTask = task || null;
            formData.append('jam_keluar', timeOut);
            formData.append('jam_kembali', timeIn);
            formData.append('kelas_terdampak', classImpact);
            formData.append('tugas_siswa', task);
            formData.append('tanggal_mulai', fallbackStart);
            formData.append('tanggal_selesai', fallbackEnd);
        }

        if (fileInput && fileInput.files && fileInput.files[0]) {
            formData.append('lampiran', fileInput.files[0]);
        }

        window._izinSubmitting = true;
        AndroidUI.setButtonLoading(btn, 'Mengirim Pengajuan...');

        try {
            const res = await fetch('<?= url("mobile/izin/submit") ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });
            const data = await res.json();

            AndroidUI.resetButton(btn);

            if (data.success) {
                AndroidUI.closeBottomSheet();
                const newRec = data.record || {
                    rawId: 0,
                    id: data.nomor_izin || 'Baru',
                    type: type,
                    typeLabel: isFullDay ? `Izin Tidak Masuk (${fallbackKat})` : 'Izin Keluar / Tidak Mengajar',
                    badgeColor: isFullDay ? 'amber' : 'blue',
                    startDate: fallbackStart,
                    endDate: fallbackEnd,
                    timeRange: fallbackTimeRange,
                    classAffected: fallbackClass,
                    taskGiven: fallbackTask,
                    reason: reason,
                    document: (fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0].name : null,
                    status: 'Menunggu Persetujuan',
                    statusBadge: 'amber',
                    submittedAt: 'Baru saja',
                    substituteTeacher: substitute || '-',
                    approvalSteps: []
                };
                prependIzinCard(newRec);
                AndroidUI.toast(data.message || 'Pengajuan izin berhasil dikirim!', 'success');
                AndroidUI.success({
                    title: 'Pengajuan Terkirim! 📄✓',
                    subtitle: 'Nomor: ' + (data.nomor_izin || 'Tersimpan'),
                    message: data.message || 'Pengajuan izin Anda berhasil dikirim ke pimpinan sekolah.',
                    buttonText: 'Lihat Daftar',
                    onClick: () => {
                        const firstCard = document.querySelector('#izin-list-container .izin-card');
                        if (firstCard) firstCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            } else {
                AndroidUI.toast(data.message || 'Gagal mengirim pengajuan izin', 'error');
            }
        } catch (err) {
            AndroidUI.resetButton(btn);
            AndroidUI.toast('Terjadi kesalahan koneksi saat mengirim pengajuan.', 'error');
        } finally {
            window._izinSubmitting = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) window.lucide.createIcons();
    });
</script>
