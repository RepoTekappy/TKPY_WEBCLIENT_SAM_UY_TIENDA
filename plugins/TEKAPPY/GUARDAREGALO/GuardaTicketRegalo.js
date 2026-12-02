/**
 * TEKAPPY - Guarda descuento funcionario vs Ticket Regalo  (v1.9-UY, Samsonite Uruguay)
 * ---------------------------------------------------------------------------------------
 * PROBLEMA (folios 6308382 y 6308398, Saxoline Parque Arauco):
 *   Al presionar "Ticket Regalo" Prism guarda el documento (PUT gift_receipt_type) y
 *   recalcula los items. En los items que tienen PROMOCION + DESCUENTO FUNCIONARIO
 *   se pierde el descuento funcionario (el item vuelve al precio de la promo) y el
 *   total del documento NO se recalcula. CALLCREATEFE factura ese detalle -> boleta
 *   con lineas que no suman el total.
 *
 * QUE HACE ESTE PLUGIN (no cambia ninguna otra logica):
 *   1) Al abrir Ticket Regalo (y en cada boton de impresion de regalo), ANTES de que
 *      Prism guarde, toma una "foto" de los precios de los items del documento.
 *      Solo toma la foto si el documento esta cuadrado (suma items = total).
 *   2) Al presionar "Imprimir y actualizar" / "Actualizar", ANTES de facturar
 *      (este hook corre antes que ConfigFE y DescuentoFuncionario porque se carga primero):
 *        - Si no hubo Ticket Regalo en este documento -> no hace nada.
 *        - Si los precios siguen iguales a la foto -> no hace nada.
 *        - Si un item con descuento funcionario cambio de precio -> le vuelve a aplicar
 *          el mismo PUT que hace DescuentoFuncionario.js (manual_disc_value = precio de
 *          la foto, motivo DCTOFUNCIONARIO, mismas comisiones 4 y 5).
 *          Repara solo items que en la foto tenian descuento DCTOFUNCIONARIO (en MX NOTE5 guarda el
 *          texto de la promocion, no el cupon, por eso no se usa note5); si cambio
 *          un item sin cupon funcionario, bloquea. Cubre promo de precio y de porcentaje.
 *        - Vuelve a leer el documento. Si quedo cuadrado -> deja continuar la facturacion.
 *          Si no -> BLOQUEA la facturacion con un mensaje (no se emite una boleta mala).
 *
 *   - No usa SQL ni toca la base de datos directamente: solo la REST de Prism.
 *   - Para desactivarlo sin quitar el archivo: window.TkpGuardaRegalo.activo = false
 *     (o quitar el script de customizations.html).
 *   - Registra todo en el log de ventas (TkpLogVenta) si esta instalado, y en consola.
 *
 * La verificacion se registra PRIMERA en la lista de hooks (unshift), aunque el script quede mas abajo
 * en customizations.html, para correr antes de ConfigFE.js / DescuentoFuncionario.js (CALLCREATEFE).
 * Igual se recomienda ponerlo al inicio de customizations.html.
 */
(function () {
  "use strict";

  var VERSION = "1.9-UY";
  var CLAVE = "TKP_GUARDA_REGALO";

  window.TkpGuardaRegalo = window.TkpGuardaRegalo || {};
  if (window.TkpGuardaRegalo.activo === undefined) window.TkpGuardaRegalo.activo = true;
  window.TkpGuardaRegalo.version = VERSION;
  // Tolerancia de montos segun moneda: Chile (CLP) = 1; Mexico / Uruguay (con centavos) = 0.05
  if (window.TkpGuardaRegalo.tolMonto === undefined) window.TkpGuardaRegalo.tolMonto = 0.05;
  var TOL = function () { return window.TkpGuardaRegalo.tolMonto; };

  // ------------------------------------------------------------------ utilidades
  var log = function (sid, accion, detalle) {
    try { console.log("[GuardaTicketRegalo] " + accion + " | " + detalle); } catch (e) { }
    try {
      if (window.TkpLogVenta && typeof window.TkpLogVenta.registrar === "function") {
        window.TkpLogVenta.registrar(sid || "", accion, "[GuardaRegalo] " + detalle);
      }
    } catch (e) { }
  };

  var num = function (v) { var n = parseFloat(v); return isNaN(n) ? 0 : n; };

  var sidDocumento = function ($injector) {
    try {
      if ($injector.has("$stateParams")) {
        var sp = $injector.get("$stateParams");
        if (sp && sp.document_sid) return String(sp.document_sid);
      }
    } catch (e) { }
    try {
      var eds = $injector.has("ExternalDataService") ? $injector.get("ExternalDataService") : null;
      if (eds && eds.scope && eds.scope.document && eds.scope.document.sid) return String(eds.scope.document.sid);
    } catch (e) { }
    var m = (window.location.hash || "").match(/docs\/(\d+)/);
    return m ? m[1] : "";
  };

  var headers = function () {
    return {
      Accept: "application/json, text/plain, */*",
      "Auth-Session": sessionStorage.getItem("PRISMAUTH") || ""
    };
  };

  var primerRegistro = function (data) {
    if (angular.isArray(data)) return data[0];
    if (data && angular.isArray(data.data)) return data.data[0];
    return data;
  };

  // Lee cabecera + items del documento directo desde la REST (sin cache de pantalla)
  var leerDocumento = function ($http, sid) {
    var url = "/v1/rest/document/" + sid +
      "?cols=sid,status,transaction_total_amt,sale_total_tax_amt," +
      "item.sid,item.alu,item.item_type,item.quantity,item.price,item.note5," +
      "item.commission4_amount,item.commission5_amount,item.row_version";
    return $http({ method: "GET", url: url, headers: headers() }).then(function (r) {
      var doc = primerRegistro(r.data);
      if (!doc) throw "documento no encontrado";
      var items = doc.items || doc.item || [];
      var suma = 0;
      items.forEach(function (it) { suma += num(it.price) * num(it.quantity); });
      return {
        sid: String(doc.sid),
        status: doc.status,
        total: num(doc.transaction_total_amt),
        iva: num(doc.sale_total_tax_amt),
        suma: Math.round(suma * 100) / 100, // 2 decimales (MXN con centavos)
        items: items
      };
    });
  };

  var cuadra = function (doc) {
    // redondeo: hasta 1 peso por unidad vendida (items con cantidad > 1 multiplican el redondeo del precio unitario)
    var unidades = 0;
    doc.items.forEach(function (it) { unidades += Math.max(1, Math.abs(num(it.quantity))); });
    var tolerancia = Math.max(1, unidades) * TOL();
    return Math.abs(doc.total - doc.suma) <= tolerancia;
  };

  var leerFoto = function () {
    try { return JSON.parse(sessionStorage.getItem(CLAVE) || "null"); } catch (e) { return null; }
  };

  // Registra en el log las filas de descuento de un item (solo lectura, nunca falla)
  var logDescuentosItem = function ($http, sid, it, momento) {
    var url = "/v1/rest/document/" + sid + "/item/" + it.sid + "/discount" +
      "?cols=disc_pos,disc_type,disc_value,disc_reason,disc_source,prev_price,new_price,new_disc_amt";
    return $http({ method: "GET", url: url, headers: headers() }).then(function (r) {
      var filas = angular.isArray(r.data) ? r.data : (r.data && angular.isArray(r.data.data) ? r.data.data : []);
      log(sid, "PROCESO", "descuentos " + momento + " | " + it.alu + " | " + filas.map(function (d) {
        return "pos " + d.disc_pos + " " + d.disc_reason + " tipo " + d.disc_type + " valor " + d.disc_value +
          " (" + d.prev_price + " -> " + d.new_price + ")";
      }).join(" ; "));
    }).catch(function () { });
  };

  // Registra un handler y lo deja PRIMERO en la lista, aunque el script se cargue despues de otros plugins
  // (el dispatcher de Prism ejecuta los before_ en el orden de la lista).
  var registrarPrimero = function (eventos, handler) {
    eventos.forEach(function (ev) {
      var lista = ButtonHooksManager[ev];
      if (!angular.isArray(lista)) { ButtonHooksManager.addHandler(ev, handler); return; }
      lista.unshift(handler);
    });
  };

  // ------------------------------------------------------------------ DIAGNOSTICO DE CAMPOS (v1.4)
  // Guarda TODOS los campos de cabecera, items y descuentos (REST cols=*, solo lectura) para
  // saber exactamente que campos cambia el Ticket Regalo. No modifica nada.
  var CLAVE_DET = "TKP_GUARDA_REGALO_DET";
  var IGNORAR = { row_version: 1, modified_datetime: 1, modified_by: 1, link: 1, hrefs: 1, post_date: 1 };
  var arr = function (data) {
    if (angular.isArray(data)) return data;
    if (data && angular.isArray(data.data)) return data.data;
    return data ? [data] : [];
  };
  var leerDetalleCompleto = function ($http, $q, sid) {
    var det = { cab: null, items: {}, discs: {} };
    return $http({ method: "GET", url: "/v1/rest/document/" + sid + "?cols=*", headers: headers() }).then(function (r) {
      det.cab = arr(r.data)[0] || {};
      delete det.cab.items; delete det.cab.item; delete det.cab.tenders; delete det.cab.tender;
      return $http({ method: "GET", url: "/v1/rest/document/" + sid + "/item?cols=*", headers: headers() });
    }).then(function (r) {
      var items = arr(r.data);
      items.forEach(function (it) { det.items[it.sid] = it; });
      return $q.all(items.map(function (it) {
        return $http({ method: "GET", url: "/v1/rest/document/" + sid + "/item/" + it.sid + "/discount?cols=*", headers: headers() })
          .then(function (rd) { det.discs[it.sid] = arr(rd.data); }, function () { det.discs[it.sid] = []; });
      }));
    }).then(function () { return det; });
  };
  var difCampos = function (a, b) {
    var dif = [], k;
    a = a || {}; b = b || {};
    var claves = {};
    for (k in a) claves[k] = 1;
    for (k in b) claves[k] = 1;
    for (k in claves) {
      if (IGNORAR[k]) continue;
      var va = a[k], vb = b[k];
      if (typeof va === "object" || typeof vb === "object") continue;
      if (String(va) !== String(vb)) dif.push(k + ": " + va + " -> " + vb);
    }
    return dif;
  };
  var registrarDiferencias = function ($http, $q, sid, momento) {
    var antes;
    try { antes = JSON.parse(sessionStorage.getItem(CLAVE_DET) || "null"); } catch (e) { antes = null; }
    if (!antes || antes.sid !== sid) return $q.when();
    return leerDetalleCompleto($http, $q, sid).then(function (ahora) {
      var d = difCampos(antes.det.cab, ahora.cab);
      log(sid, "PROCESO", "CAMPOS " + momento + " | CABECERA | " + (d.length ? d.join(" | ") : "sin cambios"));
      Object.keys(ahora.items).forEach(function (isid) {
        var it = ahora.items[isid];
        var di = difCampos(antes.det.items[isid], it);
        log(sid, "PROCESO", "CAMPOS " + momento + " | ITEM " + it.alu + " (" + isid + ") | " + (di.length ? di.join(" | ") : "sin cambios"));
        var pos = function (lista) { var m = {}; (lista || []).forEach(function (x) { m[x.disc_pos + "|" + x.disc_reason] = x; }); return m; };
        var pa = pos(antes.det.discs[isid]), pb = pos(ahora.discs[isid]);
        var claves = {}; Object.keys(pa).forEach(function (k) { claves[k] = 1; }); Object.keys(pb).forEach(function (k) { claves[k] = 1; });
        Object.keys(claves).forEach(function (k) {
          if (!pa[k]) { log(sid, "PROCESO", "CAMPOS " + momento + " | DESC NUEVO " + it.alu + " pos " + k + " | " + JSON.stringify(pb[k])); return; }
          if (!pb[k]) { log(sid, "PROCESO", "CAMPOS " + momento + " | DESC ELIMINADO " + it.alu + " pos " + k + " | " + JSON.stringify(pa[k])); return; }
          var dd = difCampos(pa[k], pb[k]);
          if (dd.length) log(sid, "PROCESO", "CAMPOS " + momento + " | DESC " + it.alu + " pos " + k + " | sid " + pa[k].sid + " -> " + pb[k].sid + " | " + dd.join(" | "));
        });
      });
    }).catch(function (err) {
      log(sid, "PROCESO_ERR", "no se pudo comparar campos: " + (err && err.status ? "HTTP " + err.status : err));
    });
  };

  // Comparacion ESTRICTA contra la foto completa (v1.5): campos de montos de cabecera, items y descuentos.
  // Devuelve la lista de diferencias (vacia = venta identica a antes del Ticket Regalo).
  var CAMPOS_CAB = ["transaction_total_amt", "transaction_subtotal", "sale_subtotal", "sale_total_tax_amt",
    "total_discount_amt", "sold_qty"];
  var CAMPOS_ITEM = ["quantity", "price", "original_price", "tax_amount", "discount_amt", "discount_perc",
    "total_discount_amount", "total_discount_percent"];
  var CAMPOS_DESC = ["disc_value", "disc_type", "prev_price", "new_price", "new_disc_amt", "new_disc_ext_amt"];
  var difMontos = function (antes, ahora) {
    var dif = [];
    var cmp = function (pref, a, b, campos) {
      campos.forEach(function (c) {
        if (!a || !b || a[c] === undefined || b[c] === undefined) return;   // campo no expuesto: no se compara
        if (Math.abs(num(a[c]) - num(b[c])) > TOL() && String(a[c]) !== String(b[c])) dif.push(pref + c + ": " + a[c] + " -> " + b[c]);
      });
    };
    cmp("CABECERA ", antes.cab, ahora.cab, CAMPOS_CAB);
    Object.keys(antes.items).forEach(function (isid) {
      var ia = antes.items[isid], ib = ahora.items[isid];
      if (!ib) { dif.push("ITEM " + ia.alu + " eliminado"); return; }
      cmp("ITEM " + ia.alu + " ", ia, ib, CAMPOS_ITEM);
      var porPos = function (l) { var m = {}; (l || []).forEach(function (x) { m[x.disc_pos + "|" + x.disc_reason] = x; }); return m; };
      var da = porPos(antes.discs[isid]), db = porPos(ahora.discs[isid]);
      // Las filas de descuento se comparan pero NO bloquean (son internas de Prism; la boleta usa los
      // montos del item y de la cabecera). Se informan en el log como AVISO.
      var avisos = [];
      Object.keys(da).forEach(function (k) {
        if (!db[k]) { avisos.push("DESC " + ia.alu + " " + k + " eliminado"); return; }
        var antesLen = dif.length;
        cmp("DESC " + ia.alu + " " + k + " ", da[k], db[k], CAMPOS_DESC);
        avisos = avisos.concat(dif.splice(antesLen));
      });
      Object.keys(db).forEach(function (k) { if (!da[k]) avisos.push("DESC " + ia.alu + " " + k + " nuevo"); });
      if (avisos.length) dif.avisos = (dif.avisos || []).concat(avisos);
    });
    Object.keys(ahora.items).forEach(function (isid) { if (!antes.items[isid]) dif.push("ITEM nuevo " + ahora.items[isid].alu); });
    return dif;
  };
  // Lee el detalle actual y lo compara con la foto completa. Resuelve con la lista de diferencias,
  // o null si no hay foto completa para comparar.
  var compararConFoto = function ($http, $q, sid) {
    var antes;
    try { antes = JSON.parse(sessionStorage.getItem(CLAVE_DET) || "null"); } catch (e) { antes = null; }
    if (!antes || antes.sid !== sid) return $q.when(null);
    return leerDetalleCompleto($http, $q, sid).then(function (ahora) {
      var dif = difMontos(antes.det, ahora);
      if (dif.avisos && dif.avisos.length) log(sid, "PROCESO", "AVISO filas de descuento distintas a la foto (no bloquea): " + dif.avisos.join(" | "));
      return dif;
    });
  };

  // v1.9-MX: un item es "de funcionario" si en la foto completa tenia una fila de descuento
  // DCTOFUNCIONARIO. (En Mexico NOTE5 trae el texto de la promocion, ej. "40% 6 A 12 13 AL 17 DE
  // NOVIEMBRE 2026 MEX", por lo que note5 no sirve para identificar el cupon funcionario.)
  var esItemFuncionario = function (sid, isid) {
    var antes;
    try { antes = JSON.parse(sessionStorage.getItem(CLAVE_DET) || "null"); } catch (e) { antes = null; }
    if (!antes || antes.sid !== sid || !antes.det || !antes.det.discs) return false;
    return (antes.det.discs[isid] || []).some(function (d) { return d.disc_reason === "DCTOFUNCIONARIO"; });
  };

  // ------------------------------------------------------------------ 1) FOTO antes de Ticket Regalo
  var tomarFoto = ["$q", "$http", "$injector", function ($q, $http, $injector) {
    var deferred = $q.defer();
    if (!window.TkpGuardaRegalo.activo) { deferred.resolve(); return deferred.promise; }

    var sid = sidDocumento($injector);
    if (!sid) { deferred.resolve(); return deferred.promise; }

    leerDocumento($http, sid).then(function (doc) {
      var foto = leerFoto();
      if (!cuadra(doc)) {
        // Documento ya descuadrado (ej. segundo clic en Ticket Regalo): se conserva la foto anterior
        log(sid, "PROCESO", "foto NO actualizada: documento descuadrado (total " + doc.total +
          " / suma items " + doc.suma + ")" + (foto && foto.sid === sid ? ", se mantiene foto anterior" : ", sin foto previa"));
        return;
      }
      var precios = {};
      doc.items.forEach(function (it) {
        precios[it.sid] = { price: num(it.price), qty: num(it.quantity), alu: it.alu };
      });
      sessionStorage.setItem(CLAVE, JSON.stringify({ sid: sid, total: doc.total, iva: doc.iva, items: precios, fecha: new Date().toISOString() }));
      log(sid, "PROCESO", "foto tomada antes de Ticket Regalo | total " + doc.total + " | items " + doc.items.length);
      return leerDetalleCompleto($http, $q, sid).then(function (det) {
        sessionStorage.setItem(CLAVE_DET, JSON.stringify({ sid: sid, det: det }));
        log(sid, "PROCESO", "foto de campos completa guardada (cabecera, " + Object.keys(det.items).length + " items y sus descuentos)");
      });
    }).catch(function (err) {
      log(sid, "PROCESO_ERR", "no se pudo tomar la foto: " + (err && err.status ? "HTTP " + err.status : err));
    }).finally(function () {
      deferred.resolve(); // nunca bloquea el Ticket Regalo
    });
    return deferred.promise;
  }];

  ButtonHooksManager.addHandler(
    ["before_navPosTendeGiftReceipts",
     "before_posGiftReceiptItemsPrint1ToAll",
     "before_posGiftReceiptItemsPrint1To1",
     "before_posGiftReceiptItemsPrintSelection"],
    tomarFoto
  );

  // ------------------------------------------------------------------ 2) VERIFICAR / REPARAR antes de facturar
  var verificarAntesDeFacturar = ["$q", "$http", "$injector", function ($q, $http, $injector) {
    var deferred = $q.defer();
    if (!window.TkpGuardaRegalo.activo) { deferred.resolve(); return deferred.promise; }

    var sid = sidDocumento($injector);
    var foto = leerFoto();

    // Solo actua si en ESTE documento se uso Ticket Regalo
    if (!sid || !foto || foto.sid !== sid) { deferred.resolve(); return deferred.promise; }

    var toast = $injector.has("Toast") ? $injector.get("Toast") : null;
    var loader = null;
    var cerrarLoader = function () { try { if (loader && loader.close) loader.close(); } catch (e) { } loader = null; };
    var bloquear = function (motivo) {
      cerrarLoader();
      log(sid, "MENSAJE", "FACTURACION BLOQUEADA: " + motivo);
      try {
        if (toast) toast.Error("Descuento funcionario",
          "La boleta NO se emitio para evitar un descuadre de precios. Presione Regresar, quite el cupon funcionario, " +
          "elimine y vuelva a ingresar el producto afectado, agregue nuevamente el cupon y pague SIN presionar Ticket Regalo " +
          "(puede reimprimirlo despues desde la transaccion).", null, null, null, true);
      } catch (e) { }
      deferred.reject();
    };

    leerDocumento($http, sid).then(function (doc) {
      // Si el total cambio desde la foto, el documento se modifico a proposito despues: la foto ya no sirve
      if (Math.abs(doc.total - foto.total) > TOL()) {
        log(sid, "PROCESO", "foto descartada: el total cambio (" + foto.total + " -> " + doc.total + ")");
        sessionStorage.removeItem(CLAVE);
        deferred.resolve();
        return;
      }

      // Items cuyo precio cambio respecto a la foto
      var cambiados = doc.items.filter(function (it) {
        var f = foto.items[it.sid];
        return f && f.qty === num(it.quantity) && Math.abs(f.price - num(it.price)) > TOL() / 2;
      });

      if (!cambiados.length) {
        compararConFoto($http, $q, sid).then(function (dif) {
          if (dif && dif.length) {
            bloquear("precios iguales pero otros campos distintos a la foto: " + dif.join(" | "));
            return;
          }
          log(sid, "PROCESO", "verificacion OK: venta igual a la foto (total " + doc.total + ", suma items " + doc.suma + ")" +
            (dif ? " | validacion campo a campo OK" : ""));
          deferred.resolve();
        }, function (err) {
          bloquear("no se pudo validar campo a campo: " + (err && err.status ? "HTTP " + err.status : err));
        });
        return;
      }

      // Se repara cualquier item CON CUPON FUNCIONARIO que cambio de precio, volviendo al precio de la foto.
      // Patrones vistos: promo de PRECIO -> el item vuelve al precio de la promo (pierde el funcionario);
      //                  promo de PORCENTAJE -> el % se aplica de nuevo sobre el precio funcionario (doble descuento).
      // Items cambiados SIN cupon funcionario no se tocan: se bloquea.
      var reparables = [], noReparables = [];
      cambiados.forEach(function (it) {
        if (esItemFuncionario(sid, it.sid) && num(it.commission4_amount) > 0) reparables.push(it);
        else noReparables.push(it);
      });

      log(sid, "PROCESO", "DESCUADRE detectado tras Ticket Regalo | total " + doc.total + " | suma items " + doc.suma +
        " | items cambiados: " + cambiados.map(function (it) {
          return it.alu + " " + foto.items[it.sid].price + " -> " + num(it.price);
        }).join(" ; "));

      if (noReparables.length) {
        bloquear("items cambiados no reparables: " + noReparables.map(function (it) { return it.alu; }).join(", "));
        return;
      }

      // Diagnostico: descuentos de cada item cambiado tal como quedaron despues del Ticket Regalo
      cambiados.forEach(function (it) { logDescuentosItem($http, sid, it, "tras Ticket Regalo"); });
      var diagnostico = registrarDiferencias($http, $q, sid, "tras Ticket Regalo");

      try {
        var ns = $injector.has("NotificationService") ? $injector.get("NotificationService") : null;
        if (ns && ns.ajaxLoader) loader = ns.ajaxLoader("Validando descuentos", "Reaplicando descuento funcionario...");
      } catch (e) { }

      // Reaplica el mismo PUT que hace DescuentoFuncionario.js, item por item.
      // v1.6: cada PUT lee ANTES el row_version actual del item (al reparar un item Prism recalcula la
      // venta completa y cambia el row_version de los demas -> con el valor viejo Prism responde 404
      // "Record not found for update"). Se repite en pasadas (max. MAX_PASADAS) hasta que todos los
      // items con cupon funcionario queden con el precio de la foto.
      var MAX_PASADAS = 3;
      var leerItem = function (isid) {
        return $http({ method: "GET", headers: headers(),
          url: "/v1/rest/document/" + sid + "/item/" + isid + "?cols=sid,alu,row_version,price,quantity,note5,commission4_amount,commission5_amount" })
          .then(function (r) { return arr(r.data)[0]; });
      };
      var reparaItem = function (isid, intento) {
        var f = foto.items[isid];
        return leerItem(isid).then(function (it) {
          if (!it) throw "item " + isid + " no encontrado";
          if (Math.abs(f.price - num(it.price)) <= TOL() / 2) return;   // ya quedo bien (lo arreglo el recalculo de otro item)
          var datos = {
            commission4_amount: num(it.commission4_amount),
            commission5_amount: num(it.commission5_amount),
            manual_disc_value: f.price,
            manual_disc_type: 0,
            manual_disc_reason: "DCTOFUNCIONARIO"
          };
          log(sid, "PROCESO", "reaplicando DCTOFUNCIONARIO | " + it.alu + " | row_version " + it.row_version + " | " + JSON.stringify(datos));
          return $http({ method: "PUT", headers: headers(), data: [datos],
            url: "/v1/rest/document/" + sid + "/item/" + isid + "?filter=row_version,eq," + it.row_version })
            .catch(function (err) {
              // row_version cambio entre la lectura y el PUT: se reintenta una vez con el valor nuevo
              if (err && err.status === 404 && !intento) {
                log(sid, "PROCESO", "row_version cambio en " + it.alu + ", reintentando");
                return reparaItem(isid, 1);
              }
              throw err;
            });
        });
      };
      var pendientes = function (d) {
        return d.items.filter(function (it) {
          var f = foto.items[it.sid];
          return f && f.qty === num(it.quantity) && Math.abs(f.price - num(it.price)) > TOL() / 2 &&
            esItemFuncionario(sid, it.sid) && num(it.commission4_amount) > 0;
        });
      };
      var pasada = function (n) {
        return leerDocumento($http, sid).then(function (d) {
          var lista = pendientes(d);
          if (!lista.length || n > MAX_PASADAS) return;
          log(sid, "PROCESO", "pasada " + n + " de reparacion | items: " + lista.map(function (it) { return it.alu; }).join(", "));
          var c = $q.when();
          lista.forEach(function (it) { c = c.then(function () { return reparaItem(it.sid); }); });
          return c.then(function () { return pasada(n + 1); });
        });
      };
      // v1.8: al aplicar el descuento manual Prism ELIMINA las filas de promocion del item. El flujo
      // normal de DescuentoFuncionario.js las vuelve a insertar con la funcion existente
      // api-arpis setItemDiscountPrismFunc (mismo criterio: origen RPS, motivo distinto de
      // PUT_MANUAL_ITEM y DCTOFUNCIONARIO). Aqui se llama a esa MISMA funcion con las filas de la foto
      // que hayan desaparecido, para que el item quede con sus 2 registros como antes del Ticket Regalo.
      var restaurarPromos = function () {
        var antes;
        try { antes = JSON.parse(sessionStorage.getItem(CLAVE_DET) || "null"); } catch (e) { antes = null; }
        if (!antes || antes.sid !== sid) return $q.when();
        return leerDetalleCompleto($http, $q, sid).then(function (ahora) {
          var faltantes = [];
          Object.keys(antes.det.discs).forEach(function (isid) {
            var actuales = (ahora.discs[isid] || []).map(function (d) { return d.disc_reason; });
            (antes.det.discs[isid] || []).forEach(function (d) {
              if (d.origin_application === "RPS" && d.disc_reason !== "PUT_MANUAL_ITEM" && d.disc_reason !== "DCTOFUNCIONARIO" &&
                  actuales.indexOf(d.disc_reason) < 0) {
                faltantes.push(d);
              }
            });
          });
          if (!faltantes.length) {
            log(sid, "PROCESO", "filas de promocion intactas: no hay nada que reinsertar");
            return;
          }
          log(sid, "PROCESO", "reinsertando " + faltantes.length + " fila(s) de promocion con setItemDiscountPrismFunc | " +
            faltantes.map(function (d) { return d.disc_reason + " item " + d.doc_item_sid + " (" + d.prev_price + " -> " + d.new_price + ")"; }).join(" ; "));
          return $http({
            url: "/api-arpis/Api.php?url=setItemDiscountPrismFunc",
            method: "POST",
            data: JSON.stringify({ descuentos: faltantes, sid: sid }),
            headers: { "accept": "application/json; charset=utf-8;", "Content-Type": "application/json" }
          }).then(function (r) {
            log(sid, "PROCESO_OK", "promociones reinsertadas | respuesta " + JSON.stringify(r && r.data));
          });
        });
      };

      var cadena = diagnostico.then(function () { return pasada(1); }).then(restaurarPromos);

      cadena.then(function () {
        return leerDocumento($http, sid);
      }).then(function (doc2) {
        var malos = doc2.items.filter(function (it) {
          var f = foto.items[it.sid];
          return f && f.qty === num(it.quantity) && Math.abs(f.price - num(it.price)) > TOL() / 2;
        });
        var ivaOk = foto.iva === undefined || Math.abs(doc2.iva - foto.iva) <= TOL();
        if (!malos.length && cuadra(doc2) && Math.abs(doc2.total - foto.total) <= TOL() && ivaOk) {
          // Validacion estricta campo a campo contra la foto completa
          return compararConFoto($http, $q, sid).then(function (dif) {
            if (dif && dif.length) {
              bloquear("despues de reaplicar quedan campos distintos a la foto: " + dif.join(" | "));
              return;
            }
            cerrarLoader();
            log(sid, "PROCESO_OK", "descuento funcionario reaplicado | valores iguales a antes del Ticket Regalo | total " + doc2.total + " (antes " + foto.total + ") | IVA " + doc2.iva + " (antes " + foto.iva + ") | suma items " + doc2.suma +
              (dif ? " | validacion campo a campo OK" : " | sin foto completa: validado total, IVA y precios"));
            deferred.resolve();
          });
        } else {
          reparables.forEach(function (it) { logDescuentosItem($http, sid, it, "despues de reaplicar"); });
          bloquear("despues de reaplicar: total " + doc2.total + " (antes " + foto.total + ") / IVA " + doc2.iva + " (antes " + foto.iva + ") / suma items " + doc2.suma);
        }
      }).catch(function (err) {
        bloquear("error al reaplicar: " + (err && err.status ? "HTTP " + err.status : err));
      });

    }).catch(function (err) {
      // Si no se puede leer el documento no se sabe si esta bien: se bloquea para no emitir una boleta mala
      bloquear("no se pudo leer el documento: " + (err && err.status ? "HTTP " + err.status : err));
    });

    return deferred.promise;
  }];

  registrarPrimero(["before_navPosTenderPrintUpdate", "before_navPosTenderUpdateOnly"], verificarAntesDeFacturar);

  try { console.log("[GuardaTicketRegalo] v" + VERSION + " cargado"); } catch (e) { }
})();
