<script>
   // Harian memakai tanggal; yang lain memakai bulan, dihitung dari bulan yang dipilih.
   document.querySelectorAll('[data-periode]').forEach(function(pilihan) {
      const form = pilihan.form;
      const input = form.querySelector('[data-periode-tanggal]');
      const label = form.querySelector('[data-periode-label]');

      function perbarui() {
         const harian = pilihan.value === 'harian';
         const nilai = input.value;
         input.type = harian ? 'date' : 'month';
         if (harian && nilai.length === 7) {
            const hariIni = input.dataset.hariIni;
            input.value = hariIni.startsWith(nilai) ? hariIni : nilai + '-01';
         } else if (!harian && nilai) {
            input.value = nilai.slice(0, 7);
         }
         label.textContent = {
            harian: 'Tanggal',
            bulanan: 'Bulan'
         }[pilihan.value] || 'Mulai bulan';
      }

      pilihan.addEventListener('change', perbarui);
      perbarui();
   });
</script>
