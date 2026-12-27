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
 * German language strings for tool_mooload.
 *
 * @package tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accountcreate'] = 'Engine-Konto anlegen';
$string['accountexists'] = 'Das Konto {$a} wurde vom Plugin angelegt.';
$string['accountintro'] = '<p>MooLoad kommuniziert mit dieser Website über ein eigenes Konto. Auf Ihre Anforderung legt diese Seite an:</p><ul><li>das Nutzerkonto <strong>{$a->username}</strong> mit einem zufälligen Kennwort, das niemand kennt;</li><li>die Systemrolle <strong>{$a->role}</strong>, beschränkt auf das, was die Vorbereitung der Lasttests benötigt: Kurse anlegen, wiederherstellen, zurücksetzen und löschen, Nutzerkonten anlegen, ändern und einschreiben;</li><li>den Kursbereich der Lasttests;</li><li>ein Webservice-Token, drei Monate gültig.</li></ul><p>Die Webservices des Plugins ändern nur Kurse und Nutzerkonten, die sie selbst angelegt haben.</p>';
$string['accountlink'] = 'MooLoad-Lasttester: Engine-Konto';
$string['accountmissing'] = 'Das Engine-Konto wurde noch nicht angelegt.';
$string['accountnows'] = 'Die Webservices oder das REST-Protokoll sind nicht aktiviert: MooLoad kann diese Website nicht erreichen. Siehe <a href="{$a}">Übersicht der Webservices</a>.';
$string['accountready'] = 'Das Engine-Konto ist bereit.';
$string['accountsetting_desc'] = 'MooLoad benötigt ein Konto und ein Token auf dieser Website. Ohne Ihre Anforderung wird nichts angelegt: siehe Seite <a href="{$a}">Engine-Konto</a>.';
$string['accounttoken'] = 'Kopieren Sie dieses Token in die Einstellungen der Website in MooLoad. Es wird nur einmal angezeigt und läuft in drei Monaten ab.';
$string['accounttokenkept'] = 'Das Konto hat bereits ein gültiges Token, das nicht erneut angezeigt werden kann. Wenn Sie es verloren haben, löschen Sie es unter <a href="{$a}">Token verwalten</a> und kehren Sie hierher zurück.';
$string['accountupdate'] = 'Engine-Konto aktualisieren';
$string['allowedhours'] = 'Erlaubte Uhrzeiten';
$string['allowedhours_desc'] = 'Zeitfenster (Serverzeit), in denen Lasttests laufen dürfen, als durch Kommas getrennte Stundenbereiche, z. B. „20-6“ oder „12-14,20-23“. Ein Bereich, der vor seinem Beginn endet, geht über Mitternacht. Leer lassen für jede Uhrzeit.';
$string['allowload'] = 'Lasttests erlauben';
$string['allowload_desc'] = 'Wenn diese Option nicht aktiviert ist, startet MooLoad keine Lasttests auf dieser Website und stoppt die laufenden Tests bei ihrer nächsten Prüfung.';
$string['availability'] = 'Verfügbarkeit';
$string['cache_ttl'] = 'Cache-Dauer der CPU-Messung (Sekunden)';
$string['cache_ttl_desc'] = 'Dauer (in Sekunden), für die die Messung der CPU-Auslastung zwischen zwei Metrikabfragen im Moodle Universal Cache gespeichert bleibt. Ein kleinerer Wert liefert genauere Differenzen, erhöht aber die Lesehäufigkeit von /proc. Standard: 5 Sekunden.';
$string['cachedef_metrics'] = 'Momentaufnahme der CPU-Zähler des Hosts';
$string['capacity'] = 'Sitzungskapazität';
$string['capacityfree'] = '{$a->free} von {$a->max} Plätzen frei';
$string['dashboard_autopolling'] = 'Automatische Aktualisierung alle {$a->interval} s.';
$string['dashboard_intro'] = 'Live-Metriken des getesteten Moodle-Servers.';
$string['dashboard_last_updated'] = 'Letzte Aktualisierung:';
$string['dashboardlink'] = 'MooLoad-Lasttester: Servermetriken (CPU, Speicher, Last, Netzwerk)';
$string['engine'] = 'Engine';
$string['enginefailedrequests'] = 'Fehlgeschlagene Anfragen';
$string['enginefutures'] = 'Registrierte Futures';
$string['enginelistento'] = 'Empfangsadresse';
$string['enginemessage'] = 'Meldung der Engine';
$string['engineport'] = 'Port';
$string['engineprocessedmessages'] = 'Verarbeitete Nachrichten';
$string['enginerunning'] = 'In Betrieb';
$string['enginerunningjobs'] = 'Laufende Jobs';
$string['enginerunningsince'] = 'In Betrieb seit';
$string['engineshuttingdown'] = 'Wird heruntergefahren';
$string['enginestopped'] = 'Gestoppt';
$string['enginestoppedjobs'] = 'Gestoppte Jobs';
$string['engineunreachable'] = 'Nicht erreichbar';
$string['engineversion'] = 'Version';
$string['environment'] = 'Lastmetriken der Umgebung';
$string['envnotshared'] = 'Nicht geteilt';
$string['envpreview'] = 'Mit MooLoad geteilte Umgebung';
$string['envpreview_desc'] = 'Genau das, was diese Website für jede Kategorie an MooLoad senden würde. Von dieser Seite aus wird nichts gesendet.';
$string['envpreview_settings'] = 'Geteilte Kategorien in den Plugin-Einstellungen auswählen';
$string['envshare_database'] = 'Datenbankkonfiguration teilen';
$string['envshare_database_desc'] = 'Ausgewählte Servervariablen (Puffer, Verbindungen, Protokolle), Statuszähler (Verbindungen, langsame Abfragen, Buffer Pool, temporäre Tabellen), Größe der größten Tabellen (Namen ohne Präfix).';
$string['envshare_moodle'] = 'Moodle-Konfiguration teilen';
$string['envshare_moodle_desc'] = 'Ergebnisse der Leistungs- und Statusprüfungen (Sicherheitsprüfungen werden nie geteilt), leistungsrelevante Einstellungen (Caching, Debugging, Parallelität der Aufgaben, Protokollspeicher), Klasse der Sitzungsverwaltung, Cache-Speicher (nur Plugin-Typen) und ihre Zuordnung, Größe der Website (Anzahl der Nutzer/innen, Kurse, aktiven Nutzer/innen und wartenden Ad-hoc-Aufgaben).';
$string['envshare_pageprobe'] = 'Sonden-Header zu den Anfragen der Lasttests hinzufügen';
$string['envshare_pageprobe_desc'] = 'Nur bei Anfragen, die von den MooLoad-Injektoren gesendet werden (Anfrage-Header X-Mooload-Probe): Die Antwort erhält die Knoten-ID (X-Mooload-Node, ein Hash des Hostnamens), den Spitzenwert des Speicherverbrauchs der Anfrage (X-Mooload-Mem, Bytes), die PHP-Zeit (X-Mooload-Time, ms) und die Anzahl der Datenbankabfragen (X-Mooload-Db). Damit kann MooLoad jede Anfrage dem Cluster-Knoten zuordnen, der sie bearbeitet hat. Die Antwort auf diese Anfragen wird bis zu ihrem Ende gepuffert, um die letzten drei Header hinzuzufügen.';
$string['envshare_php'] = 'PHP-Konfiguration teilen';
$string['envshare_php_desc'] = 'Ausgewählte ini-Einstellungen (Speicher, Limits, OPcache, Realpath-Cache, xdebug), Vorhandensein leistungsrelevanter Erweiterungen, OPcache- und APCu-Statistiken.';
$string['envshare_runtime'] = 'Live-Zähler während der Tests teilen';
$string['envshare_runtime_desc'] = 'Ergänzen die während eines Tests erfassten Metriken: PHP-FPM-Pool (aktiv, inaktiv, Warteschlange, max children erreicht, langsame Anfragen) und Datenbankaktivität (Verbindungen, laufende Abfragen, Abfragen, langsame Abfragen).';
$string['envshare_versions'] = 'Versionen teilen';
$string['envshare_versions_desc'] = 'Versionen von Moodle, PHP, Datenbank und Webserver, Betriebssystemfamilie.';
$string['envshared'] = 'Geteilt';
$string['envshareheading'] = 'Mit MooLoad geteilte technische Umgebung';
$string['envshareheading_desc'] = 'Für die KI-Analyse der Lasttests kann MooLoad eine Momentaufnahme der technischen Umgebung dieser Website erhalten, die zu Beginn jedes Tests erstellt wird, sowie Live-Zähler während des Tests. Die Daten werden ausschließlich mit internen PHP- und Moodle-APIs anhand einer expliziten Positivliste erfasst: keine Passwörter, Geheimnisse, Hostnamen, IP-Adressen, Pfade, Token oder Nutzerdaten. MooLoad kann sie an die Claude-API (Anthropic) senden, wenn eine Analyse angefordert wird. Jede Kategorie wird nur geteilt, wenn sie unten aktiviert ist; standardmäßig wird nichts geteilt. Jede gesendete Momentaufnahme wird protokolliert (Ereignis „Umgebung mit MooLoad geteilt“). <a href="{$a}">Datenvorschau anzeigen</a>.';
$string['error_permission_denied'] = 'Sie haben keine Berechtigung, die Systemmetriken zu lesen.';
$string['error_proc_unavailable'] = 'Das Dateisystem /proc ist auf diesem Host nicht verfügbar. CPU- und Speichermetriken können nicht erfasst werden.';
$string['eventenvironmentshared'] = 'Umgebung mit MooLoad geteilt';
$string['eventprofilingshared'] = 'Profiling-Läufe mit MooLoad geteilt';
$string['frontendurl'] = 'URL des MooLoad-Frontends';
$string['frontendurl_desc'] = 'Basis-URL des MooLoad-Frontends, das die Webservices bereitstellt, ohne abschließenden Schrägstrich. Beispiel: https://load.example.com';
$string['gotosettings'] = 'MooLoad-Einstellungen öffnen';
$string['httpautherror'] = 'Das MooLoad-Frontend hat die HTTP-Authentifizierung abgelehnt (HTTP 401). Prüfen Sie HTTP-Nutzername, Passwort und Methode in den Einstellungen.';
$string['httpauthheading'] = 'HTTP-Authentifizierung des Frontends (optional)';
$string['httpauthheading_desc'] = 'Nur erforderlich, wenn das MooLoad-Frontend selbst durch eine HTTP-Authentifizierung geschützt ist (z. B. eine Vorproduktionsumgebung hinter einer .htpasswd). Lassen Sie den Nutzernamen andernfalls leer.';
$string['httpauthmethod'] = 'HTTP-Authentifizierungsmethode';
$string['httpauthmethod_any'] = 'Automatisch';
$string['httpauthmethod_basic'] = 'Basic';
$string['httpauthmethod_desc'] = 'Vom Webserver des Frontends erwartetes Authentifizierungsschema. Bei „Automatisch“ handelt curl es aus, was eine zusätzliche Anfrage kostet.';
$string['httpauthmethod_digest'] = 'Digest';
$string['httpauthpassword'] = 'HTTP-Passwort';
$string['httpauthpassword_desc'] = 'Passwort der HTTP-Authentifizierung, die das Frontend schützt.';
$string['httpauthuser'] = 'HTTP-Nutzername';
$string['httpauthuser_desc'] = 'Nutzername der HTTP-Authentifizierung, die das Frontend schützt. Wenn das Feld leer ist, wird keine HTTP-Authentifizierung gesendet.';
$string['httperror'] = 'Das MooLoad-Frontend hat mit dem HTTP-Fehler {$a} geantwortet.';
$string['initialtokenname'] = 'MooLoad Monitor (erstes Token)';
$string['injectoractive'] = 'Aktiv';
$string['injectordisabled'] = 'Deaktiviert';
$string['injectorfreeslots'] = 'Freie Plätze';
$string['injectorglobal'] = 'Global';
$string['injectorhost'] = 'Host';
$string['injectormaxthreads'] = 'Max. Threads';
$string['injectormessage'] = 'Meldung';
$string['injectorowner'] = 'Eigentümer/in';
$string['injectorresponsetime'] = 'Antwortzeit';
$string['injectors'] = 'Injektoren';
$string['injectorsactive'] = 'Aktiv';
$string['injectorsenabled'] = 'Aktiviert';
$string['injectorsessions'] = 'Laufende Sitzungen';
$string['injectorsnoneactive'] = 'Derzeit ist kein Injektor aktiv: Es kann keine Lastsitzung gestartet werden.';
$string['injectorstate'] = 'Status';
$string['injectorstotal'] = 'Deklariert';
$string['injectorunreachable'] = 'Nicht erreichbar';
$string['invalidresponse'] = 'Das MooLoad-Frontend hat eine unerwartete Antwort gesendet.';
$string['jobid'] = 'ID';
$string['jobinstance'] = 'Instanz';
$string['jobname'] = 'Name';
$string['jobparent'] = 'übergeordnet';
$string['jobs'] = 'Meine Jobs';
$string['jobscampains'] = 'Kampagnen';
$string['jobsite'] = 'Website-ID';
$string['jobsize'] = 'Größe';
$string['jobsmixes'] = 'Mixe';
$string['jobsnone'] = 'Kein geplanter Job.';
$string['jobssites'] = 'Ziel-Websites';
$string['jobstatus'] = 'Status';
$string['jobstatus_installed'] = 'Installiert';
$string['jobstatus_pending'] = 'Ausstehend';
$string['jobstatus_scheduled'] = 'Geplant';
$string['jobstatus_waiting'] = 'Wartend';
$string['jobstests'] = 'Tests';
$string['jobstruncated'] = 'Nur die ersten {$a} Jobs werden angezeigt.';
$string['jobswwwroot'] = 'Website';
$string['jobtimecreated'] = 'Erstellt';
$string['jobtimestart'] = 'Geplanter Start';
$string['jobtype'] = 'Typ';
$string['jobtype_campain'] = 'Kampagne';
$string['jobtype_mix'] = 'Mix';
$string['jobtype_scenario'] = 'Szenario';
$string['jobtype_test'] = 'Test';
$string['jobuser'] = 'Nutzer/in';
$string['loadauthheading'] = 'Autorisierung der Lasttests';
$string['loadauthheading_desc'] = 'MooLoad startet einen Lasttest auf dieser Website nur nach einem signierten Handshake mit diesem Plugin (Webservice tool_mooload_authorize_load, Dienst „MooLoad Monitor“). Diese Einstellungen begrenzen die Belastung der Website.';
$string['loadnotallowed'] = 'Lasttests sind auf dieser Website von der Administration nicht erlaubt.';
$string['loadoutofhours'] = 'Lasttests sind auf dieser Website nur zu diesen Uhrzeiten erlaubt (Serverzeit): {$a}.';
$string['maxload'] = 'Maximale Last';
$string['maxload_desc'] = 'Maximale Anzahl gleichzeitiger Nutzersitzungen, die MooLoad auf dieser Website ausführen darf. 0 für keine Begrenzung.';
$string['metric_cpu'] = 'CPU-Auslastung';
$string['metric_cpu_hint'] = 'Differenz seit der letzten Abfrage';
$string['metric_load'] = 'Durchschnittliche Last';
$string['metric_memory'] = 'Speicher';
$string['metric_network'] = 'Netzwerk-E/A';
$string['metric_processes'] = 'Prozesse';
$string['metric_procs_detail'] = '{$a->running} laufend, {$a->blocked} blockiert';
$string['mooload:readmetrics'] = 'Systemmetriken des Hosts über Webservice lesen';
$string['mooload:setuptests'] = 'Material für die Lasttests vorbereiten (Kurse, Nutzer/innen)';
$string['mooloadcategoryname'] = 'Lasttests';
$string['net_interface'] = 'Schnittstelle';
$string['net_rx_bps'] = 'RX (Bytes/s)';
$string['net_rx_err'] = 'RX-Fehler';
$string['net_rx_total'] = 'RX gesamt';
$string['net_tx_bps'] = 'TX (Bytes/s)';
$string['net_tx_err'] = 'TX-Fehler';
$string['net_tx_total'] = 'TX gesamt';
$string['noinjectors'] = 'Es ist kein Injektor deklariert.';
$string['notconfigured'] = 'Die URL des MooLoad-Frontends oder das Token ist nicht konfiguriert.';
$string['platformlink'] = 'MooLoad-Testplattform öffnen';
$string['platformlink_desc'] = 'Öffnet die Testplattform in einem neuen Tab, angemeldet mit dem Konto der Eigentümerin oder des Eigentümers dieser Website (Einmal-Link, zwei Minuten gültig).';
$string['platformloginfailed'] = 'Die MooLoad-Testplattform konnte nicht geöffnet werden: {$a}';
$string['pluginname'] = 'MooLoad Monitor';
$string['privacy:metadata:core_files'] = 'Die von MooLoad gesendete Nutzerdatei (Namen, E-Mail-Adressen und Kennwörter der Testkonten) wird für die Dauer des Imports gespeichert und danach gelöscht. Eine nie importierte Datei und die Kurssicherungen werden nach einem Tag gelöscht.';
$string['privacy:metadata:mooload'] = 'Der Lasttest-Dienst MooLoad ruft die Webservices dieses Plugins auf, um die Lasttests vorzubereiten und zu verfolgen.';
$string['privacy:metadata:mooload:profilingurl'] = 'Das Skript der profilierten Anfragen ohne Parameter, nur wenn die Administration die Profiling-Läufe teilt.';
$string['privacy:metadata:mooload:testaccount'] = 'Anmeldename, Profil und Kurse der Testkonten, um zu prüfen, ob sie bereit sind.';
$string['privacy:metadata:preference:testuser'] = 'Kennzeichnet ein von MooLoad für die Lasttests angelegtes Konto.';
$string['profilingdatanotshared'] = 'Die Administration dieser Website teilt die Aufrufgraphen der Profiling-Läufe nicht.';
$string['profilingnotshared'] = 'Die Administration dieser Website teilt die Profiling-Läufe nicht.';
$string['profilingshare'] = 'Profiling-Läufe teilen';
$string['profilingshare_desc'] = 'MooLoad kann die Liste der Profiling-Läufe eines Zeitraums (in der Regel die Dauer eines Lasttests) mit ihren Gesamtwerten lesen: profiliertes Skript (ohne URL-Parameter), verstrichene Zeit, CPU-Zeit, Anzahl der Aufrufe, Speicher, Referenzmarkierung und Kommentar. MooLoad kann außerdem die Profiling-Einstellungen und die Anzahl der gespeicherten Läufe lesen.';
$string['profilingsharedata'] = 'Aufrufgraphen der Profiling-Läufe teilen';
$string['profilingsharedata_desc'] = 'Fügt den vollständigen Aufrufgraphen jedes Laufs hinzu: Namen der aufgerufenen PHP-Funktionen (Code des Moodle-Kerns und der Plugins) mit ihren Zählern (Aufrufe, verstrichene Zeit, CPU, Speicher). Setzt voraus, dass die Profiling-Läufe geteilt werden.';
$string['profilingshareheading'] = 'Mit MooLoad geteilte Profiling-Läufe';
$string['profilingshareheading_desc'] = 'Wenn das Profiling des Moodle-Kerns aktiviert ist (<a href="{$a}">Profiling-Einstellungen</a>, erfordert die PHP-Erweiterung tideways_xhprof, tideways oder xhprof), kann MooLoad die während eines Lasttests aufgezeichneten Läufe für seine Analyse abrufen und sie an die Claude-API (Anthropic) senden, wenn eine Analyse angefordert wird. Die Läufe enthalten keine Nutzerdaten. MooLoad kann immer feststellen, ob eine Profiling-Erweiterung geladen und aktiviert ist; die Läufe werden nur geteilt, wenn dies unten aktiviert ist. Jede gesendete Seite mit Läufen wird protokolliert (Ereignis „Profiling-Läufe mit MooLoad geteilt“). Läufe, die älter als die Aufbewahrungsdauer des Profilings sind, werden vom Moodle-Kern gelöscht: Rufen Sie sie vorher ab.';
$string['provisionroleexists'] = 'Eine Rolle mit der Kurzbezeichnung {$a} existiert bereits und wurde nicht von diesem Plugin angelegt. Es wurde nichts geändert. Benennen Sie sie um oder richten Sie ein eigenes Konto ein, wie in der README-Datei beschrieben.';
$string['provisionuserexists'] = 'Ein Nutzerkonto namens {$a} existiert bereits und wurde nicht von diesem Plugin angelegt. Es wurde nichts geändert. Benennen Sie es um oder richten Sie ein eigenes Konto ein, wie in der README-Datei beschrieben.';
$string['refreshstatus'] = 'Aktualisieren';
$string['requestfailed'] = 'Das MooLoad-Frontend ist nicht erreichbar: {$a}';
$string['settings'] = 'Einstellungen für MooLoad Monitor';
$string['setupbadbackup'] = 'Die Datei ist keine gültige Moodle-Kurssicherung.';
$string['setupbadpurpose'] = 'Der Zweck der Datei muss testcourse oder testusers sein.';
$string['setupcoursenotfound'] = 'Kurs nicht gefunden: {$a}.';
$string['setupcoursenottest'] = 'Der Kurs {$a} wurde nicht von MooLoad angelegt: Er kann weder ersetzt noch zurückgesetzt werden noch Testnutzer aufnehmen.';
$string['setupcsvcolumns'] = 'In der CSV-Datei fehlen erforderliche Spalten: {$a}.';
$string['setupenrolinstance'] = 'Dem Kurs kann keine Instanz der Einschreibemethode {$a} hinzugefügt werden.';
$string['setupenrolmethod'] = 'Die Einschreibemethode {$a} ist nicht installiert oder nicht aktiviert.';
$string['setupenrolnorole'] = 'Eine Einschreibung benötigt eine Rolle (Spalte role mit derselben Nummer).';
$string['setupenrolnotallowed'] = 'Die Einschreibemethode {$a} erlaubt es nicht, andere Personen einzuschreiben. Verwenden Sie manual.';
$string['setupnocategory'] = 'Der Kursbereich der Lasttests existiert nicht. Legen Sie ihn über die Seite des Engine-Kontos des Plugins an oder geben Sie einen Kursbereich an.';
$string['setupnofile'] = 'Die Datei ist keine bestätigte Lasttest-Datei der erwarteten Art.';
$string['setuprolenotassignable'] = 'Das Webservice-Konto darf die Rolle {$a} nicht zuweisen.';
$string['setuprolenotfound'] = 'Rolle nicht gefunden: {$a}.';
$string['setuprowerror'] = 'Ungültige Zeile: {$a}.';
$string['setupsinglefile'] = 'Es muss genau eine Datei in den Entwurfsbereich hochgeladen werden.';
$string['setupusernottest'] = 'Das Nutzerkonto {$a} wurde nicht von MooLoad angelegt: Es kann nicht geändert werden.';
$string['status'] = 'Status der Engine';
$string['status_unavailable'] = 'k. A.';
$string['statusbuiltat'] = 'Status erstellt: {$a}';
$string['statuslink'] = 'MooLoad-Lasttester: Status der Engine und der Injektoren';
$string['taskcleanupfiles'] = 'Löschen der Lasttest-Dateien nicht abgeschlossener Vorbereitungen';
$string['timeout'] = 'Zeitlimit für Anfragen (Sekunden)';
$string['timeout_desc'] = 'Maximale Wartezeit auf die Antwort des MooLoad-Frontends.';
$string['token'] = 'Webservice-Token';
$string['token_desc'] = 'Das von MooLoad bereitgestellte Token zur Abfrage der Webservices für den Status der Engine und die Jobs. Es muss für den Dienst „MooLoad Monitoring API“ erzeugt werden (ein Token des Dienstes „MooLoad Collector API“ wird abgelehnt).';
$string['ws_get_metrics'] = 'Aktuelle Systemmetriken des Hosts abrufen';
$string['ws_get_metrics_description'] = 'Gibt die CPU-Last, die Speichernutzung und die durchschnittliche Systemlast des Hosts zurück, auf dem diese Moodle-Instanz läuft. Für externe Lasttest-Werkzeuge gedacht, die den Zustand des Servers in Echtzeit benötigen.';
$string['wserror'] = 'Der MooLoad-Webservice hat den Aufruf abgelehnt: {$a}';
$string['wsroledescription'] = 'Rechte des MooLoad-Engine-Kontos: REST-Webservice, Vorbereitung der Testkurse und Testnutzer, Host-Metriken. Von tool_mooload erstellt, wird mit dem Plugin entfernt.';
$string['wsrolename'] = 'MooLoad-Webservice';
