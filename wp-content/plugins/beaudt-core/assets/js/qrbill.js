/* Affiche la QR-facture suisse à partir des données de la commande (aucun appel externe). */
(function () {
  document.querySelectorAll('.beaudt-qrbill[data-bill]').forEach(function (el) {
    try {
      const data = JSON.parse(el.dataset.bill);
      const bill = new window.BeaudtQRBill.SwissQRBill(data, { language: 'FR' });
      const svg = bill.toString();
      el.innerHTML = svg;
      const link = document.createElement('a');
      link.className = 'button beaudt-qrbill-download';
      link.textContent = 'Télécharger la QR-facture';
      link.download = 'qr-facture-' + (data.message || 'commande').replace(/\W+/g, '-') + '.svg';
      link.href = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' }));
      el.after(link);
    } catch (e) {
      el.textContent = 'La QR-facture ne peut pas être affichée ici : utilise les informations ci-dessous.';
      console.error('[Beaud\'t] QR-facture', e);
    }
  });
})();
