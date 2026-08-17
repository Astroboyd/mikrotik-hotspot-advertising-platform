<?php
// config/app.php

define("APP_NAME", "MarfiNet Ads");

/*
|--------------------------------------------------------------------------
| Portal público por WireGuard
|--------------------------------------------------------------------------
| Esta es la URL que abre el visitante antes de tener internet.
| El MikroTik llega a este servidor por WireGuard, independientemente del proveedor VPS.
*/
define("APP_URL", "https://novetec.marfinet.mx");

/*
|--------------------------------------------------------------------------
| Login real del HotSpot
|--------------------------------------------------------------------------
| Esta URL la usa el teléfono después de ver el video para autenticarse
| contra el MikroTik local.
|
| IMPORTANTE:
| No debe ser 10.99.0.2.
| 10.99.0.2 es la IP WireGuard del MikroTik vista desde el servidor MarfiNet-ADS.
*/
define("CLIENT_HOTSPOT_LOGIN_URL", "http://192.168.88.1/login");

/*
|--------------------------------------------------------------------------
| Dominio cautivo local
|--------------------------------------------------------------------------
| Este dominio debe resolver en el MikroTik hacia 192.168.88.1.
*/
define("CLIENT_CAPTIVE_DOMAIN", "http://marfi.net");

/*
|--------------------------------------------------------------------------
| Compatibilidad con el sistema actual
|--------------------------------------------------------------------------
*/
define("MIKROTIK_LOGIN_URL", CLIENT_HOTSPOT_LOGIN_URL);

/*
|--------------------------------------------------------------------------
| Tiempo de acceso por anuncio
|--------------------------------------------------------------------------
*/
define("ACCESS_MINUTES", 5);

/*
|--------------------------------------------------------------------------
| Tiempo de validez de términos
|--------------------------------------------------------------------------
| El visitante acepta términos una vez cada 24 horas.
*/
define("TERMS_VALID_HOURS", 24);

define("DEFAULT_RATE_LIMIT", "5M/5M");

/*
|--------------------------------------------------------------------------
| Compatibilidad con lógica anterior
|--------------------------------------------------------------------------
*/
define("ADS_INTERVAL_MINUTES", 10);
