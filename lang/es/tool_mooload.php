<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Spanish language strings for tool_mooload.
 *
 * @package tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accountcreate'] = 'Crear la cuenta del motor';
$string['accountexists'] = 'La cuenta {$a} ha sido creada por el plugin.';
$string['accountintro'] = '<p>MooLoad se comunica con este sitio mediante una cuenta dedicada. A petición suya, esta página crea:</p><ul><li>el usuario <strong>{$a->username}</strong>, con una contraseña aleatoria que nadie conoce;</li><li>el rol de sistema <strong>{$a->role}</strong>, limitado a lo que necesita la preparación de las pruebas de carga: crear, restaurar, reiniciar y eliminar cursos, crear y modificar usuarios, matricularlos;</li><li>la categoría de cursos de las pruebas de carga;</li><li>un token de servicio web, válido durante tres meses.</li></ul><p>Los servicios web del plugin solo modifican los cursos y los usuarios que han creado.</p>';
$string['accountlink'] = 'Probador de carga MooLoad: cuenta del motor';
$string['accountmissing'] = 'La cuenta del motor aún no se ha creado.';
$string['accountnows'] = 'Los servicios web o el protocolo REST no están habilitados: MooLoad no puede acceder a este sitio. Consulte la <a href="{$a}">vista general de los servicios web</a>.';
$string['accountready'] = 'La cuenta del motor está lista.';
$string['accountsetting_desc'] = 'MooLoad necesita una cuenta y un token en este sitio. No se crea nada sin que usted lo pida: consulte la página <a href="{$a}">cuenta del motor</a>.';
$string['accounttoken'] = 'Copie este token en los ajustes del sitio en MooLoad. Solo se muestra una vez y caduca en tres meses.';
$string['accounttokenkept'] = 'La cuenta ya tiene un token válido, que no se puede volver a mostrar. Si lo ha perdido, elimínelo en <a href="{$a}">Gestionar tokens</a> y vuelva aquí.';
$string['accountupdate'] = 'Actualizar la cuenta del motor';
$string['allowedhours'] = 'Horas autorizadas';
$string['allowedhours_desc'] = 'Franjas horarias (hora del servidor) en las que se permiten las pruebas de carga, como intervalos de horas separados por comas, por ejemplo «20-6» o «12-14,20-23». Una franja que termina antes de su inicio pasa por la medianoche. Vacío para cualquier hora.';
$string['allowload'] = 'Autorizar las pruebas de carga';
$string['allowload_desc'] = 'Si no está marcado, MooLoad se niega a iniciar cualquier prueba de carga en este sitio y detiene las que están en curso en su siguiente control.';
$string['availability'] = 'Disponibilidad';
$string['cache_ttl'] = 'Duración de la caché de la medición de CPU (segundos)';
$string['cache_ttl_desc'] = 'Tiempo (en segundos) durante el que la medición del uso de CPU se conserva en la caché universal de Moodle entre dos solicitudes de métricas. Un valor más corto da diferencias más precisas, pero aumenta la frecuencia de lectura de /proc. Por defecto: 5 segundos.';
$string['cachedef_metrics'] = 'Lectura de los contadores de CPU del host';
$string['capacity'] = 'Capacidad en sesiones';
$string['capacityfree'] = '{$a->free} plazas libres de {$a->max}';
$string['dashboard_autopolling'] = 'Actualización automática cada {$a->interval} s.';
$string['dashboard_intro'] = 'Métricas en directo del servidor Moodle sometido a prueba.';
$string['dashboard_last_updated'] = 'Última actualización:';
$string['dashboardlink'] = 'Probador de carga MooLoad: métricas del servidor (CPU, memoria, carga, red)';
$string['engine'] = 'Motor';
$string['enginefailedrequests'] = 'Peticiones fallidas';
$string['enginefutures'] = 'Futures registrados';
$string['enginelistento'] = 'Dirección de escucha';
$string['enginemessage'] = 'Mensaje del motor';
$string['engineport'] = 'Puerto';
$string['engineprocessedmessages'] = 'Mensajes procesados';
$string['enginerunning'] = 'En marcha';
$string['enginerunningjobs'] = 'Trabajos en curso';
$string['enginerunningsince'] = 'En marcha desde';
$string['engineshuttingdown'] = 'Deteniéndose';
$string['enginestopped'] = 'Detenido';
$string['enginestoppedjobs'] = 'Trabajos detenidos';
$string['engineunreachable'] = 'Inaccesible';
$string['engineversion'] = 'Versión';
$string['environment'] = 'Métricas de carga del entorno';
$string['envnotshared'] = 'No compartido';
$string['envpreview'] = 'Entorno compartido con MooLoad';
$string['envpreview_desc'] = 'Exactamente lo que este sitio enviaría a MooLoad para cada categoría. Desde esta página no se envía nada.';
$string['envpreview_settings'] = 'Elegir las categorías compartidas en los ajustes del plugin';
$string['envshare_database'] = 'Compartir la configuración de la base de datos';
$string['envshare_database_desc'] = 'Variables de servidor seleccionadas (búferes, conexiones, registros), contadores de estado (conexiones, consultas lentas, buffer pool, tablas temporales), tamaño de las tablas más grandes (nombres sin prefijo).';
$string['envshare_moodle'] = 'Compartir la configuración de Moodle';
$string['envshare_moodle_desc'] = 'Resultados de las comprobaciones de rendimiento y de estado (las comprobaciones de seguridad nunca se comparten), ajustes relacionados con el rendimiento (cachés, depuración, concurrencia de tareas, almacenes de registros), clase del gestor de sesiones, almacenes de caché (solo el tipo de plugin) y su asignación, tamaño del sitio (número de usuarios, cursos, usuarios activos, tareas ad hoc en cola).';
$string['envshare_pageprobe'] = 'Añadir cabeceras de sonda a las peticiones de las pruebas de carga';
$string['envshare_pageprobe_desc'] = 'Solo en las peticiones enviadas por los inyectores de MooLoad (cabecera de petición X-Mooload-Probe): la respuesta recibe el identificador del nodo (X-Mooload-Node, un hash del nombre del host), el pico de memoria usado por la petición (X-Mooload-Mem, bytes), el tiempo de PHP (X-Mooload-Time, ms) y el número de consultas a la base de datos (X-Mooload-Db). Permite a MooLoad atribuir cada petición al nodo del clúster que la atendió. La respuesta de esas peticiones se guarda en un búfer hasta su final para añadir las tres últimas cabeceras.';
$string['envshare_php'] = 'Compartir la configuración de PHP';
$string['envshare_php_desc'] = 'Ajustes ini seleccionados (memoria, límites, OPcache, caché realpath, xdebug), presencia de extensiones relacionadas con el rendimiento, estadísticas de OPcache y APCu.';
$string['envshare_runtime'] = 'Compartir contadores en directo durante las pruebas';
$string['envshare_runtime_desc'] = 'Se añaden a las métricas recogidas durante una prueba: pool de PHP-FPM (activos, inactivos, cola, max children alcanzado, peticiones lentas) y actividad de la base de datos (conexiones, consultas en curso, consultas, consultas lentas).';
$string['envshare_versions'] = 'Compartir las versiones';
$string['envshare_versions_desc'] = 'Versiones de Moodle, de PHP, de la base de datos y del servidor web, familia del sistema operativo.';
$string['envshared'] = 'Compartido';
$string['envshareheading'] = 'Entorno técnico compartido con MooLoad';
$string['envshareheading_desc'] = 'Para el análisis por IA de las pruebas de carga, MooLoad puede recibir una instantánea del entorno técnico de este sitio, tomada al inicio de cada prueba, y contadores en directo durante la prueba. Los datos se recogen únicamente con las API internas de PHP y de Moodle, a partir de una lista explícita de elementos permitidos: ninguna contraseña, secreto, nombre de host, dirección IP, ruta, token ni dato de usuario. MooLoad puede enviarlos a la API de Claude (Anthropic) cuando se solicita un análisis. Cada categoría se comparte solo si está activada a continuación; por defecto no se comparte nada. Cada instantánea enviada queda registrada (evento «Entorno compartido con MooLoad»). <a href="{$a}">Ver los datos</a>.';
$string['error_permission_denied'] = 'No tiene permiso para leer las métricas del sistema.';
$string['error_proc_unavailable'] = 'El sistema de archivos /proc no está disponible en este host. No se pueden recoger las métricas de CPU y de memoria.';
$string['eventenvironmentshared'] = 'Entorno compartido con MooLoad';
$string['eventprofilingshared'] = 'Perfilados compartidos con MooLoad';
$string['frontendurl'] = 'URL del front-end de MooLoad';
$string['frontendurl_desc'] = 'URL base del front-end de MooLoad que ofrece los servicios web, sin barra final. Ejemplo: https://load.example.com';
$string['gotosettings'] = 'Abrir los ajustes de MooLoad';
$string['httpautherror'] = 'El front-end de MooLoad ha rechazado la autenticación HTTP (HTTP 401). Compruebe el usuario, la contraseña y el método HTTP en los ajustes.';
$string['httpauthheading'] = 'Autenticación HTTP del front-end (opcional)';
$string['httpauthheading_desc'] = 'Solo es necesaria si el propio front-end de MooLoad está protegido por una autenticación HTTP (una preproducción detrás de un .htpasswd, por ejemplo). En caso contrario, deje el usuario vacío.';
$string['httpauthmethod'] = 'Método de autenticación HTTP';
$string['httpauthmethod_any'] = 'Automático';
$string['httpauthmethod_basic'] = 'Basic';
$string['httpauthmethod_desc'] = 'Esquema de autenticación esperado por el servidor web del front-end. «Automático» deja que curl lo negocie, a costa de una petición adicional.';
$string['httpauthmethod_digest'] = 'Digest';
$string['httpauthpassword'] = 'Contraseña HTTP';
$string['httpauthpassword_desc'] = 'Contraseña de la autenticación HTTP que protege el front-end.';
$string['httpauthuser'] = 'Usuario HTTP';
$string['httpauthuser_desc'] = 'Usuario de la autenticación HTTP que protege el front-end. Si está vacío, no se envía ninguna autenticación HTTP.';
$string['httperror'] = 'El front-end de MooLoad ha respondido con el error HTTP {$a}.';
$string['initialtokenname'] = 'MooLoad Monitor (token inicial)';
$string['injectoractive'] = 'Activo';
$string['injectordisabled'] = 'Desactivado';
$string['injectorfreeslots'] = 'Plazas libres';
$string['injectorglobal'] = 'Global';
$string['injectorhost'] = 'Host';
$string['injectormaxthreads'] = 'Máx. de hilos';
$string['injectormessage'] = 'Mensaje';
$string['injectorowner'] = 'Propietario';
$string['injectorresponsetime'] = 'Tiempo de respuesta';
$string['injectors'] = 'Inyectores';
$string['injectorsactive'] = 'Activos';
$string['injectorsenabled'] = 'Habilitados';
$string['injectorsessions'] = 'Sesiones en curso';
$string['injectorsnoneactive'] = 'Ningún inyector está activo en este momento: no se puede iniciar ninguna sesión de carga.';
$string['injectorstate'] = 'Estado';
$string['injectorstotal'] = 'Declarados';
$string['injectorunreachable'] = 'Inaccesible';
$string['invalidresponse'] = 'El front-end de MooLoad ha enviado una respuesta inesperada.';
$string['jobid'] = 'Id';
$string['jobinstance'] = 'Instancia';
$string['jobname'] = 'Nombre';
$string['jobparent'] = 'padre';
$string['jobs'] = 'Mis trabajos';
$string['jobscampains'] = 'Campañas';
$string['jobsite'] = 'Id del sitio';
$string['jobsize'] = 'Tamaño';
$string['jobsmixes'] = 'Mezclas';
$string['jobsnone'] = 'Ningún trabajo programado.';
$string['jobssites'] = 'Sitios de destino';
$string['jobstatus'] = 'Estado';
$string['jobstatus_installed'] = 'Instalado';
$string['jobstatus_pending'] = 'Pendiente';
$string['jobstatus_scheduled'] = 'Programado';
$string['jobstatus_waiting'] = 'En espera';
$string['jobstests'] = 'Pruebas';
$string['jobstruncated'] = 'Solo se muestran los primeros {$a} trabajos.';
$string['jobswwwroot'] = 'Sitio';
$string['jobtimecreated'] = 'Creado';
$string['jobtimestart'] = 'Inicio previsto';
$string['jobtype'] = 'Tipo';
$string['jobtype_campain'] = 'Campaña';
$string['jobtype_mix'] = 'Mezcla';
$string['jobtype_scenario'] = 'Escenario';
$string['jobtype_test'] = 'Prueba';
$string['jobuser'] = 'Usuario';
$string['loadauthheading'] = 'Autorización de las pruebas de carga';
$string['loadauthheading_desc'] = 'MooLoad solo lanza una prueba de carga en este sitio después de una negociación firmada con este plugin (servicio web tool_mooload_authorize_load, servicio «MooLoad Monitor»). Estos ajustes limitan la exposición del sitio.';
$string['loadnotallowed'] = 'El administrador de este sitio no autoriza las pruebas de carga.';
$string['loadoutofhours'] = 'Las pruebas de carga solo están autorizadas en este sitio en estas horas (hora del servidor): {$a}.';
$string['maxload'] = 'Carga máxima';
$string['maxload_desc'] = 'Número máximo de sesiones de usuario simultáneas que MooLoad puede ejecutar en este sitio. 0 para no poner límite.';
$string['metric_cpu'] = 'Uso de CPU';
$string['metric_cpu_hint'] = 'diferencia desde la consulta anterior';
$string['metric_load'] = 'Carga media';
$string['metric_memory'] = 'Memoria';
$string['metric_network'] = 'E/S de red';
$string['metric_processes'] = 'Procesos';
$string['metric_procs_detail'] = '{$a->running} en ejecución, {$a->blocked} bloqueados';
$string['mooload:readmetrics'] = 'Leer las métricas del sistema del host mediante servicio web';
$string['mooload:setuptests'] = 'Preparar el material de las pruebas de carga (cursos, usuarios)';
$string['mooloadcategoryname'] = 'Pruebas de carga';
$string['net_interface'] = 'Interfaz';
$string['net_rx_bps'] = 'RX (bytes/s)';
$string['net_rx_err'] = 'Errores RX';
$string['net_rx_total'] = 'Total RX';
$string['net_tx_bps'] = 'TX (bytes/s)';
$string['net_tx_err'] = 'Errores TX';
$string['net_tx_total'] = 'Total TX';
$string['noinjectors'] = 'No hay ningún inyector declarado.';
$string['notconfigured'] = 'La URL del front-end de MooLoad o el token no están configurados.';
$string['platformlink'] = 'Abrir la plataforma de pruebas MooLoad';
$string['platformlink_desc'] = 'Abre la plataforma de pruebas en una pestaña nueva, con la sesión iniciada en la cuenta del propietario de este sitio (enlace de un solo uso, válido durante dos minutos).';
$string['platformloginfailed'] = 'No se ha podido abrir la plataforma de pruebas MooLoad: {$a}';
$string['pluginname'] = 'MooLoad Monitor';
$string['privacy:metadata:core_files'] = 'El archivo de usuarios enviado por MooLoad (nombres, direcciones de correo y contraseñas de las cuentas de prueba) se guarda durante su importación y después se elimina. Un archivo nunca importado y las copias de seguridad de cursos se eliminan al cabo de un día.';
$string['privacy:metadata:mooload'] = 'El servicio de pruebas de carga MooLoad llama a los servicios web de este plugin para preparar y seguir las pruebas de carga.';
$string['privacy:metadata:mooload:profilingurl'] = 'El script de las peticiones perfiladas, sin sus parámetros, solo si el administrador comparte los perfilados.';
$string['privacy:metadata:mooload:testaccount'] = 'El nombre de usuario, el perfil y los cursos de las cuentas de prueba, para comprobar que están listas.';
$string['privacy:metadata:preference:testuser'] = 'Marca una cuenta creada por MooLoad para las pruebas de carga.';
$string['profilingdatanotshared'] = 'El administrador de este sitio no comparte los grafos de llamadas de los perfilados.';
$string['profilingnotshared'] = 'El administrador de este sitio no comparte los perfilados.';
$string['profilingshare'] = 'Compartir los perfilados';
$string['profilingshare_desc'] = 'MooLoad puede leer la lista de los perfilados de un intervalo de tiempo (normalmente, la duración de una prueba de carga) con sus totales: script perfilado (sin los parámetros de la URL), tiempo transcurrido, tiempo de CPU, número de llamadas, memoria, marca de referencia y comentario. MooLoad también puede leer los ajustes del perfilado y el número de perfilados almacenados.';
$string['profilingsharedata'] = 'Compartir los grafos de llamadas de los perfilados';
$string['profilingsharedata_desc'] = 'Añade el grafo de llamadas completo de cada perfilado: nombres de las funciones PHP llamadas (código del núcleo y de los plugins) con sus contadores (llamadas, tiempo transcurrido, CPU, memoria). Requiere que se compartan los perfilados.';
$string['profilingshareheading'] = 'Perfilados compartidos con MooLoad';
$string['profilingshareheading_desc'] = 'Cuando el perfilado del núcleo está activado (<a href="{$a}">ajustes del perfilado</a>, requiere la extensión de PHP tideways_xhprof, tideways o xhprof), MooLoad puede recuperar los perfilados registrados durante una prueba de carga para su análisis, y puede enviarlos a la API de Claude (Anthropic) cuando se solicita un análisis. Los perfilados no contienen ningún dato de usuario. MooLoad siempre puede saber si una extensión de perfilado está cargada y activada; los perfilados se comparten solo si se activa a continuación. Cada página de perfilados enviada queda registrada (evento «Perfilados compartidos con MooLoad»). El núcleo purga los perfilados que superan su tiempo de conservación: recupérelos antes.';
$string['provisionroleexists'] = 'Ya existe un rol con el nombre corto {$a} que no fue creado por este plugin. No se ha modificado nada. Cámbiele el nombre o configure su propia cuenta como indica el archivo README.';
$string['provisionuserexists'] = 'Ya existe un usuario llamado {$a} que no fue creado por este plugin. No se ha modificado nada. Cámbiele el nombre o configure su propia cuenta como indica el archivo README.';
$string['refreshstatus'] = 'Actualizar';
$string['requestfailed'] = 'No se ha podido acceder al front-end de MooLoad: {$a}';
$string['settings'] = 'Ajustes de MooLoad Monitor';
$string['setupbadbackup'] = 'El archivo no es una copia de seguridad de curso de Moodle válida.';
$string['setupbadpurpose'] = 'La finalidad del archivo debe ser testcourse o testusers.';
$string['setupcoursenotfound'] = 'Curso no encontrado: {$a}.';
$string['setupcoursenottest'] = 'El curso {$a} no fue creado por MooLoad: no se puede reemplazar ni reiniciar, ni puede recibir usuarios de prueba.';
$string['setupcsvcolumns'] = 'Faltan columnas obligatorias en el archivo CSV: {$a}.';
$string['setupenrolinstance'] = 'El curso no puede recibir una instancia del método de matriculación {$a}.';
$string['setupenrolmethod'] = 'El método de matriculación {$a} no está instalado o no está habilitado.';
$string['setupenrolnorole'] = 'Una matriculación necesita un rol (columna role con el mismo número).';
$string['setupenrolnotallowed'] = 'El método de matriculación {$a} no permite matricular a otro usuario. Utilice manual.';
$string['setupnocategory'] = 'La categoría de las pruebas de carga no existe. Créela desde la página de la cuenta del motor del plugin o indique una categoría.';
$string['setupnofile'] = 'El archivo no es un archivo de pruebas de carga validado del tipo esperado.';
$string['setuprolenotassignable'] = 'La cuenta del servicio web no puede asignar el rol {$a}.';
$string['setuprolenotfound'] = 'Rol no encontrado: {$a}.';
$string['setuprowerror'] = 'Fila no válida: {$a}.';
$string['setupsinglefile'] = 'Se debe subir exactamente un archivo al área de borradores.';
$string['setupusernottest'] = 'El usuario {$a} no fue creado por MooLoad: no se puede modificar.';
$string['status'] = 'Estado del motor';
$string['status_unavailable'] = 'N/D';
$string['statusbuiltat'] = 'Estado generado el {$a}';
$string['statuslink'] = 'Probador de carga MooLoad: estado del motor y de los inyectores';
$string['taskcleanupfiles'] = 'Eliminación de los archivos de pruebas de carga de preparaciones inacabadas';
$string['timeout'] = 'Tiempo máximo de la petición (segundos)';
$string['timeout_desc'] = 'Tiempo máximo de espera de la respuesta del front-end de MooLoad.';
$string['token'] = 'Token de servicio web';
$string['token_desc'] = 'El token proporcionado por MooLoad para consultar los servicios web de estado del motor y de los trabajos. Debe generarse para el servicio «MooLoad Monitoring API» (se rechaza un token del servicio «MooLoad Collector API»).';
$string['ws_get_metrics'] = 'Obtener las métricas actuales del sistema del host';
$string['ws_get_metrics_description'] = 'Devuelve la carga de CPU, el uso de memoria y las cargas medias del sistema del host que ejecuta este Moodle. Destinado a herramientas externas de pruebas de carga que necesitan conocer en tiempo real el estado del servidor.';
$string['wserror'] = 'El servicio web de MooLoad ha rechazado la llamada: {$a}';
$string['wsroledescription'] = 'Permisos de la cuenta del motor MooLoad: servicio web REST, preparación de los cursos y usuarios de prueba, métricas del host. Creado por tool_mooload, se elimina con él.';
$string['wsrolename'] = 'Servicio web MooLoad';
