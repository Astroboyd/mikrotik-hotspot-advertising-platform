<?php

require_once __DIR__ . "/routeros_api.class.php";
require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/../config/mikrotik.php";

function minutes_to_routeros_time($minutes) {
    $minutes = max(1, intval($minutes));
    return $minutes . "m";
}

function mikrotik_connect() {
    $API = new RouterosAPI();

    $API->debug = false;
    $API->port = MIKROTIK_API_PORT;
    $API->timeout = 5;
    $API->attempts = 2;
    $API->delay = 1;

    $connected = $API->connect(
        MIKROTIK_HOST,
        MIKROTIK_API_USER,
        MIKROTIK_API_PASSWORD
    );

    return $connected ? $API : false;
}

function mikrotik_response_has_trap($response) {
    if ($response === false || $response === null) {
        return true;
    }

    if (isset($response['!trap'])) {
        return true;
    }

    if (is_array($response)) {
        foreach ($response as $row) {
            if (is_array($row) && isset($row['!trap'])) {
                return true;
            }
        }
    }

    return false;
}

function mikrotik_remove_hotspot_user_if_exists($API, $username) {
    $users = $API->comm("/ip/hotspot/user/print", [
        "?name" => $username
    ]);

    if (is_array($users)) {
        foreach ($users as $user) {
            if (isset($user[".id"])) {
                $API->comm("/ip/hotspot/user/remove", [
                    ".id" => $user[".id"]
                ]);
            }
        }
    }

    return true;
}

function mikrotik_remove_active_session_if_exists($API, $username) {
    $activeUsers = $API->comm("/ip/hotspot/active/print", [
        "?user" => $username
    ]);

    if (is_array($activeUsers)) {
        foreach ($activeUsers as $active) {
            if (isset($active[".id"])) {
                $API->comm("/ip/hotspot/active/remove", [
                    ".id" => $active[".id"]
                ]);
            }
        }
    }

    return true;
}

function mikrotik_find_mac_by_ip($ip) {
    $ip = clean_ip_address($ip);

    if ($ip === '' || $ip === MIKROTIK_HOST) {
        return '';
    }

    $API = mikrotik_connect();

    if (!$API) {
        return '';
    }

    try {
        $leases = $API->comm("/ip/dhcp-server/lease/print", [
            "?address" => $ip
        ]);

        if (is_array($leases)) {
            foreach ($leases as $lease) {
                if (!empty($lease['mac-address'])) {
                    $API->disconnect();
                    return normalize_mac($lease['mac-address']);
                }
            }
        }

        $arp = $API->comm("/ip/arp/print", [
            "?address" => $ip
        ]);

        if (is_array($arp)) {
            foreach ($arp as $row) {
                if (!empty($row['mac-address'])) {
                    $API->disconnect();
                    return normalize_mac($row['mac-address']);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('mikrotik_find_mac_by_ip error: ' . $e->getMessage());
    }

    $API->disconnect();
    return '';
}

function mikrotik_create_hotspot_user($username, $password, $mac, $ip, $accessMinutes) {
    $username = trim((string)$username);
    $password = trim((string)$password);
    $mac = normalize_mac($mac);
    $ip = clean_ip_address($ip);
    $accessMinutes = max(1, intval($accessMinutes));

    if ($username === '' || $password === '') {
        return [
            "success" => false,
            "message" => "Usuario o contraseña HotSpot vacíos."
        ];
    }

    $API = mikrotik_connect();

    if (!$API) {
        return [
            "success" => false,
            "message" => "No se pudo conectar al MikroTik por API."
        ];
    }

    try {
        mikrotik_remove_active_session_if_exists($API, $username);
        mikrotik_remove_hotspot_user_if_exists($API, $username);

        $params = [
            "name" => $username,
            "password" => $password,
            "profile" => MIKROTIK_HOTSPOT_PROFILE,
            "limit-uptime" => minutes_to_routeros_time($accessMinutes),
            "comment" => "MarfiNet Ads | MAC=" . ($mac ?: "SIN-MAC") . " | IP=$ip | Tiempo={$accessMinutes}min"
        ];

        if (defined("MIKROTIK_HOTSPOT_SERVER") && MIKROTIK_HOTSPOT_SERVER !== "") {
            $params["server"] = MIKROTIK_HOTSPOT_SERVER;
        }

        // Solo enviamos mac-address si realmente es una MAC de 6 octetos.
        if (defined("MIKROTIK_BIND_TO_MAC") && MIKROTIK_BIND_TO_MAC === true && is_valid_mac($mac)) {
            $params["mac-address"] = $mac;
        }

        $response = $API->comm("/ip/hotspot/user/add", $params);

        $API->disconnect();

        if (mikrotik_response_has_trap($response)) {
            return [
                "success" => false,
                "message" => "MikroTik rechazó la creación del usuario.",
                "response" => $response,
                "params" => $params
            ];
        }

        return [
            "success" => true,
            "message" => "Usuario HotSpot creado correctamente.",
            "username" => $username,
            "password" => $password,
            "params" => $params,
            "response" => $response
        ];

    } catch (Throwable $e) {
        if ($API) {
            $API->disconnect();
        }

        return [
            "success" => false,
            "message" => "Error creando usuario en MikroTik: " . $e->getMessage()
        ];
    }
}
