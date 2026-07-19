
/* ============================================================
   Supply Office — Activity Designs (CCIS)
   public/js/ccis/activity-designs.js
   ============================================================ */

function openProposeActivityModal() {
    document.getElementById('proposeActivityModal').style.display = 'flex';
    setTimeout(() => document.getElementById('proposeActivityName')?.focus(), 50);
}

function closeProposeActivityModal() {
    document.getElementById('proposeActivityModal').style.display = 'none';
}