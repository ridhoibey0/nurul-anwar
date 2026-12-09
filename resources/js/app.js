import Alpine from 'alpinejs';

/**
 * Formulir PPDB bertahap.
 *
 * Validasi bawaan peramban dijalankan per langkah supaya isian wajib di
 * langkah sebelumnya tidak terlewat — dan supaya peramban tidak mencoba
 * menyorot field yang sedang tersembunyi saat formulir dikirim.
 */
Alpine.data('formulirPendaftaran', (langkahAwal = 1) => ({
    langkah: langkahAwal,
    mengirim: false,
    judulLangkah: {
        1: 'Data Calon Siswa',
        2: 'Alamat & Riwayat',
        3: 'Orang Tua / Wali',
        4: 'Berkas & Konfirmasi',
    },

    maju() {
        if (!this.langkahValid()) {
            return;
        }

        if (this.langkah < 4) {
            this.langkah += 1;
            this.keAtas();
        }
    },

    mundur() {
        if (this.langkah > 1) {
            this.langkah -= 1;
            this.keAtas();
        }
    },

    langkahValid() {
        const seksi = this.$refs['langkah' + this.langkah];

        if (!seksi) {
            return true;
        }

        for (const kolom of seksi.querySelectorAll('input, select, textarea')) {
            if (!kolom.checkValidity()) {
                kolom.reportValidity();
                return false;
            }
        }

        return true;
    },

    keAtas() {
        const atas = this.$refs.wadah.getBoundingClientRect().top + window.scrollY - 110;
        window.scrollTo({ top: atas, behavior: 'smooth' });
    },
}));

/**
 * Pengatur posisi foto guru di Panel Admin > Guru.
 *
 * Foto tampil di dalam lingkaran; panitia menyeret foto untuk memilih titik
 * fokus (persen, 50 = tengah) dan memperbesarnya. Gaya yang sama dibentuk di
 * server oleh App\Models\Guru::getFotoGayaAttribute, jadi hasilnya identik.
 */
Alpine.data('pengaturFoto', (awal) => ({
    src: awal.src,
    x: awal.x ?? 50,
    y: awal.y ?? 50,
    zoom: awal.zoom ?? 100,
    awalSeret: null,

    get gaya() {
        return `object-position: ${this.x}% ${this.y}%; transform-origin: ${this.x}% ${this.y}%; transform: scale(${this.zoom / 100});`;
    },

    pilihBerkas(event) {
        const berkas = event.target.files[0];
        if (!berkas) return;

        const pembaca = new FileReader();
        pembaca.onload = (e) => {
            this.src = e.target.result;
            this.aturUlang();
        };
        pembaca.readAsDataURL(berkas);
    },

    mulaiSeret(event) {
        event.currentTarget.setPointerCapture(event.pointerId);
        this.awalSeret = {
            px: event.clientX,
            py: event.clientY,
            x: this.x,
            y: this.y,
            ukuran: event.currentTarget.clientWidth,
        };
    },

    seret(event) {
        if (!this.awalSeret) return;

        // Menyeret ke kanan menampakkan sisi kiri foto, jadi titik fokus bergeser ke kiri.
        const a = this.awalSeret;
        const peka = 100 / a.ukuran / (this.zoom / 100);
        this.x = Math.round(Math.min(100, Math.max(0, a.x - (event.clientX - a.px) * peka)));
        this.y = Math.round(Math.min(100, Math.max(0, a.y - (event.clientY - a.py) * peka)));
    },

    selesaiSeret() {
        this.awalSeret = null;
    },

    aturUlang() {
        this.x = 50;
        this.y = 50;
        this.zoom = 100;
    },
}));

window.Alpine = Alpine;
Alpine.start();

/**
 * Memunculkan elemen ber-class "muncul" saat masuk ke layar.
 * Tanpa JS aktif, CSS fallback di bawah tetap membuat konten terlihat.
 */
document.addEventListener('DOMContentLoaded', () => {
    const target = document.querySelectorAll('.muncul');

    if (!('IntersectionObserver' in window)) {
        target.forEach((el) => el.classList.add('tampil'));
        return;
    }

    const pengamat = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('tampil');
                    pengamat.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -10% 0px', threshold: 0.1 },
    );

    target.forEach((el) => pengamat.observe(el));
});
