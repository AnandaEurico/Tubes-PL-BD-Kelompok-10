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

  function filterAllProducts() {
    if (!wrap) return;
    wrap.querySelectorAll('.product-select').forEach(filterOptions);
  }

  if (building) {
    building.addEventListener('change', filterAllProducts);
    filterAllProducts();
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
