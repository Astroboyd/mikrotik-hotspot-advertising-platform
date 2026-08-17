# Plataforma Publicitaria Hotspot MikroTik

Plataforma de portal cautivo y gestión publicitaria integrada con MikroTik RouterOS.

El sistema permite mostrar campañas publicitarias en video o imagen a usuarios que se conectan a una red HotSpot. Una vez completado el anuncio requerido, la plataforma se comunica automáticamente con MikroTik mediante la API de RouterOS y concede acceso temporal a Internet.

El proyecto integra desarrollo web, administración de redes, Linux, MikroTik, WireGuard, seguridad y análisis de campañas publicitarias.

Desarrollado como parte del portafolio tecnológico de **Mint Evolution**.

---

## Características principales

- Integración con MikroTik RouterOS mediante API
- Portal cautivo para redes HotSpot
- Publicidad mediante video e imágenes
- Reproducción obligatoria de anuncios
- Otorgamiento automático de acceso temporal a Internet
- Términos y condiciones una vez al día
- Gestión de negocios y anunciantes
- Planes publicitarios Premium, Plus y Básico
- Múltiples materiales publicitarios por negocio
- Activación y pausa de campañas
- Fechas de inicio y vencimiento
- Renovación de campañas
- Renovación completa de negocios
- Estadísticas históricas
- Estadísticas por ciclo de renovación
- Registro de impresiones
- Registro de visualizaciones
- Registro de activaciones
- Cálculo de conversión
- Exportación de estadísticas en CSV
- Registro de errores del sistema
- Panel administrativo
- Conectividad privada mediante WireGuard
- Despliegue sobre HTTPS

---

## Flujo del usuario

```text
Cliente se conecta al WiFi
          │
          ▼
     MikroTik HotSpot
          │
          ▼
      Portal cautivo
          │
          ▼
 ¿Aceptó los términos hoy?
       /          \
      NO           SÍ
      │             │
      ▼             │
Términos y           │
condiciones           │
      │             │
      └──────┬──────┘
             ▼
        Publicidad
             │
             ▼
      Anuncio completado
             │
             ▼
        Backend PHP
             │
             ▼
       RouterOS API
             │
             ▼
Creación de usuario HotSpot
             │
             ▼
 Acceso temporal a Internet

##Arquitectura

                    Internet
                       │
                       ▼
               Servidor VPS Linux
          Apache + PHP + MariaDB
                       │
                 HTTPS / SSL
                       │
                       ▼
             Plataforma Publicitaria
                       │
                 WireGuard VPN
                       │
                       ▼
                    MikroTik
                  RouterOS API
                       │
                       ▼
                 MikroTik HotSpot
                       │
                       ▼
                    Clientes

##Tecnoloías Utilizadas

Backend
PHP 8
MariaDB / MySQL
PDO
MikroTik RouterOS API
Frontend
HTML5
CSS3
JavaScript
HTML5 Video
Infraestructura
Ubuntu Server
Apache 2
WireGuard
MikroTik RouterOS
MikroTik HotSpot
Let's Encrypt
HTTPS
Git
GitHub

##Estructura del proyecto

marfinet-ads/
│
├── admin/
│   ├── dashboard.php
│   ├── errores.php
│   └── export_estadisticas.php
│
├── config/
│   ├── app.php
│   ├── database.example.php
│   └── mikrotik.example.php
│
├── includes/
│   ├── functions.php
│   ├── mikrotik_functions.php
│   ├── routeros_api.class.php
│   └── system_logger.php
│
├── public/
│   ├── assets/
│   ├── completar_anuncio.php
│   ├── index.php
│   ├── landing_router.php
│   ├── mini_ad.php
│   ├── portal.php
│   ├── registrar_mini_anuncio.php
│   └── terminos.php
│
├── sql/
│   ├── schema.sql
│   └── actualizacion_hotspot_publicidad.sql
│
├── uploads/
│   └── .gitkeep
│
├── .gitignore
└── README.md

##Licencia

Este proyecto se publica principalmente con fines educativos y de portafolio.

Las implementaciones utilizadas en producción pueden contener integraciones adicionales, configuraciones específicas y componentes propietarios que no forman parte de este repositorio.
