<?php
require_once "../config/app.php";

$access_minutes = defined("ACCESS_MINUTES") ? intval(ACCESS_MINUTES) : 10;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Términos y condiciones | MarfiNet Ads</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css?v=20260707b">
</head>
<body class="marfi-body">

<main class="terms-page-wrapper">

    <section class="terms-page-card">

        <div class="welcome-brand">
            <div class="marfi-logo">M</div>

            <div>
                <p class="small-label">MarfiNet Ads</p>
                <h1>Términos, condiciones y privacidad</h1>
            </div>
        </div>

        <div class="terms-content">

            <article>
                <h2>Aviso importante</h2>
                <p>
                    Al conectarse a esta red WiFi, el usuario declara haber leído, comprendido
                    y aceptado los presentes Términos y Condiciones, incluyendo el Aviso de
                    Privacidad del servicio MarfiNet Ads.
                </p>
                <p>
                    Si el usuario no está de acuerdo con estas condiciones, deberá abstenerse
                    de utilizar la red.
                </p>
            </article>

            <article>
                <h2>1. Responsable del servicio</h2>
                <p>
                    El presente servicio de acceso a internet gratuito en vía pública, con
                    publicidad comercial precargada, es operado por
                    <strong>Marfinet y/o Gonzalo Guadalupe Reyes Ramírez</strong>, con domicilio
                    en <strong>Francisco Pajarito Fernández 22, Obrera, 23880 Loreto, B.C.S.</strong>,
                    RFC <strong>RERG8501103D8</strong>.
                </p>
                <p>
                    Para cualquier consulta, solicitud relacionada con datos personales o reporte
                    sobre el servicio, el usuario podrá comunicarse al correo
                    <strong>greyes@marfinet.mx</strong> o al teléfono <strong>613 129 1343</strong>.
                </p>
            </article>

            <article>
                <h2>2. Objeto del servicio</h2>
                <p>
                    MarfiNet ofrece acceso a internet inalámbrico WiFi de forma gratuita en
                    espacios habilitados por el operador. Este servicio es financiado mediante
                    la visualización de publicidad local, anuncios comerciales, campañas de
                    comercios aliados y contenido patrocinado.
                </p>
                <p>
                    El acceso al servicio implica la aceptación de las condiciones técnicas,
                    condiciones de uso, reglas de privacidad y visualización de publicidad
                    descritas en este documento.
                </p>
            </article>

            <article>
                <h2>3. Acceso patrocinado por publicidad</h2>
                <p>
                    Para poder navegar, el visitante deberá visualizar el anuncio publicitario
                    indicado por el portal MarfiNet Ads. La visualización de publicidad es una
                    condición necesaria para activar el acceso gratuito a internet.
                </p>
                <p>
                    El usuario reconoce que intentar omitir, bloquear, manipular o evadir la
                    publicidad mediante extensiones, software, modificaciones del navegador,
                    scripts u otros medios puede ser considerado incumplimiento de estos términos.
                </p>
            </article>

            <article>
                <h2>4. Duración del acceso</h2>
                <p>
                    Cada activación otorgará una sesión temporal de aproximadamente
                    <strong><?= $access_minutes ?> minutos</strong>, salvo cambios técnicos,
                    comerciales o administrativos realizados por MarfiNet.
                </p>
                <p>
                    Una vez finalizado el tiempo disponible, el visitante deberá ingresar
                    nuevamente al portal, visualizar una nueva publicidad y activar otra sesión
                    para continuar navegando.
                </p>
            </article>

            <article>
                <h2>5. Límites técnicos del servicio</h2>
                <p>
                    MarfiNet podrá aplicar límites de tiempo, velocidad, consumo de datos,
                    cantidad de sesiones, control por dispositivo o cualquier otra medida técnica
                    necesaria para mantener la estabilidad de la red.
                </p>
                <p>
                    El servicio se ofrece en las condiciones en que se encuentre disponible.
                    MarfiNet no garantiza velocidad mínima, disponibilidad ininterrumpida,
                    ausencia de fallas, cobertura permanente ni acceso continuo a todos los
                    servicios de internet.
                </p>
            </article>

            <article>
                <h2>6. Uso responsable de la red</h2>
                <p>
                    El usuario se compromete a utilizar la conexión de manera adecuada, lícita,
                    responsable y respetuosa, evitando cualquier acción que afecte a otros usuarios,
                    a MarfiNet, a comercios aliados, a terceros o a la infraestructura de red.
                </p>
                <p>
                    Queda prohibido utilizar el servicio para ataques informáticos, acceso no
                    autorizado a sistemas, evasión del portal cautivo, abuso de ancho de banda,
                    distribución de software malicioso, spam, suplantación de identidad, phishing,
                    fraude electrónico o cualquier actividad ilegal.
                </p>
            </article>

            <article>
                <h2>7. Contenido prohibido</h2>
                <p>
                    Queda prohibido acceder, descargar, transmitir, almacenar o distribuir contenido
                    ilegal, contenido sexual explícito, contenido que afecte a menores de edad,
                    apuestas no autorizadas, material que promueva violencia, odio, discriminación,
                    terrorismo, delitos informáticos o cualquier contenido contrario a la legislación
                    aplicable.
                </p>
            </article>

            <article>
                <h2>8. Publicidad local y comercios aliados</h2>
                <p>
                    Los anuncios mostrados en el portal pertenecen a comercios, marcas,
                    patrocinadores o aliados publicitarios. MarfiNet podrá mostrar videos, imágenes,
                    flyers, promociones, campañas destacadas o cualquier otro formato publicitario
                    autorizado por el operador.
                </p>
                <p>
                    MarfiNet no necesariamente representa, garantiza o se responsabiliza por la
                    disponibilidad, calidad, precios, ofertas, productos o servicios publicados por
                    terceros anunciantes.
                </p>
            </article>

            <article>
                <h2>9. Datos técnicos del servicio</h2>
                <p>
                    Para operar correctamente el portal y la red WiFi, el sistema podrá registrar
                    información técnica básica relacionada con la conexión, tales como dirección MAC
                    del dispositivo, dirección IP asignada, fecha y hora de conexión, duración de la
                    sesión, estado de visualización de anuncios, navegador, sistema operativo,
                    modelo del dispositivo cuando esté disponible y registros técnicos necesarios
                    para administrar el servicio.
                </p>
                <p>
                    Esta información se utiliza para permitir la conexión, validar la visualización
                    de anuncios, controlar sesiones temporales, prevenir usos indebidos, mantener
                    la seguridad de la red, generar estadísticas técnicas y cumplir obligaciones
                    legales cuando corresponda.
                </p>
            </article>

            <article>
                <h2>10. Privacidad del usuario</h2>
                <p>
                    MarfiNet se compromete a no utilizar los datos técnicos de los visitantes para
                    fines personales ni ajenos al funcionamiento del servicio. La información técnica
                    será utilizada únicamente para controlar el acceso, validar anuncios, mejorar el
                    servicio, proteger la red, administrar campañas publicitarias y mantener la
                    seguridad operativa del HotSpot.
                </p>
            </article>

            <article>
                <h2>11. No venta de datos personales</h2>
                <p>
                    MarfiNet no venderá, publicará ni compartirá datos personales identificables de
                    los visitantes con anunciantes para asuntos personales. Las métricas entregadas
                    a comercios aliados deberán ser estadísticas generales, conteos de visualización,
                    impresiones, rendimiento de campañas o datos agregados que no identifiquen
                    directamente al usuario.
                </p>
            </article>

            <article>
                <h2>12. Finalidades del tratamiento de datos</h2>
                <p>
                    Los datos técnicos y de conexión podrán ser utilizados para las siguientes
                    finalidades primarias: proveer acceso a internet, administrar sesiones,
                    validar publicidad, proteger la red, prevenir fraudes, evitar abusos,
                    diagnosticar fallas y cumplir obligaciones legales aplicables.
                </p>
                <p>
                    También podrán utilizarse para finalidades secundarias como estadísticas de uso,
                    medición de campañas, mejora del servicio y análisis general del rendimiento del
                    sistema publicitario, siempre procurando que dicha información sea agregada y no
                    identificable cuando se comparta con anunciantes.
                </p>
            </article>

            <article>
                <h2>13. Derechos ARCO</h2>
                <p>
                    El usuario podrá ejercer sus derechos de Acceso, Rectificación, Cancelación y
                    Oposición, así como revocar su consentimiento cuando legalmente corresponda,
                    enviando una solicitud al correo <strong>greyes@marfinet.mx</strong>.
                </p>
                <p>
                    La solicitud deberá incluir nombre completo, medio de contacto, descripción clara
                    del derecho que desea ejercer y, en su caso, identificación oficial o información
                    suficiente para atender correctamente la solicitud.
                </p>
            </article>

            <article>
                <h2>14. Cookies y tecnologías de sesión</h2>
                <p>
                    El portal podrá utilizar cookies, identificadores de sesión o tecnologías similares
                    para recordar la aceptación de términos, medir visualizaciones de anuncios,
                    controlar sesiones temporales y permitir el funcionamiento correcto del portal.
                </p>
                <p>
                    Si el usuario deshabilita las cookies o bloquea estas tecnologías, algunas funciones
                    del portal podrían no operar correctamente, incluyendo la aceptación diaria de
                    términos o la reconexión automática al portal publicitario.
                </p>
            </article>

            <article>
                <h2>15. Uso por menores de edad</h2>
                <p>
                    El servicio está dirigido preferentemente a personas mayores de edad. Los menores
                    de edad deberán utilizar la red únicamente bajo supervisión, autorización y
                    responsabilidad de su padre, madre o tutor legal.
                </p>
            </article>

            <article>
                <h2>16. Seguridad en redes públicas</h2>
                <p>
                    Debido a que se trata de una red WiFi pública, se recomienda al usuario evitar
                    operaciones bancarias, transmisión de contraseñas, envío de información financiera
                    sensible o cualquier actividad que requiera altos niveles de privacidad, salvo que
                    utilice herramientas seguras y conexiones cifradas.
                </p>
                <p>
                    MarfiNet implementa medidas razonables para proteger el servicio; sin embargo,
                    no puede garantizar confidencialidad absoluta en una red inalámbrica pública.
                </p>
            </article>

            <article>
                <h2>17. Responsabilidad del usuario</h2>
                <p>
                    El usuario será el único responsable del uso que haga del servicio, de los sitios
                    que visite, del contenido que descargue, transmita o publique, y de cualquier
                    consecuencia legal, técnica o económica derivada de su actividad en la red.
                </p>
                <p>
                    MarfiNet no será responsable por daños derivados del uso indebido del servicio,
                    interrupciones, fallas técnicas, saturación, pérdida de información, contenido de
                    terceros, actividad de otros usuarios o acceso no autorizado al dispositivo del
                    usuario por parte de terceros.
                </p>
            </article>

            <article>
                <h2>18. Suspensión o cancelación del acceso</h2>
                <p>
                    MarfiNet podrá suspender, restringir o cancelar el acceso al servicio, de forma
                    temporal o definitiva, sin previo aviso, cuando exista incumplimiento de estos
                    términos, uso indebido de la red, afectación a terceros, manipulación del portal,
                    mantenimiento técnico, emergencia operativa o requerimiento de autoridad competente.
                </p>
            </article>

            <article>
                <h2>19. Propiedad intelectual</h2>
                <p>
                    Las marcas, logotipos, diseños, textos, imágenes, videos, interfaces y demás
                    contenidos del portal pertenecen a MarfiNet, sus anunciantes, aliados, licenciantes
                    o proveedores correspondientes. El usuario no adquiere ningún derecho sobre dichos
                    elementos por el uso del servicio.
                </p>
            </article>

            <article>
                <h2>20. Legislación aplicable</h2>
                <p>
                    Estos Términos y Condiciones se rigen por las leyes de los Estados Unidos Mexicanos,
                    incluyendo, cuando corresponda, la Ley Federal de Protección de Datos Personales en
                    Posesión de los Particulares, la Ley Federal de Telecomunicaciones y Radiodifusión,
                    la Ley Federal de Protección al Consumidor y demás normativa aplicable.
                </p>
                <p>
                    Para cualquier controversia relacionada con el uso del servicio, las partes se
                    someterán a las autoridades y tribunales competentes, incluyendo instancias como
                    PROFECO o el INAI cuando corresponda.
                </p>
            </article>

            <article>
                <h2>21. Modificaciones a los términos</h2>
                <p>
                    MarfiNet podrá modificar estos Términos y Condiciones y el Aviso de Privacidad en
                    cualquier momento, publicando la versión actualizada en el portal de conexión.
                    El uso continuo del servicio después de publicada una modificación implicará la
                    aceptación de los nuevos términos.
                </p>
            </article>

            <article>
                <h2>22. Manifestación de consentimiento</h2>
                <p>
                    Al hacer clic en “Acepto los términos y condiciones”, continuar hacia el portal
                    publicitario o conectarse a la red, el usuario declara haber leído y comprendido
                    este documento, aceptar el tratamiento de sus datos conforme al Aviso de Privacidad,
                    comprometerse a utilizar el servicio de forma lícita y entender que la visualización
                    de publicidad es condición para recibir acceso gratuito.
                </p>
            </article>

            <article>
                <h2>23. Desarrollo del sistema</h2>
                <p>
                    Este sistema fue desarrollado por <strong>Mint Evolution</strong> para MarfiNet,
                    integrando portal HotSpot, administración de campañas publicitarias, control de
                    sesiones, visualización de anuncios, privacidad operativa y activación temporal
                    de acceso a internet.
                </p>
            </article>

        </div>

        <div class="terms-actions">
            <a href="javascript:window.close();" class="btn-outline">Cerrar</a>
            <a href="index.php" class="btn-main">Volver al inicio</a>
        </div>

    </section>

</main>

<footer class="system-credit">
    <span>MarfiNet Ads</span>
    <span>Desarrollado por Mint Evolution</span>
</footer>

</body>
</html>
