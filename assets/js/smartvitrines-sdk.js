/**
 * SmartVitrines SDK v2 — modelo centrado em pageview
 *
 * - URL da API inferida pela origem do script (/v1/sdk*.js) — dev, homolog ou prod
 * - Identidade anônima (UUID) em cookie + localStorage (visitor + sessão)
 * - pageview_id: um ID por carga de página (gerado aqui ou recebido do backend via init)
 *   reaproveitado por AJAX na mesma página; cookie sv_pageview_id para correlação server-side
 * - page_view automático em toda abertura de página; product_view na PDP (JSON-LD)
 * - Todos os eventos e /recommendations carregam pageview_id
 */
(function (global, document) {
  'use strict';

  /** Versão exposta para diagnóstico. */
  var SDK_VERSION = '2.0.0';

  /** TTL padrão do visitante (365 dias). */
  var VISITOR_TTL_SECONDS = 365 * 24 * 60 * 60;

  /** Timeout de sessão padrão (minutos) — alinhado a SV_SESSION_BACKEND_EXPIRE_HOURS / SV_SESSION_TIMEOUT_MINUTES. */
  var DEFAULT_SESSION_TIMEOUT_MINUTES = 72 * 60;

  var COOKIE_VISITOR = 'sv_visitor_uid';
  var COOKIE_SESSION = 'sv_session_id';
  var COOKIE_SESSION_AT = 'sv_session_at';
  var COOKIE_PAGEVIEW = 'sv_pageview_id';
  var LS_VISITOR = 'sv_visitor_uid';
  var LS_SESSION = 'sv_session_id';
  var LS_SESSION_AT = 'sv_session_at';

  /** @type {SmartVitrinesConfig|null} */
  var config = null;

  /** pageview_id da carga atual — uma vez por página, reaproveitado por AJAX. */
  var currentPageviewId = null;

  /** Evita double-init e corrida no auto-track. */
  var initialized = false;
  var autoTrackScheduled = false;

  /** Base da API — definida pela URL de onde o script foi carregado. */
  var apiBaseUrlResolved = '';

  /**
   * @typedef {Object} SmartVitrinesConfig
   * @property {string} publicKey
   * @property {string} [pageviewId] pageview_id gerado pelo backend (SSR); senão o SDK gera
   * @property {boolean} [autoTrackPageView] dispara page_view no init (default true)
   * @property {boolean} [autoTrack] auto-detecta PDP e envia product_view (default true)
   * @property {number} [sessionTimeoutMinutes]
   * @property {boolean} [debug]
   */

  /**
   * @typedef {Object} TrackViewResult
   * @property {boolean} ok
   * @property {boolean} [skipped]
   * @property {string} [reason]
   */

  // ---------------------------------------------------------------------------
  // Utilitários
  // ---------------------------------------------------------------------------

  /** Log condicional — não polui console em produção. */
  function logDebug() {
    if (!config || !config.debug) {
      return;
    }
    // eslint-disable-next-line no-console
    console.debug.apply(console, ['[SmartVitrines]'].concat(Array.prototype.slice.call(arguments)));
  }

  /** Gera UUID v4 (crypto API nativa quando disponível). */
  function uuidv4() {
    if (global.crypto && typeof global.crypto.randomUUID === 'function') {
      return global.crypto.randomUUID();
    }

    var bytes = new Uint8Array(16);
    if (global.crypto && global.crypto.getRandomValues) {
      global.crypto.getRandomValues(bytes);
    } else {
      for (var i = 0; i < 16; i += 1) {
        bytes[i] = Math.floor(Math.random() * 256);
      }
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    var hex = Array.prototype.map.call(bytes, function (b) {
      return b.toString(16).padStart(2, '0');
    }).join('');

    return (
      hex.slice(0, 8) +
      '-' +
      hex.slice(8, 12) +
      '-' +
      hex.slice(12, 16) +
      '-' +
      hex.slice(16, 20) +
      '-' +
      hex.slice(20)
    );
  }

  /** Lê cookie first-party. */
  function readCookie(name) {
    var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
  }

  /**
   * Grava cookie com SameSite=Lax (compatível com embed cross-site de scripts).
   *
   * @param {string} name
   * @param {string} value
   * @param {number} maxAgeSeconds
   */
  function writeCookie(name, value, maxAgeSeconds) {
    var secure = global.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie =
      name +
      '=' +
      encodeURIComponent(value) +
      '; Path=/' +
      '; Max-Age=' +
      String(maxAgeSeconds) +
      '; SameSite=Lax' +
      secure;
  }

  /** localStorage seguro (modo privado / bloqueio). */
  function readLocal(key) {
    try {
      return global.localStorage.getItem(key);
    } catch (e) {
      return null;
    }
  }

  function writeLocal(key, value) {
    try {
      global.localStorage.setItem(key, value);
    } catch (e) {
      /* storage indisponível — cookie ainda funciona */
    }
  }

  /** Agenda trabalho pesado/leve fora do caminho crítico de render. */
  function scheduleIdle(fn) {
    if (typeof global.requestIdleCallback === 'function') {
      global.requestIdleCallback(function () {
        fn();
      }, { timeout: 2000 });
      return;
    }

    global.setTimeout(fn, 0);
  }

  /** Normaliza @type que pode ser string ou array. */
  function isType(node, typeName) {
    if (!node || typeof node !== 'object') {
      return false;
    }

    var t = node['@type'];
    if (typeof t === 'string') {
      return t === typeName;
    }

    if (Array.isArray(t)) {
      return t.indexOf(typeName) !== -1;
    }

    return false;
  }

  // ---------------------------------------------------------------------------
  // Identidade (visitor + sessão)
  // ---------------------------------------------------------------------------

  function sessionTimeoutMs() {
    var minutes = (config && config.sessionTimeoutMinutes) || DEFAULT_SESSION_TIMEOUT_MINUTES;
    return minutes * 60 * 1000;
  }

  /** Rotaciona session_id após inatividade (default 72 h, igual ao backend). */
  function maybeRotateSession() {
    var now = Date.now();
    var lastAt = parseInt(readLocal(LS_SESSION_AT) || readCookie(COOKIE_SESSION_AT) || '0', 10);
    var sessionId = readLocal(LS_SESSION) || readCookie(COOKIE_SESSION);

    if (sessionId && lastAt && now - lastAt <= sessionTimeoutMs()) {
      writeLocal(LS_SESSION_AT, String(now));
      writeCookie(COOKIE_SESSION_AT, String(now), Math.ceil(sessionTimeoutMs() / 1000));
      return sessionId;
    }

    var newSessionId = uuidv4();
    var maxAge = Math.ceil(sessionTimeoutMs() / 1000);

    writeLocal(LS_SESSION, newSessionId);
    writeLocal(LS_SESSION_AT, String(now));
    writeCookie(COOKIE_SESSION, newSessionId, maxAge);
    writeCookie(COOKIE_SESSION_AT, String(now), maxAge);

    return newSessionId;
  }

  /** UUID persistente do visitante — compartilhado entre sessões. */
  function getVisitorUid() {
    var existing = readLocal(LS_VISITOR) || readCookie(COOKIE_VISITOR);
    if (existing) {
      writeLocal(LS_VISITOR, existing);
      writeCookie(COOKIE_VISITOR, existing, VISITOR_TTL_SECONDS);
      return existing;
    }

    var uid = uuidv4();
    writeLocal(LS_VISITOR, uid);
    writeCookie(COOKIE_VISITOR, uid, VISITOR_TTL_SECONDS);
    return uid;
  }

  /** session_id compartilhado entre abas (cookie + localStorage). */
  function getSessionId() {
    return maybeRotateSession();
  }

  /**
   * Após conversão confirmada: abre nova sessão e novo pageview
   * para o próximo funil de navegação → compra.
   */
  function startNewBrowsingSessionAfterConversion() {
    var now = Date.now();
    var newSessionId = uuidv4();
    var maxAge = Math.ceil(sessionTimeoutMs() / 1000);

    writeLocal(LS_SESSION, newSessionId);
    writeLocal(LS_SESSION_AT, String(now));
    writeCookie(COOKIE_SESSION, newSessionId, maxAge);
    writeCookie(COOKIE_SESSION_AT, String(now), maxAge);

    currentPageviewId = uuidv4();
    writeCookie(COOKIE_PAGEVIEW, currentPageviewId, maxAge);

    logDebug('Nova sessão após conversão', newSessionId);
  }

  // ---------------------------------------------------------------------------
  // pageview_id — um por carga de página, reaproveitado por AJAX
  // ---------------------------------------------------------------------------

  /**
   * Define o pageview_id da carga atual. Aceita o ID gerado pelo backend (SSR);
   * na ausência, gera um UUID novo. Idempotente dentro da mesma página.
   *
   * @param {string} [providedId]
   * @returns {string}
   */
  function ensurePageviewId(providedId) {
    if (currentPageviewId) {
      return currentPageviewId;
    }

    var normalized = typeof providedId === 'string' ? providedId.trim() : '';
    currentPageviewId = normalized !== '' ? normalized : uuidv4();

    // Cookie de sessão (sem Max-Age) só para correlação server-side na mesma navegação.
    writeCookie(COOKIE_PAGEVIEW, currentPageviewId, Math.ceil(sessionTimeoutMs() / 1000));

    return currentPageviewId;
  }

  /** pageview_id atual (gera sob demanda se init ainda não rodou). */
  function getPageviewId() {
    return ensurePageviewId();
  }

  // ---------------------------------------------------------------------------
  // JSON-LD — detecção semântica de produto (PDP)
  // ---------------------------------------------------------------------------

  /** Expande nós aninhados (@graph, arrays) em lista plana. */
  function flattenJsonLdNodes(value, bucket) {
    if (!value) {
      return;
    }

    if (Array.isArray(value)) {
      value.forEach(function (item) {
        flattenJsonLdNodes(item, bucket);
      });
      return;
    }

    if (typeof value !== 'object') {
      return;
    }

    bucket.push(value);

    if (value['@graph']) {
      flattenJsonLdNodes(value['@graph'], bucket);
    }
  }

  /** Parse de todos os blocos application/ld+json da página. */
  function parseJsonLdNodes() {
    var scripts = document.querySelectorAll('script[type="application/ld+json"]');
    var nodes = [];

    scripts.forEach(function (script) {
      var text = (script.textContent || '').trim();
      if (!text) {
        return;
      }

      try {
        flattenJsonLdNodes(JSON.parse(text), nodes);
      } catch (e) {
        logDebug('JSON-LD inválido ignorado', e);
      }
    });

    return nodes;
  }

  /** Resolve referência @id para objeto inline, se existir no grafo. */
  function resolveNode(ref, nodesById) {
    if (!ref) {
      return null;
    }

    if (typeof ref === 'object') {
      return ref;
    }

    if (typeof ref === 'string' && nodesById[ref]) {
      return nodesById[ref];
    }

    return null;
  }

  /**
   * Encontra o Product principal da página via schema.org:
   * 1) WebPage.mainEntity → Product
   * 2) único Product no grafo (PDP típica Tray etc.)
   *
   * @returns {object|null}
   */
  function findPageProduct() {
    var nodes = parseJsonLdNodes();
    if (nodes.length === 0) {
      return null;
    }

    var nodesById = {};
    nodes.forEach(function (node) {
      if (node['@id']) {
        nodesById[node['@id']] = node;
      }
    });

    var webPages = nodes.filter(function (node) {
      return isType(node, 'WebPage');
    });

    for (var i = 0; i < webPages.length; i += 1) {
      var mainEntity = resolveNode(webPages[i].mainEntity, nodesById);
      if (mainEntity && isType(mainEntity, 'Product')) {
        return mainEntity;
      }
    }

    var products = nodes.filter(function (node) {
      return isType(node, 'Product');
    });

    if (products.length === 1) {
      return products[0];
    }

    // WebPage sem mainEntity Product → não é PDP (categoria, home, etc.)
    if (webPages.length > 0) {
      return null;
    }

    return null;
  }

  /** Extrai identificador do Product: sku → gtin13 → gtin → mpn. */
  function extractSkuFromProduct(product) {
    if (!product || typeof product !== 'object') {
      return null;
    }

    var fields = ['sku', 'gtin13', 'gtin12', 'gtin', 'mpn'];
    for (var i = 0; i < fields.length; i += 1) {
      var value = product[fields[i]];
      if (typeof value === 'string' && value.trim() !== '') {
        return value.trim();
      }
      if (typeof value === 'number') {
        return String(value);
      }
    }

    return null;
  }

  /** Detecção automática de SKU na PDP atual. */
  function detectProductSku() {
    var product = findPageProduct();
    if (!product) {
      return null;
    }

    return extractSkuFromProduct(product);
  }

  // ---------------------------------------------------------------------------
  // URL da API (dev / homolog / prod — origem do script)
  // ---------------------------------------------------------------------------

  /**
   * A API é sempre a mesma origem de onde sdk.js/sdk.min.js foi incluído.
   * Ex.: script em https://api.analytics.agti.eng.br/v1/sdk.min.js → API nesse host.
   */
  function resolveApiBaseUrlFromScript() {
    var current = document.currentScript;
    if (current && current.src && current.src.indexOf('/v1/sdk') !== -1) {
      return new URL(current.src).origin;
    }

    var scripts = document.getElementsByTagName('script');
    for (var i = scripts.length - 1; i >= 0; i -= 1) {
      var src = scripts[i].src || '';
      if (src.indexOf('/v1/sdk') !== -1) {
        return new URL(src).origin;
      }
    }

    throw new Error(
      'SmartVitrines: não foi possível detectar a URL da API. ' +
        'Inclua o script a partir do domínio SmartVitrines (ex.: .../v1/sdk.min.js).',
    );
  }

  // ---------------------------------------------------------------------------
  // HTTP (fetch + Promises)
  // ---------------------------------------------------------------------------

  function apiBaseUrl() {
    if (!apiBaseUrlResolved) {
      apiBaseUrlResolved = resolveApiBaseUrlFromScript();
    }

    return apiBaseUrlResolved;
  }

  /**
   * @param {string} path
   * @param {RequestInit} init
   * @returns {Promise<Response>}
   */
  function request(path, init) {
    var url = apiBaseUrl() + path;

    return fetch(url, init).then(function (response) {
      if (!response.ok) {
        var error = new Error('SmartVitrines API error: ' + response.status);
        error.status = response.status;
        throw error;
      }

      return response;
    });
  }

  // ---------------------------------------------------------------------------
  // API pública
  // ---------------------------------------------------------------------------

  /**
   * Inicializa o SDK. Idempotente.
   *
   * @param {SmartVitrinesConfig} userConfig
   * @returns {Promise<void>}
   */
  function init(userConfig) {
    if (!userConfig || !userConfig.publicKey) {
      return Promise.reject(new Error('SmartVitrines: publicKey is required.'));
    }

    config = {
      publicKey: userConfig.publicKey,
      autoTrack: userConfig.autoTrack !== false,
      autoTrackPageView: userConfig.autoTrackPageView !== false,
      sessionTimeoutMinutes:
        typeof userConfig.sessionTimeoutMinutes === 'number'
          ? userConfig.sessionTimeoutMinutes
          : DEFAULT_SESSION_TIMEOUT_MINUTES,
      debug: Boolean(userConfig.debug),
    };

    // URL da API — síncrono para trackView/trackConversion após init()
    apiBaseUrl();

    // pageview_id: recebido do backend (SSR) ou gerado aqui — antes de qualquer evento.
    ensurePageviewId(userConfig.pageviewId);

    return Promise.resolve().then(function () {
      getVisitorUid();
      getSessionId();

      if (initialized) {
        return;
      }

      initialized = true;

      if (config.autoTrackPageView) {
        trackPageView().catch(function (err) {
          logDebug('page_view automático falhou', err);
        });
      }

      if (config.autoTrack && !autoTrackScheduled) {
        autoTrackScheduled = true;
        scheduleIdle(runAutoTrack);
      }
    });
  }

  /** Auto-track após idle — não compete com LCP/hidratação. */
  function runAutoTrack() {
    var sku = detectProductSku();
    if (!sku) {
      logDebug('Auto-track: PDP/produto não detectado via JSON-LD');
      return;
    }

    trackView(sku).catch(function (err) {
      logDebug('Auto-track falhou', err);
    });
  }

  /**
   * Registra a abertura da página (page_view) com o pageview_id atual.
   *
   * @param {string} [url] URL da página (default location.href)
   * @returns {Promise<{ok: boolean}>}
   */
  function trackPageView(url) {
    return Promise.resolve().then(function () {
      if (!config) {
        throw new Error('SmartVitrines: call init() first.');
      }

      var payload = {
        public_key: config.publicKey,
        session_id: getSessionId(),
        pageview_id: getPageviewId(),
        url: typeof url === 'string' && url.trim() !== '' ? url.trim() : global.location.href,
        timestamp: new Date().toISOString(),
      };

      var visitorUid = getVisitorUid();
      if (visitorUid) {
        payload.visitor_uid = visitorUid;
      }

      return request('/v1/events/page-view', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        credentials: 'omit',
        keepalive: true,
      }).then(function () {
        logDebug('trackPageView enviado', payload.url);
        return { ok: true };
      });
    });
  }

  /**
   * Registra view de produto (PDP) com o pageview_id atual. Sem dedup no cliente —
   * a timeline é completa e o scoring/afinidade deduplicam no backend.
   *
   * @param {string} sku
   * @returns {Promise<TrackViewResult>}
   */
  function trackView(sku) {
    return Promise.resolve().then(function () {
      if (!config) {
        throw new Error('SmartVitrines: call init() first.');
      }

      if (typeof sku !== 'string' || sku.trim() === '') {
        throw new Error('SmartVitrines: sku is required.');
      }

      var payload = {
        public_key: config.publicKey,
        visitor_uid: getVisitorUid(),
        session_id: getSessionId(),
        pageview_id: getPageviewId(),
        sku: sku.trim(),
        url: global.location.href,
        timestamp: new Date().toISOString(),
      };

      return request('/v1/events/view', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        credentials: 'omit',
        keepalive: true,
      }).then(function () {
        logDebug('trackView enviado', payload.sku);
        return { ok: true };
      });
    });
  }

  /**
   * Registra clique em produto recomendado (estatística; não altera afinidade).
   *
   * @param {string} sku
   * @returns {Promise<{ok: boolean}>}
   */
  function trackClick(sku) {
    return Promise.resolve().then(function () {
      if (!config) {
        throw new Error('SmartVitrines: call init() first.');
      }

      if (typeof sku !== 'string' || sku.trim() === '') {
        throw new Error('SmartVitrines: sku is required.');
      }

      var payload = {
        public_key: config.publicKey,
        session_id: getSessionId(),
        pageview_id: getPageviewId(),
        sku: sku.trim(),
        url: global.location.href,
        timestamp: new Date().toISOString(),
      };

      var visitorUid = getVisitorUid();
      if (visitorUid) {
        payload.visitor_uid = visitorUid;
      }

      return request('/v1/events/click', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      }).then(function () {
        logDebug('trackClick enviado', sku.trim());
        return { ok: true };
      });
    });
  }

  /**
   * Registra add to cart (funil Intelligence) com o pageview_id atual.
   * Aceita SKU string ou objeto { sku, quantity }.
   *
   * @param {string|{sku: string, quantity?: number}} skuOrOptions
   * @returns {Promise<{ok: boolean}>}
   */
  function trackAddToCart(skuOrOptions) {
    return Promise.resolve().then(function () {
      if (!config) {
        throw new Error('SmartVitrines: call init() first.');
      }

      var sku = '';
      var quantity = 1;
      if (skuOrOptions && typeof skuOrOptions === 'object') {
        sku = typeof skuOrOptions.sku === 'string' ? skuOrOptions.sku : '';
        quantity = typeof skuOrOptions.quantity === 'number' && skuOrOptions.quantity > 0
          ? skuOrOptions.quantity
          : 1;
      } else if (typeof skuOrOptions === 'string') {
        sku = skuOrOptions;
      }

      if (sku.trim() === '') {
        throw new Error('SmartVitrines: sku is required.');
      }

      var payload = {
        public_key: config.publicKey,
        session_id: getSessionId(),
        pageview_id: getPageviewId(),
        sku: sku.trim(),
        quantity: quantity,
        url: global.location.href,
        timestamp: new Date().toISOString(),
      };

      var visitorUid = getVisitorUid();
      if (visitorUid) {
        payload.visitor_uid = visitorUid;
      }

      return request('/v1/events/add-to-cart', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      }).then(function () {
        logDebug('trackAddToCart enviado', payload.sku);
        return { ok: true };
      });
    });
  }

  /**
   * Enfileira conversão (pedido) para processamento assíncrono no backend.
   *
   * @param {string} orderRef
   * @returns {Promise<{ok: boolean}>}
   */
  function trackConversion(orderRef) {
    return Promise.resolve().then(function () {
      if (!config) {
        throw new Error('SmartVitrines: call init() first.');
      }

      if (typeof orderRef !== 'string' || orderRef.trim() === '') {
        throw new Error('SmartVitrines: orderRef is required.');
      }

      var payload = {
        public_key: config.publicKey,
        session_id: getSessionId(),
        order_ref: orderRef.trim(),
        timestamp: new Date().toISOString(),
      };

      return request('/v1/events/conversion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        credentials: 'omit',
        keepalive: true,
      }).then(function () {
        logDebug('trackConversion enviado', orderRef.trim());
        return { ok: true };
      });
    });
  }

  /**
   * Busca SKUs recomendados para um produto de referência.
   *
   * @param {string} sku
   * @param {number} [limit=20]
   * @returns {Promise<string[]>}
   */
  function getRecommendations(sku, limit) {
    return Promise.resolve().then(function () {
      if (!config) {
        throw new Error('SmartVitrines: call init() first.');
      }

      var normalizedSku = String(sku || '').trim();
      if (!normalizedSku) {
        throw new Error('SmartVitrines: sku is required.');
      }

      var safeLimit = typeof limit === 'number' && limit > 0 ? limit : 20;
      var query =
        '/v1/recommendations?public_key=' +
        encodeURIComponent(config.publicKey) +
        '&sku=' +
        encodeURIComponent(normalizedSku) +
        '&limit=' +
        encodeURIComponent(String(safeLimit)) +
        '&session_id=' +
        encodeURIComponent(getSessionId()) +
        '&pageview_id=' +
        encodeURIComponent(getPageviewId());

      return request(query, {
        method: 'GET',
        credentials: 'omit',
      }).then(function (response) {
        return response.json();
      }).then(function (body) {
        return Array.isArray(body.skus) ? body.skus : [];
      });
    });
  }

  // ---------------------------------------------------------------------------
  // Bootstrap + fila de comandos (snippet async-safe)
  // ---------------------------------------------------------------------------

  var queued = (global.SmartVitrines && global.SmartVitrines.q) || [];
  var initPromise = Promise.resolve();

  global.SmartVitrines = {
    version: SDK_VERSION,
    init: init,
    getPageviewId: getPageviewId,
    trackPageView: trackPageView,
    trackView: trackView,
    trackClick: trackClick,
    trackAddToCart: trackAddToCart,
    trackConversion: trackConversion,
    getRecommendations: getRecommendations,
  };

  queued.forEach(function (item) {
    if (!item || !item.length) {
      return;
    }

    var method = item[0];
    var args = item.slice(1);

    if (method === 'init' && typeof init === 'function') {
      initPromise = init.apply(null, args).catch(function (err) {
        logDebug('init queue error', err);
      });
    }
  });

  queued.forEach(function (item) {
    if (!item || !item.length) {
      return;
    }

    var method = item[0];
    var args = item.slice(1);

    if (method === 'trackConversion' && typeof trackConversion === 'function') {
      initPromise
        .then(function () {
          return trackConversion.apply(null, args);
        })
        .catch(function (err) {
          logDebug('trackConversion queue error', err);
        });
    }

    if (method === 'trackPageView' && typeof trackPageView === 'function') {
      initPromise
        .then(function () {
          return trackPageView.apply(null, args);
        })
        .catch(function (err) {
          logDebug('trackPageView queue error', err);
        });
    }

    if (method === 'trackClick' && typeof trackClick === 'function') {
      initPromise
        .then(function () {
          return trackClick.apply(null, args);
        })
        .catch(function (err) {
          logDebug('trackClick queue error', err);
        });
    }

    if (method === 'trackAddToCart' && typeof trackAddToCart === 'function') {
      initPromise
        .then(function () {
          return trackAddToCart.apply(null, args);
        })
        .catch(function (err) {
          logDebug('trackAddToCart queue error', err);
        });
    }
  });
})(window, document);
