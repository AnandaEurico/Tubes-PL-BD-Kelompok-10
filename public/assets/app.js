document.addEventListener('DOMContentLoaded', () => {
  const add = document.getElementById('addLine');
  const wrap = document.getElementById('saleItems');
  if (add && wrap) {
    add.addEventListener('click', () => {
      const index = wrap.querySelectorAll('.sale-line').length;
      const first = wrap.querySelector('.sale-line');
      const clone = first.cloneNode(true);
      clone.querySelectorAll('select,input').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, `[${index}]`);
        if (el.tagName === 'SELECT') el.selectedIndex = 0;
        else el.value = 1;
      });
      wrap.appendChild(clone);
    });
  }
  const building = document.getElementById('building');
  if (building) {
    const filter = () => document.querySelectorAll('.product-select option[data-building]').forEach(o => {
      o.hidden = building.value !== '' && o.dataset.building !== building.value;
    });
    building.addEventListener('change', filter); filter();
  }
});
