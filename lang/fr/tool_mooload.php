<?php
// This file is part of Moodle - http://moodle.org/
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
 * Chaînes de langue (français).
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accountcreate'] = 'Créer le compte du moteur';
$string['accountexists'] = 'Le compte {$a} a été créé par le plugin.';
$string['accountintro'] = '<p>MooLoad dialogue avec ce site au moyen d\'un compte dédié. À votre demande, cette page crée :</p><ul><li>l\'utilisateur <strong>{$a->username}</strong>, avec un mot de passe aléatoire que personne ne connaît ;</li><li>le rôle système <strong>{$a->role}</strong>, limité à ce que demande la préparation des tests de charge : créer, restaurer, réinitialiser et supprimer des cours, créer et modifier des utilisateurs, les inscrire ;</li><li>la catégorie de cours des tests de charge ;</li><li>un jeton de service web, valable trois mois.</li></ul><p>Les services web du plugin ne modifient que les cours et les utilisateurs qu\'ils ont créés.</p>';
$string['accountlink'] = 'Testeur de charge MooLoad : compte du moteur';
$string['accountmissing'] = 'Le compte du moteur n\'a pas encore été créé.';
$string['accountnows'] = 'Les services web ou le protocole REST ne sont pas activés : MooLoad ne peut pas joindre ce site. Voir la <a href="{$a}">vue d\'ensemble des services web</a>.';
$string['accountready'] = 'Le compte du moteur est prêt.';
$string['accountsetting_desc'] = 'MooLoad a besoin d\'un compte et d\'un jeton sur ce site. Rien n\'est créé sans votre demande : voir la page <a href="{$a}">compte du moteur</a>.';
$string['accounttoken'] = 'Copiez ce jeton dans les réglages du site dans MooLoad. Il n\'est affiché qu\'une fois, et expire dans trois mois.';
$string['accounttokenkept'] = 'Le compte a déjà un jeton valide, qui ne peut plus être affiché. Si vous l\'avez perdu, supprimez-le dans <a href="{$a}">Gérer les jetons</a>, puis revenez ici.';
$string['accountupdate'] = 'Mettre à jour le compte du moteur';
$string['allowedhours'] = 'Heures autorisées';
$string['allowedhours_desc'] = 'Plages horaires (heure du serveur) pendant lesquelles les tests de charge sont permis, en intervalles d\'heures séparés par des virgules, par exemple « 20-6 » ou « 12-14,20-23 ». Une plage qui finit avant son début passe minuit. Vide pour toute heure.';
$string['allowload'] = 'Autoriser les tests de charge';
$string['allowload_desc'] = 'Décoché, MooLoad refuse de lancer tout test de charge sur ce site et arrête ceux en cours à leur prochain contrôle.';
$string['availability'] = 'Disponibilité';
$string['cache_ttl'] = 'Durée de vie du cache de mesure CPU (secondes)';
$string['cache_ttl_desc'] = 'Durée (en secondes) pendant laquelle la mesure de charge CPU est conservée dans le cache universel de Moodle entre deux demandes de métriques. Une valeur plus courte donne des écarts plus précis mais augmente la fréquence de lecture de /proc. Par défaut : 5 secondes.';
$string['cachedef_metrics'] = 'Relevé des compteurs CPU de l\'hôte';
$string['capacity'] = 'Capacité en sessions';
$string['capacityfree'] = '{$a->free} libres sur {$a->max} places';
$string['dashboard_autopolling'] = 'Raffr. auto tous les {$a->interval} s.';
$string['dashboard_intro'] = 'Métriques du serveur Moodle en cours de test.';
$string['dashboard_last_updated'] = 'Dernières données :';
$string['dashboardlink'] = 'Testeur de charge MooLoad : métriques du serveur (CPU, mémoire, charge, réseau)';
$string['engine'] = 'Moteur';
$string['enginefailedrequests'] = 'Requêtes en échec';
$string['enginefutures'] = 'Futures enregistrés';
$string['enginelistento'] = "Adresse d'écoute";
$string['enginemessage'] = 'Message du moteur';
$string['engineport'] = 'Port';
$string['engineprocessedmessages'] = 'Messages traités';
$string['enginerunning'] = 'En marche';
$string['enginerunningjobs'] = 'Jobs en cours';
$string['enginerunningsince'] = 'En marche depuis';
$string['engineshuttingdown'] = "En cours d'arrêt";
$string['enginestopped'] = 'Arrêté';
$string['enginestoppedjobs'] = 'Jobs arrêtés';
$string['engineunreachable'] = 'Injoignable';
$string['engineversion'] = 'Version';
$string['environment'] = "Métriques de charge de l'environnement";
$string['envnotshared'] = 'Non partagé';
$string['envpreview'] = 'Environnement partagé avec MooLoad';
$string['envpreview_desc'] = 'Exactement ce que ce site enverrait à MooLoad pour chaque catégorie. Rien n\'est envoyé depuis cette page.';
$string['envpreview_settings'] = 'Choisir les catégories partagées dans les réglages du plugin';
$string['envshare_database'] = 'Partager la configuration de la base de données';
$string['envshare_database_desc'] = 'Variables serveur choisies (buffers, connexions, journaux), compteurs d\'état (connexions, requêtes lentes, buffer pool, tables temporaires), taille des plus grosses tables (noms sans préfixe).';
$string['envshare_moodle'] = 'Partager la configuration Moodle';
$string['envshare_moodle_desc'] = 'Résultats des contrôles de performance et d\'état (les contrôles de sécurité ne sont jamais partagés), réglages liés aux performances (caches, débogage, concurrence des tâches, journaux), classe du gestionnaire de sessions, stores de cache (type de plugin uniquement) et leur affectation, taille du site (utilisateurs, cours, utilisateurs actifs, tâches ad hoc en attente).';
$string['envshare_pageprobe'] = 'Ajouter des en-têtes de sonde aux requêtes des tests de charge';
$string['envshare_pageprobe_desc'] = 'Uniquement sur les requêtes envoyées par les injecteurs MooLoad (en-tête de requête X-Mooload-Probe) : la réponse reçoit l\'identifiant du nœud (X-Mooload-Node, haché du nom d\'hôte), le pic de mémoire de la requête (X-Mooload-Mem, octets), le temps PHP (X-Mooload-Time, ms) et le nombre de requêtes en base (X-Mooload-Db). Permet à MooLoad d\'attribuer chaque requête au nœud du cluster qui l\'a servie. La réponse de ces requêtes est mise en tampon jusqu\'à sa fin pour ajouter les trois derniers en-têtes.';
$string['envshare_php'] = 'Partager la configuration PHP';
$string['envshare_php_desc'] = 'Réglages ini choisis (mémoire, limites, OPcache, cache realpath, xdebug), présence des extensions utiles aux performances, statistiques OPcache et APCu.';
$string['envshare_runtime'] = 'Partager des compteurs en direct pendant les tests';
$string['envshare_runtime_desc'] = 'Ajoutés aux métriques collectées pendant un test : pool PHP-FPM (actifs, inactifs, file d\'attente, max children atteint, requêtes lentes) et activité de la base (connexions, requêtes en cours, requêtes, requêtes lentes).';
$string['envshare_versions'] = 'Partager les versions';
$string['envshare_versions_desc'] = 'Versions de Moodle, PHP, de la base de données et du serveur web, famille du système d\'exploitation.';
$string['envshared'] = 'Partagé';
$string['envshareheading'] = 'Environnement technique partagé avec MooLoad';
$string['envshareheading_desc'] = 'Pour l\'analyse IA des tests de charge, MooLoad peut recevoir un instantané de l\'environnement technique de ce site, pris au début de chaque test, et des compteurs en direct pendant le test. Les données sont collectées uniquement par les API internes de PHP et de Moodle, sur une liste blanche explicite : aucun mot de passe, secret, nom d\'hôte, adresse IP, chemin, jeton ni donnée utilisateur. MooLoad peut les transmettre à l\'API Claude (Anthropic) lorsqu\'une analyse est demandée. Chaque catégorie n\'est partagée que si elle est activée ci-dessous ; rien n\'est partagé par défaut. Chaque envoi est journalisé (événement « Environnement partagé avec MooLoad »). <a href="{$a}">Voir les données</a>.';
$string['error_permission_denied'] = 'Vous n\'avez pas la permission de lire les métriques système.';
$string['error_proc_unavailable'] = 'Le système de fichiers /proc n\'est pas disponible sur cet hôte. Les métriques CPU et mémoire ne peuvent pas être collectées.';
$string['eventenvironmentshared'] = 'Environnement partagé avec MooLoad';
$string['eventprofilingshared'] = 'Profilages partagés avec MooLoad';
$string['frontendurl'] = 'URL du front MooLoad';
$string['frontendurl_desc'] = "URL de base du front MooLoad qui sert les web services, sans slash final. Exemple : https://load.example.com";
$string['gotosettings'] = 'Ouvrir les réglages MooLoad';
$string['httpautherror'] = "Le front MooLoad a refusé l'authentification HTTP (HTTP 401). Vérifiez l'utilisateur, le mot de passe et la méthode HTTP dans les réglages.";
$string['httpauthheading'] = 'Authentification HTTP du front (optionnelle)';
$string['httpauthheading_desc'] = "Nécessaire uniquement si le front MooLoad est lui-même protégé par une authentification HTTP (une préproduction derrière un .htpasswd par exemple). Sinon, laisser l'utilisateur vide.";
$string['httpauthmethod'] = "Méthode d'authentification HTTP";
$string['httpauthmethod_any'] = 'Automatique';
$string['httpauthmethod_basic'] = 'Basic';
$string['httpauthmethod_desc'] = "Schéma d'authentification attendu par le serveur web du front. « Automatique » laisse curl le négocier, au prix d'une requête supplémentaire.";
$string['httpauthmethod_digest'] = 'Digest';
$string['httpauthpassword'] = 'Mot de passe HTTP';
$string['httpauthpassword_desc'] = "Mot de passe de l'authentification HTTP qui protège le front.";
$string['httpauthuser'] = 'Utilisateur HTTP';
$string['httpauthuser_desc'] = "Utilisateur de l'authentification HTTP qui protège le front. Vide : aucune authentification HTTP n'est envoyée.";
$string['httperror'] = "Le front MooLoad a répondu avec l'erreur HTTP {\$a}.";
$string['initialtokenname'] = 'MooLoad Monitor (jeton initial)';
$string['injectoractive'] = 'Actif';
$string['injectordisabled'] = 'Désactivé';
$string['injectorfreeslots'] = 'Places libres';
$string['injectorglobal'] = 'Global';
$string['injectorhost'] = 'Hôte';
$string['injectormaxthreads'] = 'Threads max';
$string['injectormessage'] = 'Message';
$string['injectorowner'] = 'Propriétaire';
$string['injectorresponsetime'] = 'Temps de réponse';
$string['injectors'] = 'Injecteurs';
$string['injectorsactive'] = 'Actifs';
$string['injectorsenabled'] = 'Activés';
$string['injectorsessions'] = 'Sessions en cours';
$string['injectorsnoneactive'] = "Aucun injecteur n'est actif : aucune session de charge ne peut démarrer.";
$string['injectorstate'] = 'État';
$string['injectorstotal'] = 'Déclarés';
$string['injectorunreachable'] = 'Injoignable';
$string['invalidresponse'] = "Le front MooLoad a envoyé une réponse inattendue.";
$string['jobid'] = 'Id';
$string['jobinstance'] = 'Instance';
$string['jobname'] = 'Nom';
$string['jobparent'] = 'parent';
$string['jobs'] = 'Mes jobs';
$string['jobscampains'] = 'Campagnes';
$string['jobsite'] = 'Id site';
$string['jobsize'] = 'Taille';
$string['jobsmixes'] = 'Mixes';
$string['jobsnone'] = 'Aucun job planifié.';
$string['jobssites'] = 'Sites cibles';
$string['jobstatus'] = 'Statut';
$string['jobstatus_installed'] = 'Installé';
$string['jobstatus_pending'] = 'En attente';
$string['jobstatus_scheduled'] = 'Planifié';
$string['jobstatus_waiting'] = 'En file';
$string['jobstests'] = 'Tests';
$string['jobstruncated'] = 'Seuls les {$a} premiers jobs sont affichés.';
$string['jobswwwroot'] = 'Site';
$string['jobtimecreated'] = 'Créé le';
$string['jobtimestart'] = 'Début prévu';
$string['jobtype'] = 'Type';
$string['jobtype_campain'] = 'Campagne';
$string['jobtype_mix'] = 'Mix';
$string['jobtype_scenario'] = 'Scénario';
$string['jobtype_test'] = 'Test';
$string['jobuser'] = 'Utilisateur';
$string['loadauthheading'] = 'Autorisation des tests de charge';
$string['loadauthheading_desc'] = 'MooLoad ne lance un test de charge sur ce site qu\'après une poignée de main signée avec ce plugin (service web tool_mooload_authorize_load, service « MooLoad Monitor »). Ces réglages limitent l\'exposition du site.';
$string['loadnotallowed'] = 'Les tests de charge ne sont pas autorisés sur ce site par son administrateur.';
$string['loadoutofhours'] = 'Les tests de charge ne sont autorisés sur ce site que dans ces plages horaires (heure du serveur) : {$a}.';
$string['maxload'] = 'Charge maximale';
$string['maxload_desc'] = 'Nombre maximal de sessions utilisateur simultanées que MooLoad peut lancer sur ce site. 0 pour aucune limite.';
$string['metric_cpu'] = 'Utilisation CPU';
$string['metric_cpu_hint'] = 'Temps depuis le dernier raffraichissement';
$string['metric_load'] = 'Charge';
$string['metric_memory'] = 'Mémoire';
$string['metric_network'] = 'I/O Réseau';
$string['metric_processes'] = 'Processus';
$string['metric_procs_detail'] = '{$a->running} en exécution, {$a->blocked} bloqués';
$string['mooload:readmetrics'] = 'Lire les métriques système de l\'hôte par web service';
$string['mooload:setuptests'] = 'Préparer le matériel des tests de charge (cours, utilisateurs)';
$string['mooloadcategoryname'] = 'Tests de charge';
$string['net_interface'] = 'Interface';
$string['net_rx_bps'] = 'RX (octets/s)';
$string['net_rx_err'] = 'Erreurs RX';
$string['net_rx_total'] = 'Total RX';
$string['net_tx_bps'] = 'TX (octets/s)';
$string['net_tx_err'] = 'Erreurs TX';
$string['net_tx_total'] = 'Total TX';
$string['noinjectors'] = "Aucun injecteur n'est déclaré.";
$string['notconfigured'] = "L'URL du front MooLoad ou le jeton n'est pas configuré.";
$string['platformlink'] = 'Ouvrir la plateforme de test MooLoad';
$string['platformlink_desc'] = "Ouvre la plateforme de test dans un nouvel onglet, connecté avec le compte du propriétaire de ce site (lien à usage unique, valable deux minutes).";
$string['platformloginfailed'] = "La plateforme de test MooLoad n'a pas pu être ouverte : {\$a}";
$string['pluginname'] = 'MooLoad Monitor';
$string['privacy:metadata:core_files'] = 'Le fichier des utilisateurs envoyé par MooLoad (noms, adresses et mots de passe des comptes de test) est conservé le temps de son import, puis supprimé. Un fichier jamais importé et les sauvegardes de cours sont supprimés au bout d\'un jour.';
$string['privacy:metadata:mooload'] = 'Le service de tests de charge MooLoad appelle les services web de ce plugin pour préparer et suivre les tests de charge.';
$string['privacy:metadata:mooload:profilingurl'] = 'Le script des requêtes profilées, sans ses paramètres, seulement si l\'administrateur partage les profilages.';
$string['privacy:metadata:mooload:testaccount'] = 'L\'identifiant, le profil et les cours des comptes de test, pour vérifier qu\'ils sont prêts.';
$string['privacy:metadata:preference:testuser'] = 'Marque un compte créé par MooLoad pour les tests de charge.';
$string['profilingdatanotshared'] = 'L\'administrateur de ce site ne partage pas les graphes d\'appels des profilages.';
$string['profilingnotshared'] = 'L\'administrateur de ce site ne partage pas les profilages.';
$string['profilingshare'] = 'Partager les profilages';
$string['profilingshare_desc'] = 'MooLoad peut lire la liste des profilages d\'une plage de temps (en général la durée d\'un tir) avec leurs totaux : script profilé (sans paramètres d\'URL), temps écoulé, temps CPU, nombre d\'appels, mémoire, marque de référence et commentaire. MooLoad peut aussi lire les réglages du profilage et le nombre de profilages stockés.';
$string['profilingsharedata'] = 'Partager les graphes d\'appels des profilages';
$string['profilingsharedata_desc'] = 'Ajoute le graphe d\'appels complet de chaque profilage : noms des fonctions PHP appelées (code du cœur et des plugins) avec leurs compteurs (appels, temps écoulé, CPU, mémoire). Nécessite le partage des profilages.';
$string['profilingshareheading'] = 'Profilages partagés avec MooLoad';
$string['profilingshareheading_desc'] = 'Quand le profilage du cœur est activé (<a href="{$a}">réglages du profilage</a>, extension PHP tideways_xhprof, tideways ou xhprof requise), MooLoad peut récupérer les profilages enregistrés pendant un tir pour son analyse, et peut les envoyer à l\'API Claude (Anthropic) quand une analyse est demandée. Les profilages ne contiennent aucune donnée utilisateur. MooLoad peut toujours savoir si une extension de profilage est chargée et activée ; les profilages ne sont partagés que si c\'est autorisé ci-dessous. Chaque page de profilages envoyée est journalisée (événement « Profilages partagés avec MooLoad »). Les profilages plus anciens que la durée de conservation sont purgés par le cœur : récupérez-les avant.';
$string['provisionroleexists'] = 'Un rôle de nom abrégé {$a} existe déjà et n\'a pas été créé par ce plugin. Rien n\'a été modifié. Renommez-le, ou configurez votre propre compte comme l\'indique le fichier README.';
$string['provisionuserexists'] = 'Un utilisateur nommé {$a} existe déjà et n\'a pas été créé par ce plugin. Rien n\'a été modifié. Renommez-le, ou configurez votre propre compte comme l\'indique le fichier README.';
$string['refreshstatus'] = 'Actualiser';
$string['requestfailed'] = "Le front MooLoad est injoignable : {\$a}";
$string['settings'] = 'Réglages MooLoad Monitor';
$string['setupbadbackup'] = 'Le fichier n\'est pas une sauvegarde de cours Moodle valide.';
$string['setupbadpurpose'] = 'La finalité du fichier doit être testcourse ou testusers.';
$string['setupcoursenotfound'] = 'Cours introuvable : {$a}.';
$string['setupcoursenottest'] = 'Le cours {$a} n\'a pas été créé par MooLoad : il ne peut être ni remplacé, ni réinitialisé, ni recevoir d\'utilisateurs de test.';
$string['setupcsvcolumns'] = 'Le fichier CSV ne contient pas les colonnes obligatoires : {$a}.';
$string['setupenrolinstance'] = 'Le cours ne peut pas recevoir d\'instance de la méthode d\'inscription {$a}.';
$string['setupenrolmethod'] = 'La méthode d\'inscription {$a} n\'est pas installée ou pas active.';
$string['setupenrolnorole'] = 'Une inscription demande un rôle (colonne role de même numéro).';
$string['setupenrolnotallowed'] = 'La méthode d\'inscription {$a} ne permet pas d\'inscrire un autre utilisateur. Utilisez manual.';
$string['setupnocategory'] = 'La catégorie des tests de charge n\'existe pas. Créez-la depuis la page du compte du moteur du plugin, ou indiquez une catégorie.';
$string['setupnofile'] = 'Le fichier n\'est pas un fichier de tests de charge validé du type attendu.';
$string['setuprolenotassignable'] = 'Le compte du service web n\'est pas autorisé à attribuer le rôle {$a}.';
$string['setuprolenotfound'] = 'Rôle introuvable : {$a}.';
$string['setuprowerror'] = 'Ligne invalide : {$a}.';
$string['setupsinglefile'] = 'Un seul fichier doit être téléversé dans la zone de brouillon.';
$string['setupusernottest'] = 'L\'utilisateur {$a} n\'a pas été créé par MooLoad : il ne peut pas être modifié.';
$string['status'] = "État du moteur";
$string['status_unavailable'] = 'N/D';
$string['statusbuiltat'] = 'État établi le {$a}';
$string['statuslink'] = 'Testeur de charge MooLoad : état du moteur et des injecteurs';
$string['taskcleanupfiles'] = 'Suppression des fichiers de tests de charge laissés par les préparations inachevées';
$string['timeout'] = 'Délai maximal de requête (secondes)';
$string['timeout_desc'] = 'Temps maximal d\'attente de la réponse du front MooLoad.';
$string['token'] = 'Jeton de web service';
$string['token_desc'] = "Le jeton fourni par MooLoad pour interroger les web services d'état du moteur et des jobs. Il doit être généré pour le service « MooLoad Monitoring API » (un jeton du service « MooLoad Collector API » est refusé).";
$string['ws_get_metrics'] = 'Obtenir les métriques système actuelles de l\'hôte';
$string['ws_get_metrics_description'] = 'Retourne la charge CPU, l\'utilisation de la mémoire et les charges moyennes système de l\'hôte qui fait tourner ce Moodle. Destiné aux outils externes de test de charge qui ont besoin de l\'état de santé du serveur en temps réel.';
$string['wserror'] = "Le web service MooLoad a refusé l'appel : {\$a}";
$string['wsroledescription'] = 'Droits du compte du moteur MooLoad : service web REST, préparation des cours et des utilisateurs de test, métriques de l\'hôte. Créé par tool_mooload, supprimé avec lui.';
$string['wsrolename'] = 'Service web MooLoad';
