document.addEventListener('DOMContentLoaded', function () {
  var root = document.getElementById('familydesigner-root');
  if (!root) return;

  var preview = root.querySelector('.fd-preview');
  var controls = root.querySelector('.fd-controls');
  var canvas = document.getElementById('fd-canvas');
  if (!preview || !controls || !canvas) return;

  // ----------------------------
  // 1) REUBICAR EN EL TEMA
  // ----------------------------

  var leftTargets = [
    '.images-container',
    '.product-cover',
    '.product-images',
    '.product-left-column',
    '#content .product-left-column',
    '.product-detail .images-container'
  ];

  var leftHost = null;
  for (var si = 0; si < leftTargets.length; si++) {
    var el = document.querySelector(leftTargets[si]);
    if (el) { leftHost = el; break; }
  }

  var rightTargets = [
    '#add-to-cart-or-refresh',
    '.product-actions',
    '.product-information',
    '.product-add-to-cart',
    '.product-prices',
    '#content'
  ];

  var rightHost = null;
  for (var ri = 0; ri < rightTargets.length; ri++) {
    var el2 = document.querySelector(rightTargets[ri]);
    if (el2) { rightHost = el2; break; }
  }

  if (leftHost) {
    leftHost.insertBefore(preview, leftHost.firstChild);
  }

  if (rightHost) {
    var btn =
      rightHost.querySelector('button.add-to-cart') ||
      rightHost.querySelector('[data-button-action="add-to-cart"]') ||
      document.querySelector('button.add-to-cart') ||
      document.querySelector('[data-button-action="add-to-cart"]');

    if (btn && btn.parentNode) {
      btn.parentNode.insertBefore(controls, btn);
    } else {
      rightHost.insertBefore(controls, rightHost.firstChild);
    }
  }

  setTimeout(function () {
    if (root && root.children.length === 0) root.style.display = 'none';
  }, 50);

  // ----------------------------
  // 2) VARIABLES
  // ----------------------------
  var ctx = canvas.getContext('2d');
  var theme = root.dataset.theme || 'fantasy01';
  var saveUrl = root.dataset.saveUrl || '';
  var savedConfigStr = root.dataset.savedConfig || '';

  var kidsCountSelect = document.getElementById('fd-kids-count');
  var kidsFields = document.getElementById('fd-kids-fields');
  var topTextInput = document.getElementById('fd-top-text');
  var hiddenConfig = document.getElementById('fd_config_json');

  var images = {
    product: new Image(),
    dad: new Image(),
    boy: new Image(),
    girl: new Image()
  };

  var base = '/modules/familydesigner/assets/themes/' + theme;

  images.product.src = base + '/ui/product_mock.png';
  images.dad.src     = base + '/dad/dad_base.png';
  images.boy.src     = base + '/kids/boy_base.png';
  images.girl.src    = base + '/kids/girl_base.png';

  // ----------------------------
  // 3) DIBUJO DEL CANVAS
  // ----------------------------
  function draw() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    if (images.product.complete && images.product.naturalWidth > 0) {
      ctx.drawImage(images.product, 0, 0, canvas.width, canvas.height);
    }

    // Texto superior (top_text) — Bug #2 fix
    var topText = topTextInput.value || '';
    if (topText) {
      ctx.save();
      ctx.font = 'bold 36px "FD Title", Georgia, serif';
      ctx.fillStyle = '#5a3e2b';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'top';
      ctx.fillText(topText, canvas.width / 2, canvas.height * 0.05);
      ctx.restore();
    }

    // Padre
    if (images.dad.complete && images.dad.naturalWidth > 0) {
      drawFeet(images.dad, canvas.width / 2, canvas.height * 0.72);
    }

    // Hijos
    var count = parseInt(kidsCountSelect.value || 0, 10);
    var positions = [0.45, 0.55, 0.35, 0.65, 0.25];

    for (var i = 0; i < count; i++) {
      var typeEl = document.getElementById('fd-kid-type-' + i);
      var type = (typeEl ? typeEl.value : 'boy');
      var img = type === 'girl' ? images.girl : images.boy;
      if (img.complete && img.naturalWidth > 0) {
        var cx = canvas.width * positions[i];
        var cy = canvas.height * 0.75;
        drawFeet(img, cx, cy);

        // Nombre del hijo debajo del personaje — Bug #3 fix
        var nameEl = document.getElementById('fd-kid-name-' + i);
        var name = nameEl ? nameEl.value : '';
        if (name) {
          var scale = 0.22;
          var h = img.height * scale;
          ctx.save();
          ctx.font = '22px "FD Name", Georgia, serif';
          ctx.fillStyle = '#5a3e2b';
          ctx.textAlign = 'center';
          ctx.textBaseline = 'top';
          ctx.fillText(name, cx, cy + 6);
          ctx.restore();
        }
      }
    }

    updateConfig();
  }

  function drawFeet(img, centerX, feetY) {
    var scale = 0.22;
    var w = img.width * scale;
    var h = img.height * scale;
    ctx.drawImage(img, centerX - w / 2, feetY - h, w, h);
  }

  function updateConfig() {
    var count = parseInt(kidsCountSelect.value || 0, 10);
    var config = {
      theme: theme,
      kids_count: count,
      kids_type: [],
      kids_name: [],
      top_text: topTextInput.value || ''
    };

    for (var i = 0; i < count; i++) {
      var typeEl = document.getElementById('fd-kid-type-' + i);
      var nameEl = document.getElementById('fd-kid-name-' + i);
      config.kids_type.push(typeEl ? typeEl.value : 'boy');
      config.kids_name.push(nameEl ? nameEl.value : '');
    }

    hiddenConfig.value = JSON.stringify(config);
  }

  // ----------------------------
  // 4) GUARDAR CONFIG VIA AJAX — Bug #1 y #7 fix
  // ----------------------------
  function saveConfig(callback) {
    if (!saveUrl) {
      if (callback) callback(false);
      return;
    }

    updateConfig();

    var xhr = new XMLHttpRequest();
    xhr.open('POST', saveUrl, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function () {
      if (xhr.readyState === 4) {
        var ok = false;
        try {
          var resp = JSON.parse(xhr.responseText);
          ok = resp.ok === true;
        } catch (e) {}
        if (callback) callback(ok);
      }
    };
    xhr.send('config=' + encodeURIComponent(hiddenConfig.value));
  }

  // Interceptar click de "Añadir al carrito"
  var addToCartBtn =
    document.querySelector('button.add-to-cart') ||
    document.querySelector('[data-button-action="add-to-cart"]');

  if (addToCartBtn) {
    var fdSaving = false;
    var fdInterceptor = function (e) {
      // Solo interceptar si hay config y no estamos en re-dispatch
      if (!hiddenConfig.value || fdSaving) return;

      e.preventDefault();
      e.stopImmediatePropagation();
      fdSaving = true;

      saveConfig(function (ok) {
        if (!ok) {
          console.warn('[FamilyDesigner] Error guardando config, se procede igualmente');
        }
        // Re-disparar el click para que PS procese el add-to-cart
        addToCartBtn.click();
        fdSaving = false;
      });
    };
    addToCartBtn.addEventListener('click', fdInterceptor, true);
  }

  // ----------------------------
  // 5) CAMPOS DE HIJOS
  // ----------------------------
  function rebuildKidsFields() {
    kidsFields.innerHTML = '';
    var count = parseInt(kidsCountSelect.value || 0, 10);

    for (var i = 0; i < count; i++) {
      var row = document.createElement('div');
      row.className = 'fd-kid-row';

      var select = document.createElement('select');
      select.id = 'fd-kid-type-' + i;
      select.className = 'fd-select';
      select.innerHTML = '<option value="boy">Niño</option><option value="girl">Niña</option>';
      select.addEventListener('change', draw);

      var input = document.createElement('input');
      input.type = 'text';
      input.placeholder = 'Nombre';
      input.id = 'fd-kid-name-' + i;
      input.className = 'fd-input';
      input.addEventListener('input', draw); // Bug #3: llamar a draw() para que se rendericen nombres

      row.appendChild(select);
      row.appendChild(input);
      kidsFields.appendChild(row);
    }

    draw();
  }

  kidsCountSelect.addEventListener('change', rebuildKidsFields);
  topTextInput.addEventListener('input', draw); // Bug #2: llamar a draw() para renderizar top_text

  // ----------------------------
  // 6) RESTAURAR CONFIG GUARDADA — Bug #6 fix
  // ----------------------------
  function restoreSavedConfig() {
    if (!savedConfigStr) return;
    try {
      var config = JSON.parse(savedConfigStr);
      if (!config || typeof config !== 'object') return;

      // Restaurar top_text
      if (config.top_text) {
        topTextInput.value = config.top_text;
      }

      // Restaurar kids_count
      if (config.kids_count !== undefined) {
        kidsCountSelect.value = config.kids_count;
        rebuildKidsFields(); // Esto crea los campos

        // Restaurar tipo y nombre de cada hijo
        for (var i = 0; i < config.kids_count; i++) {
          if (config.kids_type && config.kids_type[i]) {
            var typeEl = document.getElementById('fd-kid-type-' + i);
            if (typeEl) typeEl.value = config.kids_type[i];
          }
          if (config.kids_name && config.kids_name[i]) {
            var nameEl = document.getElementById('fd-kid-name-' + i);
            if (nameEl) nameEl.value = config.kids_name[i];
          }
        }
      }

      draw();
    } catch (e) {
      console.warn('[FamilyDesigner] Error restaurando config:', e);
    }
  }

  // ----------------------------
  // 7) CARGA DE IMÁGENES E INICIALIZACIÓN
  // ----------------------------
  var loaded = 0;
  var totalImages = Object.keys(images).length;
  Object.keys(images).forEach(function (key) {
    images[key].onload = images[key].onerror = function () {
      loaded++;
      if (loaded >= totalImages) {
        restoreSavedConfig();
        draw();
      }
    };
  });

  // Redibujar cuando las fuentes web estén cargadas
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(function () {
      draw();
    });
  }

  rebuildKidsFields();
});
