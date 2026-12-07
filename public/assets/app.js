document.addEventListener('DOMContentLoaded', () => {
  const building = document.getElementById('building');
  const wrap = document.getElementById('saleItems');

  function filterOptions(select) {
    const selectedGedung = building ? building.value : '';
    let hasSelectedValid = false;
    
    Array.from(select.options).forEach(opt => {
      if (!opt.value) {
        opt.hidden = false;
        return;
      }
      const bId = opt.getAttribute('data-building');
      const match = selectedGedung !== '' && bId === selectedGedung;
      opt.hidden = !match;
      opt.disabled = !match;
      if (opt.selected && match) {
        hasSelectedValid = true;
      }
    });

    if (!hasSelectedValid && select.value !== '') {
      select.value = '';
    }
  }

  const totalEl = document.getElementById('saleTotal');

  function updateTotal() {
    if (!wrap || !totalEl) return;
    let total = 0;
    wrap.querySelectorAll('.sale-line').forEach(line => {
      const select = line.querySelector('.product-select');
      const qtyInput = line.querySelector('input[type="number"]');
      if (!select || !qtyInput || !select.value) return;
      const opt = select.options[select.selectedIndex];
      const price = parseFloat(opt ? opt.getAttribute('data-price') : '0') || 0;
      const qty = parseInt(qtyInput.value, 10) || 0;
      if (qty > 0) total += price * qty;
    });
    totalEl.textContent = 'Estimasi Total: Rp ' + total.toLocaleString('id-ID');
  }

  function filterAllProducts() {
    if (!wrap) return;
    wrap.querySelectorAll('.product-select').forEach(filterOptions);
    updateTotal();
  }

  if (building) {
    building.addEventListener('change', filterAllProducts);
    filterAllProducts();
  }

  if (wrap) {
    wrap.addEventListener('change', updateTotal);
    wrap.addEventListener('input', updateTotal);
  }

  const add = document.getElementById('addLine');
  if (add && wrap) {
    add.addEventListener('click', () => {
      const index = wrap.querySelectorAll('.sale-line').length;
      const first = wrap.querySelector('.sale-line');
      if (!first) return;
      const clone = first.cloneNode(true);
      clone.querySelectorAll('select,input').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, `[${index}]`);
        if (el.tagName === 'SELECT') {
          el.selectedIndex = 0;
          filterOptions(el);
        } else {
          el.value = 1;
        }
      });
      wrap.appendChild(clone);
    });
  }
});
