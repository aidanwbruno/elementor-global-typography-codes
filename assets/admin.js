(function($){
  const $wrap = $('#egtc-results');
  const $btn  = $('#egtc-refresh');

  function render(rows){
    if (!rows || !rows.length) {
      $wrap.html('<div class="egtc-loading">Nenhum código encontrado.</div>');
      return;
    }

    let html = `
      <table class="egtc-table">
        <thead>
          <tr>
            <th style="width:40%;">Nome</th>
            <th style="width:30%;">Código</th>
            <th style="width:30%;">Tipo</th>
          </tr>
        </thead>
        <tbody>
    `;
    rows.forEach(r => {
      html += `
        <tr>
          <td>${esc(r.name || '')}</td>
          <td><span class="egtc-code egtc-pill" data-copy="${escAttr(r.code || '')}">${esc(r.code || '')}</span></td>
          <td><span class="egtc-pill">${esc(r.type || '')}</span></td>
        </tr>
      `;
    });
    html += `</tbody></table>`;
    $wrap.html(html);
  }

  function fetchRows(){
    $wrap.html('<div class="egtc-loading">Carregando…</div>');
    $.post(EGTC_VARS.ajax, { action:'egtc_get_codes', nonce: EGTC_VARS.nonce })
      .done(res => {
        if (res && res.success && res.data && Array.isArray(res.data.rows)) {
          render(res.data.rows);
        } else {
          $wrap.html('<div class="egtc-error">Não foi possível obter os códigos.</div>');
        }
      })
      .fail(() => $wrap.html('<div class="egtc-error">Falha na requisição.</div>'));
  }

  function esc(s){ return (s||'').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }
  function escAttr(s){ return (s||'').replace(/"/g,'&quot;'); }

  $(document).on('click', '.egtc-code', function(){
    const t = $(this).data('copy') || $(this).text();
    navigator.clipboard?.writeText(t).then(()=>{
      const $el = $(this);
      $el.addClass('copied');
      setTimeout(() => $el.removeClass('copied'), 1200);
    });
  });

  $btn.on('click', fetchRows);
  fetchRows();
})(jQuery);
