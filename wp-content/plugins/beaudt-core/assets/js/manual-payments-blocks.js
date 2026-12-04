/* Paiements manuels Beaud't (TWINT, QR-facture) dans le checkout en blocs, sans étape de build. */
(function () {
  const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
  const { getSetting } = window.wc.wcSettings;
  const { createElement } = window.wp.element;
  const { decodeEntities } = window.wp.htmlEntities;

  ['beaudt_twint', 'beaudt_qrbill'].forEach(function (id) {
    const settings = getSetting(id + '_data', null);
    if (!settings) return;
    const title = decodeEntities(settings.title || '');
    const Content = () => createElement('p', null, decodeEntities(settings.description || ''));
    registerPaymentMethod({
      name: id,
      label: createElement('span', null, title),
      ariaLabel: title,
      content: createElement(Content),
      edit: createElement(Content),
      canMakePayment: () => true,
      supports: { features: settings.supports || ['products'] },
    });
  });
})();
