window.CineUI = window.CineUI || {};
window.CineUI.copyPromoCode = function(code) {
  const field = document.createElement('textarea');
  field.value = code;
  field.setAttribute('readonly', '');
  field.style.position = 'fixed';
  field.style.opacity = '0';
  document.body.appendChild(field);
  field.select();
  const copied = document.execCommand('copy');
  document.body.removeChild(field);
  if (copied) {
    window.alert('Promo code copied: ' + code);
  } else {
    window.prompt('Copy this promo code:', code);
  }
};
