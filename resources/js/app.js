import Swal from 'sweetalert2';

window.Swal = Swal;

const aksentraToastMixin = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3200,
    timerProgressBar: true,
    customClass: {
        popup: 'aksentra-swal-toast',
    },
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

window.aksentraToast = (icon = 'success', title = '') => {
    if (!title) return;
    aksentraToastMixin.fire({
        icon,
        title,
    });
};

window.aksentraPopup = (options = {}) => {
    const {
        icon = 'success',
        title = 'Berhasil!',
        text = '',
        confirmButtonText = 'OK',
        reload = false,
        timer = null,
    } = options;

    Swal.fire({
        icon,
        title,
        text,
        confirmButtonText: reload ? 'Muat Ulang Sekarang' : confirmButtonText,
        confirmButtonColor: '#0f172a',
        timer: timer || (reload ? 1800 : undefined),
        timerProgressBar: Boolean(timer || reload),
        allowOutsideClick: !reload,
        customClass: {
            popup: 'aksentra-swal-popup',
            confirmButton: 'aksentra-swal-confirm',
        },
    }).then(() => {
        if (reload) {
            window.location.reload();
        }
    });
};

window.aksentraConfirmDelete = (onConfirm, title = 'Hapus Data Ini?', text = 'Tindakan ini tidak dapat dibatalkan.') => {
    Swal.fire({
        icon: 'warning',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        customClass: {
            popup: 'aksentra-swal-popup',
            confirmButton: 'aksentra-swal-confirm',
            cancelButton: 'aksentra-swal-cancel',
        },
    }).then((result) => {
        if (result.isConfirmed && typeof onConfirm === 'function') {
            onConfirm();
        }
    });
};

window.aksentraConfirmAction = (onConfirm, options = {}) => {
    const {
        icon = 'question',
        title = 'Konfirmasi Tindakan',
        text = 'Apakah Anda yakin ingin melanjutkan?',
        confirmButtonText = 'Ya, Lanjutkan',
        cancelButtonText = 'Batal',
        confirmButtonColor = '#0f172a',
    } = options;

    Swal.fire({
        icon,
        title,
        text,
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText,
        confirmButtonColor,
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        customClass: {
            popup: 'aksentra-swal-popup',
            confirmButton: 'aksentra-swal-confirm',
            cancelButton: 'aksentra-swal-cancel',
        },
    }).then((result) => {
        if (result.isConfirmed && typeof onConfirm === 'function') {
            onConfirm();
        }
    });
};

// Bridge Livewire v4 events to SweetAlert2
window.addEventListener('swal:toast', (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : (event.detail || {});
    window.aksentraToast(detail.icon || 'success', detail.title || detail.message || '');
});

window.addEventListener('swal:popup', (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : (event.detail || {});
    window.aksentraPopup(detail);
});
