<?php
/**
 * Dzikir Pagi & Petang View (Al-Ma'tsurat Sugro & Kubro — Lengkap & Urut Sesuai Kitab)
 * Dilengkapi rendering Arab RTL penuh (anti terbalik), pengatur ukuran huruf,
 * tasbih interaktif per bacaan, serta integrasi otomatis ke Ibadah Harian.
 */
?>

<style>
    .dzikir-arab-text {
        font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
        direction: rtl;
        unicode-bidi: isolate;
        text-align: right;
        letter-spacing: 0 !important;
        word-spacing: 0.08em;
        line-height: 2.35;
        font-weight: 400;
        font-feature-settings: "liga" 1, "calt" 1;
        -webkit-font-smoothing: antialiased;
    }
    .dzikir-arab-text .ayah-sep {
        display: inline-block;
        color: #7c3aed;
        font-size: 0.82em;
        margin: 0 3px;
        font-weight: 400;
    }
</style>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce shrink-0">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
            <h2 id="dzikir-header-title" class="font-black text-slate-900 text-base leading-tight truncate">Dzikir Al-Ma'tsurat</h2>
            <p id="dzikir-header-sub" class="text-[10px] text-slate-400 font-medium truncate">Dzikir Pagi &amp; Petang Sugro / Kubro (Full)</p>
        </div>
    </div>

    <!-- Right Completion Status -->
    <div id="dzikir-progress-badge" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 shrink-0">
        <span id="dzikir-count-text">0 / 24 Selesai</span>
    </div>
</div>

<div class="p-4 space-y-3.5 pb-24">

    <!-- Shortcut Tasbih Digital Interaktif -->
    <a href="<?= url('mobile/tasbih') ?>" class="p-3 bg-gradient-to-r from-amber-500/10 via-amber-50 to-orange-50 border border-amber-200 rounded-2xl flex items-center justify-between text-xs press-bounce shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-amber-600 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-sm shadow-amber-500/30 shrink-0">
                ✨
            </div>
            <div class="min-w-0">
                <h4 class="font-bold text-slate-900 text-xs">Tasbih Digital Interaktif</h4>
                <p class="text-[10px] text-slate-500 truncate">Hitung Tahlil, Tahmid, Sholawat, atau input dzikir sendiri</p>
            </div>
        </div>
        <div class="flex items-center gap-1 text-[11px] font-bold text-amber-700 shrink-0 bg-white/80 px-2.5 py-1 rounded-xl border border-amber-200/60">
            <span>Buka</span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        </div>
    </a>

    <!-- Mode Selector (Pagi vs Petang, Sugro vs Kubro, & Ukuran Huruf Arab) -->
    <div class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 space-y-2.5">

        <!-- Pagi vs Petang Switcher -->
        <div class="grid grid-cols-2 gap-2 bg-slate-100 p-1 rounded-2xl text-xs font-bold">
            <button type="button" onclick="setDzikirMode('pagi')" id="btn-mode-pagi" class="py-2 rounded-xl bg-amber-500 text-white shadow-sm flex items-center justify-center gap-1.5 transition-all press-bounce">
                <span>🌅</span> Dzikir Pagi
            </button>
            <button type="button" onclick="setDzikirMode('petang')" id="btn-mode-petang" class="py-2 rounded-xl text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 transition-all press-bounce">
                <span>🌇</span> Dzikir Petang
            </button>
        </div>

        <!-- Sugro vs Kubro Switcher -->
        <div class="flex items-center justify-between pt-1 border-t border-slate-50 text-xs gap-2">
            <span class="text-[11px] font-bold text-slate-500 shrink-0">Versi Wirid:</span>
            <div class="flex items-center gap-1 bg-slate-100 p-0.5 rounded-xl text-[11px] font-bold">
                <button type="button" onclick="setDzikirVersion('sugro')" id="btn-ver-sugro" class="px-3 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition-all">
                    Sugro
                </button>
                <button type="button" onclick="setDzikirVersion('kubro')" id="btn-ver-kubro" class="px-3 py-1 rounded-lg text-slate-500 hover:text-slate-900 transition-all">
                    Kubro (Lengkap)
                </button>
            </div>
        </div>

        <!-- Font Size & Latin/Arti Controls -->
        <div class="flex items-center justify-between pt-1.5 border-t border-slate-50 text-[11px]">
            <div class="flex items-center gap-1.5">
                <span class="font-bold text-slate-500">Huruf Arab:</span>
                <button type="button" onclick="changeArabFontSize(-2)" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold press-bounce">A-</button>
                <span id="arab-font-size-label" class="font-mono font-bold text-slate-600 w-7 text-center">24</span>
                <button type="button" onclick="changeArabFontSize(2)" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold press-bounce">A+</button>
            </div>
            <label class="inline-flex items-center gap-1.5 font-bold text-slate-600 cursor-pointer select-none">
                <input type="checkbox" id="toggle-latin-arti" checked onchange="toggleLatinArti(this.checked)" class="rounded border-slate-300 text-purple-600">
                <span>Latin &amp; Arti</span>
            </label>
        </div>
    </div>

    <!-- Progress Banner -->
    <div class="bg-gradient-to-r from-purple-700 via-indigo-700 to-purple-800 rounded-3xl p-4 text-white shadow-lg shadow-purple-700/20 relative overflow-hidden flex items-center justify-between">
        <div class="relative z-10 min-w-0">
            <p id="banner-waktu-text" class="text-[10px] text-purple-200 font-bold uppercase tracking-wider">Waktu Pagi (Ba'da Subuh)</p>
            <h3 id="banner-title-text" class="text-sm font-black mt-0.5">Al-Ma'tsurat Wazhifah Sughra</h3>
            <p class="text-[10px] text-purple-100/80 mt-0.5">Urutan lengkap sesuai Al-Ma'tsurat. Tap tombol tasbih untuk menghitung.</p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center text-2xl shrink-0 shadow-inner">
            📿
        </div>
    </div>

    <!-- Quick Tools: Selesaikan Semua & Reset -->
    <div class="flex items-center justify-between px-1 text-xs">
        <button type="button" onclick="resetAllCounters()" class="text-[11px] font-bold text-slate-500 hover:text-rose-600 flex items-center gap-1">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Reset Hitungan
        </button>
        <button type="button" onclick="autoCompleteDzikir()" class="px-3 py-1.5 rounded-xl bg-purple-50 text-purple-700 hover:bg-purple-100 font-bold text-[11px] flex items-center gap-1 press-bounce">
            <i data-lucide="check-check" class="w-3.5 h-3.5"></i> Selesaikan Semua
        </button>
    </div>

    <!-- Dzikir Items Container -->
    <div id="dzikir-items-container" class="space-y-3">
        <!-- Dynamically rendered via JS -->
    </div>

    <!-- Finish Action Button -->
    <div class="pt-2">
        <button type="button" id="btn-save-dzikir" onclick="finishDzikirSession(this)" class="w-full py-3.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-2xl shadow-lg shadow-purple-600/30 flex items-center justify-center gap-2 press-bounce">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            Simpan Ibadah Dzikir Hari Ini
        </button>
    </div>

</div>

<script>
    // Pastikan Google Font Amiri dimuat walau masuk lewat navigasi SPA
    (function ensureAmiriFont() {
        if (!document.querySelector('link[href*="family=Amiri"]')) {
            const lnk = document.createElement('link');
            lnk.rel = 'stylesheet';
            lnk.href = 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap';
            document.head.appendChild(lnk);
        }
    })();

    // State Store (var agar aman saat re-navigasi SPA)
    var currentMode = 'pagi';       // 'pagi' | 'petang'
    var currentVersion = 'sugro';   // 'sugro' | 'kubro'
    var dzikirCounters = {};
    var arabFontSize = 24;
    var showLatinArti = true;

    try {
        const savedSize = parseInt(localStorage.getItem('bip_dzikir_font_size') || '24', 10);
        if (!isNaN(savedSize) && savedSize >= 18 && savedSize <= 36) arabFontSize = savedSize;
    } catch (e) {}

    // ── DATASET AL-MA'TSURAT LENGKAP (URUTAN RESMI SUGRO & KUBRO, FULL TEXT) ──
    var DZIKIR_DATA = [
        {
            id: 'taawudz_fatihah',
            title: "Ta'awudz & QS. Al-Fatihah (1–7)",
            target: 1,
            kubroOnly: false,
            arab:
                'أَعُوذُ بِاللَّهِ السَّمِيعِ الْعَلِيمِ مِنَ الشَّيْطَانِ الرَّجِيمِ' +
                '<br>' +
                'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ <span class="ayah-sep">﴿١﴾</span> ' +
                'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ <span class="ayah-sep">﴿٢﴾</span> ' +
                'الرَّحْمَٰنِ الرَّحِيمِ <span class="ayah-sep">﴿٣﴾</span> ' +
                'مَالِكِ يَوْمِ الدِّينِ <span class="ayah-sep">﴿٤﴾</span> ' +
                'إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ <span class="ayah-sep">﴿٥﴾</span> ' +
                'اهْدِنَا الصِّرَاطَ الْمُسْتَقِيمَ <span class="ayah-sep">﴿٦﴾</span> ' +
                'صِرَاطَ الَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوبِ عَلَيْهِمْ وَلَا الضَّالِّينَ <span class="ayah-sep">﴿٧﴾</span>',
            latin:
                "A'udzu billahis-sami'il-'alimi minasy-syaithanir-rajim. " +
                "Bismillahir-rahmanir-rahim. Al-hamdu lillahi rabbil-'alamin. Ar-rahmanir-rahim. Maliki yaumid-din. Iyyaka na'budu wa iyyaka nasta'in. Ihdinash-shirathal-mustaqim. Shirathal-ladzina an'amta 'alaihim ghairil-maghdhubi 'alaihim wa ladh-dhallin.",
            arti:
                "Aku berlindung kepada Allah Yang Maha Mendengar lagi Maha Mengetahui dari godaan syaitan yang terkutuk. (1) Dengan menyebut nama Allah Yang Maha Pengasih lagi Maha Penyayang. (2) Segala puji bagi Allah, Tuhan semesta alam. (3) Yang Maha Pengasih lagi Maha Penyayang. (4) Pemilik hari pembalasan. (5) Hanya kepada Engkaulah kami menyembah dan hanya kepada Engkaulah kami mohon pertolongan. (6) Tunjukilah kami jalan yang lurus, (7) yaitu jalan orang-orang yang telah Engkau beri nikmat kepadanya; bukan (jalan) mereka yang dimurkai dan bukan (pula jalan) mereka yang sesat."
        },
        {
            id: 'baqarah_1_5',
            title: 'QS. Al-Baqarah: 1–5',
            target: 1,
            kubroOnly: false,
            arab:
                'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ<br>' +
                'الم <span class="ayah-sep">﴿١﴾</span> ' +
                'ذَٰلِكَ الْكِتَابُ لَا رَيْبَ ۛ فِيهِ ۛ هُدًى لِّلْمُتَّقِينَ <span class="ayah-sep">﴿٢﴾</span> ' +
                'الَّذِينَ يُؤْمِنُونَ بِالْغَيْبِ وَيُقِيمُونَ الصَّلَاةَ وَمِمَّا رَزَقْنَاهُمْ يُنفِقُونَ <span class="ayah-sep">﴿٣﴾</span> ' +
                'وَالَّذِينَ يُؤْمِنُونَ بِمَا أُنزِلَ إِلَيْكَ وَمَا أُنزِلَ مِن قَبْلِكَ وَبِالْآخِرَةِ هُمْ يُوقِنُونَ <span class="ayah-sep">﴿٤﴾</span> ' +
                'أُولَٰئِكَ عَلَىٰ هُدًى مِّن رَّبِّهِمْ ۖ وَأُولَٰئِكَ هُمُ الْمُفْلِحُونَ <span class="ayah-sep">﴿٥﴾</span>',
            latin:
                "Alif lam mim. Dzalikal-kitabu la raiba fih, hudal-lil-muttaqin. Alladzina yu'minuna bil-ghaibi wa yuqimunash-shalata wa mimma razaqnahum yunfiqun. Walladzina yu'minuna bima unzila ilaika wa ma unzila min qablika wa bil-akhirati hum yuqinun. Ula'ika 'ala hudam-mir-rabbihim wa ula'ika humul-muflihun.",
            arti:
                "(1) Alif Lam Mim. (2) Kitab (Al-Qur'an) ini tidak ada keraguan padanya; petunjuk bagi mereka yang bertakwa, (3) yaitu mereka yang beriman kepada yang gaib, melaksanakan sholat, dan menginfakkan sebagian rezeki yang Kami berikan kepada mereka, (4) dan mereka yang beriman kepada (Al-Qur'an) yang diturunkan kepadamu (Muhammad) dan (kitab-kitab) yang telah diturunkan sebelum engkau, serta mereka yakin akan adanya akhirat. (5) Merekalah yang mendapat petunjuk dari Tuhannya, dan mereka itulah orang-orang yang beruntung."
        },
        {
            id: 'ayat_kursi',
            title: 'Ayat Kursi (QS. Al-Baqarah: 255)',
            target: 1,
            kubroOnly: false,
            arab:
                'اللَّهُ لَا إِلَٰهَ إِلَّا هُوَ الْحَيُّ الْقَيُّومُ ۚ لَا تَأْخُذُهُ سِنَةٌ وَلَا نَوْمٌ ۚ لَّهُ مَا فِي السَّمَاوَاتِ وَمَا فِي الْأَرْضِ ۗ مَن ذَا الَّذِي يَشْفَعُ عِندَهُ إِلَّا بِإِذْنِهِ ۚ يَعْلَمُ مَا بَيْنَ أَيْدِيهِمْ وَمَا خَلْفَهُمْ ۖ وَلَا يُحِيطُونَ بِشَيْءٍ مِّنْ عِلْمِهِ إِلَّا بِمَا شَاءَ ۚ وَسِعَ كُرْسِيُّهُ السَّمَاوَاتِ وَالْأَرْضَ ۖ وَلَا يَئُودُهُ حِفْظُهُمَا ۚ وَهُوَ الْعَلِيُّ الْعَظِيمُ <span class="ayah-sep">﴿٢٥٥﴾</span>',
            latin:
                "Allahu la ilaha illa huwal-hayyul-qayyum, la ta'khudzuhu sinatuw-wa la naum, lahu ma fis-samawati wa ma fil-ardh, man dzal-ladzi yasyfa'u 'indahu illa bi'idznih, ya'lamu ma baina aidihim wa ma khalfahum, wa la yuhithuna bisyai'im-min 'ilmihi illa bima sya', wasi'a kursiyyuhus-samawati wal-ardh, wa la ya'uduhu hifzhuhuma wa huwal-'aliyyul-'azhim.",
            arti:
                "Allah, tidak ada Tuhan (yang berhak disembah) selain Dia Yang Hidup kekal lagi terus-menerus mengurus (makhluk-Nya); tidak mengantuk dan tidak tidur. Milik-Nya apa yang di langit dan di bumi. Tidak ada yang dapat memberi syafaat di sisi Allah tanpa izin-Nya. Allah mengetahui apa yang di hadapan mereka dan apa yang di belakang mereka, dan mereka tidak mengetahui sesuatu pun tentang ilmu-Nya melainkan apa yang Dia kehendaki. Kursi-Nya meliputi langit dan bumi. Dan Dia tidak merasa berat memelihara keduanya, dan Dia Maha Tinggi lagi Maha Besar."
        },
        {
            id: 'baqarah_256_257',
            title: 'QS. Al-Baqarah: 256–257 (Kubro)',
            target: 1,
            kubroOnly: true,
            arab:
                'لَا إِكْرَاهَ فِي الدِّينِ ۖ قَد تَّبَيَّنَ الرُّشْدُ مِنَ الْغَيِّ ۚ فَمَن يَكْفُرْ بِالطَّاغُوتِ وَيُؤْمِن بِاللَّهِ فَقَدِ اسْتَمْسَكَ بِالْعُرْوَةِ الْوُثْقَىٰ لَا انفِصَامَ لَهَا ۗ وَاللَّهُ سَمِيعٌ عَلِيمٌ <span class="ayah-sep">﴿٢٥٦﴾</span> ' +
                'اللَّهُ وَلِيُّ الَّذِينَ آمَنُوا يُخْرِجُهُم مِّنَ الظُّلُمَاتِ إِلَى النُّورِ ۖ وَالَّذِينَ كَفَرُوا أَوْلِيَاؤُهُمُ الطَّاغُوتُ يُخْرِجُونَهُم مِّنَ النُّورِ إِلَى الظُّلُمَاتِ ۗ أُولَٰئِكَ أَصْحَابُ النَّارِ ۖ هُمْ فِيهَا خَالِدُونَ <span class="ayah-sep">﴿٢٥٧﴾</span>',
            latin:
                "La ikraha fid-din, qad tabayyanar-rusydu minal-ghayy, famay-yakfur bith-thaghuti wa yu'mim-billahi faqadistamsaka bil-'urwatil-wutsqa lanfishama laha, wallahu sami'un 'alim. Allahu waliyyul-ladzina amanu yukhrijuhum minazh-zhulumati ilan-nur, walladzina kafaru auliya'uhumuth-thaghutu yukhrijunahum minan-nuri ilazh-zhulumat, ula'ika ash-habun-nari hum fiha khalidun.",
            arti:
                "(256) Tidak ada paksaan dalam (menganut) agama; sesungguhnya telah jelas jalan yang benar daripada jalan yang sesat. Barangsiapa ingkar kepada Thaghut dan beriman kepada Allah, maka sungguh dia telah berpegang kepada tali yang amat kuat yang tidak akan putus. Allah Maha Mendengar lagi Maha Mengetahui. (257) Allah Pelindung orang-orang yang beriman; Dia mengeluarkan mereka dari kegelapan kepada cahaya (iman). Dan orang-orang yang kafir, pelindung-pelindungnya ialah Thaghut, yang mengeluarkan mereka dari cahaya kepada kegelapan. Mereka itu adalah penghuni neraka; mereka kekal di dalamnya."
        },
        {
            id: 'baqarah_284',
            title: 'QS. Al-Baqarah: 284 (Kubro)',
            target: 1,
            kubroOnly: true,
            arab:
                'لِّلَّهِ مَا فِي السَّمَاوَاتِ وَمَا فِي الْأَرْضِ ۗ وَإِن تُبْدُوا مَا فِي أَنفُسِكُمْ أَوْ تُخْفُوهُ يُحَاسِبْكُم بِهِ اللَّهُ ۖ فَيَغْفِرُ لِمَن يَشَاءُ وَيُعَذِّبُ مَن يَشَاءُ ۗ وَاللَّهُ عَلَىٰ كُلِّ شَيْءٍ قَدِيرٌ <span class="ayah-sep">﴿٢٨٤﴾</span>',
            latin:
                "Lillahi ma fis-samawati wa ma fil-ardh, wa in tubdu ma fi anfusikum au tukhfuhu yuhasibkum bihillah, fayaghfiru limay-yasya'u wa yu'adzdzibu may-yasya', wallahu 'ala kulli syai'in qadir.",
            arti:
                "Milik Allah-lah apa yang ada di langit dan apa yang ada di bumi. Jika kamu nyatakan apa yang ada di dalam hatimu atau kamu sembunyikan, niscaya Allah memperhitungkannya bagimu. Maka Dia mengampuni siapa yang Dia kehendaki dan mengazab siapa yang Dia kehendaki. Allah Maha Kuasa atas segala sesuatu."
        },
        {
            id: 'baqarah_285_286',
            title: 'QS. Al-Baqarah: 285–286',
            target: 1,
            kubroOnly: false,
            arab:
                'آمَنَ الرَّسُولُ بِمَا أُنزِلَ إِلَيْهِ مِن رَّبِّهِ وَالْمُؤْمِنُونَ ۚ كُلٌّ آمَنَ بِاللَّهِ وَمَلَائِكَتِهِ وَكُتُبِهِ وَرُسُلِهِ لَا نُفَرِّقُ بَيْنَ أَحَدٍ مِّن رُّسُلِهِ ۚ وَقَالُوا سَمِعْنَا وَأَطَعْنَا ۖ غُفْرَانَكَ رَبَّنَا وَإِلَيْكَ الْمَصِيرُ <span class="ayah-sep">﴿٢٨٥﴾</span> ' +
                'لَا يُكَلِّفُ اللَّهُ نَفْسًا إِلَّا وُسْعَهَا ۚ لَهَا مَا كَسَبَتْ وَعَلَيْهَا مَا اكْتَسَبَتْ ۗ رَبَّنَا لَا تُؤَاخِذْنَا إِن نَّسِينَا أَوْ أَخْطَأْنَا ۚ رَبَّنَا وَلَا تَحْمِلْ عَلَيْنَا إِصْرًا كَمَا حَمَلْتَهُ عَلَى الَّذِينَ مِن قَبْلِنَا ۚ رَبَّنَا وَلَا تُحَمِّلْنَا مَا لَا طَاقَةَ لَنَا بِهِ ۖ وَاعْفُ عَنَّا وَاغْفِرْ لَنَا وَارْحَمْنَا ۚ أَنتَ مَوْلَانَا فَانصُرْنَا عَلَى الْقَوْمِ الْكَافِرِينَ <span class="ayah-sep">﴿٢٨٦﴾</span>',
            latin:
                "Amanar-rasulu bima unzila ilaihi mir-rabbihi wal-mu'minun, kullun amana billahi wa mala'ikatihi wa kutubihi wa rusulih, la nufarriqu baina ahadim-mir-rusulih, wa qalu sami'na wa atha'na ghufranaka rabbana wa ilaikal-mashir. La yukallifullahu nafsan illa wus'aha, laha ma kasabat wa 'alaiha maktasabat, rabbana la tu'akhidzna in nasina au akhtha'na, rabbana wa la tahmil 'alaina ishran kama hamaltahu 'alal-ladzina min qablina, rabbana wa la tuhammilna ma la thaqata lana bih, wa'fu 'anna waghfir lana warhamna, anta maulana fanshurna 'alal-qaumil-kafirin.",
            arti:
                "(285) Rasul (Muhammad) beriman kepada apa yang diturunkan kepadanya dari Tuhannya, demikian pula orang-orang yang beriman. Semua beriman kepada Allah, malaikat-malaikat-Nya, kitab-kitab-Nya, dan rasul-rasul-Nya. (Mereka berkata), 'Kami tidak membeda-bedakan seorang pun dari rasul-rasul-Nya.' Dan mereka berkata, 'Kami dengar dan kami taat. Ampunilah kami ya Tuhan kami, dan kepada-Mu tempat kembali.' (286) Allah tidak membebani seseorang melainkan sesuai dengan kesanggupannya. Dia mendapat (pahala) dari kebajikan yang dikerjakannya dan dia mendapat (siksa) dari kejahatan yang diperbuatnya. 'Ya Tuhan kami, janganlah Engkau hukum kami jika kami lupa atau kami melakukan kesalahan. Ya Tuhan kami, janganlah Engkau bebani kami dengan beban yang berat sebagaimana Engkau bebankan kepada orang-orang sebelum kami. Ya Tuhan kami, janganlah Engkau pikulkan kepada kami apa yang tidak sanggup kami memikulnya. Maafkanlah kami, ampunilah kami, dan rahmatilah kami. Engkaulah pelindung kami, maka tolonglah kami menghadapi orang-orang kafir.'"
        },
        {
            id: 'al_ikhlas',
            title: 'QS. Al-Ikhlas (1–4)',
            target: 3,
            kubroOnly: false,
            arab:
                'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ<br>' +
                'قُلْ هُوَ اللَّهُ أَحَدٌ <span class="ayah-sep">﴿١﴾</span> ' +
                'اللَّهُ الصَّمَدُ <span class="ayah-sep">﴿٢﴾</span> ' +
                'لَمْ يَلِدْ وَلَمْ يُولَدْ <span class="ayah-sep">﴿٣﴾</span> ' +
                'وَلَمْ يَكُن لَّهُ كُفُوًا أَحَدٌ <span class="ayah-sep">﴿٤﴾</span>',
            latin:
                "Bismillahir-rahmanir-rahim. Qul huwallahu ahad. Allahush-shamad. Lam yalid wa lam yulad. Wa lam yakul-lahu kufuwan ahad.",
            arti:
                "(1) Katakanlah (Muhammad), 'Dialah Allah, Yang Maha Esa. (2) Allah tempat meminta segala sesuatu. (3) Dia tidak beranak dan tidak pula diperanakkan. (4) Dan tidak ada sesuatu yang setara dengan Dia.'"
        },
        {
            id: 'al_falaq',
            title: 'QS. Al-Falaq (1–5)',
            target: 3,
            kubroOnly: false,
            arab:
                'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ<br>' +
                'قُلْ أَعُوذُ بِرَبِّ الْفَلَقِ <span class="ayah-sep">﴿١﴾</span> ' +
                'مِن شَرِّ مَا خَلَقَ <span class="ayah-sep">﴿٢﴾</span> ' +
                'وَمِن شَرِّ غَاسِقٍ إِذَا وَقَبَ <span class="ayah-sep">﴿٣﴾</span> ' +
                'وَمِن شَرِّ النَّفَّاثَاتِ فِي الْعُقَدِ <span class="ayah-sep">﴿٤﴾</span> ' +
                'وَمِن شَرِّ حَاسِدٍ إِذَا حَسَدَ <span class="ayah-sep">﴿٥﴾</span>',
            latin:
                "Bismillahir-rahmanir-rahim. Qul a'udzu birabbil-falaq. Min syarri ma khalaq. Wa min syarri ghasiqin idza waqab. Wa min syarrin-naffatsati fil-'uqad. Wa min syarri hasidin idza hasad.",
            arti:
                "(1) Katakanlah, 'Aku berlindung kepada Tuhan yang menguasai subuh (fajar), (2) dari kejahatan (makhluk yang) Dia ciptakan, (3) dan dari kejahatan malam apabila telah gelap gulita, (4) dan dari kejahatan (perempuan-perempuan) penyihir yang meniup pada buhul-buhul (talinya), (5) dan dari kejahatan orang yang dengki apabila dia dengki.'"
        },
        {
            id: 'an_nas',
            title: 'QS. An-Nas (1–6)',
            target: 3,
            kubroOnly: false,
            arab:
                'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ<br>' +
                'قُلْ أَعُوذُ بِرَبِّ النَّاسِ <span class="ayah-sep">﴿١﴾</span> ' +
                'مَلِكِ النَّاسِ <span class="ayah-sep">﴿٢﴾</span> ' +
                'إِلَٰهِ النَّاسِ <span class="ayah-sep">﴿٣﴾</span> ' +
                'مِن شَرِّ الْوَسْوَاسِ الْخَنَّاسِ <span class="ayah-sep">﴿٤﴾</span> ' +
                'الَّذِي يُوَسْوِسُ فِي صُدُورِ النَّاسِ <span class="ayah-sep">﴿٥﴾</span> ' +
                'مِنَ الْجِنَّةِ وَالنَّاسِ <span class="ayah-sep">﴿٦﴾</span>',
            latin:
                "Bismillahir-rahmanir-rahim. Qul a'udzu birabbin-nas. Malikin-nas. Ilahin-nas. Min syarril-waswasil-khannas. Alladzi yuwaswisu fi shudurin-nas. Minal-jinnati wan-nas.",
            arti:
                "(1) Katakanlah, 'Aku berlindung kepada Tuhannya manusia, (2) Raja manusia, (3) Sembahan manusia, (4) dari kejahatan (bisikan) setan yang bersembunyi, (5) yang membisikkan (kejahatan) ke dalam dada manusia, (6) dari (golongan) jin dan manusia.'"
        },
        {
            id: 'ashbahna_mulku',
            title_pagi: 'Ashbahna wa Ashbahal Mulku Lillah',
            title_petang: 'Amsaina wa Amsal Mulku Lillah',
            target: 3,
            target_kubro: 1,
            kubroOnly: false,
            arab_pagi:
                'أَصْبَحْنَا وَأَصْبَحَ الْمُلْكُ لِلَّهِ، وَالْحَمْدُ لِلَّهِ، لَا شَرِيكَ لَهُ، لَا إِلَٰهَ إِلَّا هُوَ وَإِلَيْهِ النُّشُورُ',
            arab_petang:
                'أَمْسَيْنَا وَأَمْسَى الْمُلْكُ لِلَّهِ، وَالْحَمْدُ لِلَّهِ، لَا شَرِيكَ لَهُ، لَا إِلَٰهَ إِلَّا هُوَ وَإِلَيْهِ الْمَصِيرُ',
            arab_pagi_kubro:
                'أَصْبَحْنَا وَأَصْبَحَ الْمُلْكُ لِلَّهِ، وَالْحَمْدُ لِلَّهِ، لَا إِلَٰهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَىٰ كُلِّ شَيْءٍ قَدِيرٌ، رَبِّ أَسْأَلُكَ خَيْرَ مَا فِي هَٰذَا الْيَوْمِ وَخَيْرَ مَا بَعْدَهُ، وَأَعُوذُ بِكَ مِنْ شَرِّ مَا فِي هَٰذَا الْيَوْمِ وَشَرِّ مَا بَعْدَهُ، رَبِّ أَعُوذُ بِكَ مِنَ الْكَسَلِ وَسُوءِ الْكِبَرِ، رَبِّ أَعُوذُ بِكَ مِنْ عَذَابٍ فِي النَّارِ وَعَذَابٍ فِي الْقَبْرِ',
            arab_petang_kubro:
                'أَمْسَيْنَا وَأَمْسَى الْمُلْكُ لِلَّهِ، وَالْحَمْدُ لِلَّهِ، لَا إِلَٰهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَىٰ كُلِّ شَيْءٍ قَدِيرٌ، رَبِّ أَسْأَلُكَ خَيْرَ مَا فِي هَٰذِهِ اللَّيْلَةِ وَخَيْرَ مَا بَعْدَهَا، وَأَعُوذُ بِكَ مِنْ شَرِّ مَا فِي هَٰذِهِ اللَّيْلَةِ وَشَرِّ مَا بَعْدَهَا، رَبِّ أَعُوذُ بِكَ مِنَ الْكَسَلِ وَسُوءِ الْكِبَرِ، رَبِّ أَعُوذُ بِكَ مِنْ عَذَابٍ فِي النَّارِ وَعَذَابٍ فِي الْقَبْرِ',
            latin_pagi:
                "Ashbahna wa ashbahal-mulku lillah, wal-hamdu lillah, la syarika lah, la ilaha illa huwa wa ilaihin-nusyur.",
            latin_petang:
                "Amsaina wa amsal-mulku lillah, wal-hamdu lillah, la syarika lah, la ilaha illa huwa wa ilaihil-mashir.",
            latin_pagi_kubro:
                "Ashbahna wa ashbahal-mulku lillah, wal-hamdu lillah, la ilaha illallahu wahdahu la syarika lah, lahul-mulku wa lahul-hamdu wa huwa 'ala kulli syai'in qadir. Rabbi as'aluka khaira ma fi hadzal-yaumi wa khaira ma ba'dah, wa a'udzu bika min syarri ma fi hadzal-yaumi wa syarri ma ba'dah. Rabbi a'udzu bika minal-kasali wa su'il-kibar, rabbi a'udzu bika min 'adzabin fin-nari wa 'adzabin fil-qabr.",
            latin_petang_kubro:
                "Amsaina wa amsal-mulku lillah, wal-hamdu lillah, la ilaha illallahu wahdahu la syarika lah, lahul-mulku wa lahul-hamdu wa huwa 'ala kulli syai'in qadir. Rabbi as'aluka khaira ma fi hadzihil-lailati wa khaira ma ba'daha, wa a'udzu bika min syarri ma fi hadzihil-lailati wa syarri ma ba'daha. Rabbi a'udzu bika minal-kasali wa su'il-kibar, rabbi a'udzu bika min 'adzabin fin-nari wa 'adzabin fil-qabr.",
            arti_pagi:
                "Kami berpagi hari dan berpagi hari pula kerajaan milik Allah. Segala puji bagi Allah, tiada sekutu bagi-Nya, tiada Tuhan melainkan Dia dan kepada-Nya tempat kebangkitan.",
            arti_petang:
                "Kami berpetang hari dan berpetang hari pula kerajaan milik Allah. Segala puji bagi Allah, tiada sekutu bagi-Nya, tiada Tuhan melainkan Dia dan kepada-Nya tempat kembali.",
            arti_pagi_kubro:
                "Kami berpagi hari dan kerajaan hanya milik Allah, segala puji bagi Allah, tiada Tuhan selain Allah Yang Maha Esa tiada sekutu bagi-Nya, bagi-Nya kerajaan dan segala puji dan Dia Maha Kuasa atas segala sesuatu. Ya Tuhanku, aku memohon kepada-Mu kebaikan hari ini dan kebaikan sesudahnya, serta aku berlindung kepada-Mu dari keburukan hari ini dan keburukan sesudahnya. Ya Tuhanku, aku berlindung kepada-Mu dari kemalasan dan keburukan di hari tua. Ya Tuhanku, aku berlindung kepada-Mu dari siksa neraka dan siksa kubur.",
            arti_petang_kubro:
                "Kami berpetang hari dan kerajaan hanya milik Allah, segala puji bagi Allah, tiada Tuhan selain Allah Yang Maha Esa tiada sekutu bagi-Nya, bagi-Nya kerajaan dan segala puji dan Dia Maha Kuasa atas segala sesuatu. Ya Tuhanku, aku memohon kepada-Mu kebaikan malam ini dan kebaikan sesudahnya, serta aku berlindung kepada-Mu dari keburukan malam ini dan keburukan sesudahnya. Ya Tuhanku, aku berlindung kepada-Mu dari kemalasan dan keburukan di hari tua. Ya Tuhanku, aku berlindung kepada-Mu dari siksa neraka dan siksa kubur."
        },
        {
            id: 'fithratil_islam',
            title_pagi: "Ashbahna 'Ala Fithratil Islam",
            title_petang: "Amsaina 'Ala Fithratil Islam",
            target: 3,
            target_kubro: 1,
            kubroOnly: false,
            arab_pagi:
                'أَصْبَحْنَا عَلَىٰ فِطْرَةِ الْإِسْلَامِ، وَعَلَىٰ كَلِمَةِ الْإِخْلَاصِ، وَعَلَىٰ دِينِ نَبِيِّنَا مُحَمَّدٍ صَلَّى اللَّهُ عَلَيْهِ وَسَلَّمَ، وَعَلَىٰ مِلَّةِ أَبِينَا إِبْرَاهِيمَ حَنِيفًا مُسْلِمًا وَمَا كَانَ مِنَ الْمُشْرِكِينَ',
            arab_petang:
                'أَمْسَيْنَا عَلَىٰ فِطْرَةِ الْإِسْلَامِ، وَعَلَىٰ كَلِمَةِ الْإِخْلَاصِ، وَعَلَىٰ دِينِ نَبِيِّنَا مُحَمَّدٍ صَلَّى اللَّهُ عَلَيْهِ وَسَلَّمَ، وَعَلَىٰ مِلَّةِ أَبِينَا إِبْرَاهِيمَ حَنِيفًا مُسْلِمًا وَمَا كَانَ مِنَ الْمُشْرِكِينَ',
            latin_pagi:
                "Ashbahna 'ala fithratil-islam, wa 'ala kalimatil-ikhlash, wa 'ala dini nabiyyina Muhammadin shallallahu 'alaihi wa sallam, wa 'ala millati abina Ibrahima hanifam-muslimaw-wa ma kana minal-musyrikin.",
            latin_petang:
                "Amsaina 'ala fithratil-islam, wa 'ala kalimatil-ikhlash, wa 'ala dini nabiyyina Muhammadin shallallahu 'alaihi wa sallam, wa 'ala millati abina Ibrahima hanifam-muslimaw-wa ma kana minal-musyrikin.",
            arti_pagi:
                "Kami berpagi hari di atas fitrah Islam, di atas kalimat ikhlas, di atas agama Nabi kami Muhammad SAW, dan di atas agama bapak kami Ibrahim yang lurus lagi berserah diri, dan dia bukanlah termasuk orang-orang yang musyrik.",
            arti_petang:
                "Kami berpetang hari di atas fitrah Islam, di atas kalimat ikhlas, di atas agama Nabi kami Muhammad SAW, dan di atas agama bapak kami Ibrahim yang lurus lagi berserah diri, dan dia bukanlah termasuk orang-orang yang musyrik."
        },
        {
            id: 'ni_matin_wa_afiyah',
            title: "Memohon Kesempurnaan Nikmat & 'Afiyah",
            target: 3,
            kubroOnly: false,
            arab_pagi:
                'اللَّهُمَّ إِنِّي أَصْبَحْتُ مِنْكَ فِي نِعْمَةٍ وَعَافِيَةٍ وَسِتْرٍ، فَأَتِمَّ عَلَيَّ نِعْمَتَكَ وَعَافِيَتَكَ وَسِتْرَكَ فِي الدُّنْيَا وَالْآخِرَةِ',
            arab_petang:
                'اللَّهُمَّ إِنِّي أَمْسَيْتُ مِنْكَ فِي نِعْمَةٍ وَعَافِيَةٍ وَسِتْرٍ، فَأَتِمَّ عَلَيَّ نِعْمَتَكَ وَعَافِيَتَكَ وَسِتْرَكَ فِي الدُّنْيَا وَالْآخِرَةِ',
            latin_pagi:
                "Allahumma inni ashbahtu minka fi ni'matiw-wa 'afiyatiw-wa sitrin, fa'atimm 'alayya ni'mataka wa 'afiyataka wa sitraka fid-dunya wal-akhirah.",
            latin_petang:
                "Allahumma inni amsaitu minka fi ni'matiw-wa 'afiyatiw-wa sitrin, fa'atimm 'alayya ni'mataka wa 'afiyataka wa sitraka fid-dunya wal-akhirah.",
            arti_pagi:
                "Ya Allah, sesungguhnya aku berpagi hari dari-Mu dalam kenikmatan, kesehatan, dan perlindungan (tertutupnya aib). Maka sempurnakanlah nikmat-Mu, kesehatan-Mu, dan perlindungan-Mu atas diriku di dunia dan di akhirat.",
            arti_petang:
                "Ya Allah, sesungguhnya aku berpetang hari dari-Mu dalam kenikmatan, kesehatan, dan perlindungan (tertutupnya aib). Maka sempurnakanlah nikmat-Mu, kesehatan-Mu, dan perlindungan-Mu atas diriku di dunia dan di akhirat."
        },
        {
            id: 'ma_ashbaha_bi',
            title: 'Syukur Atas Segala Nikmat',
            target: 3,
            target_kubro: 1,
            kubroOnly: false,
            arab_pagi:
                'اللَّهُمَّ مَا أَصْبَحَ بِي مِنْ نِعْمَةٍ أَوْ بِأَحَدٍ مِنْ خَلْقِكَ فَمِنْكَ وَحْدَكَ لَا شَرِيكَ لَكَ، فَلَكَ الْحَمْدُ وَلَكَ الشُّكْرُ',
            arab_petang:
                'اللَّهُمَّ مَا أَمْسَى بِي مِنْ نِعْمَةٍ أَوْ بِأَحَدٍ مِنْ خَلْقِكَ فَمِنْكَ وَحْدَكَ لَا شَرِيكَ لَكَ، فَلَكَ الْحَمْدُ وَلَكَ الشُّكْرُ',
            latin_pagi:
                "Allahumma ma ashbaha bi min ni'matin au bi'ahadim-min khalqika faminka wahdaka la syarika lak, falakal-hamdu wa lakasy-syukr.",
            latin_petang:
                "Allahumma ma amsa bi min ni'matin au bi'ahadim-min khalqika faminka wahdaka la syarika lak, falakal-hamdu wa lakasy-syukr.",
            arti_pagi:
                "Ya Allah, nikmat apa pun yang aku terima di pagi ini atau diterima oleh seseorang di antara makhluk-Mu, maka itu semata-mata berasal dari-Mu Yang Maha Esa, tiada sekutu bagi-Mu. Maka bagi-Mu segala puji dan bagi-Mu segala syukur.",
            arti_petang:
                "Ya Allah, nikmat apa pun yang aku terima di petang ini atau diterima oleh seseorang di antara makhluk-Mu, maka itu semata-mata berasal dari-Mu Yang Maha Esa, tiada sekutu bagi-Mu. Maka bagi-Mu segala puji dan bagi-Mu segala syukur."
        },
        {
            id: 'ya_rabbi_lakal_hamdu',
            title: 'Pujian Keagungan Allah',
            target: 3,
            kubroOnly: false,
            arab:
                'يَا رَبِّ لَكَ الْحَمْدُ كَمَا يَنْبَغِي لِجَلَالِ وَجْهِكَ وَلِعَظِيمِ سُلْطَانِكَ',
            latin:
                "Ya rabbi lakal-hamdu kama yanbaghi lijalali wajhika wa li'azhimi sulthanik.",
            arti:
                "Ya Tuhanku, bagi-Mu segala puji sebagaimana layaknya bagi kemuliaan wajah-Mu dan keagungan kekuasaan-Mu."
        },
        {
            id: 'radhitu_billah',
            title: 'Ikrar Ridha Kepada Allah, Islam & Rasul',
            target: 3,
            kubroOnly: false,
            arab:
                'رَضِيتُ بِاللَّهِ رَبًّا، وَبِالْإِسْلَامِ دِينًا، وَبِمُحَمَّدٍ صَلَّى اللَّهُ عَلَيْهِ وَسَلَّمَ نَبِيًّا وَرَسُولًا',
            latin:
                "Radhitu billahi rabba, wa bil-islami dina, wa bi Muhammadin shallallahu 'alaihi wa sallama nabiyyaw-wa rasula.",
            arti:
                "Aku ridha Allah sebagai Tuhanku, Islam sebagai agamaku, dan Muhammad SAW sebagai Nabi dan Rasulku."
        },
        {
            id: 'subhanallah_adada',
            title: "Tasbih 'Adada Khalqihi",
            target: 3,
            kubroOnly: false,
            arab:
                'سُبْحَانَ اللَّهِ وَبِحَمْدِهِ عَدَدَ خَلْقِهِ، وَرِضَا نَفْسِهِ، وَزِنَةَ عَرْشِهِ، وَمِدَادَ كَلِمَاتِهِ',
            latin:
                "Subhanallahi wa bihamdihi 'adada khalqihi, wa ridha nafsihi, wa zinata 'arsyihi, wa midada kalimatih.",
            arti:
                "Maha Suci Allah dan segala puji bagi-Nya sebanyak bilangan makhluk-Nya, seridha diri-Nya, seberat timbangan 'Arsy-Nya, dan sebanyak tinta kalimat-kalimat-Nya."
        },
        {
            id: 'bismillahilladzi',
            title: 'Doa Perlindungan dari Segala Bahaya',
            target: 3,
            kubroOnly: false,
            arab:
                'بِسْمِ اللَّهِ الَّذِي لَا يَضُرُّ مَعَ اسْمِهِ شَيْءٌ فِي الْأَرْضِ وَلَا فِي السَّمَاءِ وَهُوَ السَّمِيعُ الْعَلِيمُ',
            latin:
                "Bismillahil-ladzi la yadhurru ma'asmihi syai'un fil-ardhi wa la fis-sama'i wa huwas-sami'ul-'alim.",
            arti:
                "Dengan menyebut nama Allah yang bersama nama-Nya tidak ada sesuatu pun di bumi maupun di langit yang dapat membahayakan, dan Dialah Yang Maha Mendengar lagi Maha Mengetahui."
        },
        {
            id: 'naudzu_syirik',
            title: 'Perlindungan dari Syirik yang Disadari & Tidak',
            target: 3,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ إِنَّا نَعُوذُ بِكَ مِنْ أَنْ نُشْرِكَ بِكَ شَيْئًا نَعْلَمُهُ، وَنَسْتَغْفِرُكَ لِمَا لَا نَعْلَمُهُ',
            latin:
                "Allahumma inna na'udzu bika min an nusyrika bika syai'an na'lamuhu, wa nastaghfiruka lima la na'lamuh.",
            arti:
                "Ya Allah, sesungguhnya kami berlindung kepada-Mu dari menyekutukan-Mu dengan sesuatu yang kami ketahui, dan kami memohon ampun kepada-Mu terhadap apa yang tidak kami ketahui."
        },
        {
            id: 'audzu_bikalimatillah',
            title: 'Perlindungan dengan Kalimat Allah yang Sempurna',
            target: 3,
            kubroOnly: false,
            arab:
                'أَعُوذُ بِكَلِمَاتِ اللَّهِ التَّامَّاتِ مِنْ شَرِّ مَا خَلَقَ',
            latin:
                "A'udzu bikalimatillahit-tammati min syarri ma khalaq.",
            arti:
                "Aku berlindung dengan kalimat-kalimat Allah yang sempurna dari kejahatan makhluk yang Dia ciptakan."
        },
        {
            id: 'hammi_wal_hazan',
            title: 'Perlindungan dari Gelisah, Sedih, Lemah & Hutang',
            target: 3,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْهَمِّ وَالْحَزَنِ، وَأَعُوذُ بِكَ مِنَ الْعَجْزِ وَالْكَسَلِ، وَأَعُوذُ بِكَ مِنَ الْجُبْنِ وَالْبُخْلِ، وَأَعُوذُ بِكَ مِنْ غَلَبَةِ الدَّيْنِ وَقَهْرِ الرِّجَالِ',
            latin:
                "Allahumma inni a'udzu bika minal-hammi wal-hazan, wa a'udzu bika minal-'ajzi wal-kasal, wa a'udzu bika minal-jubni wal-bukhl, wa a'udzu bika min ghalabatid-daini wa qahrir-rijal.",
            arti:
                "Ya Allah, sesungguhnya aku berlindung kepada-Mu dari kegelisahan dan kesedihan, aku berlindung kepada-Mu dari kelemahan dan kemalasan, aku berlindung kepada-Mu dari sifat pengecut dan kikir, dan aku berlindung kepada-Mu dari lilitan hutang dan penindasan orang-orang."
        },
        {
            id: 'afini_fi_badani',
            title: 'Doa Kesehatan Badan, Pendengaran & Penglihatan',
            target: 3,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ عَافِنِي فِي بَدَنِي، اللَّهُمَّ عَافِنِي فِي سَمْعِي، اللَّهُمَّ عَافِنِي فِي بَصَرِي، لَا إِلَٰهَ إِلَّا أَنْتَ',
            latin:
                "Allahumma 'afini fi badani, Allahumma 'afini fi sam'i, Allahumma 'afini fi bashari, la ilaha illa ant.",
            arti:
                "Ya Allah, sehatkanlah badanku. Ya Allah, sehatkanlah pendengaranku. Ya Allah, sehatkanlah penglihatanku. Tiada Tuhan yang berhak disembah selain Engkau."
        },
        {
            id: 'kufri_wal_faqr',
            title: 'Perlindungan dari Kekufuran, Kefakiran & Azab Kubur',
            target: 3,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْكُفْرِ وَالْفَقْرِ، وَأَعُوذُ بِكَ مِنْ عَذَابِ الْقَبْرِ، لَا إِلَٰهَ إِلَّا أَنْتَ',
            latin:
                "Allahumma inni a'udzu bika minal-kufri wal-faqr, wa a'udzu bika min 'adzabil-qabr, la ilaha illa ant.",
            arti:
                "Ya Allah, sesungguhnya aku berlindung kepada-Mu dari kekufuran dan kefakiran, dan aku berlindung kepada-Mu dari siksa kubur. Tiada Tuhan yang berhak disembah selain Engkau."
        },
        {
            id: 'sayyidul_istighfar',
            title: 'Sayyidul Istighfar (Penghulu Istighfar)',
            target: 3,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ أَنْتَ رَبِّي لَا إِلَٰهَ إِلَّا أَنْتَ، خَلَقْتَنِي وَأَنَا عَبْدُكَ، وَأَنَا عَلَىٰ عَهْدِكَ وَوَعْدِكَ مَا اسْتَطَعْتُ، أَعُوذُ بِكَ مِنْ شَرِّ مَا صَنَعْتُ، أَبُوءُ لَكَ بِنِعْمَتِكَ عَلَيَّ، وَأَبُوءُ بِذَنْبِي فَاغْفِرْ لِي فَإِنَّهُ لَا يَغْفِرُ الذُّنُوبَ إِلَّا أَنْتَ',
            latin:
                "Allahumma anta rabbi la ilaha illa ant, khalaqtani wa ana 'abduka, wa ana 'ala 'ahdika wa wa'dika mastatha'tu, a'udzu bika min syarri ma shana'tu, abu'u laka bini'matika 'alayya, wa abu'u bidzanbi faghfir li fa'innahu la yaghfirudz-dzunuba illa ant.",
            arti:
                "Ya Allah, Engkaulah Tuhanku, tiada Tuhan selain Engkau. Engkau telah menciptakanku dan aku adalah hamba-Mu. Aku tetap berada di atas perjanjian dan janji-Mu semampuku. Aku berlindung kepada-Mu dari keburukan apa yang telah aku perbuat. Aku mengakui segala nikmat-Mu kepadaku dan aku mengakui dosaku, maka ampunilah aku, karena sesungguhnya tidak ada yang dapat mengampuni dosa-dosa selain Engkau."
        },
        {
            id: 'astaghfirullahal_azhim',
            title: 'Istighfar kepada Yang Maha Hidup',
            target: 3,
            kubroOnly: false,
            arab:
                'أَسْتَغْفِرُ اللَّهَ الْعَظِيمَ الَّذِي لَا إِلَٰهَ إِلَّا هُوَ الْحَيَّ الْقَيُّومَ وَأَتُوبُ إِلَيْهِ',
            latin:
                "Astaghfirullahal-'azhimil-ladzi la ilaha illa huwal-hayyal-qayyuma wa atubu ilaih.",
            arti:
                "Aku memohon ampun kepada Allah Yang Maha Agung, yang tiada Tuhan selain Dia Yang Maha Hidup lagi terus-menerus mengurus makhluk-Nya, dan aku bertaubat kepada-Nya."
        },
        {
            id: 'kafaratul_majelis',
            title: 'Tasbih Kafaratul Majelis (Kubro)',
            target: 3,
            kubroOnly: true,
            arab:
                'سُبْحَانَكَ اللَّهُمَّ وَبِحَمْدِكَ، أَشْهَدُ أَنْ لَا إِلَٰهَ إِلَّا أَنْتَ، أَسْتَغْفِرُكَ وَأَتُوبُ إِلَيْكَ',
            latin:
                "Subhanakallahumma wa bihamdika, asyhadu alla ilaha illa anta, astaghfiruka wa atubu ilaik.",
            arti:
                "Maha Suci Engkau ya Allah dan dengan memuji-Mu, aku bersaksi bahwa tiada Tuhan selain Engkau, aku memohon ampun kepada-Mu dan bertaubat kepada-Mu."
        },
        {
            id: 'sholawat_matsurat',
            title: "Sholawat Al-Ma'tsurat",
            target: 10,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ صَلِّ عَلَىٰ سَيِّدِنَا مُحَمَّدٍ عَبْدِكَ وَرَسُولِكَ النَّبِيِّ الْأُمِّيِّ وَعَلَىٰ آلِهِ وَصَحْبِهِ وَسَلِّمْ تَسْلِيمًا عَدَدَ مَا أَحَاطَ بِهِ عِلْمُكَ وَخَطَّ بِهِ قَلَمُكَ وَأَحْصَاهُ كِتَابُكَ، وَارْضَ اللَّهُمَّ عَنْ سَادَاتِنَا أَبِي بَكْرٍ وَعُمَرَ وَعُثْمَانَ وَعَلِيٍّ، وَعَنِ الصَّحَابَةِ أَجْمَعِينَ، وَعَنِ التَّابِعِينَ وَتَابِعِيهِمْ بِإِحْسَانٍ إِلَىٰ يَوْمِ الدِّينِ، سُبْحَانَ رَبِّكَ رَبِّ الْعِزَّةِ عَمَّا يَصِفُونَ، وَسَلَامٌ عَلَى الْمُرْسَلِينَ، وَالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ',
            latin:
                "Allahumma shalli 'ala sayyidina Muhammadin 'abdika wa rasulikan-nabiyyil-ummiyyi wa 'ala alihi wa shahbihi wa sallim tasliman 'adada ma ahatha bihi 'ilmuka wa khaththa bihi qalamuka wa ahshahu kitabuk. Wardhallahumma 'an sadatina Abi Bakrin wa 'Umara wa 'Utsmana wa 'Aliyyin, wa 'anish-shahabati ajma'in, wa 'anit-tabi'ina wa tabi'ihim bi'ihsanin ila yaumid-din. Subhana rabbika rabbil-'izzati 'amma yashifun, wa salamun 'alal-mursalin, wal-hamdu lillahi rabbil-'alamin.",
            arti:
                "Ya Allah, limpahkanlah sholawat dan salam kepada junjungan kami Nabi Muhammad, hamba dan utusan-Mu, Nabi yang ummi, beserta keluarga dan para sahabatnya, sebanyak segala sesuatu yang diliputi ilmu-Mu, ditulis oleh pena-Mu, dan terhitung dalam kitab-Mu. Ridhailah ya Allah para pemimpin kami Abu Bakar, Umar, Utsman, dan Ali, seluruh sahabat, serta para tabi'in dan pengikut mereka dengan kebaikan hingga hari kiamat. Maha Suci Tuhanmu, Tuhan Pemilik kemuliaan dari apa yang mereka sifatkan. Kesejahteraan atas para rasul, dan segala puji bagi Allah Tuhan semesta alam."
        },
        {
            id: 'tasbih_100',
            title: 'Tasbih, Tahmid, Tahlil & Takbir (100x)',
            target: 100,
            kubroOnly: false,
            arab:
                'سُبْحَانَ اللَّهِ وَالْحَمْدُ لِلَّهِ وَلَا إِلَٰهَ إِلَّا اللَّهُ وَاللَّهُ أَكْبَرُ',
            latin:
                "Subhanallahi wal-hamdu lillahi wa la ilaha illallahu wallahu akbar.",
            arti:
                "Maha Suci Allah, segala puji bagi Allah, tiada Tuhan selain Allah, dan Allah Maha Besar."
        },
        {
            id: 'tahlil_kalimat_tauhid',
            title: 'Kalimat Tauhid & Kekuasaan Allah',
            target: 10,
            target_kubro: 100,
            kubroOnly: false,
            arab:
                'لَا إِلَٰهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَىٰ كُلِّ شَيْءٍ قَدِيرٌ',
            latin:
                "La ilaha illallahu wahdahu la syarika lah, lahul-mulku wa lahul-hamdu wa huwa 'ala kulli syai'in qadir.",
            arti:
                "Tiada Tuhan yang berhak disembah selain Allah semata, tiada sekutu bagi-Nya. Bagi-Nya segala kerajaan dan bagi-Nya segala puji, dan Dia Maha Kuasa atas segala sesuatu."
        },
        {
            id: 'hasbiyallah_7',
            title: 'Doa Tawakkal & Kecukupan (Kubro)',
            target: 7,
            kubroOnly: true,
            arab:
                'حَسْبِيَ اللَّهُ لَا إِلَٰهَ إِلَّا هُوَ عَلَيْهِ تَوَكَّلْتُ وَهُوَ رَبُّ الْعَرْشِ الْعَظِيمِ',
            latin:
                "Hasbiyallahu la ilaha illa huwa 'alaihi tawakkaltu wa huwa rabbul-'arsyil-'azhim.",
            arti:
                "Cukuplah Allah bagiku; tidak ada Tuhan selain Dia. Hanya kepada-Nya aku bertawakkal, dan Dia adalah Tuhan yang memiliki 'Arsy yang agung."
        },
        {
            id: 'ya_hayyu_ya_qayyum',
            title: 'Doa Perbaikan Seluruh Urusan (Kubro)',
            target: 3,
            kubroOnly: true,
            arab:
                'يَا حَيُّ يَا قَيُّومُ بِرَحْمَتِكَ أَسْتَغِيثُ، أَصْلِحْ لِي شَأْنِي كُلَّهُ وَلَا تَكِلْنِي إِلَىٰ نَفْسِي طَرْفَةَ عَيْنٍ',
            latin:
                "Ya hayyu ya qayyum, birahmatika astaghits, ashlih li sya'ni kullahu wa la takilni ila nafsi tharfata 'ain.",
            arti:
                "Wahai Tuhan Yang Maha Hidup, wahai Tuhan Yang Berdiri Sendiri, dengan rahmat-Mu aku memohon pertolongan. Perbaikilah seluruh urusanku dan janganlah Engkau serahkan diriku kepada diriku sendiri walau sekejap mata."
        },
        {
            id: 'ali_imran_26_27',
            title: "QS. Ali 'Imran: 26–27",
            target: 1,
            kubroOnly: false,
            arab:
                'قُلِ اللَّهُمَّ مَالِكَ الْمُلْكِ تُؤْتِي الْمُلْكَ مَن تَشَاءُ وَتَنزِعُ الْمُلْكَ مِمَّن تَشَاءُ وَتُعِزُّ مَن تَشَاءُ وَتُذِلُّ مَن تَشَاءُ ۖ بِيَدِكَ الْخَيْرُ ۖ إِنَّكَ عَلَىٰ كُلِّ شَيْءٍ قَدِيرٌ <span class="ayah-sep">﴿٢٦﴾</span> ' +
                'تُولِجُ اللَّيْلَ فِي النَّهَارِ وَتُولِجُ النَّهَارَ فِي اللَّيْلِ ۖ وَتُخْرِجُ الْحَيَّ مِنَ الْمَيِّتِ وَتُخْرِجُ الْمَيِّتَ مِنَ الْحَيِّ ۖ وَتَرْزُقُ مَن تَشَاءُ بِغَيْرِ حِسَابٍ <span class="ayah-sep">﴿٢٧﴾</span>',
            latin:
                "Qulillahumma malikal-mulki tu'til-mulka man tasya'u wa tanzi'ul-mulka mimman tasya'u wa tu'izzu man tasya'u wa tudzillu man tasya', biyadikal-khair, innaka 'ala kulli syai'in qadir. Tulijul-laila fin-nahari wa tulijun-nahara fil-laili wa tukhrijul-hayya minal-mayyiti wa tukhrijul-mayyita minal-hayyi wa tarzuqu man tasya'u bighairi hisab.",
            arti:
                "(26) Katakanlah (Muhammad), 'Wahai Tuhan Pemilik kekuasaan, Engkau berikan kekuasaan kepada siapa pun yang Engkau kehendaki, dan Engkau cabut kekuasaan dari siapa pun yang Engkau kehendaki. Engkau muliakan siapa pun yang Engkau kehendaki dan Engkau hinakan siapa pun yang Engkau kehendaki. Di tangan Engkaulah segala kebajikan. Sungguh, Engkau Maha Kuasa atas segala sesuatu. (27) Engkau masukkan malam ke dalam siang dan Engkau masukkan siang ke dalam malam. Dan Engkau keluarkan yang hidup dari yang mati, dan Engkau keluarkan yang mati dari yang hidup. Dan Engkau berikan rezeki kepada siapa yang Engkau kehendaki tanpa perhitungan.'"
        },
        {
            id: 'doa_rabithah',
            title: 'Doa Rabithah (Penutup Al-Ma\'tsurat)',
            target: 1,
            kubroOnly: false,
            arab:
                'اللَّهُمَّ إِنَّكَ تَعْلَمُ أَنَّ هَٰذِهِ الْقُلُوبَ قَدِ اجْتَمَعَتْ عَلَىٰ مَحَبَّتِكَ، وَالْتَقَتْ عَلَىٰ طَاعَتِكَ، وَتَوَحَّدَتْ عَلَىٰ دَعْوَتِكَ، وَتَعَاهَدَتْ عَلَىٰ نُصْرَةِ شَرِيعَتِكَ، فَوَثِّقِ اللَّهُمَّ رَابِطَتَهَا، وَأَدِمْ وُدَّهَا، وَاهْدِهَا سُبُلَهَا، وَامْلَأْهَا بِنُورِكَ الَّذِي لَا يَخْبُو، وَاشْرَحْ صُدُورَهَا بِفَيْضِ الْإِيمَانِ بِكَ، وَجَمِيلِ التَّوَكُّلِ عَلَيْكَ، وَأَحْيِهَا بِمَعْرِفَتِكَ، وَأَمِتْهَا عَلَى الشَّهَادَةِ فِي سَبِيلِكَ، إِنَّكَ نِعْمَ الْمَوْلَىٰ وَنِعْمَ النَّصِيرُ، اللَّهُمَّ آمِينَ، وَصَلِّ اللَّهُمَّ عَلَىٰ سَيِّدِنَا مُحَمَّدٍ وَعَلَىٰ آلِهِ وَصَحْبِهِ وَسَلِّمْ',
            latin:
                "Allahumma innaka ta'lamu anna hadzihil-quluba qadijtama'at 'ala mahabbatik, waltaqat 'ala tha'atik, wa tawahhadat 'ala da'watik, wa ta'ahadat 'ala nushrati syari'atik, fawatstsiqillahumma rabithataha, wa adim wuddaha, wahdiha subulaha, wamla'ha binurikal-ladzi la yakhbu, wasyrah shuduraha bifaidhil-imani bik, wa jamilittawakkuli 'alaik, wa ahyiha bima'rifatik, wa amitha 'alasy-syahadati fi sabilik, innaka ni'mal-maula wa ni'man-nashir. Allahumma amin. Wa shallillahumma 'ala sayyidina Muhammadin wa 'ala alihi wa shahbihi wa sallim.",
            arti:
                "Ya Allah, sesungguhnya Engkau mengetahui bahwa hati-hati ini telah berkumpul di atas kecintaan kepada-Mu, bertemu dalam ketaatan kepada-Mu, bersatu dalam dakwah-Mu, dan berjanji setia untuk membela syariat-Mu. Maka kuatkanlah ya Allah ikatannya, kekalkanlah kasih sayangnya, tunjukilah jalan-jalannya, penuhilah hati-hati itu dengan cahaya-Mu yang tidak pernah padam, lapangkanlah dadanya dengan limpahan iman kepada-Mu dan keindahan tawakkal kepada-Mu, hidupkanlah ia dengan ma'rifat kepada-Mu, dan matikanlah ia dalam keadaan syahid di jalan-Mu. Sesungguhnya Engkau sebaik-baik Pelindung dan sebaik-baik Penolong. Ya Allah, kabulkanlah. Dan limpahkanlah sholawat serta salam kepada junjungan kami Nabi Muhammad beserta keluarga dan para sahabatnya."
        }
    ];

    function getActiveItems() {
        return DZIKIR_DATA.filter(d => !(currentVersion === 'sugro' && d.kubroOnly));
    }

    function getItemTarget(d) {
        if (currentVersion === 'kubro' && d.target_kubro) return d.target_kubro;
        return d.target;
    }

    function resolveItemField(d, baseKey) {
        const isPagi = (currentMode === 'pagi');
        const isKubro = (currentVersion === 'kubro');
        if (isKubro) {
            const kKey = baseKey + (isPagi ? '_pagi_kubro' : '_petang_kubro');
            if (d[kKey]) return d[kKey];
        }
        const mKey = baseKey + (isPagi ? '_pagi' : '_petang');
        if (d[mKey]) return d[mKey];
        return d[baseKey] || '';
    }

    function initDzikir() {
        const sizeLabel = document.getElementById('arab-font-size-label');
        if (sizeLabel) sizeLabel.textContent = String(arabFontSize);

        const hr = new Date().getHours();
        setDzikirMode(hr >= 15 ? 'petang' : 'pagi');
    }

    function setDzikirMode(mode) {
        currentMode = mode;
        const btnP = document.getElementById('btn-mode-pagi');
        const btnPe = document.getElementById('btn-mode-petang');
        const bannerWaktu = document.getElementById('banner-waktu-text');

        if (mode === 'pagi') {
            btnP.className = 'py-2 rounded-xl bg-amber-500 text-white shadow-sm flex items-center justify-center gap-1.5 transition-all press-bounce';
            btnPe.className = 'py-2 rounded-xl text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 transition-all press-bounce';
            bannerWaktu.textContent = "Waktu Pagi (Ba'da Subuh – Dhuha)";
        } else {
            btnPe.className = 'py-2 rounded-xl bg-indigo-600 text-white shadow-sm flex items-center justify-center gap-1.5 transition-all press-bounce';
            btnP.className = 'py-2 rounded-xl text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 transition-all press-bounce';
            bannerWaktu.textContent = "Waktu Petang (Ba'da Ashar – Maghrib)";
        }

        renderDzikirList();
    }

    function setDzikirVersion(ver) {
        currentVersion = ver;
        const btnS = document.getElementById('btn-ver-sugro');
        const btnK = document.getElementById('btn-ver-kubro');
        const bannerTitle = document.getElementById('banner-title-text');

        if (ver === 'sugro') {
            btnS.className = 'px-3 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition-all';
            btnK.className = 'px-3 py-1 rounded-lg text-slate-500 hover:text-slate-900 transition-all';
            bannerTitle.textContent = "Al-Ma'tsurat Wazhifah Sughra (Lengkap)";
        } else {
            btnK.className = 'px-3 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition-all';
            btnS.className = 'px-3 py-1 rounded-lg text-slate-500 hover:text-slate-900 transition-all';
            bannerTitle.textContent = "Al-Ma'tsurat Wazhifah Kubra (Lengkap)";
        }

        renderDzikirList();
    }

    function changeArabFontSize(delta) {
        arabFontSize = Math.max(18, Math.min(36, arabFontSize + delta));
        const lbl = document.getElementById('arab-font-size-label');
        if (lbl) lbl.textContent = String(arabFontSize);
        try { localStorage.setItem('bip_dzikir_font_size', String(arabFontSize)); } catch (e) {}
        document.querySelectorAll('.dzikir-arab-text').forEach(el => {
            el.style.fontSize = arabFontSize + 'px';
        });
    }

    function toggleLatinArti(checked) {
        showLatinArti = !!checked;
        document.querySelectorAll('.dzikir-latin-arti-wrap').forEach(el => {
            el.classList.toggle('hidden', !showLatinArti);
        });
    }

    function renderDzikirList() {
        const container = document.getElementById('dzikir-items-container');
        if (!container) return;

        const items = getActiveItems();
        let html = '';

        items.forEach((d, idx) => {
            const target = getItemTarget(d);
            const count = dzikirCounters[d.id] || 0;
            const isCompleted = count >= target;
            const titleText = resolveItemField(d, 'title');
            const arabText  = resolveItemField(d, 'arab');
            const latinText = resolveItemField(d, 'latin');
            const artiText  = resolveItemField(d, 'arti');

            html += `
                <div class="dzikir-card bg-white rounded-3xl p-4 shadow-sm border ${isCompleted ? 'border-primary-300 ring-2 ring-emerald-100 bg-primary-50/15' : 'border-slate-100'} space-y-3 transition-all" id="card-dzikir-${d.id}">
                    <!-- Top Sub-bar -->
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 text-[11px]">
                        <div class="flex items-center gap-2 font-bold text-slate-700 min-w-0">
                            <span id="num-dzikir-${d.id}" class="w-6 h-6 rounded-lg ${isCompleted ? 'bg-primary-600 text-white' : 'bg-purple-50 text-purple-700 border border-purple-100'} flex items-center justify-center font-mono text-[10px] font-extrabold shrink-0">${idx + 1}</span>
                            <span id="title-dzikir-${d.id}" class="leading-snug ${isCompleted ? 'text-primary-800' : 'text-slate-800'}">${titleText}</span>
                        </div>

                        <!-- Interactive Tasbih Counter Button -->
                        <button type="button" id="btn-tasbih-${d.id}" onclick="tapTasbihCounter('${d.id}')" class="px-3 py-1.5 rounded-2xl ${isCompleted ? 'bg-primary-600 text-white shadow-xs' : 'bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200'} font-mono font-black text-xs flex items-center gap-1.5 press-bounce shrink-0">
                            ${isCompleted ? '<span>✓ Selesai</span>' : `<span>📿 ${count} / ${target}</span>`}
                        </button>
                    </div>

                    <!-- Arabic Text (Strict RTL, Zero Letter-Spacing, Full Harakat) -->
                    <div class="pt-1 bg-slate-50/60 rounded-2xl px-3.5 py-3 border border-slate-100/80" dir="rtl" lang="ar">
                        <p class="dzikir-arab-text text-slate-950" dir="rtl" lang="ar" style="font-size:${arabFontSize}px;">
                            ${arabText}
                        </p>
                    </div>

                    <!-- Latin & Indonesian Translation -->
                    <div class="dzikir-latin-arti-wrap space-y-2 ${showLatinArti ? '' : 'hidden'}">
                        <p class="text-xs text-primary-700 font-medium leading-relaxed">
                            ${latinText}
                        </p>
                        <div class="pt-1.5 border-t border-slate-100 text-xs text-slate-600 leading-relaxed font-normal">
                            ${artiText}
                        </div>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
        if (window.lucide) window.lucide.createIcons();
        updateOverallProgress();
    }

    function tapTasbihCounter(id) {
        const d = DZIKIR_DATA.find(item => item.id === id);
        if (!d) return;
        const target = getItemTarget(d);
        if (!dzikirCounters[id]) dzikirCounters[id] = 0;

        if (dzikirCounters[id] < target) {
            dzikirCounters[id]++;
        } else {
            dzikirCounters[id] = 0;
        }

        const count = dzikirCounters[id];
        const isCompleted = count >= target;
        if (navigator.vibrate) navigator.vibrate(isCompleted ? [40, 30, 40] : [18]);

        // Update ringan langsung pada elemen kartu (tanpa render ulang seluruh daftar)
        const card = document.getElementById('card-dzikir-' + id);
        const btn  = document.getElementById('btn-tasbih-' + id);
        const num  = document.getElementById('num-dzikir-' + id);
        const ttl  = document.getElementById('title-dzikir-' + id);

        if (card) {
            card.className = `dzikir-card bg-white rounded-3xl p-4 shadow-sm border ${isCompleted ? 'border-primary-300 ring-2 ring-emerald-100 bg-primary-50/15' : 'border-slate-100'} space-y-3 transition-all`;
        }
        if (btn) {
            btn.className = `px-3 py-1.5 rounded-2xl ${isCompleted ? 'bg-primary-600 text-white shadow-xs' : 'bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200'} font-mono font-black text-xs flex items-center gap-1.5 press-bounce shrink-0`;
            btn.innerHTML = isCompleted ? '<span>✓ Selesai</span>' : `<span>📿 ${count} / ${target}</span>`;
        }
        if (num) {
            num.className = `w-6 h-6 rounded-lg ${isCompleted ? 'bg-primary-600 text-white' : 'bg-purple-50 text-purple-700 border border-purple-100'} flex items-center justify-center font-mono text-[10px] font-extrabold shrink-0`;
        }
        if (ttl) {
            ttl.className = `leading-snug ${isCompleted ? 'text-primary-800' : 'text-slate-800'}`;
        }

        updateOverallProgress();
    }

    function updateOverallProgress() {
        const items = getActiveItems();
        let completedCount = 0;
        items.forEach(d => {
            if ((dzikirCounters[d.id] || 0) >= getItemTarget(d)) completedCount++;
        });

        const countText = document.getElementById('dzikir-count-text');
        const badge = document.getElementById('dzikir-progress-badge');

        if (countText) countText.textContent = `${completedCount} / ${items.length} Selesai`;

        if (completedCount === items.length && items.length > 0) {
            if (badge) badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold bg-primary-600 text-white shadow-xs shrink-0';
        } else {
            if (badge) badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 shrink-0';
        }
    }

    function autoCompleteDzikir() {
        const items = getActiveItems();
        items.forEach(d => {
            dzikirCounters[d.id] = getItemTarget(d);
        });

        if (window.AndroidUI) AndroidUI.toast('Semua bacaan dzikir telah diselesaikan!', 'success');
        if (navigator.vibrate) navigator.vibrate(30);
        renderDzikirList();
    }

    function resetAllCounters() {
        dzikirCounters = {};
        if (window.AndroidUI) AndroidUI.toast('Hitungan dzikir direset ke 0', 'info');
        renderDzikirList();
    }

    async function finishDzikirSession(btn) {
        if (window.AndroidUI) AndroidUI.setButtonLoading(btn, "Menyimpan Mutaba'ah...");

        window.PORTAL_IBADAH_CTX = {
            date: '<?= date('Y-m-d') ?>',
            guru_id: <?= (int)($teacherPegawaiId ?? 0) ?>,
            gender: '<?= e($teacherGender ?? 'P') ?>',
            serverState: <?= json_encode($todayIbadahState ?? null, JSON_UNESCAPED_UNICODE) ?>
        };

        try {
            if (window.MobileAPI && MobileAPI.ibadah) {
                await MobileAPI.ibadah.markDzikir(true);
            } else {
                await fetch('<?= url("mobile/ibadah/simpan") ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'mark_dzikir',
                        gender: '<?= e($teacherGender ?? 'P') ?>'
                    })
                });
            }
            if (window.MobileRouter && typeof window.MobileRouter.invalidate === 'function') {
                window.MobileRouter.invalidate('<?= url("mobile") ?>');
            }
        } catch (err) {
            console.warn('Gagal simpan dzikir ke server:', err);
        }

        if (window.AndroidUI) AndroidUI.resetButton(btn);

        if (window.AndroidUI) {
            AndroidUI.success({
                title: 'Alhamdulillah! 📿🎉',
                subtitle: `Dzikir ${currentMode === 'pagi' ? 'Pagi' : 'Petang'} Selesai`,
                message: `Mutaba'ah dzikir Al-Ma'tsurat <strong>${currentVersion === 'sugro' ? 'Sugro' : 'Kubro'}</strong> telah tersimpan ke server.<br>Ibadah <strong>Dzikir &amp; Sholawat</strong> di Beranda telah otomatis dicentang selesai! 🤲`,
                buttonText: 'Kembali ke Beranda',
                onOk: () => {
                    window.location.href = '<?= url("mobile") ?>';
                }
            });
        } else {
            window.location.href = '<?= url("mobile") ?>';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initDzikir();
        });
    } else {
        initDzikir();
    }
</script>
