/*
 * Menjaga posisi scroll sidebar saat berpindah halaman,
 * tetapi tetap memastikan menu yang sedang aktif terlihat.
 */
(function () {
    var sidebar = document.querySelector('.sidebar');

    if (!sidebar) {
        return;
    }

    var kunci = 'sidebarScrollTop';
    var tersimpan = sessionStorage.getItem(kunci);

    if (tersimpan !== null) {
        sidebar.scrollTop = parseInt(tersimpan, 10) || 0;
    }

    var aktif = sidebar.querySelector('a.active');

    if (aktif) {
        var kotakSidebar = sidebar.getBoundingClientRect();
        var kotakAktif = aktif.getBoundingClientRect();

        if (
            kotakAktif.top < kotakSidebar.top ||
            kotakAktif.bottom > kotakSidebar.bottom
        ) {
            sidebar.scrollTop = Math.max(
                0,
                sidebar.scrollTop + (kotakAktif.top - kotakSidebar.top) - 20
            );
        }
    }

    sidebar.addEventListener('scroll', function () {
        sessionStorage.setItem(kunci, sidebar.scrollTop);
    });

    var tautan = sidebar.querySelectorAll('a');

    for (var i = 0; i < tautan.length; i++) {
        tautan[i].addEventListener('click', function () {
            sessionStorage.setItem(kunci, sidebar.scrollTop);
        });
    }
})();
