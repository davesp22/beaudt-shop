/* Paiement TWINT manuel dans le checkout en blocs (sans étape de build). */
(function () {
  const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
  const { getSetting } = window.wc.wcSettings;
  const { createElement } = window.wp.element;
  const { decodeEntities } = window.wp.htmlEntities;

  const settings = getSetting('beaudt_twint_data', {});
  const title = decodeEntities(settings.title || 'TWINT');
  const Content = () => createElement('p', null, decodeEntities(settings.description || ''));

  registerPaymentMethod({
    name: 'beaudt_twint',
    label: createElement('span', null, title),
    ariaLabel: title,
    content: createElement(Content),
    edit: createElement(Content),
    canMakePayment: () => true,
    supports: { features: settings.supports || ['products'] },
  });
})();
