/* ============================================================
   Supply Office — IAR Page Scripts
   public/js/admin/iar.js
   ============================================================ */

const IARForm = {
    openAccept(iar) {
        document.getElementById('modalItem').value      = iar.item_description;
        document.getElementById('modalDelivered').value = iar.quantity_delivered;
        document.getElementById('modalAccepted').max    = iar.quantity_delivered;
        document.getElementById('modalAccepted').value  = iar.quantity_delivered;
        document.getElementById('acceptForm').action    = '/admin/iar/' + iar.id + '/accept';
        document.getElementById('acceptModal').style.display = 'flex';
    },
    closeModal() {
        document.getElementById('acceptModal').style.display = 'none';
    }
};

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});
