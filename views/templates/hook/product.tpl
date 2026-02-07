<div id="familydesigner-root" data-theme="{$fd_theme|escape:'htmlall':'UTF-8'}" data-save-url="{$fd_save_url|escape:'htmlall':'UTF-8'}" data-saved-config="{$fd_saved_config|escape:'htmlall':'UTF-8'}">
  <!-- PREVIEW (se moverá a la columna izquierda con JS) -->
  <div class="fd-preview">
    <canvas id="fd-canvas" width="900" height="1080"></canvas>
  </div>

  <!-- CONTROLES (se moverán a la columna derecha con JS) -->
  <div class="fd-controls">
    <h3 class="fd-title">Personaliza tu producto</h3>

    <div class="fd-row">
      <div class="fd-label">Número de hijos</div>
      <select id="fd-kids-count" class="fd-select">
        <option value="0">0</option>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
      </select>
    </div>

    <div id="fd-kids-fields" class="fd-kids-fields"></div>

    <div class="fd-row">
      <div class="fd-label">Texto superior (máx. 40)</div>
      <input type="text" id="fd-top-text" maxlength="40" class="fd-input" placeholder="Ej: Mejor Madre">
      <div class="fd-help">Se imprimirá en el diseño final.</div>
    </div>

    <div class="fd-note">
      Vista previa aproximada. El diseño final se genera en alta calidad tras confirmar el pedido.
    </div>
  </div>

  <!-- Campo oculto que se envía al carrito -->
  <input type="hidden" name="fd_config_json" id="fd_config_json" value="">
</div>