<script>
  /**
   * Reusable cursor & touch signature pad helper for ABS BMN BAST.
   */
  window.createBastSignaturePad = function(canvas, options) {
    if (!canvas) return null;
    var opts = options || {};
    var ctx = canvas.getContext('2d');
    var drawing = false;
    var hasInk = false;
    var currentDataUrl = '';

    function setupContext() {
      ctx.strokeStyle = opts.penColor || '#0f172a';
      ctx.lineWidth = opts.lineWidth || 2.2;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
    }

    function drawDataUrlOnCanvas(dataUrl) {
      if (!dataUrl) return;
      var img = new Image();
      img.onload = function() {
        var w = canvas.clientWidth || canvas.offsetWidth || 300;
        var h = canvas.clientHeight || canvas.offsetHeight || 120;
        ctx.clearRect(0, 0, w, h);
        var scale = Math.min(w / img.width, h / img.height);
        var dw = img.width * scale;
        var dh = img.height * scale;
        ctx.drawImage(img, (w - dw) / 2, (h - dh) / 2, dw, dh);
      };
      img.src = dataUrl;
    }

    function resize() {
      var w = canvas.clientWidth || canvas.offsetWidth;
      var h = canvas.clientHeight || canvas.offsetHeight;
      if (!w || !h) return;
      var snapshot = hasInk ? currentDataUrl : '';
      var ratio = Math.max(window.devicePixelRatio || 1, 1);
      canvas.width = Math.round(w * ratio);
      canvas.height = Math.round(h * ratio);
      ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
      setupContext();
      if (snapshot) {
        drawDataUrlOnCanvas(snapshot);
      }
    }

    function getPointerPos(e) {
      var rect = canvas.getBoundingClientRect();
      var touch = (e.touches && e.touches.length > 0) ? e.touches[0] : (e.changedTouches && e.changedTouches.length > 0 ? e.changedTouches[0] : null);
      var clientX = touch ? touch.clientX : e.clientX;
      var clientY = touch ? touch.clientY : e.clientY;
      return { x: clientX - rect.left, y: clientY - rect.top };
    }

    function syncHidden() {
      currentDataUrl = hasInk ? canvas.toDataURL('image/png') : '';
      if (opts.hiddenInput) {
        opts.hiddenInput.value = currentDataUrl;
      }
      if (typeof opts.onChange === 'function') {
        opts.onChange(hasInk, currentDataUrl);
      }
    }

    function startDraw(e) {
      drawing = true;
      var pos = getPointerPos(e);
      setupContext();
      ctx.beginPath();
      ctx.moveTo(pos.x, pos.y);
      ctx.lineTo(pos.x + 0.01, pos.y + 0.01);
      ctx.stroke();
      hasInk = true;
      if (e.cancelable) e.preventDefault();
    }

    function moveDraw(e) {
      if (!drawing) return;
      var pos = getPointerPos(e);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();
      hasInk = true;
      if (e.cancelable) e.preventDefault();
    }

    function stopDraw() {
      if (!drawing) return;
      drawing = false;
      syncHidden();
    }

    function clear() {
      var w = canvas.clientWidth || canvas.offsetWidth || canvas.width;
      var h = canvas.clientHeight || canvas.offsetHeight || canvas.height;
      ctx.save();
      ctx.setTransform(1, 0, 0, 1, 0, 0);
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      ctx.restore();
      hasInk = false;
      currentDataUrl = '';
      if (w && h) setupContext();
      syncHidden();
    }

    function loadDataUrl(dataUrl) {
      clear();
      if (!dataUrl) return;
      hasInk = true;
      currentDataUrl = dataUrl;
      drawDataUrlOnCanvas(dataUrl);
      if (opts.hiddenInput) {
        opts.hiddenInput.value = dataUrl;
      }
      if (typeof opts.onChange === 'function') {
        opts.onChange(true, dataUrl);
      }
    }

    canvas.addEventListener('mousedown', startDraw);
    canvas.addEventListener('mousemove', moveDraw);
    canvas.addEventListener('mouseup', stopDraw);
    canvas.addEventListener('mouseleave', stopDraw);
    canvas.addEventListener('touchstart', startDraw, { passive: false });
    canvas.addEventListener('touchmove', moveDraw, { passive: false });
    canvas.addEventListener('touchend', stopDraw);
    canvas.addEventListener('touchcancel', stopDraw);
    window.addEventListener('resize', resize);

    resize();

    return {
      resize: resize,
      clear: clear,
      isEmpty: function() { return !hasInk; },
      toDataURL: function() { return hasInk ? (currentDataUrl || canvas.toDataURL('image/png')) : ''; },
      loadDataUrl: loadDataUrl
    };
  };
</script>
